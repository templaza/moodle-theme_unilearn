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

global $OUTPUT;

$params = $this->params;
$location = trim((string) $params->get('map_location', ''));
if ($location === '') {
    $location = get_string('contact_map_location', 'theme_unilearn');
}
$zoom = max(3, min(20, (int) $params->get('map_zoom', 17) ?: 17));
$lang = str_replace('_', '-', current_language());

// CT13: có toạ độ thì đặt tâm bản đồ theo toạ độ (không thẻ địa chỉ, không ghim đỏ của Google; chỉ còn
// ghim tím của theme), không có thì tìm theo địa chỉ.
$coords = preg_replace('/\s+/', '', (string) $params->get('map_coords', ''));
if (preg_match('/^-?\d{1,2}(\.\d+)?,-?\d{1,3}(\.\d+)?$/', $coords)) {
    $embed = 'https://maps.google.com/maps?ll=' . $coords . '&t=m&z=' . $zoom . '&hl=' . rawurlencode($lang) . '&output=embed';
} else {
    $embed = 'https://maps.google.com/maps?q=' . rawurlencode($location) . '&z=' . $zoom . '&hl=' . rawurlencode($lang)
        . '&output=embed';
}

echo $OUTPUT->render_from_template('theme_unilearn/contact_map', [
    'embed' => $embed,
    'link' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($location),
    'location' => format_string($location),
    'maptitle' => get_string('contact_map_title', 'theme_unilearn'),
]);
