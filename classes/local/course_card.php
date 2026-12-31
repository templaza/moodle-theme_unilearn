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

use context_course;
use core_course_list_element;
use local_moon\kit\course_fields;
use moodle_url;

/**
 * Data of the course card on the Courses page, the detail page and in the search (template local_moon/kit/course_card).
 *
 * Moon only gives these figures to themes of its theme kit. UniLearn uses the first Moon Kit and asks for them itself; the home page
 * keeps its own card.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */
class course_card extends \local_moon\output\course_card {
    /**
     * Card with level, length, label and last change, which leads to the detail page of the course.
     *
     * @param \stdClass|core_course_list_element $course
     * @return array
     */
    public static function full($course): array {
        if (!$course instanceof core_course_list_element) {
            $course = new core_course_list_element($course);
        }
        $id = (int) $course->id;
        $context = context_course::instance($id);
        $url = self::page_url($context);
        // Nothing about money when nobody can join by themselves.
        $enrolments = array_filter(self::enrolment_instances($id), [self::class, 'is_joinable']);
        [$price, $isfree] = $enrolments ? self::price($enrolments) : ['', false];
        $isinside = $url->compare(new moodle_url('/course/view.php'), URL_MATCH_BASE);
        return [
            'full' => true,
            'url' => $url->out(false),
            'lessons' => self::lessons_label(self::count_lessons($id, false)),
            'price' => $price,
            'free' => $isfree,
            'cta' => $isinside ? self::call_to_action($context, $enrolments, !$enrolments) : get_string('coursecard_view', 'local_moon'),
            'level' => course_fields::text($id, 'level'),
            'duration' => course_fields::text($id, 'duration'),
            'label' => course_fields::text($id, 'label'),
            'updated' => self::updated_label($id),
        ] + self::export($course);
    }

    /**
     * HTML in which the links into a course lead to the page that this person can open: visitors get to the detail page instead of
     * the log in page.
     *
     * @param string $html
     * @return string
     */
    public static function page_links(string $html): string {
        return preg_replace_callback('~(href=")[^"]*/course/view\.php\?id=(\d+)(?=")~', function (array $m): string {
            $context = context_course::instance((int) $m[2], IGNORE_MISSING);
            return $context ? $m[1] . self::page_url($context)->out() : $m[0];
        }, $html);
    }
}
