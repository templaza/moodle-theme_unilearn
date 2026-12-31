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
     * Whether demo content from an earlier import is on the site.
     *
     * @return bool
     */
    public static function is_installed(): bool {
        global $DB;
        $like = $DB->sql_like('idnumber', ':prefix');
        return $DB->record_exists_select('course', $like, ['prefix' => self::PREFIX . '%'])
            || $DB->record_exists_select('course_categories', $like, ['prefix' => self::PREFIX . '%']);
    }

    /**
     * Remove everything the import added and restore what it changed.
     *
     * Deletes the demo courses, categories, events, blog entries and instructor, puts the layouts back on the
     * categories they had before the import and restores the site settings the import replaced. Content added
     * on the site afterwards (another course in a demo category, for example) is kept.
     *
     * @return void
     */
    public function remove(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/calendar/lib.php');
        require_once($CFG->dirroot . '/blog/locallib.php');
        require_once($CFG->dirroot . '/user/lib.php');

        \core_php_time_limit::raise(600);
        $prefix = ['prefix' => self::PREFIX . '%'];

        // Demo courses do not need a copy in the recycle bin.
        $recyclebin = get_config('tool_recyclebin', 'categorybinenable');
        set_config('categorybinenable', 0, 'tool_recyclebin');
        try {
            $courses = $DB->get_records_select('course', $DB->sql_like('idnumber', ':prefix'), $prefix, '', 'id, fullname');
            foreach ($courses as $course) {
                delete_course($course->id, false);
                $this->log(get_string('demo_log_removed', 'theme_unilearn', format_string($course->fullname)));
            }
        } finally {
            set_config('categorybinenable', $recyclebin, 'tool_recyclebin');
        }

        (new fields($this->dir))->clear();

        $categories = $DB->get_records_select(
            'course_categories',
            $DB->sql_like('idnumber', ':prefix'),
            $prefix,
            'depth DESC',
            'id'
        );
        foreach ($categories as $record) {
            $category = \core_course_category::get($record->id, IGNORE_MISSING, true);
            if ($category && !$category->has_children() && !$category->has_courses()) {
                $name = $category->get_formatted_name();
                $category->delete_full(false);
                $this->log(get_string('demo_log_removed', 'theme_unilearn', $name));
            }
        }

        $events = $DB->get_records_select('event', $DB->sql_like('uuid', ':prefix'), $prefix, '', 'id, name');
        foreach ($events as $record) {
            \calendar_event::load($record->id)->delete();
            $this->log(get_string('demo_log_removed', 'theme_unilearn', format_string($record->name)));
        }

        $user = $DB->get_record('user', ['username' => $this->content['instructor']['username'],
            'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0]);
        if ($user) {
            $subjects = array_column($this->content['blog'], 'subject');
            foreach ($DB->get_records('post', ['module' => 'blog', 'userid' => $user->id], '', 'id, subject') as $post) {
                if (in_array($post->subject, $subjects)) {
                    (new \blog_entry($post->id))->delete();
                    $this->log(get_string('demo_log_removed', 'theme_unilearn', format_string($post->subject)));
                }
            }
            if (!$DB->record_exists('post', ['userid' => $user->id])) {
                // Moodle 5.3 moved the functions of user/lib.php to \core\user.
                method_exists(\core\user::class, 'delete_user') ? \core\user::delete_user($user) : user_delete_user($user);
                $this->log(get_string('demo_log_removed', 'theme_unilearn', fullname($user)));
            }
        }

        $this->restore_layouts();
        $this->release_links();
        $this->restore_settings();
        // A site that had no menu before the import keeps the UniLearn menu, so the pages stay reachable.
        setup::set_menu();

        // Show the default category again if the setup of a new site hid it.
        if ($hidden = get_config('theme_unilearn', 'hiddencategory')) {
            $category = \core_course_category::get((int) $hidden, IGNORE_MISSING, true);
            if ($category && !$category->visible) {
                $category->show();
            }
            unset_config('hiddencategory', 'theme_unilearn');
        }
        fix_course_sortorder();
        theme_reset_all_caches();
        $this->log(get_string('demo_log_done', 'theme_unilearn'));
    }

    /**
     * Put the layouts saved by the import back on the category ids of the theme files.
     *
     * A saved layout that is again the same as the theme file is deleted; one that was edited on the site since
     * is kept, with the category ids changed back.
     *
     * @return void
     */
    protected function restore_layouts(): void {
        global $CFG;
        $map = json_decode((string) get_config('theme_unilearn', 'demo_categorymap'), true) ?: [];
        if (!$map) {
            return;
        }
        $back = array_combine(array_map('intval', $map), array_map('intval', array_keys($map)));
        $fs = get_file_storage();
        $contextid = context_system::instance()->id;
        foreach (['main_layouts', 'layouts'] as $area) {
            foreach (glob($CFG->dirroot . '/theme/unilearn/moon/' . $area . '/*.json') as $path) {
                $name = basename($path);
                $stored = $fs->get_file($contextid, 'theme_unilearn', $area, 0, '/', $name);
                if (!$stored) {
                    continue;
                }
                $json = $stored->get_content();
                $new = self::remap_categories($json, $back);
                if ($new === $json) {
                    continue;
                }
                $stored->delete();
                if ($new !== file_get_contents($path)) {
                    $fs->create_file_from_string(['contextid' => $contextid, 'component' => 'theme_unilearn',
                        'filearea' => $area, 'itemid' => 0, 'filepath' => '/', 'filename' => $name], $new);
                }
                $this->log(get_string('demo_log_layout', 'theme_unilearn', $name));
            }
        }
        unset_config('demo_categorymap', 'theme_unilearn');
    }

    /**
     * Point links to categories that are gone at the list of all courses, so that no link of the home page
     * or the footer leads to an error page. The parameter is renamed to one that Moodle ignores; the next
     * import turns it back.
     *
     * @return void
     */
    protected function release_links(): void {
        global $CFG, $DB;
        $fs = get_file_storage();
        $contextid = context_system::instance()->id;
        $release = function (array $m) use ($DB): string {
            return $DB->record_exists('course_categories', ['id' => (int) $m[1]]) ? $m[0] : '?demotile=' . $m[1];
        };
        foreach (['main_layouts', 'layouts'] as $area) {
            foreach (glob($CFG->dirroot . '/theme/unilearn/moon/' . $area . '/*.json') as $path) {
                $name = basename($path);
                $stored = $fs->get_file($contextid, 'theme_unilearn', $area, 0, '/', $name);
                $json = $stored ? $stored->get_content() : file_get_contents($path);
                $new = preg_replace_callback('~\?categoryid=(\d+)(?=\\\\*")~', $release, $json);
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
    }

    /**
     * Restore the site settings that the import replaced (saved as theme_unilearn | demo_previous_*).
     *
     * @return void
     */
    protected function restore_settings(): void {
        $restored = false;
        foreach ($this->content['settings'] as $plugin => $values) {
            foreach (array_keys($values) as $name) {
                $previous = get_config('theme_unilearn', 'demo_previous_' . $name);
                if ($previous === false) {
                    continue;
                }
                set_config($name, $previous, $plugin === 'core' ? null : $plugin);
                unset_config('demo_previous_' . $name, 'theme_unilearn');
                $restored = true;
            }
        }
        if ($restored) {
            $this->log(get_string('demo_log_settings_restored', 'theme_unilearn'));
        }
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
        // Moodle 5.3 moved the functions of user/lib.php to \core\user.
        $user->id = method_exists(\core\user::class, 'create_user')
            ? \core\user::create_user($user, false, false)
            : user_create_user($user, false, false);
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
        $fields = new fields($this->dir);
        $fields->create();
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
                'tags' => $data['tags'] ?? [],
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
            $fields->fill((int) $course->id, $data);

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
            if ($self) {
                // Moodle adds this method to every new course, switched off.
                $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'self'], '*', IGNORE_MULTIPLE);
                if (!$instance) {
                    $self->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED, 'customint6' => 1]);
                } else if ($instance->status != ENROL_INSTANCE_ENABLED) {
                    $self->update_status($instance, ENROL_INSTANCE_ENABLED);
                }
            }
            // Demo courses that were not all changed on the same day.
            if (!empty($data['updateddays'])) {
                $changed = time() - $data['updateddays'] * DAYSECS;
                $DB->set_field('course', 'timemodified', $changed, ['id' => $course->id]);
                $DB->set_field('course_sections', 'timemodified', $changed, ['course' => $course->id]);
            }
            $this->log(get_string('demo_log_course', 'theme_unilearn', $data['fullname']));
        }
    }

    /**
     * Add one activity to a course section.
     *
     * The activity is added without the capability checks of create_module(), so that the import also runs
     * on the first page after a new installation (see {@see setup::finish()}). Callers check the capability.
     *
     * @param stdClass $course
     * @param int $section Section number.
     * @param array $data Activity type, name and text.
     * @return void
     */
    protected function activity(stdClass $course, int $section, array $data): void {
        global $DB;
        $module = $DB->get_record('modules', ['name' => $data['type'], 'visible' => 1]);
        if (!$module) {
            return;
        }
        $text = '<p>' . s($data['text']) . '</p>';
        $info = (object) [
            'modulename' => $data['type'],
            'module' => $module->id,
            'course' => $course->id,
            'section' => $section,
            'visible' => 1,
            'visibleoncoursepage' => 1,
            'name' => $data['name'],
            // Plain intro (no editor draft area), so the import also works when no user is logged in.
            'intro' => $text,
            'introformat' => FORMAT_HTML,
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
        add_moduleinfo($info, $course, null);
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
        global $DB;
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
                'userid' => get_admin()->id,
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
                $new = self::remap_categories(str_replace('?demotile=', '?categoryid=', $base), $map);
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
