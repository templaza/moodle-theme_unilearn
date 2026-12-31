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
 * Upgrade steps of theme_unilearn.
 *
 * @package   theme_unilearn
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */

/**
 * Upgrade theme_unilearn.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_theme_unilearn_upgrade($oldversion) {
    if ($oldversion < 2026123102) {
        // The demo import up to 1.1.0 turned on symbolic numbers of learners, which every course of the site then showed.
        unset_config('demolearners', 'theme_unilearn');
        unset_config('demo_previous_demolearners', 'theme_unilearn');
        upgrade_plugin_savepoint(true, 2026123102, 'theme', 'unilearn');
    }
    return true;
}
