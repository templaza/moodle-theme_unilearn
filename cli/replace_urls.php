<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * CLI: replace the old site address after moving a UniLearn site to a new address.
 *
 * Moodle's own search and replace tool only changes the database. The UniLearn layouts
 * are JSON files in the theme_unilearn file areas and keep absolute image addresses,
 * so they are changed here too.
 *
 * @package   theme_unilearn
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/adminlib.php');

[$options, $unrecognised] = cli_get_params(
    ['from' => '', 'to' => '', 'dryrun' => false, 'skipdb' => false, 'help' => false],
    ['n' => 'dryrun', 'h' => 'help']
);
if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognised)));
}
if ($options['help'] || $options['from'] === '') {
    echo "Replace an old site address (for example http://localhost:8080) after moving the site.
Changes the UniLearn layout files and, unless --skipdb is given, the database.

Options:
  --from=URL       The old address, without a trailing slash
  --to=URL         The new address, without a trailing slash (default: \$CFG->wwwroot)
  -n, --dryrun     Only count what would change
  --skipdb         Change the layout files only
  -h, --help       Print this help

Example:
  php theme/unilearn/cli/replace_urls.php --from=http://localhost:8080
";
    exit(0);
}

$from = rtrim($options['from'], '/');
$to = rtrim($options['to'] !== '' ? $options['to'] : $CFG->wwwroot, '/');
if ($from === $to) {
    cli_error('The old and the new address are the same.');
}
$dryrun = (bool) $options['dryrun'];

// The same address as it is written inside JSON (slashes escaped).
$pairs = [$from => $to, str_replace('/', '\/', $from) => str_replace('/', '\/', $to)];

$fs = get_file_storage();
$contextid = context_system::instance()->id;
$changed = 0;
foreach (['main_layouts', 'layouts', 'css'] as $area) {
    foreach ($fs->get_area_files($contextid, 'theme_unilearn', $area, false, 'id', false) as $file) {
        $content = $file->get_content();
        $new = strtr($content, $pairs);
        if ($new === $content) {
            continue;
        }
        cli_writeln(($dryrun ? 'Would change ' : 'Changed ') . $area . $file->get_filepath() . $file->get_filename());
        $changed++;
        if ($dryrun) {
            continue;
        }
        $record = [
            'contextid' => $file->get_contextid(), 'component' => 'theme_unilearn', 'filearea' => $area,
            'itemid' => $file->get_itemid(), 'filepath' => $file->get_filepath(), 'filename' => $file->get_filename(),
        ];
        $file->delete();
        $fs->create_file_from_string($record, $new);
    }
}
cli_writeln("Layout files: $changed");

// Theme options (logos, backgrounds...) are plugin settings, which Moodle's replace skips.
$settings = 0;
// Look for the address without its scheme, which both the plain and the JSON form contain.
$bare = preg_replace('~^[a-z]+://~i', '', $from);
$where = $DB->sql_like('value', ':search', false);
$rows = $DB->get_records_select('config_plugins', $where, ['search' => '%' . $DB->sql_like_escape($bare) . '%']);
foreach ($rows as $row) {
    $value = strtr($row->value, $pairs);
    if ($value === $row->value) {
        continue;
    }
    $settings++;
    cli_writeln(($dryrun ? 'Would change ' : 'Changed ') . "setting {$row->plugin} | {$row->name}");
    if (!$dryrun) {
        set_config($row->name, $value, $row->plugin);
    }
}
cli_writeln("Settings: $settings");

if (!$options['skipdb'] && !$dryrun) {
    foreach ($pairs as $search => $replace) {
        cli_writeln("Database: $search -> $replace");
        // Keep the SQL debugging of db_replace() out of the output.
        ob_start();
        db_replace($search, $replace);
        ob_end_clean();
    }
}

if (!$dryrun) {
    theme_reset_all_caches();
    purge_all_caches();
    cli_writeln('Caches purged.');
}
