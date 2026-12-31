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
 * The course fields of the demo (level, length, what one learns …), which the Courses page and the detail page show. Moon makes, fills and
 * removes them, see its importer.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */
class fields extends \local_moon\kit\demo\importer {
    /**
     * Constructor.
     *
     * @param string $dir Folder of the demo data.
     */
    public function __construct(string $dir) {
        parent::__construct('unilearn', null, $dir);
    }

    /**
     * Create the fields that the site does not have yet.
     */
    public function create(): void {
        $find = function (): ?\core_customfield\field_controller {
            foreach (\core_course\customfield\course_handler::create()->get_fields() as $field) {
                if ($field->get('shortname') === 'rating') {
                    return $field;
                }
            }
            return null;
        };
        $had = (bool) $find();
        $this->custom_fields();
        // Moon also makes a field for the stars on its own cards, which UniLearn does not show.
        if (!$had && ($rating = $find())) {
            \core_course\customfield\course_handler::create()->delete_field_configuration($rating);
        }
    }

    /**
     * Fill in the fields of a demo course.
     *
     * @param int $courseid
     * @param array $data Course of content.json.
     */
    public function fill(int $courseid, array $data): void {
        $this->custom_field_values($courseid, $data);
    }

    /**
     * Remove the fields of the import, unless a course of the site uses them.
     */
    public function clear(): void {
        $this->remove_custom_fields();
    }
}
