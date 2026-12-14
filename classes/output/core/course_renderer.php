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
 *
 * @package   theme_unilearn
 * @copyright 2025 TemPlaza
 *
 */

namespace theme_unilearn\output\core;
defined('MOODLE_INTERNAL') || die();

use moodle_url;
use html_writer;
use core_course_category;
use coursecat_helper;
use stdClass;
use core_course_list_element;

class course_renderer extends \core_course_renderer {

    /**
     * KC1: a course in the course list (Courses page, both the grouped and the single category view) is drawn
     * with the shared course card (theme_unilearn/course_card), like the homepage "Featured courses".
     *
     * @param coursecat_helper $chelper Display options.
     * @param stdClass|core_course_list_element $course The course.
     * @param string $additionalclasses Extra classes for the wrapper.
     * @return string
     */
    protected function coursecat_coursebox(coursecat_helper $chelper, $course, $additionalclasses = '') {
        if ($chelper->get_show_courses() <= self::COURSECAT_SHOW_COURSES_COUNT) {
            return '';
        }
        $card = \theme_unilearn\local\course_card::export($course);
        $classes = trim('coursebox ul-coursebox col-xl-4 col-md-6 clearfix ' . $additionalclasses);

        return html_writer::div($this->render_from_template('theme_unilearn/course_card', $card), $classes, [
            'data-courseid' => $course->id,
            'data-type' => self::COURSECAT_TYPE_COURSE,
        ]);
    }

    /**
     * KC6: category bars of the course list show how many courses they hold, e.g. "UX/UI Design 3".
     *
     * @param coursecat_helper $chelper Display options.
     * @param core_course_category $coursecat The category.
     * @param int $depth Depth of the category in the tree.
     * @return string
     */
    protected function coursecat_category(coursecat_helper $chelper, $coursecat, $depth) {
        $content = parent::coursecat_category($chelper, $coursecat, $depth);
        $count = $coursecat->get_courses_count();
        if (!$count || strpos($content, 'class="numberofcourse"') !== false) {
            return $content;
        }
        $badge = html_writer::span($count, 'ul-catcount', [
            'title' => get_string('numberofcourses'),
            'aria-label' => get_string('numberofcourses') . ': ' . $count,
        ]);
        // Insert the badge at the end of the category name heading (the first h3/h4 of the block).
        return preg_replace('~(<h[34] class="categoryname[^"]*">.*?)(</h[34]>)~s', '$1' . $badge . '$2', $content, 1);
    }

    /**
     * KC6: the category bars of the Courses page open with their course cards already shown (core only
     * loads them on click), so visitors see the courses straight away and can still collapse a group.
     * Deeper sub-categories keep loading on demand.
     *
     * @param coursecat_helper $chelper Display options.
     * @param core_course_category $coursecat Top category of the tree.
     * @return string
     */
    protected function coursecat_tree(coursecat_helper $chelper, $coursecat) {
        if ($chelper->get_subcat_depth() == 1) {
            $chelper->set_subcat_depth(2);
            // Core hides the courses of a category list that has no courses of its own ("nodisplay");
            // show them inside each category, with "View all courses" when a category has more than one page.
            $options = $chelper->get_courses_display_options();
            if (!empty($options['nodisplay'])) {
                unset($options['nodisplay'], $options['viewmoretext']);
                $options['viewmoreurl'] = new moodle_url('/course/index.php');
                $chelper->set_courses_display_options($options);
            }
        }
        return parent::coursecat_tree($chelper, $coursecat);
    }

    protected function theme_unilearn_get_courses() {
        global $CFG, $OUTPUT;

        $chelper = new coursecat_helper();
        $chelper->set_show_courses(255)->set_courses_display_options([
            'recursive' => true
        ]);
        $chelper->set_attributes(['class' => 'frontpage-course-list-all']);
        $perpage = (int)$CFG->coursesperpage;

        $url = $_SERVER['REQUEST_URI'];
        $catid = 0;
        $page = 1;
        $parts = parse_url($url);
        if (isset($parts['query'])) {
            parse_str($parts['query'], $queryParameters);
            if (isset($queryParameters['categoryid'])) {
                $catid = intval($queryParameters['categoryid']);
            }
            if (isset($queryParameters['page'])) {
                $page = intval($queryParameters['page']);
            }
        }

        $header = '<div class="card-deck me-0 row g-4">';
        $content = '';
        $footer = '</div>';
        $pagination = '';

        try {
            //$coursecat = core_course_category::get($catid);
            $coursecat = core_course_category::get($catid, IGNORE_MISSING, true);
            $courses = $coursecat->get_courses($chelper->get_courses_display_options());
        } catch (Exception $e) {
            $courses = [];
        }

        $numcourses = count($courses);
        if($numcourses > $perpage) {
            $pages = ceil($numcourses / $perpage);
            $paginurl = $CFG->wwwroot.'/course/index.php?categoryid='.$catid.'&amp;browse=courses&amp;perpage='.$perpage.'&amp;page=';
            $pagination .= '<nav aria-label="Page" class="pagination pagination-centered justify-content-center"><ul class="mt-1 pagination " data-page-size="'.$perpage.'">';
            if ($page != 1) {
                $prev = $page - 1;
                $pagination .= '<li class="page-item" data-page-number="'.$prev.'">
                <a href="'.$paginurl.$prev.'" class="page-link" aria-label="Previous page">
                    <span aria-hidden="true"><i class="fa fa-angle-left" aria-hidden="true"></i></span>
                    <span class="sr-only">Previous page</span>
                </a>
                </li>';
            }
            for ($i = 1; $i <= $pages; $i++) {
                $active = '';
                $paginurl = $CFG->wwwroot.'/course/index.php?categoryid='.$catid.'&amp;browse=courses&amp;perpage='.$perpage.'&amp;page=';
                if ($page > 1 && $page == $i) {
                    $active = 'active';
                }
                else if ($page == 1 && $i == 1) {
                    $active = 'active';
                }
                if ($active == 'active') {
                    $paginurl = '#';
                }
                $current = '';
                if ($active != 'active') {
                    $current = '<span class="sr-only">(current)</span>';
                }
                $pagination .= '<li class="page-item '.$active.'" data-page-number="'.$i.'">';
                $pagination .= '<a href="'.$paginurl.$i.'" class="page-link">'.$i.$current.'</a></li>';
            }
            if ($page <  $pages) {
                $next = $page + 1;
                $pagination .= '<li class="page-item" data-page-number="'.$next.'">
                <a href="'.$paginurl.$next.'" class="page-link" aria-label="Next page">
                    <span aria-hidden="true"><i class="fa fa-angle-right" aria-hidden="true"></i></span>
                    <span class="sr-only">Next page</span>
                </a>
                </li>';
            }
            $pagination .= '</ul></nav>';
            $start = (int)(($page - 1) * $perpage);
            $courses = array_slice($courses, $start, $perpage, true);
        }
        foreach ($courses as $course) {
            $content .= $this->coursecat_coursebox($chelper, $course);
        }

        $output = $header . $content . $footer . $pagination;
        return $output;
    }

    protected function coursecat_category_content(coursecat_helper $chelper, $coursecat, $depth) {
        if (theme_unilearn_is_course_index()) {

                return $this->theme_unilearn_get_courses();
        }
        return parent::coursecat_category_content($chelper, $coursecat, $depth);
    }


}
