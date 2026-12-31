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

use moodle_page;
use moodle_url;
use stdClass;

/**
 * The detail page of a course for people who are not in it yet, see the class of Moon: the enrolment page and the public page.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */
class course_details extends \local_moon\kit\course_details {
    /**
     * Whether a page shows the details of its course.
     *
     * @param moodle_page $page
     * @return bool
     */
    public static function is_page(moodle_page $page): bool {
        return $page->has_set_url() && $page->course->id != SITEID
            && ($page->url->compare(new moodle_url('/enrol/index.php'), URL_MATCH_BASE)
                || $page->url->compare(new moodle_url('/course/info.php'), URL_MATCH_BASE));
    }

    /**
     * Data of the page.
     *
     * @param stdClass $course
     * @param string[]|null $widgets Forms of the enrolment methods; null on the public page, which lists the methods.
     * @param string $notice What the enrolment page says when there is no method for this person, as HTML.
     * @return array
     */
    public static function export(stdClass $course, ?array $widgets = null, string $notice = ''): array {
        $data = parent::export($course, $widgets, $notice);
        $data['related'] = catalogue::cards(self::related((int) $course->id));
        return $data;
    }
}
