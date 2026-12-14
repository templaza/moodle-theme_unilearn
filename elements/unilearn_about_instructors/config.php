<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * @package   theme_unilearn
 * @license   http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

use local_moon\library\helper\moon_element;

/**
 * Moon element: About Us – Instructors (automatic).
 */
class moon_element_unilearn_about_instructors extends moon_element {
    public function __construct() {
        parent::__construct([
            'name' => 'unilearn_about_instructors',
            'title' => 'About Us – Instructors (automatic)',
            'description' => 'UniLearn: content from the theme language file and Moodle data',
            'icon' => 'fa-solid fa-chalkboard-user',
            'category' => 'unilearn',
            'element_type' => 'widget',
        ]);
    }
}
