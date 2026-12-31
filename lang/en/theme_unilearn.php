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
//

/**
 * Language strings for the unilearn theme.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */
$string['demo_words'] = 'The numbers, the names of the instructors and the reviews on the home page are words of the layout, so they are still the ones of the demo. Replace them with your own: <a href="{$a}">open Layout</a>.';
$string['pluginname'] = 'Unilearn';
$string['privacy:metadata'] = 'The Unilearn Theme only displays existing Moodle data.';

// We need to include a lang string for each block region.
$string['region-side-pre'] = 'Right';
$string['course-learners'] = 'Learners';
$string['course-lectures'] = 'Lectures';
$string['blog_author'] = 'By';
$string['facebook_share'] = 'Facebook';
$string['twitter_share'] = 'Twitter';
$string['pinterest_share'] = 'Pinterest';
$string['linkedin_share'] = 'Linkedin';

// About Us page (/local/moon/page.php?id=about): breadcrumb. The page content is set in the Moon layout.
$string['about_page_title'] = 'About Us';

// HM9: testimonials on phones (homepage and About page): position dots of the swipeable row.
$string['testimonials_nav'] = 'Testimonials';
$string['testimonial_n'] = 'Testimonial {$a}';

// Events page (/local/moon/page.php?id=events): breadcrumb. Other event strings come from local_moon.
$string['events_page_title'] = 'Events';

// Contact page (/local/moon/page.php?id=contact) – CT2–CT8.
$string['contact_page_title'] = 'Contact';
$string['contact_desc'] = 'Our dedicated customer support team is just a message or call away.';
$string['contact_email'] = 'info@unilearn.com';
$string['contact_phone'] = '+1 (700) 345-6789';
$string['contact_address'] = '207 Beverley Rd Brooklyn, New York 126 United States.';
$string['contact_email_field'] = 'Email (empty = info@unilearn.com)';
$string['contact_phone_field'] = 'Phone (empty = default phone)';
$string['contact_address_field'] = 'Address (empty = default address)';
$string['contact_map_location'] = '207 Beverley Rd, Brooklyn, NY 11218, United States';
$string['map_location_field'] = 'Address shown on the map (empty = UniLearn address)';

// Homepage — featured courses element (cards: template local_moon/course_card).

// Demo content (Site administration > Appearance > Themes > UniLearn demo content).
$string['demo_import'] = 'UniLearn demo content';
$string['demo_intro'] = 'Add the UniLearn demo content to this site: {$a->categories} course categories, {$a->courses} courses with {$a->activities} activities, an instructor, {$a->blog} blog entries and {$a->events} events. The images are placeholders that you can replace with your own.';
$string['demo_safe'] = 'The import only adds content. Nothing on the site is deleted, and running it again skips what already exists. On a new site, UniLearn imports the demo content by itself on the first page after installation.';
$string['demo_settings'] = 'Also apply the demo site settings';
$string['demo_settings_help'] = 'Replaces the custom menu and the user menu with the UniLearn menus, shows "My courses" and makes blogs visible to everyone. The previous values are saved in the theme settings (demo_previous_*) and restored when the demo content is removed.';
$string['demo_theme'] = 'Make UniLearn the site theme';
$string['demo_run'] = 'Import demo content';
$string['demo_done'] = 'The demo content has been imported.';
$string['demo_installed'] = 'The demo content is on this site. Edit or delete its items like any other course, event or blog entry, or remove all of them at once.';
$string['demo_remove'] = 'Remove demo content';
$string['demo_remove_confirm'] = 'Remove the demo courses, categories, events, blog entries and instructor, and restore the site settings and layouts that the import changed? Demo items that you have edited or renamed are deleted too. Courses you added to a demo category are kept, and so is that category.';
$string['demo_removed'] = 'The demo content has been removed.';
$string['demo_missing'] = 'The demo data (theme/unilearn/demo/content.json) is missing or damaged.';
$string['demo_page_more'] = 'This is demo content. Replace it with your own lesson: text, images, videos or files.';
$string['demo_log_blog'] = 'Blog entry added: {$a}';
$string['demo_log_category'] = 'Category added: {$a}';
$string['demo_log_course'] = 'Course added: {$a}';
$string['demo_log_done'] = 'Done. Theme caches purged.';
$string['demo_log_event'] = 'Event added: {$a}';
$string['demo_log_layout'] = 'Layout updated for the demo categories: {$a}';
$string['demo_log_removed'] = 'Removed: {$a}';
$string['demo_log_settings'] = 'Demo site settings applied.';
$string['demo_log_settings_restored'] = 'Site settings restored.';
$string['demo_log_skip'] = 'Already on the site, skipped: {$a}';
$string['demo_log_theme'] = 'UniLearn is now the site theme.';
$string['demo_log_user'] = 'Instructor added: {$a}';
