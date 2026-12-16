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

namespace theme_unilearn\local\demo;

use context_course;
use context_system;
use context_user;
use core_tag_tag;
use stdClass;

/**
 * Loads the UniLearn demo content (theme/unilearn/demo) into a site.
 *
 * The import only adds content: categories, courses, an instructor, blog entries and site events. Every item is
 * marked (idnumber, username, uuid or a theme setting), so running the import again skips what already exists.
 * Site settings (menus, blogs) and the site theme are changed only when asked for.
 *
 * @package   theme_unilearn
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class importer {
    /** @var string Prefix of the idnumbers and uuids of demo items. */
    const PREFIX = 'unilearn-demo-';

    /** @var string Folder of the demo data. */
    protected $dir;

    /** @var array Decoded demo/content.json. */
    protected $content;

    /** @var callable|null Receives one progress line at a time. */
    protected $logger;

    /** @var array Category id by demo key. */
    protected $categories = [];

    /** @var stdClass|null Demo instructor. */
    protected $instructor = null;

    /**
     * Constructor.
     *
     * @param callable|null $logger Function that receives each progress line.
     * @param string|null $dir Folder of the demo data, theme/unilearn/demo by default.
     */
    public function __construct(?callable $logger = null, ?string $dir = null) {
        global $CFG;
        $this->dir = $dir ?? $CFG->dirroot . '/theme/unilearn/demo';
        $this->logger = $logger;
        $json = @file_get_contents($this->dir . '/content.json');
        $this->content = $json ? json_decode($json, true) : null;
        if (!is_array($this->content)) {
            throw new \moodle_exception('demo_missing', 'theme_unilearn');
        }
    }

    /**
     * Summary of what the import adds, for the admin page.
     *
     * @return array Counts by item type.
     */
    public function summary(): array {
        $activities = 0;
        foreach ($this->content['courses'] as $course) {
            foreach ($course['sections'] as $section) {
                $activities += count($section['activities']);
            }
        }
        return [
            'categories' => count($this->content['categories']),
            'courses' => count($this->content['courses']),
            'activities' => $activities,
            'blog' => count($this->content['blog']),
            'events' => count($this->content['events']),
        ];
    }

    /**
     * Run the import.
     *
     * @param bool $settings Also apply the demo site settings (custom menu, user menu, blogs).
     * @param bool $theme Also make UniLearn the site theme.
     * @return void
     */
    public function run(bool $settings = false, bool $theme = false): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/user/lib.php');
        require_once($CFG->dirroot . '/calendar/lib.php');
        require_once($CFG->libdir . '/gdlib.php');
        require_once($CFG->libdir . '/resourcelib.php');

        \core_php_time_limit::raise(600);
        raise_memory_limit(MEMORY_EXTRA);

        $this->instructor();
        $this->categories();
        $this->courses();
        $this->blog();
        $this->events();
        $this->layouts();
        if ($settings) {
            $this->settings();
        }
        if ($theme) {
            set_config('theme', 'unilearn');
            $this->log(get_string('demo_log_theme', 'theme_unilearn'));
        }
        theme_reset_all_caches();
        $this->log(get_string('demo_log_done', 'theme_unilearn'));
    }

    /**
     * Report one line of progress.
     *
     * @param string $line
     * @return void
     */
    protected function log(string $line): void {
        if ($this->logger) {
            call_user_func($this->logger, $line);
        }
    }

    /**
     * Path of a demo image, or null when the file is missing.
     *
     * @param string $name File name in demo/images.
     * @return string|null
     */
    protected function image(string $name): ?string {
        $path = $this->dir . '/images/' . clean_param($name, PARAM_FILE);
        return is_readable($path) ? $path : null;
    }

    /**
     * Create the demo instructor (cannot log in) with a profile picture.
     *
     * @return void
     */
    protected function instructor(): void {
        global $CFG, $DB;
        $data = $this->content['instructor'];
        $user = $DB->get_record('user', ['username' => $data['username'], 'mnethostid' => $CFG->mnet_localhost_id,
            'deleted' => 0]);
        if ($user) {
            $this->instructor = $user;
            $this->log(get_string('demo_log_skip', 'theme_unilearn', fullname($user)));
            return;
        }
        $user = (object) [
            'username' => $data['username'],
            'auth' => 'nologin',
            'firstname' => $data['firstname'],
            'lastname' => $data['lastname'],
            'email' => $data['email'],
            'country' => $data['country'],
            'description' => $data['description'],
            'descriptionformat' => FORMAT_HTML,
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
            'lang' => $CFG->lang,
        ];
        $user->id = user_create_user($user, false, false);
        if ($path = $this->image($data['picture'])) {
            $iconid = process_new_icon(context_user::instance($user->id), 'user', 'icon', 0, $path);
            if ($iconid) {
                $DB->set_field('user', 'picture', $iconid, ['id' => $user->id]);
            }
        }
        $this->instructor = $DB->get_record('user', ['id' => $user->id]);
        $this->log(get_string('demo_log_user', 'theme_unilearn', fullname($this->instructor)));
    }

    /**
     * Create the course categories.
     *
     * @return void
     */
    protected function categories(): void {
        global $DB;
        foreach ($this->content['categories'] as $data) {
            $idnumber = self::PREFIX . $data['key'];
            $id = $DB->get_field('course_categories', 'id', ['idnumber' => $idnumber]);
            if ($id) {
                $this->log(get_string('demo_log_skip', 'theme_unilearn', $data['name']));
            } else {
                $category = \core_course_category::create([
                    'name' => $data['name'],
                    'idnumber' => $idnumber,
                    'description' => '<p>' . s($data['description']) . '</p>',
                    'descriptionformat' => FORMAT_HTML,
                    'parent' => 0,
                ]);
                $id = $category->id;
                $this->log(get_string('demo_log_category', 'theme_unilearn', $data['name']));
            }
            $this->categories[$data['key']] = (int) $id;
        }
    }

    /**
     * Create the courses with their sections, activities, image and instructor.
     *
     * @return void
     */
    protected function courses(): void {
        global $DB;
        $teacherrole = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $start = usergetmidnight(time()) - 30 * DAYSECS;
        foreach ($this->content['courses'] as $data) {
            $idnumber = self::PREFIX . $data['key'];
            if ($DB->record_exists('course', ['idnumber' => $idnumber])) {
                $this->log(get_string('demo_log_skip', 'theme_unilearn', $data['fullname']));
                continue;
            }
            $shortname = $data['shortname'];
            for ($n = 2; $DB->record_exists('course', ['shortname' => $shortname]); $n++) {
                $shortname = $data['shortname'] . '-' . $n;
            }
            $course = create_course((object) [
                'category' => $this->categories[$data['category']],
                'fullname' => $data['fullname'],
                'shortname' => $shortname,
                'idnumber' => $idnumber,
                'summary' => $data['summary'],
                'summaryformat' => FORMAT_HTML,
                'format' => 'topics',
                'numsections' => count($data['sections']),
                'startdate' => $start,
                'enddate' => 0,
                'enablecompletion' => 1,
            ]);
            $context = context_course::instance($course->id);

            if ($path = $this->image($data['image'])) {
                get_file_storage()->create_file_from_pathname([
                    'contextid' => $context->id, 'component' => 'course', 'filearea' => 'overviewfiles',
                    'itemid' => 0, 'filepath' => '/', 'filename' => basename($path),
                ], $path);
            }

            foreach ($data['sections'] as $index => $section) {
                $number = $index + 1;
                $DB->set_field('course_sections', 'name', $section['name'], ['course' => $course->id, 'section' => $number]);
                foreach ($section['activities'] as $activity) {
                    $this->activity($course, $number, $activity);
                }
            }
            rebuild_course_cache($course->id, true);

            // The demo instructor teaches every course; learners can enrol themselves.
            $manual = enrol_get_plugin('manual');
            $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', IGNORE_MULTIPLE);
            if (!$instance && $manual) {
                $instance = $DB->get_record('enrol', ['id' => $manual->add_default_instance($course)]);
            }
            if ($instance && $this->instructor && $teacherrole) {
                $manual->enrol_user($instance, $this->instructor->id, $teacherrole);
            }
            $self = enrol_get_plugin('self');
            if ($self && !$DB->record_exists('enrol', ['courseid' => $course->id, 'enrol' => 'self'])) {
                $self->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED, 'customint6' => 1]);
            }
            $this->log(get_string('demo_log_course', 'theme_unilearn', $data['fullname']));
        }
    }

    /**
     * Add one activity to a course section.
     *
     * @param stdClass $course
     * @param int $section Section number.
     * @param array $data Activity type, name and text.
     * @return void
     */
    protected function activity(stdClass $course, int $section, array $data): void {
        $text = '<p>' . s($data['text']) . '</p>';
        $info = (object) [
            'modulename' => $data['type'],
            'course' => $course->id,
            'section' => $section,
            'visible' => 1,
            'visibleoncoursepage' => 1,
            'name' => $data['name'],
            'introeditor' => ['text' => $text, 'format' => FORMAT_HTML, 'itemid' => 0],
            'showdescription' => 0,
            'cmidnumber' => '',
            'groupmode' => 0,
            'groupingid' => 0,
            'completion' => 1, // Learners mark the activity as done.
        ];
        switch ($data['type']) {
            case 'page':
                $info->content = $text . '<p>' . s(get_string('demo_page_more', 'theme_unilearn')) . '</p>';
                $info->contentformat = FORMAT_HTML;
                $info->display = RESOURCELIB_DISPLAY_AUTO;
                $info->printintro = 0;
                $info->printlastmodified = 1;
                $info->printheading = 1;
                break;
            case 'url':
                $info->externalurl = 'https://moodle.org/';
                $info->display = RESOURCELIB_DISPLAY_AUTO;
                $info->printintro = 1;
                break;
            case 'forum':
                $info->type = 'general';
                $info->assessed = 0;
                $info->scale = 0;
                $info->forcesubscribe = 0; // Learners choose to subscribe.
                $info->grade_forum = 0;
                break;
            case 'assign':
                $defaults = [
                    'alwaysshowdescription' => 1, 'submissiondrafts' => 0, 'requiresubmissionstatement' => 0,
                    'sendnotifications' => 0, 'sendstudentnotifications' => 1, 'sendlatenotifications' => 0,
                    'duedate' => 0, 'allowsubmissionsfromdate' => 0, 'grade' => 100, 'cutoffdate' => 0,
                    'gradingduedate' => 0, 'teamsubmission' => 0, 'requireallteammemberssubmit' => 0,
                    'teamsubmissiongroupingid' => 0, 'blindmarking' => 0, 'attemptreopenmethod' => 'untilpass',
                    'maxattempts' => -1, 'markingworkflow' => 0, 'markingallocation' => 0, 'markercount' => 1,
                    'markinganonymous' => 0, 'activityformat' => 0, 'timelimit' => 0, 'submissionattachments' => 0,
                    'preventsubmissionnotingroup' => 0, 'hidegrader' => 0,
                    'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_file_enabled' => 1,
                    'assignsubmission_file_maxfiles' => 1, 'assignsubmission_file_maxsizebytes' => 0,
                    'assignsubmission_file_filetypes' => '', 'assignfeedback_comments_enabled' => 1,
                ];
                foreach ($defaults as $key => $value) {
                    $info->$key = $value;
                }
                break;
        }
        create_module($info);
    }

    /**
     * Create the blog entries of the instructor, with image and tags.
     *
     * @return void
     */
    protected function blog(): void {
        global $DB;
        if (!$this->instructor) {
            return;
        }
        $fs = get_file_storage();
        $syscontext = context_system::instance();
        $count = count($this->content['blog']);
        foreach ($this->content['blog'] as $index => $data) {
            if (
                $DB->record_exists('post', ['module' => 'blog', 'userid' => $this->instructor->id,
                    'subject' => $data['subject']])
            ) {
                $this->log(get_string('demo_log_skip', 'theme_unilearn', $data['subject']));
                continue;
            }
            // Newest entry last in the file, so it is the first one shown.
            $created = time() - ($count - $index) * 3 * DAYSECS;
            $post = (object) [
                'module' => 'blog',
                'userid' => $this->instructor->id,
                'courseid' => 0,
                'groupid' => 0,
                'moduleid' => 0,
                'coursemoduleid' => 0,
                'subject' => $data['subject'],
                'summary' => $data['summary'],
                'summaryformat' => FORMAT_HTML,
                'content' => '',
                'uniquehash' => '',
                'rating' => 0,
                'format' => FORMAT_HTML,
                'attachment' => null,
                'publishstate' => 'public',
                'created' => $created,
                'lastmodified' => $created,
            ];
            $post->id = $DB->insert_record('post', $post);
            if ($path = $this->image($data['image'])) {
                $fs->create_file_from_pathname([
                    'contextid' => $syscontext->id, 'component' => 'blog', 'filearea' => 'attachment',
                    'itemid' => $post->id, 'filepath' => '/', 'filename' => basename($path),
                ], $path);
                $DB->set_field('post', 'attachment', 1, ['id' => $post->id]);
            }
            core_tag_tag::set_item_tags(
                'core',
                'post',
                $post->id,
                context_user::instance($this->instructor->id),
                $data['tags']
            );
            $this->log(get_string('demo_log_blog', 'theme_unilearn', $data['subject']));
        }
    }

    /**
     * Create the site events, starting a month from now, with their images.
     *
     * @return void
     */
    protected function events(): void {
        global $DB, $USER;
        $fs = get_file_storage();
        $syscontext = context_system::instance();
        $first = usergetmidnight(time()) + 30 * DAYSECS + 9 * HOURSECS;
        foreach ($this->content['events'] as $data) {
            $uuid = self::PREFIX . $data['key'];
            if ($DB->record_exists('event', ['uuid' => $uuid])) {
                $this->log(get_string('demo_log_skip', 'theme_unilearn', $data['name']));
                continue;
            }
            $event = \calendar_event::create((object) [
                'name' => $data['name'],
                'description' => $data['description'],
                'format' => FORMAT_HTML,
                'eventtype' => 'site',
                'courseid' => SITEID,
                'categoryid' => 0,
                'groupid' => 0,
                'userid' => $USER->id,
                'modulename' => '',
                'instance' => 0,
                'uuid' => $uuid,
                'location' => $data['location'],
                'timestart' => $first + $data['offsetdays'] * DAYSECS,
                'timeduration' => max(0, $data['days'] * DAYSECS - 15 * HOURSECS),
                'visible' => 1,
            ], false);
            foreach (array_unique($data['images']) as $name) {
                if ($path = $this->image($name)) {
                    $fs->create_file_from_pathname([
                        'contextid' => $syscontext->id, 'component' => 'calendar', 'filearea' => 'event_description',
                        'itemid' => $event->id, 'filepath' => '/', 'filename' => basename($path),
                    ], $path);
                }
            }
            $this->log(get_string('demo_log_event', 'theme_unilearn', $data['name']));
        }
    }

    /**
     * Point the category links and course lists of the layouts at the demo categories.
     *
     * The layouts shipped with the theme refer to categories 1 to 4. When the demo categories got other ids,
     * copies of the layouts with the new ids are saved to the theme (the same as saving them in the Moon
     * layout builder). Layouts already edited on the site are updated in place.
     *
     * @return void
     */
    protected function layouts(): void {
        global $CFG;
        $map = [];
        foreach ($this->content['categories'] as $data) {
            if (!empty($data['layoutid']) && isset($this->categories[$data['key']])) {
                $map[(int) $data['layoutid']] = $this->categories[$data['key']];
            }
        }
        // The map applied by an earlier import, so that running the import again does not remap twice.
        $previous = json_decode((string) get_config('theme_unilearn', 'demo_categorymap'), true) ?: [];
        if ($previous) {
            $previous = array_combine(array_map('intval', array_keys($previous)), array_map('intval', $previous));
        }
        if ($map == $previous || (!$previous && !array_filter($map, fn($new, $old) => $new !== $old, ARRAY_FILTER_USE_BOTH))) {
            return;
        }
        $fs = get_file_storage();
        $contextid = context_system::instance()->id;
        foreach (['main_layouts', 'layouts'] as $area) {
            foreach (glob($CFG->dirroot . '/theme/unilearn/moon/' . $area . '/*.json') as $path) {
                $name = basename($path);
                $stored = $fs->get_file($contextid, 'theme_unilearn', $area, 0, '/', $name);
                $json = $stored ? $stored->get_content() : file_get_contents($path);
                // Undo the earlier import first: its copies hold the ids it mapped to.
                $base = $stored && $previous ? self::remap_categories($json, array_flip($previous)) : $json;
                $new = self::remap_categories($base, $map);
                if ($new === $json) {
                    continue;
                }
                if ($stored) {
                    $stored->delete();
                }
                $fs->create_file_from_string(['contextid' => $contextid, 'component' => 'theme_unilearn',
                    'filearea' => $area, 'itemid' => 0, 'filepath' => '/', 'filename' => $name], $new);
                $this->log(get_string('demo_log_layout', 'theme_unilearn', $name));
            }
        }
        set_config('demo_categorymap', json_encode($map), 'theme_unilearn');
    }

    /**
     * Replace category ids in a layout (JSON text, any escaping level).
     *
     * @param string $json
     * @param array $map New category id by old id.
     * @return string
     */
    public static function remap_categories(string $json, array $map): string {
        $swap = function (array $m) use ($map): string {
            $id = (int) $m[2];
            return $m[1] . ($map[$id] ?? $id) . $m[3];
        };
        // Links such as /course/index.php?categoryid=2.
        $json = preg_replace_callback('~(categoryid=)(\d+)(\\\\*")~', $swap, $json);
        // Category choices of the course lists: a value (the id) followed by a text (the name).
        return preg_replace_callback('~(\\\\*"value\\\\*":)(\d+)(,\\\\*"text\\\\*":)~', $swap, $json);
    }

    /**
     * Apply the demo site settings; the previous values are kept in the theme settings.
     *
     * @return void
     */
    protected function settings(): void {
        foreach ($this->content['settings'] as $plugin => $values) {
            foreach ($values as $name => $value) {
                $component = $plugin === 'core' ? null : $plugin;
                $old = get_config($component ?? 'core', $name);
                if ((string) $old === (string) $value) {
                    continue;
                }
                if (get_config('theme_unilearn', 'demo_previous_' . $name) === false) {
                    set_config('demo_previous_' . $name, $old === false ? '' : $old, 'theme_unilearn');
                }
                set_config($name, $value, $component);
            }
        }
        $this->log(get_string('demo_log_settings', 'theme_unilearn'));
    }
}
