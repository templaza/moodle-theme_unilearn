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

namespace theme_unilearn\local;

/**
 * Hook callbacks of theme_unilearn (db/hooks.php).
 *
 * @package   theme_unilearn
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Finish the setup of a new site on the first request after the installation, before the page decides
     * where to send the visitor (Moodle 5.3 sends visitors of a new site to the login page).
     *
     * Moodle 4.3 has no such hook; there the setup is finished by theme_unilearn_page_init().
     *
     * @param \core\hook\after_config $hook
     * @return void
     */
    public static function after_config(\core\hook\after_config $hook): void {
        global $CFG;
        // No database tables to read yet while Moodle installs, and no setup while it upgrades.
        if (during_initial_install() || !empty($CFG->upgraderunning)) {
            return;
        }
        if (get_config('theme_unilearn', 'setuppending')) {
            demo\setup::finish();
        }
    }
}
