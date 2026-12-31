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

use core_course_category;
use core_course_list_element;
use local_moon\kit\course_fields;

/**
 * The Courses page as one list with filters, see the class of Moon. The cards are those of UniLearn.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */
class catalogue extends \local_moon\kit\catalogue {
    /**
     * Cards of the courses of one page.
     *
     * @param int[] $ids
     * @return array
     */
    public static function cards(array $ids): array {
        global $DB;
        if (!$ids) {
            return [];
        }
        course_fields::load($ids);
        $courses = $DB->get_records_list('course', 'id', $ids);
        core_course_category::preload_course_contacts($courses);
        $cards = [];
        foreach ($ids as $id) {
            if (isset($courses[$id])) {
                $cards[] = course_card::full(new core_course_list_element($courses[$id]));
            }
        }
        return $cards;
    }
}
