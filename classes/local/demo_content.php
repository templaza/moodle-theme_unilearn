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
use context_system;
use core_course_category;

/**
 * Starter content of UniLearn: main menu, course categories, courses and site events.
 *
 * A new Moodle site has no courses or events, so the UniLearn pages would show empty sections. The starter
 * content fills them, so the site looks like the theme preview right after installation. Every item gets the
 * idnumber / uuid prefix {@see self::PREFIX}, so {@see self::remove()} deletes exactly what was added.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */
class demo_content {

    /** Prefix of the idnumber of the demo categories and courses and of the uuid of the demo events. */
    const PREFIX = 'unilearn_demo_';

    /** Main menu of the UniLearn pages (Site administration > Appearance > Advanced theme settings). */
    const MENU = "About Us|/local/moon/page.php?id=about\nCourses|/course/index.php\n" .
        "Events|/local/moon/page.php?id=events\nContact|/local/moon/page.php?id=contact";

    /**
     * Demo categories and their courses.
     *
     * @return array
     */
    protected static function catalogue(): array {
        return [
            'webdev' => [
                'name' => 'Web Development',
                'description' => 'Build modern websites and web applications, from the first HTML page to full stack projects.',
                'courses' => [
                    ['Web Design for Beginners', 'WEB101', 1,
                        'Learn the basics of layout, colour and typography and design your first responsive website.'],
                    ['Modern JavaScript', 'WEB201', 5,
                        'Write clean JavaScript for the browser: the DOM, events, modules and calls to web APIs.'],
                ],
            ],
            'business' => [
                'name' => 'Business Consulting',
                'description' => 'Practical skills to plan, run and grow a business.',
                'courses' => [
                    ['Business Strategy Essentials', 'BUS101', 2,
                        'Analyse markets and competitors and turn your findings into a clear, realistic strategy.'],
                    ['Digital Marketing Fundamentals', 'BUS201', 4,
                        'Plan campaigns for search, social media and email, and measure what really works.'],
                ],
            ],
            'languages' => [
                'name' => 'Language Learning',
                'description' => 'Speak with confidence: short lessons, real conversations and regular practice.',
                'courses' => [
                    ['English for Everyday Conversation', 'LANG101', 3,
                        'Practise the phrases you need at work, when travelling and in everyday situations.'],
                    ['Spanish for Beginners', 'LANG102', 6,
                        'Start speaking Spanish from the first lesson with vocabulary, grammar and listening practice.'],
                ],
            ],
        ];
    }

    /**
     * Demo site events (Events page): name, days from now, duration in hours, location, seats, image number.
     *
     * @return array
     */
    protected static function events(): array {
        return [
            ['Open Day: Meet Our Instructors', 14, 3, 'Main Campus, Hall A', 120, 1],
            ['Web Development Bootcamp', 30, 6, 'Online', 300, 2],
            ['Career Talk: Working in Digital Marketing', 45, 2, 'Main Campus, Room 204', 80, 3],
            ['Language Exchange Evening', 60, 3, 'Student Lounge', 60, 4],
        ];
    }

    /**
     * Whether the site has no content yet: no course except the front page and no site event.
     *
     * @return bool
     */
    public static function site_is_empty(): bool {
        global $DB;
        return $DB->count_records_select('course', 'id <> :siteid', ['siteid' => SITEID]) === 0
            && $DB->count_records('event', ['eventtype' => 'site']) === 0;
    }

    /**
     * Whether demo content was added and not removed.
     *
     * @return bool
     */
    public static function is_installed(): bool {
        global $DB;
        return $DB->record_exists_select('course_categories', $DB->sql_like('idnumber', ':p'),
            ['p' => self::PREFIX . '%']);
    }

    /**
     * Set the main menu if it is empty.
     *
     * @return bool True when the menu was set.
     */
    public static function set_menu(): bool {
        if (trim((string) get_config('core', 'custommenuitems')) !== '') {
            return false;
        }
        set_config('custommenuitems', self::MENU);
        return true;
    }

    /**
     * Finish the installation on the first page after it (see db/install.php): set the main menu if it is empty
     * and, on a site that had no content, the front page and the starter content. Runs once.
     */
    public static function finish_setup(): void {
        global $CFG;
        if (during_initial_install() || !empty($CFG->upgraderunning)) {
            return;
        }
        $lock = \core\lock\lock_config::get_lock_factory('theme_unilearn')->get_lock('setup', 0);
        if (!$lock) {
            return;
        }
        try {
            $setup = get_config('theme_unilearn', 'setuppending');
            if (!$setup) {
                return;
            }
            unset_config('setuppending', 'theme_unilearn');
            self::set_menu();
            if ($setup === 'site') {
                self::set_frontpage();
                if (self::site_is_empty()) {
                    self::install();
                }
            }
        } catch (\Throwable $e) {
            // The site works without the starter content; an administrator can add it from the starter content page.
            debugging('UniLearn starter content was not added: ' . $e->getMessage(), DEBUG_DEVELOPER);
        } finally {
            $lock->release();
        }
    }

    /**
     * Front page: the UniLearn home layout shows the courses itself, so Moodle's own front page lists (available
     * courses, news, categories) are turned off for visitors and logged-in users.
     */
    public static function set_frontpage(): void {
        set_config('frontpage', 'none');
        set_config('frontpageloggedin', 'none');
    }

    /**
     * Add the demo categories, courses and events. Does nothing if they are already there.
     *
     * @return array Number of created categories, courses and events.
     */
    public static function install(): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/calendar/lib.php');

        $result = ['categories' => 0, 'courses' => 0, 'events' => 0];
        if (self::is_installed()) {
            return $result;
        }
        $fs = get_file_storage();
        foreach (self::catalogue() as $key => $cat) {
            $category = core_course_category::create((object) [
                'name' => $cat['name'],
                'idnumber' => self::PREFIX . $key,
                'description' => $cat['description'],
                'descriptionformat' => FORMAT_HTML,
                'parent' => 0,
            ]);
            $result['categories']++;
            foreach ($cat['courses'] as [$fullname, $shortname, $image, $summary]) {
                $course = create_course((object) [
                    'category' => $category->id,
                    'fullname' => $fullname,
                    'shortname' => self::unique_shortname($shortname),
                    'idnumber' => self::PREFIX . strtolower($shortname),
                    'summary' => '<p>' . $summary . '</p>',
                    'summaryformat' => FORMAT_HTML,
                    'format' => 'topics',
                    'numsections' => 4,
                    'visible' => 1,
                    'startdate' => usergetmidnight(time()),
                ]);
                $fs->create_file_from_pathname([
                    'contextid' => context_course::instance($course->id)->id,
                    'component' => 'course',
                    'filearea' => 'overviewfiles',
                    'itemid' => 0,
                    'filepath' => '/',
                    'filename' => 'course-' . $image . '.jpg',
                ], self::image('course-' . $image));
                try {
                    self::add_lessons($course, $fullname);
                    self::enable_guest_access($course->id);
                } catch (\Throwable $e) {
                    // The course is usable without the sample lessons.
                    debugging('UniLearn starter lessons not added: ' . $e->getMessage(), DEBUG_DEVELOPER);
                }
                $result['courses']++;
            }
        }
        self::hide_default_category();
        $context = context_system::instance();
        foreach (self::events() as $i => [$name, $days, $hours, $location, $seats, $image]) {
            $start = usergetmidnight(time() + $days * DAYSECS) + 9 * HOURSECS;
            $event = \calendar_event::create((object) [
                'name' => $name,
                'description' => '<p><img src="@@PLUGINFILE@@/event-' . $image . '.jpg" alt="' . s($name) . '"></p>' .
                    '<p>Join us to learn something new, share ideas and meet other learners.</p>' .
                    '<p>Seats: ' . $seats . '</p><p>Phone: +1 (700) 345-6789</p>',
                'format' => FORMAT_HTML,
                'eventtype' => 'site',
                'courseid' => SITEID,
                'groupid' => 0,
                'userid' => 0,
                'modulename' => '0',
                'instance' => 0,
                'timestart' => $start,
                'timeduration' => $hours * HOURSECS,
                'location' => $location,
                'visible' => 1,
                'uuid' => self::PREFIX . ($i + 1),
            ], false);
            $fs->create_file_from_pathname([
                'contextid' => $context->id,
                'component' => 'calendar',
                'filearea' => 'event_description',
                'itemid' => $event->id,
                'filepath' => '/',
                'filename' => 'event-' . $image . '.jpg',
            ], self::image('event-' . $image));
            $result['events']++;
        }
        return $result;
    }

    /**
     * Delete the demo categories (with their courses) and the demo events.
     *
     * @return array Number of deleted categories, courses and events.
     */
    public static function remove(): array {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/calendar/lib.php');

        $result = ['categories' => 0, 'courses' => 0, 'events' => 0];
        $like = $DB->sql_like('idnumber', ':p');
        $courses = $DB->get_records_select('course', $like, ['p' => self::PREFIX . '%'], '', 'id');
        // Demo courses do not need a copy in the recycle bin.
        $recyclebin = get_config('tool_recyclebin', 'categorybinenable');
        set_config('categorybinenable', 0, 'tool_recyclebin');
        try {
            foreach ($courses as $course) {
                delete_course($course->id, false);
                $result['courses']++;
            }
        } finally {
            set_config('categorybinenable', $recyclebin, 'tool_recyclebin');
        }
        $categories = $DB->get_records_select('course_categories', $like, ['p' => self::PREFIX . '%'], 'depth DESC', 'id');
        foreach ($categories as $record) {
            $category = core_course_category::get($record->id, IGNORE_MISSING, true);
            if ($category && !$category->has_children() && !$category->has_courses()) {
                $category->delete_full(false);
                $result['categories']++;
            }
        }
        $events = $DB->get_records_select('event', $DB->sql_like('uuid', ':p'), ['p' => self::PREFIX . '%'], '', 'id');
        foreach ($events as $record) {
            \calendar_event::load($record->id)->delete();
            $result['events']++;
        }
        // Show the default category again if the starter content hid it.
        if ($hidden = get_config('theme_unilearn', 'hiddencategory')) {
            $category = core_course_category::get((int) $hidden, IGNORE_MISSING, true);
            if ($category && !$category->visible) {
                $category->show();
            }
            unset_config('hiddencategory', 'theme_unilearn');
        }
        fix_course_sortorder();
        return $result;
    }

    /**
     * Name the four topics of a demo course and add one page (lesson) to each.
     *
     * @param \stdClass $course
     * @param string $fullname Course name, used in the page texts.
     */
    protected static function add_lessons(\stdClass $course, string $fullname): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->libdir . '/resourcelib.php');

        $module = $DB->get_record('modules', ['name' => 'page', 'visible' => 1]);
        if (!$module) {
            return;
        }
        $lessons = [
            1 => ['Getting started', 'Welcome to ' . $fullname . '. This lesson explains how the course works and ' .
                'what you will be able to do at the end.'],
            2 => ['Core concepts', 'The key ideas of the course, explained step by step with simple examples.'],
            3 => ['Hands-on practice', 'Put the concepts into practice with a short exercise you can finish in under an hour.'],
            4 => ['Review and next steps', 'Review what you learned and choose the next course or project to continue with.'],
        ];
        foreach ($lessons as $section => [$name, $text]) {
            $sectioninfo = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $section]);
            if ($sectioninfo) {
                course_update_section($course, $sectioninfo, ['name' => $name]);
            }
            add_moduleinfo((object) [
                'modulename' => 'page',
                'module' => $module->id,
                'course' => $course->id,
                'section' => $section,
                'visible' => 1,
                'visibleoncoursepage' => 1,
                'name' => $name,
                'intro' => '',
                'introformat' => FORMAT_HTML,
                'content' => '<p>' . $text . '</p>',
                'contentformat' => FORMAT_HTML,
                'display' => RESOURCELIB_DISPLAY_OPEN,
                'printintro' => 0,
                'printlastmodified' => 1,
                'revision' => 1,
                'groupmode' => 0,
                'groupingid' => 0,
                'completion' => 0,
            ], $course, null);
        }
    }

    /**
     * Let visitors open a demo course as a guest (the guest enrolment method of the course, if it exists).
     *
     * @param int $courseid
     */
    protected static function enable_guest_access(int $courseid): void {
        global $DB;
        if (!enrol_is_enabled('guest')) {
            return;
        }
        $instance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'guest']);
        if ($instance && (int) $instance->status !== ENROL_INSTANCE_ENABLED) {
            enrol_get_plugin('guest')->update_status($instance, ENROL_INSTANCE_ENABLED);
        }
    }

    /**
     * A new Moodle site has one empty category ("Category 1"). Next to the demo categories it would show as an
     * empty first row on the Courses page, so it is hidden (shown again by {@see self::remove()}).
     */
    protected static function hide_default_category(): void {
        global $DB;
        $others = $DB->get_records_select('course_categories',
            'idnumber IS NULL OR NOT ' . $DB->sql_like('idnumber', ':p'), ['p' => self::PREFIX . '%']);
        if (count($others) !== 1) {
            return;
        }
        $record = reset($others);
        $category = core_course_category::get($record->id, IGNORE_MISSING, true);
        if ($category && $category->visible && !$category->has_children() && !$category->has_courses()) {
            $category->hide();
            set_config('hiddencategory', $category->id, 'theme_unilearn');
        }
    }

    /**
     * Path of a demo image shipped in the theme (pix/demo).
     *
     * @param string $name File name without extension.
     * @return string
     */
    protected static function image(string $name): string {
        return dirname(__DIR__, 2) . '/pix/demo/' . $name . '.jpg';
    }

    /**
     * A course short name that is not used yet.
     *
     * @param string $shortname
     * @return string
     */
    protected static function unique_shortname(string $shortname): string {
        global $DB;
        $name = $shortname;
        $n = 1;
        while ($DB->record_exists('course', ['shortname' => $name])) {
            $name = $shortname . '-' . (++$n);
        }
        return $name;
    }
}
