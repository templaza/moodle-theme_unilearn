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
 * CLI: add or remove the UniLearn starter content.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use theme_unilearn\local\demo_content;

[$options, $unrecognized] = cli_get_params(['install' => false, 'remove' => false, 'help' => false], ['h' => 'help']);

if ($options['help'] || (!$options['install'] && !$options['remove'])) {
    echo "Add or remove the UniLearn starter content (main menu, course categories, courses and site events).

Options:
--install     Add the starter content (and the main menu if it is empty).
--remove      Remove the starter content.
-h, --help    Print this help.

Example:
\$ php theme/unilearn/cli/demo.php --install
";
    exit(0);
}

\core\session\manager::set_user(get_admin());
if ($options['install']) {
    demo_content::set_menu();
    $result = demo_content::install();
} else {
    $result = demo_content::remove();
}
cli_writeln(json_encode($result));
exit(0);
