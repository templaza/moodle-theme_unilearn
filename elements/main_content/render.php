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
 * Moon element main_content: pages without a banner get their main heading (h1) for screen readers.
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
require($CFG->dirroot . '/local/moon/elements/main_content/render.php');
