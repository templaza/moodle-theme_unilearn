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
 * Moon element main_content: pages without a banner get their main heading (h1) for screen readers and the buttons that
 * Moodle prints beside its own title; activities get their instructions, dates and completion.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG, $PAGE;

$title = '';
if ($PAGE->pagelayout === 'admin') {
    $items = $PAGE->navbar->get_items();
    $last = end($items);
    $title = $last ? trim(strip_tags((string) $last->get_content())) : '';
    $title = $title !== '' ? $title : trim(strip_tags((string) $PAGE->heading));
} else if ($PAGE->pagetype === 'login-forgot_password') {
    $title = get_string('passwordforgotten');
}
if ($title !== '') {
    echo html_writer::tag('h1', $title, ['class' => 'visually-hidden']);
}
if ($PAGE->pagelayout === 'admin') {
    // Search of the site administration, "Reset table" and other actions of the page.
    $actions = array_filter($PAGE->get_header_actions(), static fn($html) => trim((string) $html) !== '');
    if ($actions) {
        echo html_writer::div(implode('', $actions), 'ul-page-actions d-print-none');
    }
} else if ($PAGE->pagelayout === 'incourse' && $PAGE->cm) {
    // The banner replaces the page header of Moodle, which holds the dates and the buttons of the activity.
    require($CFG->dirroot . '/local/moon/kit/elements/activity_header/render.php');
}
require($CFG->dirroot . '/local/moon/elements/main_content/render.php');
