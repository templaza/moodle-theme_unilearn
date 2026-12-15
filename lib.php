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

/**
 * Page initialisation (Moodle calls theme_<name>_page_init for every page).
 *
 * MK3: the shared behaviour (Boost loader, admin layout for management pages, Edit mode switch in the
 * header, user menu email, primary menu fixes, "Sign in" label, light/dark switch in the mobile menu)
 * comes from the Moon Kit page features; the theme adds its own pages.
 *
 * @param moodle_page $page
 */
function theme_unilearn_page_init(moodle_page $page) {
    \local_moon\library\features::page_init($page, \local_moon\library\features::ALL);
    theme_unilearn_blog_page_size($page);
    theme_unilearn_blog_entry_page($page);
    theme_unilearn_about_page($page);
    theme_unilearn_events_page($page);
    theme_unilearn_contact_page($page);
    theme_unilearn_event_detail_menu($page);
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
        // The sun turns slowly, the star twinkles, the other shapes float gently.
        'decorations' => [
            'selector' => '#page-content .moon-section .moon-image img',
            'pattern' => '\\/(Sun|star|Ellipse[^/]*|Triangular[^/]*|Wave[^/]*|Group \\d+)\\.png$',
            'spin' => 'Sun\\.png$',
            'twinkle' => 'star\\.png$',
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
 * ED19. Event detail page (/theme/unilearn/event.php): highlight the "Event" item of the primary menu.
 *
 * The "Events" item sits in the "Event" dropdown and core only highlights an exact URL match
 * (/local/moon/page.php?id=events), so on the detail page nothing matches and core highlights "Home".
 * Mark "Events" as the current page (desktop menu + mobile menu) and remove the "Home" highlight;
 * theme_unilearn_moremenu_active_fix() then highlights the "Event" toggle that contains it.
 *
 * @param moodle_page $page
 */
function theme_unilearn_event_detail_menu(moodle_page $page): void {
    if ($page->pagetype !== 'theme-unilearn-event') {
        return;
    }
    $page->requires->js_amd_inline(<<<'JS'
(function() {
    var mark = function() {
        var items = document.querySelectorAll('a[href*="/local/moon/page.php?id=events"]');
        if (!items.length) {
            return;
        }
        document.querySelectorAll('nav.moremenu .nav-link.active, .drawer-primary .list-group-item.active, ' +
            '#theme_boost-drawers-primary .list-group-item.active').forEach(function(a) {
            if (a.getAttribute('href') && a.getAttribute('href').indexOf('page.php?id=events') === -1) {
                a.classList.remove('active');
                a.removeAttribute('aria-current');
            }
        });
        items.forEach(function(a) {
            if (a.closest('nav.moremenu, .drawer-primary, #theme_boost-drawers-primary')) {
                a.classList.add('active');
                a.setAttribute('aria-current', 'true');
            }
        });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mark);
    } else {
        mark();
    }
})();
JS
    );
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
    // EF1–EF6: fade in on scroll, counters, floating decorations, accent words (Moon Kit motion engine).
    \local_moon\library\motion::init($page, [
        'accents' => [['.moon-section h2.heading', "We've Got Answers!", "We've"]],
        'groups' => [
            ['.ul-about-stat', 100, 0],
            ['.ul-about-instructors .ul-about-head', 0, 0],
            ['.ul-instructor', 100, 0],
            ['.ul-about-pricing .ul-about-head', 0, 0],
            ['.ul-plan', 100, 0],
        ],
        'decorations' => [
            'selector' => 'img.ul-shape, .moon-section .moon-image img',
            'pattern' => '(Ellipse|Wave|Group (6787|5358)|Triangular|star\\.png|Sun\\.png|shape-)',
        ],
        'swooshthreshold' => .15,
    ]);
}

/**
 * BL6. Blog list page: 9 entries per page by default (3 x 3 grid) instead of core's 10.
 * Only set for the session when the user has not chosen a page size; never written to the database.
 *
 * @param moodle_page $page
 */
function theme_unilearn_blog_page_size(moodle_page $page) {
    global $USER;
    if (strpos((string) $page->pagetype, 'blog-index') !== 0 || empty($USER)) {
        return;
    }
    get_user_preferences(); // Preload preferences so the temporary value is not overwritten.
    if (!isset($USER->preference['blogpagesize'])) {
        $USER->preference['blogpagesize'] = 9;
    }
}

/**
 * BE1 + BE2. Blog entry page (/blog/index.php?entryid=…): Moon "blogentry" layout and the site blog breadcrumb.
 *
 * Core shows one entry with the "standard" layout and the author's navigation path (Users › author › Blog entries).
 * The design uses its own layout and the site blog path: Home / Site pages / Site blogs / Blog entries. page_init runs
 * inside $OUTPUT->header() before the layout file is chosen and before the breadcrumb is built, so both can be set here.
 *
 * @param moodle_page $page
 */
function theme_unilearn_blog_entry_page(moodle_page $page): void {
    $entryid = optional_param('entryid', 0, PARAM_INT);
    if ($page->pagetype !== 'blog-index' || !$entryid) {
        return;
    }
    if (optional_param('action', '', PARAM_ALPHA) !== '') {
        return;
    }
    $page->set_pagelayout('blogentry');
    theme_unilearn_blog_entry_share_tags($entryid);

    $siteblog = $page->navigation->find('siteblog', null);
    if ($siteblog) {
        $active = $page->navigation->find_active_node();
        if ($active) {
            $active->make_inactive();
        }
        $siteblog->make_active();
    }

    // BE9: "Other posts" heading and cards fade up one after another (Moon Kit motion engine).
    \local_moon\library\motion::init($page, [
        'groups' => [
            ['.ul-blog-related .ul-event-related-head', 0, 0],
            ['.ul-blog-related-grid > *', 100, 3],
        ],
    ]);
}

/**
 * BF8. Open Graph / X card tags for the blog entry page, so a shared link shows the title, an excerpt and the picture.
 *
 * page_init runs before the page head is printed, so the tags are added to $CFG->additionalhtmlhead for this request
 * only (nothing is saved). The page itself is only shown to users who may read the entry.
 *
 * @param int $entryid
 */
function theme_unilearn_blog_entry_share_tags(int $entryid): void {
    global $CFG, $DB;
    $entry = $DB->get_record('post', ['id' => $entryid, 'module' => 'blog'], 'id, subject, summary');
    if (!$entry) {
        return;
    }
    $context = context_system::instance();
    $title = format_string($entry->subject, true, ['context' => $context]);
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $entry->summary), ENT_QUOTES, 'UTF-8')));
    $tags = [
        'og:type' => 'article',
        'og:title' => $title,
        'og:description' => shorten_text($text, 200),
        'og:url' => (new moodle_url('/blog/index.php', ['entryid' => $entry->id]))->out(false),
        'og:site_name' => format_string(get_site()->fullname, true, ['context' => $context]),
    ];
    $image = theme_unilearn_get_blog_image_url((int) $entry->id);
    if ($image) {
        $tags['og:image'] = $image;
    }
    $html = '';
    foreach ($tags as $property => $content) {
        $html .= html_writer::empty_tag('meta', ['property' => $property, 'content' => $content]) . "\n";
    }
    $card = $image ? 'summary_large_image' : 'summary';
    $html .= html_writer::empty_tag('meta', ['name' => 'twitter:card', 'content' => $card]) . "\n";
    $html .= html_writer::empty_tag('meta', ['name' => 'description', 'content' => shorten_text($text, 160)]) . "\n";
    $CFG->additionalhtmlhead = ($CFG->additionalhtmlhead ?? '') . $html;
}

/**
 * Theme Moon component file.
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
    $scss = \local_moon\library\helper\scss::get_main_scss($theme, $tokens);
    $scss .= file_get_contents($CFG->dirroot . '/theme/unilearn/scss/style.scss');

    return $scss;
}

function theme_unilearn_get_blog_image_url(int $blogid): ?string {
    global $CFG;

    $context = context_system::instance();
    $fs = get_file_storage();

    $files = $fs->get_area_files(
        $context->id,
        'blog',
        'attachment',
        $blogid,
        'filename',
        false
    );

    if (empty($files)) {
        return null;
    }

    foreach ($files as $file) {
        if ($file->is_valid_image()) {
            return moodle_url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename()
            )->out(false);
        }
    }

    return null;
}
