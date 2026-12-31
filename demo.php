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
 * Admin page: import the UniLearn demo content in one step, or remove it.
 *
 * @package   theme_unilearn
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('theme_unilearn_demo');

$importer = new \theme_unilearn\local\demo\importer();
$pageurl = new moodle_url('/theme/unilearn/demo.php');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('demo_import', 'theme_unilearn'));

$logger = function (string $line) {
    echo html_writer::tag('li', s($line));
    if (ob_get_level()) {
        ob_flush();
    }
    flush();
};

if (optional_param('remove', 0, PARAM_BOOL) && confirm_sesskey()) {
    echo html_writer::start_tag('ul', ['class' => 'list-unstyled']);
    (new \theme_unilearn\local\demo\importer($logger))->remove();
    echo html_writer::end_tag('ul');
    echo $OUTPUT->notification(get_string('demo_removed', 'theme_unilearn'), \core\output\notification::NOTIFY_SUCCESS);
    // The words of the home page belong to the layout: they stay, and still speak of the demo.
    $layout = new moodle_url('/local/moon/index.php', ['theme' => 'unilearn'], 'field-layout');
    $message = get_string('demo_words', 'theme_unilearn', $layout->out());
    echo $OUTPUT->notification($message, \core\output\notification::NOTIFY_WARNING, false);
    echo $OUTPUT->continue_button($pageurl);
    echo $OUTPUT->footer();
    die();
}

if (optional_param('import', 0, PARAM_BOOL) && confirm_sesskey()) {
    $settings = optional_param('settings', 0, PARAM_BOOL);
    $theme = optional_param('theme', 0, PARAM_BOOL);
    echo html_writer::start_tag('ul', ['class' => 'list-unstyled']);
    $importer = new \theme_unilearn\local\demo\importer($logger);
    $importer->run($settings, $theme);
    echo html_writer::end_tag('ul');
    echo $OUTPUT->notification(get_string('demo_done', 'theme_unilearn'), \core\output\notification::NOTIFY_SUCCESS);
    echo $OUTPUT->continue_button(new moodle_url('/'));
    echo $OUTPUT->footer();
    die();
}

echo html_writer::tag('p', get_string('demo_intro', 'theme_unilearn', (object) $importer->summary()));
echo html_writer::tag('p', get_string('demo_safe', 'theme_unilearn'));

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $pageurl->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'import', 'value' => 1]);
foreach (['settings' => true, 'theme' => $CFG->theme !== 'unilearn'] as $name => $checked) {
    echo html_writer::start_div('form-check mb-2');
    echo html_writer::checkbox(
        $name,
        1,
        $checked,
        get_string('demo_' . $name, 'theme_unilearn'),
        ['class' => 'form-check-input', 'id' => 'demo-' . $name],
        ['class' => 'form-check-label']
    );
    if ($name === 'settings') {
        echo html_writer::div(get_string('demo_settings_help', 'theme_unilearn'), 'form-text text-muted');
    }
    echo html_writer::end_div();
}
echo html_writer::tag('button', get_string('demo_run', 'theme_unilearn'), ['type' => 'submit', 'class' => 'btn btn-primary mt-3']);
echo html_writer::end_tag('form');

if (\theme_unilearn\local\demo\importer::is_installed()) {
    echo $OUTPUT->box_start('mt-5');
    echo html_writer::tag('p', get_string('demo_installed', 'theme_unilearn'));
    $remove = new single_button(
        new moodle_url($pageurl, ['remove' => 1]),
        get_string('demo_remove', 'theme_unilearn'),
        'post',
        single_button::BUTTON_DANGER
    );
    $remove->add_confirm_action(get_string('demo_remove_confirm', 'theme_unilearn'));
    echo $OUTPUT->render($remove);
    echo $OUTPUT->box_end();
}

echo $OUTPUT->footer();
