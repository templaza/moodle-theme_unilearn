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

    protected function coursecat_coursebox(coursecat_helper $chelper, $course, $additionalclasses = '') {
        global $CFG, $DB;
        $catlayoutclass = 'grid col-xl-4 col-md-6 ';
        $content = '';
        $coursecat = '';

        if (!isset($this->strings->summary)) {
            $this->strings->summary = get_string('summary');
        }
        if ($chelper->get_show_courses() <= self::COURSECAT_SHOW_COURSES_COUNT) {
            return '';
        }
        $catid = $course->category;
        if (!empty($catid)) {
            $category = $DB->get_record('course_categories', ['id' => $catid]);
            $coursecat = $category->name;
        }


        $classes = trim('coursebox '.$catlayoutclass.' clearfix '.$additionalclasses);
        $nametag = 'h3';

        // .coursebox
        $content .= html_writer::start_tag('div', array(
            'class' => $classes,
            'data-courseid' => $course->id,
            'data-type' => self::COURSECAT_TYPE_COURSE,
        ));

        $content .= html_writer::start_tag('div', array('class' => 'info'));

        // course name
        $coursename = $chelper->get_course_formatted_name($course);
        $coursenamelink = html_writer::link(new moodle_url('/course/view.php', array('id' => $course->id)),
            $coursename, array('class' => $course->visible ? '' : 'dimmed'));
        $content .= html_writer::tag($nametag, $coursenamelink, array('class' => 'coursename'));
        // If we display course in collapsed form but the course has summary or course contacts, display the link to the info page.
        $content .= html_writer::start_tag('div', array('class' => 'moreinfo'));

        $content .= html_writer::end_tag('div'); // .moreinfo

        // print enrolmenticons
        if ($icons = enrol_get_course_info_icons($course)) {
            $content .= html_writer::start_tag('div', array('class' => 'enrolmenticons'));
            foreach ($icons as $pix_icon) {
                $content .= $this->render($pix_icon);
            }
            $content .= html_writer::end_tag('div'); // .enrolmenticons
        }

        $content .= html_writer::end_tag('div'); // .info

        $content .= html_writer::start_tag('div', array('class' => 'content'));
        $content .= $this->theme_unilearn_coursecat_coursebox_content($chelper, $course, $coursecat);
        $content .= html_writer::end_tag('div'); // .content

        $content .= html_writer::end_tag('div'); // .coursebox
        return $content;
    }
    protected function theme_unilearn_coursecat_coursebox_content($chelper, $course, $coursecat) {
        global $CFG, $PAGE;


        if ($course instanceof stdClass) {
            $course = new core_course_list_element($course);
        }

        $coursenameclasses = 'coursename';
        $cp = theme_unilearn_get_courseprice($course->id);
        $cp_badge = '';
        if ($cp->hascourseprice) {
            $cp_badge = '<span class="cp badge-price ">'.$cp->courseprice->currency.' '.number_format($cp->courseprice->cost, 2, '.', '').'</span>';
            $coursenameclasses .= ' text-left';
        }else{
            $cp_badge = '<span class="cp badge-price">'.get_string('course-free', 'theme_unilearn').'</span>';
        }

        $coursecatdiv = '<div class="text-muted coursecat"><span class="sr-only">';
        $coursecatdiv .= get_string('coursecategory');
        $coursecatdiv .= '</span><span class="categoryname text-truncate">'.$coursecat.'</span></div>';

        $content = '';

        // display course overview files
        $contentimage = '';
        $coursefiles = $course->get_course_overviewfiles();
        foreach ($coursefiles as $file) {
            if ($isimage = $file->is_valid_image()) {

                $imgurl = moodle_url::make_pluginfile_url(
                    $file->get_contextid(),
                    $file->get_component(),
                    $file->get_filearea(),
                    null,                         // itemid (usually null for overviewfiles)
                    $file->get_filepath(),
                    $file->get_filename(),
                    !$isimage                     // forcedownload
                );

                break;
            }
        }
        if (empty($imgurl)) {
            global $OUTPUT;
            $imgurl = $OUTPUT->get_generated_image_for_id($course->id);
        }
        $contentimage .='<div class="image uk-position-relative course'.$course->id.'">';
        $contentimage .= '<a class="image_course_url" href="'.new moodle_url('/course/view.php', array('id' => $course->id)).'">';
        $contentimage .= '<img class="courseimage_img" src="'.$imgurl.'" />';
        $contentimage .= '</a>';
        $contentimage .= '</div>';

        $content .= $contentimage;

        // display course summary

        $content .= html_writer::start_tag('div', array('class' => $course->visible ? 'summary' : 'summary dimmed'));

        $coursename = $chelper->get_course_formatted_name($course);
        $coursenamelink = html_writer::link(new moodle_url('/course/view.php', array('id' => $course->id)),
            $coursename, array('class' => $course->visible ? '' : 'dimmed'));
        $content .= $coursecatdiv;
        $content .= html_writer::tag('h3', $coursenamelink, array('class' => $coursenameclasses));


        $summary = $course->summary;
        $rep = array("</p>", "<br>", "</div>");
        $summary = str_replace($rep, " ", $summary);
        $summary = format_string($summary);
        if (strlen($summary) > 200) {
            $summary = substr($summary, 0, 200);
            $summary .= '...';
        }
        $studentcount = theme_unilearn_count_students($course->id);
        $sectioncount = theme_unilearn_course_sections($course->id);
        $content .= '<div class="course-middle">';
        $content .= '<div class="course-learners course-middle-left"><i class="fa-solid fa-users"></i>'.$studentcount .' '. get_string('course-learners', 'theme_unilearn').'</div>';
        $content .= '<div class="course-lectures"><i class="fa-solid fa-file-lines"></i>'.$sectioncount .' '. get_string('course-lectures', 'theme_unilearn').'</div>';
        $content .= '</div>';

        $content .= html_writer::end_tag('div'); // .summary

        if ($course->has_course_contacts() || $cp->hascourseprice) {
            $content .= '<div class="course-info-bottom">';
                $content .= '<div class="teachers">';
                $current_role = '';
                $i = 0;
                $list_course_contacts = $course->get_course_contacts();

                foreach ($list_course_contacts as $userid => $coursecontact) {
                    $user = \core_user::get_user($userid);
                    $userpicture = new \user_picture($user);
                    $userpicture->size = 100;
                    $avatar_url = $userpicture->get_url($PAGE)->out();
                    $avatar='';
                    if ($i == 0) {
                        $current_role = $coursecontact['rolename'];
                        $content .= '<span class="role_type">'.$current_role.': </span>';
                        $name = html_writer::link(new moodle_url('/user/view.php', array('id' => $userid, 'course' => SITEID)), $coursecontact['username']);
                        if($avatar_url){
                            $avatar = html_writer::tag('img', '', array(
                                'src' => $avatar_url,
                                'alt' => $coursecontact['username'],
                                'class' => 'teacher-avatar rounded-full'
                            ));
                        }
                        $content .= $avatar.$name;
                    }
                    if (($i > 0) AND ($coursecontact['rolename'] == $current_role)) {
                        $content .= ', ';
                        $name = html_writer::link(new moodle_url('/user/view.php', array('id' => $userid, 'course' => SITEID)), $coursecontact['username']);
                        if($avatar_url){
                            $avatar = html_writer::tag('img', '', array(
                                'src' => $avatar_url,
                                'alt' => $coursecontact['username'],
                                'class' => 'teacher-avatar rounded-full'
                            ));
                        }
                        $content .= $avatar.$name;
                    }
                    else if ($i > 0) {
                        $content .= '</div>';
                        $content .= '<div class="teachers">';
                        $current_role = $coursecontact['rolename'];
                        $content .= '<span class="role_type">'.$current_role.': </span>';
                        $name = html_writer::link(new moodle_url('/user/view.php', array('id' => $userid, 'course' => SITEID)), $coursecontact['username']);
                        if($avatar_url){
                            $avatar = html_writer::tag('img', '', array(
                                'src' => $avatar_url,
                                'alt' => $coursecontact['username'],
                                'class' => 'teacher-avatar rounded-full'
                            ));
                        }
                        $content .= $avatar.$name;
                    }
                    $i++;
                }
                $content .= '</div>'; // .teachers
                $content .= $cp_badge;

            $content .= '</div>';
        }


        // Display custom fields.
        if ($course->has_custom_fields()) {
                $content .= '<div class="custom_fields">';
                $handler = \core_course\customfield\course_handler::create();
                $customfields = $handler->display_custom_fields_data($course->get_custom_fields());
                $content .= \html_writer::tag('div', $customfields, ['class' => 'customfields-container']);
                $content .= '</div>';
        }
        return $content;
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
