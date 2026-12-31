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

namespace theme_unilearn\local;

use moodle_page;

/**
 * Page set-up that UniLearn takes from the Moon theme kit.
 *
 * UniLearn uses the first Moon Kit and not the theme kit, so it calls the single parts it needs.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */
class page extends \local_moon\kit\page {
    /**
     * The detail page of a course (enrolment page and public page). Call it before Moon chooses the layout.
     *
     * @param moodle_page $page
     */
    public static function course_details(moodle_page $page): void {
        if (!course_details::is_page($page)) {
            return;
        }
        // Like Moodle's enrolment page: the menu of the course belongs to the pages inside the course.
        $page->set_secondary_navigation(false);
        $page->add_body_class('tk-coursepage');
        $page->add_body_class('tk-coursehead-' . \local_moon\library\helper\utilities::course_head($page->theme->name));
    }

    /**
     * Menu on phones: Escape closes it and Tab stays inside; it holds the languages and the edit mode switch, which have no
     * place in the header there. "Home" is marked as the current page on the home page only.
     *
     * @param moodle_page $page
     */
    public static function menus(moodle_page $page): void {
        self::mobile_menu($page);
        self::menu_escape($page);
        self::mobile_language($page);
        self::mobile_editmode($page);
        self::home_highlight($page);
    }

    /**
     * Opening the menu puts the focus on its close button, which has a tooltip. Moodle takes the first Escape for the tooltip,
     * so the menu needed two.
     *
     * @param moodle_page $page
     */
    protected static function menu_escape(moodle_page $page): void {
        $page->requires->js_amd_inline(<<<'JS'
    window.addEventListener('keydown', (e) => {
        const close = e.key === 'Escape' && document.querySelector('.drawer-primary.show [data-action="closedrawer"]');
        if (close) {
            close.click();
        }
    }, true);
    JS);
    }
}
