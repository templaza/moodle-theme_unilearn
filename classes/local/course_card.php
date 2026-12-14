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

namespace theme_unilearn\local;

use context_course;
use core_course_category;
use core_course_list_element;
use moodle_url;
use stdClass;

/**
 * KC1-KC4: data for the shared course card (template theme_unilearn/course_card), used by the
 * homepage "Featured courses" element and by the course list on the Courses page, so both show the
 * same design and the same figures.
 *
 * @package   theme_unilearn
 * @copyright 2026 TemPlaza
 * @license   http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
class course_card {
    /** @var array Category names by id, for this request. */
    protected static $categorynames = [];

    /**
     * Template context for one course card.
     *
     * @param stdClass|core_course_list_element $course The course.
     * @return array
     */
    public static function export($course): array {
        if (!$course instanceof core_course_list_element) {
            $course = new core_course_list_element($course);
        }
        $context = context_course::instance($course->id);
        $url = new moodle_url('/course/view.php', ['id' => $course->id]);
        $enrolments = self::enrolment_instances($course->id);
        [$price, $isfree] = self::price($enrolments);
        [$teacher, $teacheravatar] = self::teacher($course);

        return [
            'id' => $course->id,
            'url' => $url->out(false),
            // The format_string() result is already escaped, so the template prints it with {{{name}}}.
            'name' => format_string($course->fullname, true, ['context' => $context]),
            'dimmed' => empty($course->visible),
            'imageurl' => self::image_url($course),
            'category' => self::category_name((int) $course->category),
            'teacher' => $teacher,
            'teacheravatar' => $teacheravatar,
            'by' => get_string('featured_by', 'theme_unilearn'),
            'lessons' => self::lessons_label(self::count_lessons($course->id)),
            'learners' => self::learners_label($course->id),
            'price' => $price,
            'free' => $isfree,
            'cta' => self::call_to_action($context, $enrolments),
        ];
    }

    /**
     * KC3: number of lessons = visible activities of the course (labels and subsections are not lessons).
     *
     * @param int $courseid
     * @return int
     */
    public static function count_lessons(int $courseid): int {
        global $DB;

        return (int) $DB->count_records_sql(
            "SELECT COUNT(cm.id)
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE cm.course = :courseid AND cm.visible = 1 AND cm.deletioninprogress = 0
                    AND m.name NOT IN ('label', 'subsection')",
            ['courseid' => $courseid]
        );
    }

    /**
     * KC2: real number of learners (users with a student archetype role in the course).
     *
     * @param int $courseid
     * @return int
     */
    public static function count_learners(int $courseid): int {
        global $DB;

        $roleids = array_keys(get_archetype_roles('student'));
        if (!$roleids) {
            return 0;
        }
        [$insql, $params] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED);
        $params['contextlevel'] = CONTEXT_COURSE;
        $params['courseid'] = $courseid;
        return (int) $DB->count_records_sql(
            "SELECT COUNT(DISTINCT ra.userid)
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ctx.contextlevel = :contextlevel AND ctx.instanceid = :courseid AND ra.roleid {$insql}",
            $params
        );
    }

    /**
     * KC2: learners label. On the demo site (config theme_unilearn/demolearners = 1) a symbolic
     * number is shown instead of the real count; it is derived from the course id, so the same course
     * shows the same number on every page.
     *
     * @param int $courseid
     * @return string
     */
    public static function learners_label(int $courseid): string {
        if (get_config('theme_unilearn', 'demolearners')) {
            $number = 150 + (($courseid * 7919) % 2850);
            $value = $number >= 1000
                ? format_float(floor($number / 100) / 10, 1) . 'k+'
                : (floor($number / 10) * 10) . '+';
            return get_string('featured_learners', 'theme_unilearn', $value);
        }
        $count = self::count_learners($courseid);
        return get_string($count === 1 ? 'featured_learner' : 'featured_learners', 'theme_unilearn', $count);
    }

    /**
     * Lessons label ("1 Lesson" / "7 Lessons").
     *
     * @param int $count
     * @return string
     */
    protected static function lessons_label(int $count): string {
        return get_string($count === 1 ? 'featured_lesson' : 'featured_lessons', 'theme_unilearn', $count);
    }

    /**
     * Enabled enrolment instances of the course.
     *
     * @param int $courseid
     * @return stdClass[]
     */
    protected static function enrolment_instances(int $courseid): array {
        global $DB;

        return $DB->get_records('enrol', ['courseid' => $courseid, 'status' => ENROL_INSTANCE_ENABLED],
            'sortorder', 'id, enrol, cost, currency');
    }

    /**
     * KC2: price from a paid enrolment method (fee, PayPal, Stripe), otherwise "Free".
     *
     * @param stdClass[] $enrolments
     * @return array [label, is free]
     */
    protected static function price(array $enrolments): array {
        foreach ($enrolments as $instance) {
            if (!in_array($instance->enrol, ['fee', 'paypal', 'stripepayment'], true)) {
                continue;
            }
            $cost = (float) $instance->cost;
            if ($cost <= 0) {
                continue;
            }
            $currency = (string) $instance->currency;
            if (class_exists(\core_payment\helper::class) && $currency !== '') {
                return [\core_payment\helper::get_cost_as_string($cost, $currency), false];
            }
            return [trim($currency . ' ' . format_float($cost, 2)), false];
        }
        return [get_string('course-free', 'theme_unilearn'), true];
    }

    /**
     * KC4: button label – "Continue" for enrolled users, "View course" for visitors of a course with
     * guest access, otherwise "Enroll now".
     *
     * @param context_course $context
     * @param stdClass[] $enrolments
     * @return string
     */
    protected static function call_to_action(context_course $context, array $enrolments): string {
        global $USER;

        $loggedin = isloggedin() && !isguestuser();
        if ($loggedin && is_enrolled($context, $USER, '', true)) {
            return get_string('course_card_continue', 'theme_unilearn');
        }
        if (!$loggedin) {
            foreach ($enrolments as $instance) {
                if ($instance->enrol === 'guest') {
                    return get_string('course_card_view', 'theme_unilearn');
                }
            }
        }
        return get_string('featured_enroll', 'theme_unilearn');
    }

    /**
     * First course contact (teacher) name and avatar URL.
     *
     * @param core_course_list_element $course
     * @return array [name, avatar URL]
     */
    protected static function teacher(core_course_list_element $course): array {
        global $PAGE;

        if (!$course->has_course_contacts()) {
            return ['', ''];
        }
        foreach ($course->get_course_contacts() as $userid => $contact) {
            $user = \core_user::get_user($userid);
            if (!$user) {
                continue;
            }
            $picture = new \user_picture($user);
            $picture->size = 64;
            return [$contact['username'], $picture->get_url($PAGE)->out(false)];
        }
        return ['', ''];
    }

    /**
     * Course image: first image of the course overview files, otherwise Moodle's generated pattern.
     *
     * @param core_course_list_element $course
     * @return string
     */
    protected static function image_url(core_course_list_element $course): string {
        global $OUTPUT;

        foreach ($course->get_course_overviewfiles() as $file) {
            if ($file->is_valid_image()) {
                return moodle_url::make_pluginfile_url($file->get_contextid(), $file->get_component(),
                    $file->get_filearea(), null, $file->get_filepath(), $file->get_filename())->out(false);
            }
        }
        return $OUTPUT->get_generated_image_for_id($course->id);
    }

    /**
     * Formatted category name (cached for the request).
     *
     * @param int $categoryid
     * @return string
     */
    protected static function category_name(int $categoryid): string {
        if (!array_key_exists($categoryid, self::$categorynames)) {
            $category = $categoryid ? core_course_category::get($categoryid, IGNORE_MISSING, true) : null;
            self::$categorynames[$categoryid] = $category ? $category->get_formatted_name() : '';
        }
        return self::$categorynames[$categoryid];
    }
}
