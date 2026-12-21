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

/**
 * Ready-to-use site right after UniLearn is installed.
 *
 * On a new site (no courses, no site events) UniLearn becomes the site theme, Moodle's own front page lists are
 * hidden, visitors can open the home page without logging in and the demo content is imported with the demo site
 * settings, so every UniLearn page has content.
 * A site that already has content only gets the main menu, and only when it has none.
 *
 * Courses with activities cannot be created while Moodle installs plugins, and a new Moodle site writes the
 * default value of every admin setting after the plugins are installed. So the installation only records what
 * is left to do ({@see self::start()}) and the first page after it does the work ({@see self::finish()}).
 *
 * @package   theme_unilearn
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup {
    /**
     * Called by the plugin installation: record what the first page must finish.
     *
     * @return void
     */
    public static function start(): void {
        $empty = self::site_is_empty();
        set_config('setuppending', $empty ? 'site' : 'menu', 'theme_unilearn');
        if ($empty) {
            set_config('theme', 'unilearn');
        }
    }

    /**
     * Whether the site has no courses and no site events yet.
     *
     * @return bool
     */
    public static function site_is_empty(): bool {
        global $DB;
        return $DB->count_records_select('course', 'id <> :siteid', ['siteid' => SITEID]) === 0
            && $DB->count_records('event', ['eventtype' => 'site']) === 0;
    }

    /**
     * Finish the setup started by the installation; does nothing when nothing is pending.
     *
     * @return void
     */
    public static function finish(): void {
        global $CFG;
        if (during_initial_install() || !empty($CFG->upgraderunning)) {
            return;
        }
        $lock = \core\lock\lock_config::get_lock_factory('theme_unilearn')->get_lock('setup', 0);
        if (!$lock) {
            return;
        }
        try {
            $pending = get_config('theme_unilearn', 'setuppending');
            if (!$pending) {
                return;
            }
            unset_config('setuppending', 'theme_unilearn');
            if ($pending === 'site' && self::site_is_empty()) {
                set_config('frontpage', 'none');
                set_config('frontpageloggedin', 'none');
                self::open_site_home();
                (new importer())->run(true, true);
                self::hide_default_category();
            } else {
                self::set_menu();
            }
        } catch (\Throwable $e) {
            // The site works without the demo content; an administrator can import it from the demo page.
            debugging('UniLearn demo content was not imported: ' . $e->getMessage(), DEBUG_DEVELOPER);
        } finally {
            $lock->release();
        }
    }

    /**
     * Let visitors see the UniLearn home page on a new site.
     *
     * Since Moodle 5.3 a new site asks every visitor to log in (forcelogin) and has no Home page (enablemyhome),
     * so the UniLearn pages would only show the login form. Both are opened, as on earlier Moodle versions;
     * administrators can change them again ("Force users to log in" and "Enable Home" in Site administration).
     *
     * @return void
     */
    protected static function open_site_home(): void {
        set_config('forcelogin', 0);
        if (get_config('core', 'enablemyhome') !== false) {
            set_config('enablemyhome', 1);
        }
    }

    /**
     * Set the UniLearn main menu when the site has none.
     *
     * @return void
     */
    public static function set_menu(): void {
        global $CFG;
        if (trim((string) get_config('core', 'custommenuitems')) !== '') {
            return;
        }
        $content = json_decode((string) @file_get_contents($CFG->dirroot . '/theme/unilearn/demo/content.json'), true);
        if (!empty($content['settings']['core']['custommenuitems'])) {
            set_config('custommenuitems', $content['settings']['core']['custommenuitems']);
        }
    }

    /**
     * Hide the empty default category of a new site ("Category 1"), so the course lists show the demo categories
     * only. {@see importer::remove()} shows it again.
     *
     * @return void
     */
    protected static function hide_default_category(): void {
        global $DB;
        $categories = $DB->get_records_select(
            'course_categories',
            'parent = 0 AND (idnumber IS NULL OR NOT ' . $DB->sql_like('idnumber', ':prefix') . ')',
            ['prefix' => importer::PREFIX . '%']
        );
        if (count($categories) !== 1) {
            return;
        }
        $category = \core_course_category::get(reset($categories)->id, IGNORE_MISSING, true);
        if ($category && $category->visible && !$category->has_courses() && !$category->has_children()) {
            $category->hide();
            set_config('hiddencategory', $category->id, 'theme_unilearn');
        }
    }
}
