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

/**
 * Moon element breadcrumb: the title of the banner is the main heading of the page (h1). Moon prints an h2.
 * The detail page of a course has a banner that introduces the course.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG, $OUTPUT, $PAGE;

if (\theme_unilearn\local\course_details::is_page($PAGE)) {
    if (!is_siteadmin() || (int) $this->params->get('show_admin', 0)) {
        $head = \theme_unilearn\local\course_details::export_head($PAGE->course);
        echo $OUTPUT->render_from_template('local_moon/kit/course_head', $head);
    }
    return;
}

if ($PAGE->pagetype === 'user-files') {
    // The path of this page ends with the heading of a menu ("Site pages").
    $bannertitle = \local_moon\kit\page::banner_title($PAGE);
}
ob_start();
require($CFG->dirroot . '/local/moon/elements/breadcrumb/render.php');
$banner = ob_get_clean();
// A blog entry prints its own h1 below the banner.
if (!($PAGE->pagetype === 'blog-index' && optional_param('entryid', 0, PARAM_INT))) {
    $banner = preg_replace('~<h2 (class="breadcrumb-heading")>(.*?)</h2>~s', '<h1 $1>$2</h1>', $banner, 1);
}
echo $banner;
