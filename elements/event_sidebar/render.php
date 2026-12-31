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
 * Moon element event_sidebar: an event that takes place online has no map.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */

defined('MOODLE_INTERNAL') || die();

global $OUTPUT, $PAGE;

$id = $PAGE->pagetype === 'local-moon-event' ? optional_param('id', 0, PARAM_INT) : 0;
$event = $id ? \local_moon\output\events::get_event($id) : null;
if ($event) {
    $context = \local_moon\output\events::sidebar_context($event);
    $context['hasmap'] = $context['hasmap'] && !$context['online'];
    echo $OUTPUT->render_from_template('local_moon/event_sidebar', $context);
}
