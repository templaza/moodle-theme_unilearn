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

// Starter content (Site administration > Appearance > Themes > UniLearn starter content).
$string['demo_heading'] = 'UniLearn starter content';
$string['demo_intro'] = 'The starter content fills the UniLearn pages on a new site: the main menu (About Us, Courses, Events, Contact), three course categories with two courses each, and four upcoming site events. It is added automatically when UniLearn is installed on a site without courses. Edit or delete the items like any other course or event, or remove all of them here.';
$string['demo_install'] = 'Add starter content';
$string['demo_remove'] = 'Remove starter content';
$string['demo_status_installed'] = 'The starter content is on this site.';
$string['demo_installed'] = 'Starter content added: {$a->categories} categories, {$a->courses} courses, {$a->events} events.';
$string['demo_removed'] = 'Starter content removed: {$a->categories} categories, {$a->courses} courses, {$a->events} events.';
