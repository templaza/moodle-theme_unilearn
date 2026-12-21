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
 * UniLearn starter content: add or remove the demo categories, courses and events.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use theme_unilearn\local\demo_content;

admin_externalpage_setup('theme_unilearn_demo');

$action = optional_param('action', '', PARAM_ALPHA);
$url = new moodle_url('/theme/unilearn/demo.php');

if ($action === 'install' || $action === 'remove') {
    require_sesskey();
    core_php_time_limit::raise(300);
    if ($action === 'install') {
        demo_content::set_menu();
        $result = demo_content::install();
        $message = get_string('demo_installed', 'theme_unilearn', (object) $result);
    } else {
        $result = demo_content::remove();
        $message = get_string('demo_removed', 'theme_unilearn', (object) $result);
    }
    redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('demo_heading', 'theme_unilearn'));
echo html_writer::tag('p', get_string('demo_intro', 'theme_unilearn'));
if (demo_content::is_installed()) {
    echo $OUTPUT->notification(get_string('demo_status_installed', 'theme_unilearn'), 'info', false);
    echo $OUTPUT->single_button(new moodle_url($url, ['action' => 'remove']), get_string('demo_remove', 'theme_unilearn'),
        'post', ['type' => 'danger']);
} else {
    echo $OUTPUT->single_button(new moodle_url($url, ['action' => 'install']), get_string('demo_install', 'theme_unilearn'),
        'post', ['type' => 'primary']);
}
echo $OUTPUT->footer();
