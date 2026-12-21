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
 * CLI: import (or remove) the UniLearn demo content.
 *
 * @package   theme_unilearn
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(
    ['settings' => false, 'theme' => false, 'remove' => false, 'help' => false],
    ['s' => 'settings', 't' => 'theme', 'r' => 'remove', 'h' => 'help']
);
if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognised)));
}
if ($options['help']) {
    echo "Import the UniLearn demo content (categories, courses, instructor, blog entries, events).
Only adds content; items that already exist are skipped.

Options:
  -s, --settings   Also apply the demo site settings (custom menu, user menu, blogs)
  -t, --theme      Also make UniLearn the site theme
  -r, --remove     Remove the demo content instead, and restore the settings and layouts it changed
  -h, --help       Print this help

Example:
  php theme/unilearn/cli/import_demo.php --settings --theme
";
    exit(0);
}

\core\session\manager::set_user(get_admin());
$importer = new \theme_unilearn\local\demo\importer(function (string $line) {
    cli_writeln($line);
});
if ($options['remove']) {
    $importer->remove();
} else {
    $importer->run((bool) $options['settings'], (bool) $options['theme']);
}
exit(0);
