<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * @package   theme_unilearn
 * @license   http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

use local_moon\library\blocks\course_handler;

global $OUTPUT, $DB;

$params = $this->params;
$category = $params->get('course_category', '');
$categories = is_array($category) ? $category : (json_decode((string) $category, true) ?: []);
$limit = max(1, (int) $params->get('course_limit', 6));
$price = trim((string) $params->get('demo_price', '$15.00'));
$learners = trim((string) $params->get('demo_learners', '2.5k+'));

$courses = [];
foreach ($categories as $cat) {
    $id = is_array($cat) ? ($cat['value'] ?? 0) : $cat;
    $coursecat = \core_course_category::get((int) $id, IGNORE_MISSING);
    if ($coursecat) {
        $courses += $coursecat->get_courses(['sort' => ['sortorder' => 1]]);
    }
}
$courses = array_slice($courses, 0, $limit, true);
if (!$courses) {
    return;
}

$handler = new course_handler();
$cards = [];
foreach ($courses as $course) {
    $details = $handler->moon_get_course_details($course->id);
    // Real lesson count: visible activities of the course (labels / subsections not counted).
    $lessons = (int) $DB->count_records_sql(
        "SELECT COUNT(cm.id)
           FROM {course_modules} cm
           JOIN {modules} m ON m.id = cm.module
          WHERE cm.course = :courseid AND cm.visible = 1 AND cm.deletioninprogress = 0
                AND m.name NOT IN ('label', 'subsection')",
        ['courseid' => $course->id]
    );
    $teacher = '';
    if (!empty($details->teachers)) {
        $first = reset($details->teachers);
        $teacher = $first->name ?? '';
    }
    $cards[] = [
        'url' => (string) $details->url,
        // format_string() returns escaped HTML, so the template prints it with {{{name}}}.
        'name' => format_string($details->fullName),
        'image' => $details->moonRender->coverImage ?? '',
        'teacher' => $teacher,
        'lessons' => get_string($lessons === 1 ? 'featured_lesson' : 'featured_lessons', 'theme_unilearn', $lessons),
        'learners' => get_string('featured_learners', 'theme_unilearn', $learners),
        'price' => $price,
    ];
}

echo $OUTPUT->render_from_template('theme_unilearn/featured_courses', [
    'cards' => $cards,
    'enroll' => get_string('featured_enroll', 'theme_unilearn'),
    'by' => get_string('featured_by', 'theme_unilearn'),
]);
