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
//

/**
 * Theme library functions for theme_unilearn.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */
// phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalNotNeeded
defined('MOODLE_INTERNAL') || die();

use local_moon\library\helper\utilities;
use local_moon\library\helper\media;
use theme_unilearn\local\palette;

/**
 * Page initialisation (Moodle calls theme_<name>_page_init for every page).
 *
 * MK3: the shared behaviour (Boost loader, admin layout for management pages, Edit mode switch in the
 * header, user menu email, primary menu fixes, light/dark switch in the mobile menu) comes from the
 * Moon Kit page features; the theme adds its own pages. CR1: guests keep Moodle's "Log in" label (the
 * same words as the login page and "Log out"), so the "signin_label" feature is not used.
 *
 * @param moodle_page $page
 */
function theme_unilearn_page_init(moodle_page $page) {
    // First page after installation: main menu and, on a new site, front page and demo content (db/install.php).
    if (get_config('theme_unilearn', 'setuppending')) {
        \theme_unilearn\local\demo\setup::finish();
    }
    \theme_unilearn\local\framework::use_document();
    \theme_unilearn\local\page::course_details($page);
    $features = array_diff(\local_moon\library\features::ALL, [\local_moon\library\features::SIGNIN_LABEL]);
    \local_moon\library\features::page_init($page, $features);
    \theme_unilearn\local\page::menus($page);
    theme_unilearn_about_page($page);
    theme_unilearn_events_page($page);
    theme_unilearn_contact_page($page);
    theme_unilearn_frontpage($page);
}

/**
 * HP1 + HP4 + HT6: homepage – purple highlighted words with a curved stroke as in the design, course section
 * decorations and the homepage motion (fade up on scroll, hero sequence, floating decorations).
 *
 * @param moodle_page $page
 */
function theme_unilearn_frontpage(moodle_page $page): void {
    if ($page->pagetype !== 'site-index') {
        return;
    }
    // HP4: decorative shapes of the featured courses section (drawn before the motion engine starts).
    $page->requires->js_init_code(theme_unilearn_frontpage_js(), true);
    // HM9: position dots of the swipeable testimonials row on phones.
    $page->requires->js_init_code(theme_unilearn_testimonials_js(), true);
    // HP1 + HT6: accent words and homepage motion (Moon Kit motion engine).
    $hero = '#as-660102ea62207012355371';
    \local_moon\library\motion::init($page, [
        'accents' => [
            [$hero . ' .heading', 'skills', 'skills'],
            ['#as-660256e537a4241201385 .heading', 'Categories', 'Categories'],
            ['#as-6605c9023d829878765191 .heading', 'Courses', 'Courses'],
            ['#as-66070fe8378bcc59873633 .heading', "We've Got Answers!", "We've"],
            ['#as-6608971b5432a419105383 .heading', 'Start Learning', 'Start'],
        ],
        // Hero: label, title, text and button fade up one after another on page load.
        'sequence' => [
            'container' => $hero . ' .moon-column.col-lg-8',
            'items' => '.heading-meta, h1.heading, .moon-text, .moon-button',
            'start' => 150,
            'step' => 120,
        ],
        // "30+ Top Class Courses" pill counts up.
        'counters' => ['selector' => '#page-content .moon-section :is(li, span, div)', 'pattern' => '^\\s*\\d+\\+\\s'],
        // Card groups appearing one after another (Moon's wrapper animation switched off).
        'groups' => [
            ['#as-6601fb9ea4988876502893 .uk-slider-items > *', 80, 0, true],
            ['#as-660256e537a4241201385 .card', 100, 0, true],
            ['.moon-course-card', 100, 3, true],
            ['#as-660607c601414465154138 .card.rounded-custom', 100, 3, true],
            ['#as-66070fe8378bcc59873633 .accordion-item', 80, 0, true],
        ],
        // Section titles without a Moon animation (e.g. "Our Trusted Partners").
        'headings' => ['selector' => '#page-content .moon-section .moon-heading', 'exclude' => $hero],
        // The sun turns slowly, the star twinkles, the other shapes float gently (theme pix/about/shape-* images;
        // the old file-area names still match on sites whose layout was saved before).
        'decorations' => [
            'selector' => '#page-content .moon-section .moon-image img',
            'pattern' => '(\\/(Sun|star|Ellipse[^/]*|Triangular[^/]*|Wave[^/]*|Group \\d+)\\.png|\\/shape-[a-z0-9-]+)$',
            'spin' => '(Sun\\.png|shape-sun)$',
            'twinkle' => '(star\\.png|shape-star)$',
        ],
        'floats' => [['.ul-hp-shape', -2]],
        'swooshthreshold' => .6,
    ]);
}

/**
 * HP4: homepage decorative shapes – pink zigzag left of the featured courses heading, orange curved line right of
 * the course grid (see theme_unilearn_frontpage).
 *
 * @return string
 */
function theme_unilearn_frontpage_js(): string {
    return <<<'JS'
(function() {
    var ns = 'http://www.w3.org/2000/svg';
    var makeSvg = function(viewBox, paths, cls) {
        var svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('viewBox', viewBox);
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        svg.setAttribute('class', cls);
        paths.forEach(function(p) {
            var path = document.createElementNS(ns, 'path');
            path.setAttribute('d', p.d);
            path.setAttribute('fill', 'none');
            path.setAttribute('stroke', p.stroke);
            path.setAttribute('stroke-width', p.width);
            path.setAttribute('stroke-linecap', 'round');
            path.setAttribute('stroke-linejoin', p.join || 'round');
            svg.appendChild(path);
        });
        return svg;
    };
    var featured = document.getElementById('as-6605c9023d829878765191');
    if (featured && !featured.querySelector(':scope > .ul-hp-shape')) {
        var zig = 'M4 92v-10h12v-12h12v-12h12v-12h12v-12h12v-12h12v-12';
        featured.appendChild(makeSvg('0 0 112 98', [
            {d: zig, stroke: '#FF9FBC', width: '5', join: 'miter'},
            {d: 'M26 96v-10h12v-12h12v-12h12v-12h12v-12h12v-12h12v-12', stroke: '#FF9FBC', width: '5', join: 'miter'}
        ], 'ul-hp-shape ul-hp-shape--zigzag'));
        featured.appendChild(makeSvg('0 0 28 84', [
            {d: 'M15 3c-14 8 12 16-1 26s12 16-1 26 12 16-1 26', stroke: '#FFA54F', width: '6'}
        ], 'ul-hp-shape ul-hp-shape--squiggle'));
    }
})();
JS;
}

/**
 * HM9: testimonials (homepage and About page) are one swipeable row below 768px (CSS section 43). This adds
 * position dots under the row: the current card is marked and a dot scrolls to its card. The dots are hidden
 * by CSS on larger screens.
 *
 * @return string
 */
function theme_unilearn_testimonials_js(): string {
    $nav = json_encode(get_string('testimonials_nav', 'theme_unilearn'));
    $label = json_encode(get_string('testimonial_n', 'theme_unilearn', '{n}'));
    return <<<JS
(function() {
    document.querySelectorAll('#as-660607c601414465154138 .moon-testimonials > .moon-grid.row').forEach(function(row) {
        var items = Array.prototype.slice.call(row.children);
        if (items.length < 2 || (row.nextElementSibling && row.nextElementSibling.classList.contains('ul-testi-dots'))) {
            return;
        }
        var dots = document.createElement('div');
        dots.className = 'ul-testi-dots';
        dots.setAttribute('role', 'group');
        dots.setAttribute('aria-label', {$nav});
        var buttons = items.map(function(item, i) {
            var b = document.createElement('button');
            b.type = 'button';
            b.setAttribute('aria-label', {$label}.replace('{n}', i + 1));
            b.addEventListener('click', function() {
                row.scrollTo({left: item.offsetLeft - items[0].offsetLeft, behavior: 'smooth'});
            });
            dots.appendChild(b);
            return b;
        });
        var current = -1;
        var update = function() {
            var index = 0;
            var best = Infinity;
            items.forEach(function(item, i) {
                var d = Math.abs(item.offsetLeft - items[0].offsetLeft - row.scrollLeft);
                if (d < best) {
                    best = d;
                    index = i;
                }
            });
            if (index !== current) {
                current = index;
                buttons.forEach(function(b, i) {
                    b.setAttribute('aria-current', i === index ? 'true' : 'false');
                });
            }
        };
        row.addEventListener('scroll', update, {passive: true});
        row.parentNode.insertBefore(dots, row.nextSibling);
        update();
    });
})();
JS;
}

/**
 * Events page (/local/moon/page.php?id=events): breadcrumb "Home / Events" and
 * do not highlight the "Home" item of the primary menu (same as the About Us page).
 *
 * @param moodle_page $page
 */
function theme_unilearn_events_page(moodle_page $page) {
    if ($page->pagetype !== 'local-moon-page' || optional_param('id', '', PARAM_ALPHANUMEXT) !== 'events') {
        return;
    }
    $page->navbar->add(get_string('events_page_title', 'theme_unilearn'));
    $page->set_primary_active_tab('events');
}

/**
 * CT3. Contact page (/local/moon/page.php?id=contact): breadcrumb "Home / Contact" and do not highlight
 * "Home" (the menu's "Contact" item points to this exact URL, so core highlights it itself).
 *
 * @param moodle_page $page
 */
function theme_unilearn_contact_page(moodle_page $page) {
    if ($page->pagetype !== 'local-moon-page' || optional_param('id', '', PARAM_ALPHANUMEXT) !== 'contact') {
        return;
    }
    $page->navbar->add(get_string('contact_page_title', 'theme_unilearn'));
    $page->set_primary_active_tab('contact');
}

/**
 * AU1/AU8. About Us page (/local/moon/page.php?id=about): breadcrumb "Home / About Us" and
 * do not highlight the "Home" item of the primary menu.
 *
 * @param moodle_page $page
 */
function theme_unilearn_about_page(moodle_page $page) {
    if ($page->pagetype !== 'local-moon-page' || optional_param('id', '', PARAM_ALPHANUMEXT) !== 'about') {
        return;
    }
    $page->navbar->add(get_string('about_page_title', 'theme_unilearn'));
    $page->set_primary_active_tab('about');
    // HM9: position dots of the swipeable testimonials row on phones.
    $page->requires->js_init_code(theme_unilearn_testimonials_js(), true);
    // EF1–EF6: fade in on scroll, counters, floating decorations, accent words (Moon Kit motion engine).
    \local_moon\library\motion::init($page, [
        'accents' => [['.moon-section h2.heading', "We've Got Answers!", "We've"]],
        'groups' => [
            ['.moon-stat', 100, 0],
            ['.moon-team .moon-block-head', 0, 0],
            ['.moon-member', 100, 0],
            ['.moon-pricing .moon-block-head', 0, 0],
            ['.moon-plan', 100, 0],
        ],
        'decorations' => [
            'selector' => 'img.moon-shape, .moon-section .moon-image img',
            'pattern' => '(Ellipse|Wave|Group (6787|5358)|Triangular|star\\.png|Sun\\.png|shape-)',
        ],
        'swooshthreshold' => .15,
    ]);
}

/**
 * Serve the files from the theme file areas.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context  $context
 * @param string   $filearea
 * @param array    $args
 * @param bool     $forcedownload
 * @param array    $options
 * @return bool
 */
function theme_unilearn_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    media::plugin_file('theme_unilearn', $context, $filearea, $args, $forcedownload, $options);
    return true;
}

/**
 * Main SCSS of the theme.
 *
 * @param theme_config $theme The theme being compiled.
 * @return string
 */
function theme_unilearn_get_main_scss_content($theme) {
    global $CFG;

    // MK1: Moon variables (light values), UniLearn design tokens, Moon styles and the Moon Kit come from
    // local_moon; the theme only adds its own styles.
    $tokens = file_get_contents($CFG->dirroot . '/theme/unilearn/scss/_tokens.scss');
    // The main colour of the settings page takes the place of the violet of the design, in the tokens and in the styles.
    $tokens = palette::scss($tokens) . "\n" . palette::primary();
    $scss = \local_moon\library\helper\scss::get_main_scss($theme, $tokens);
    // Not style.scss, which only imports this file: Moodle reads an import by itself, with the colours of the design.
    $scss .= palette::scss(file_get_contents($CFG->dirroot . '/theme/unilearn/scss/_moodle-ui.scss'));
    // The Courses page and the detail page of a course: styles of Moon with the tokens of UniLearn.
    $coursepages = palette::scss(file_get_contents($CFG->dirroot . '/theme/unilearn/scss/_coursepages.scss'));
    $scss .= str_replace('// [styles of Moon]', \local_moon\library\helper\scss::get_file('theme-kit/coursepages'), $coursepages);
    $scss .= palette::rules();

    return $scss;
}
