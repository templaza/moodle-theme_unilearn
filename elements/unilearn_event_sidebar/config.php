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
 * Phần tử Moon: cột phải trang chi tiết sự kiện (bản đồ, đếm ngược, nút Join, thông tin).
 */
class moon_element_unilearn_event_sidebar extends moon_element {
    public function __construct() {
        parent::__construct([
            'name' => 'unilearn_event_sidebar',
            'title' => 'Events – Cột thông tin sự kiện',
            'description' => 'UniLearn: bản đồ, đếm ngược, nút Join, địa điểm, thời gian, số chỗ, điện thoại (layout event, cột phải)',
            'icon' => 'fa-solid fa-map-location-dot',
            'category' => 'unilearn',
            'element_type' => 'widget',
        ]);
    }
}
