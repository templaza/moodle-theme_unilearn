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
$title = trim((string) $params->get('partners_title', ''));
$logos = [];
for ($i = 1; $i <= 6; $i++) {
    $image = trim((string) $params->get('partner_logo_' . $i, ''));
    if ($image === '') {
        continue;
    }
    $link = trim((string) $params->get('partner_link_' . $i, ''));
    $logos[] = [
        'image' => $image,
        'link' => ($link !== '' && $link !== '#') ? $link : '',
        'external' => (bool) preg_match('~^https?://~i', $link),
        'alt' => get_string('partners_logo_alt', 'theme_unilearn', $i),
    ];
}
if (!$logos) {
    return;
}
echo $OUTPUT->render_from_template('theme_unilearn/partners', [
    'title' => format_string($title !== '' ? $title : get_string('partners_title_field_default', 'theme_unilearn')),
    'logos' => $logos,
    'count' => count($logos),
]);
