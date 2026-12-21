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
 * Prepare a ready-to-use site: on a site without courses and site events, UniLearn becomes the site theme and
 * the demo content is imported on the first page after the installation; other sites only get the main menu
 * (if they had none). See {@see \theme_unilearn\local\demo\setup}.
 *
 * The demo content can be imported or removed later in Site administration > Appearance > Themes >
 * UniLearn demo content.
 *
 * @return bool
 */
function xmldb_theme_unilearn_install() {
    \theme_unilearn\local\demo\setup::start();
    return true;
}
