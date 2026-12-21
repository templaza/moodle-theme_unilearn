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
 * Installation of theme_unilearn: ready-to-use site on a new Moodle.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */

/**
 * Set the main menu (when empty) and, on a site without courses and site events, use UniLearn as the site theme,
 * hide Moodle's own front page lists and add the starter content, so the UniLearn pages are complete right
 * after installation.
 *
 * Sites that already have content only get the menu (if they had none); the starter content can be added
 * or removed later in Site administration > Appearance > Themes > UniLearn starter content.
 *
 * Courses with activities cannot be created while Moodle installs plugins, and a new Moodle site writes the
 * default value of every admin setting after the plugins are installed. So the work is finished on the first
 * page after the installation: see {@see \theme_unilearn\local\demo_content::finish_setup()}.
 *
 * @return bool
 */
function xmldb_theme_unilearn_install() {
    $empty = \theme_unilearn\local\demo_content::site_is_empty();
    set_config('setuppending', $empty ? 'site' : 'menu', 'theme_unilearn');
    \theme_unilearn\local\demo_content::set_menu();
    if ($empty) {
        set_config('theme', 'unilearn');
        \theme_unilearn\local\demo_content::set_frontpage();
    }
    return true;
}
