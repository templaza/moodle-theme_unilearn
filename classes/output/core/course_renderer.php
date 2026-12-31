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

namespace theme_unilearn\output\core;

use core_course\output\category_action_bar;
use core_course_category;
use coursecat_helper;
use html_writer;
use moodle_url;
use stdClass;
use theme_unilearn\local\catalogue;
use theme_unilearn\local\course_card;
use theme_unilearn\local\course_details;

/**
 * Course renderer of UniLearn: the Courses page with filters, the detail page of a course and the course cards of Moon.
 *
 * Moon only gives these pages to themes of its theme kit ("coursepages" in config.json). UniLearn uses the first Moon Kit, so it
 * prints the templates of Moon itself. The home page keeps the card of its own design.
 *
 * @package   theme_unilearn
 * @copyright 2026 TemPlaza
 * @license   http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
class course_renderer extends \local_moon\output\course_renderer {
    /**
     * The Courses page and the page of a category.
     *
     * @param int|stdClass|core_course_category $category
     * @return string
     */
    public function course_category($category) {
        if (!$category instanceof core_course_category) {
            $id = (int) (is_object($category) ? $category->id : $category);
            $category = $id ? core_course_category::get($id) : core_course_category::user_top();
        }
        $this->page->set_title(get_string('fulllistofcourses'));
        $output = '';
        // Moodle's buttons for the people who manage the courses. The filters take the place of its search and category menu.
        $bar = (new category_action_bar($this->page, $category))->export_for_template($this);
        if (!empty($bar['additionaloptions'])) {
            unset($bar['search'], $bar['categoryselect']);
            $output .= $this->render_from_template('core_course/category_actionbar', $bar);
        }
        if ($category->id && ($description = (new coursecat_helper())->get_category_formatted_description($category))) {
            $output .= $this->box($description, 'generalbox info');
        }
        $this->page->requires->js_call_amd('local_moon/coursepages', 'catalogue');
        $chosen = optional_param('categoryid', 0, PARAM_INT) ? $category : null;
        return $output . $this->render_from_template('local_moon/kit/catalogue', (new catalogue($chosen))->export());
    }

    /**
     * The enrolment page: the detail page of the course with the forms of the enrolment methods.
     *
     * @param stdClass $course
     * @param string[] $widgets Forms of the enrolment methods.
     * @param moodle_url|null $returnurl Where "Continue" leads when nobody can enrol.
     * @return string
     */
    public function enrolment_options(stdClass $course, array $widgets, $returnurl = null): string {
        if (!course_details::is_page($this->page)) {
            return parent::enrolment_options($course, $widgets, $returnurl);
        }
        $notice = '';
        if (!$widgets) {
            $message = get_string(isguestuser() ? 'noguestaccess' : 'notenrollable', 'enrol');
            $url = isguestuser() ? get_login_url() : ($returnurl ?? new moodle_url('/course/index.php'));
            $notice = html_writer::tag('p', s($message)) . $this->output->continue_button($url);
        }
        return $this->course_details($course, $widgets, $notice);
    }

    /**
     * The information about a course: on its public page (/course/info.php) the detail page.
     *
     * @param stdClass $course
     * @return string
     */
    public function course_info_box(stdClass $course) {
        return course_details::is_page($this->page) ? $this->course_details($course) : parent::course_info_box($course);
    }

    /**
     * The detail page of a course below its banner.
     *
     * @param stdClass $course
     * @param string[]|null $widgets
     * @param string $notice
     * @return string
     */
    protected function course_details(stdClass $course, ?array $widgets = null, string $notice = ''): string {
        $this->page->requires->js_call_amd('local_moon/coursepages', 'details');
        return $this->render_from_template('local_moon/kit/course_details', course_details::export($course, $widgets, $notice));
    }

    /**
     * A course in a list of Moodle: on the home page the card of its design, in the search the card of the Courses page.
     *
     * @param coursecat_helper $chelper Display options.
     * @param stdClass|\core_course_list_element $course The course.
     * @param string $additionalclasses Extra classes for the wrapper.
     * @return string
     */
    protected function coursecat_coursebox(coursecat_helper $chelper, $course, $additionalclasses = '') {
        if ($this->page->pagelayout === 'frontpage') {
            return course_card::page_links(parent::coursecat_coursebox($chelper, $course, $additionalclasses));
        }
        if ($chelper->get_show_courses() <= self::COURSECAT_SHOW_COURSES_COUNT) {
            return '';
        }
        $card = $this->render_from_template('local_moon/kit/course_card', course_card::full($course));
        return html_writer::div($card, trim('coursebox moon-coursebox ' . $additionalclasses), [
            'data-courseid' => $course->id,
            'data-type' => self::COURSECAT_TYPE_COURSE,
        ]);
    }
}
