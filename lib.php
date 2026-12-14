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
 * Returns the SCSS content used by the moon theme.
 *
 * @param theme_config $theme
 * @return string
 */
/**
 * Moon colour SCSS variables, ALWAYS taking the light-mode values.
 *
 * utilities::get_moon_scss_variables() picks light/dark values from the cookie of whoever
 * is viewing a page when the CSS cache is rebuilt. The CSS is shared by everyone, so purging caches
 * while in dark mode freezes dark colours for the whole site (e.g. the primary colour turns cyan).
 * Dark mode is handled at runtime with CSS variables (data-bs-theme="dark"), so compiling against
 * light mode is correct and stable.
 *
 * @return string
 */
function theme_unilearn_get_moon_scss_variables(): string {
    $template = \local_moon\library\framework::get_theme();
    $variables = $template->get_theme_variables();
    $content = '';
    foreach ((array)$variables as $key => $variable) {
        $result = json_decode((string)$variable);
        if (json_last_error() === JSON_ERROR_NONE) {
            if (is_object($result) && !empty($result->light)) {
                $content .= '$' . $key . ': ' . $result->light . ' !default;';
            }
        } else {
            $content .= '$' . $key . ': ' . $variable . ' !default;';
        }
    }
    return $content;
}

/**
 * Page initialisation (Moodle calls theme_<name>_page_init for every page).
 *
 * Moon layouts do not load theme_boost/loader like Boost layouts do, so Boost's JS features
 * do not run: choosing an item in combobox-style menus (e.g. "Enrolled users" ->
 * "Enrolment methods"), the "?" help icon popover, tooltips, remembering the open tab.
 *
 * @param moodle_page $page
 */
function theme_unilearn_page_init(moodle_page $page) {
    $page->requires->js_amd_inline("require(['theme_boost/loader']);");
    theme_unilearn_use_admin_layout_for_course_pages($page);
    theme_unilearn_section_page_secondary_nav($page);
    theme_unilearn_editmode_switch_in_header($page);
    theme_unilearn_usermenu_email($page);
    theme_unilearn_blog_page_size($page);
    theme_unilearn_blog_entry_page($page);
    theme_unilearn_about_page($page);
    theme_unilearn_events_page($page);
    theme_unilearn_contact_page($page);
    theme_unilearn_event_detail_menu($page);
    theme_unilearn_moremenu_active_fix($page);
    theme_unilearn_header_tweaks($page);
    theme_unilearn_frontpage($page);
}

/**
 * HP8 + HP14: header tweaks shared by every page.
 *
 * - HP8: guests see a "SIGN IN" button (CSS section 35 draws the button, JS changes the "Log in" text).
 * - HR7: below 992px the light/dark switch moves to the end of the mobile menu.
 * - HP14 + HQ5: core/moremenu only measures the primary menu on page load / window resize, so the
 *   last item ("Contact") wraps to a second line when web fonts load late or the header becomes sticky.
 *   Re-dispatch a resize event when fonts are ready, when the menu container changes width or the menu
 *   wraps, so core recalculates (overflowing items go into "More").
 *
 * @param moodle_page $page
 */
function theme_unilearn_header_tweaks(moodle_page $page): void {
    $signin = json_encode(get_string('home_signin', 'theme_unilearn'));
    $colormode = json_encode(get_string('drawer_colormode', 'theme_unilearn'));
    $page->requires->js_init_code(<<<JS
(function() {
    document.querySelectorAll('.usermenu .login a').forEach(function(a) {
        a.textContent = {$signin};
    });
    // HR7: below 992px the right part of the header is hidden, so move Moon's light/dark switch to the end
    // of the mobile menu (the element itself is moved, not cloned, to keep Moon's handlers); >= 992px puts it back.
    var mode = document.querySelector('#usernavigation .moon-color-mode');
    var drawer = document.querySelector('.drawer-primary .drawercontent');
    if (mode && drawer && window.matchMedia) {
        var home = mode.parentNode;
        var next = mode.nextSibling;
        var row = document.createElement('div');
        row.className = 'ul-drawer-colormode';
        var label = document.createElement('span');
        label.textContent = {$colormode};
        row.appendChild(label);
        row.addEventListener('click', function(e) {
            var input = mode.querySelector('input');
            if (input && !mode.contains(e.target)) {
                input.click();
            }
        });
        drawer.appendChild(row);
        var mq = window.matchMedia('(max-width: 991.98px)');
        var place = function() {
            if (mq.matches) {
                row.appendChild(mode);
            } else if (mode.parentNode !== home) {
                home.insertBefore(mode, next);
            }
        };
        if (mq.addEventListener) {
            mq.addEventListener('change', place);
        } else {
            mq.addListener(place);
        }
        place();
    }
    var timer = null;
    var relayout = function() {
        clearTimeout(timer);
        timer = setTimeout(function() {
            window.dispatchEvent(new Event('resize'));
        }, 80);
    };
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(relayout);
    }
    window.addEventListener('load', relayout);
    // HQ5: on scroll the header becomes sticky and the menu container changes width without a window
    // resize, so core does not recalculate. Watch the menu container width to recalculate.
    if ('ResizeObserver' in window) {
        document.querySelectorAll('nav.moremenu').forEach(function(menu) {
            var box = menu.closest('.primary-navigation') || menu.parentElement;
            var last = 0;
            new ResizeObserver(function(entries) {
                var w = Math.round(entries[0].contentRect.width);
                if (Math.abs(w - last) > 1) {
                    last = w;
                    relayout();
                }
            }).observe(box.parentElement || box);
        });
        // A wrapped menu (taller than one row) is also a signal to recalculate.
        document.querySelectorAll('nav.moremenu > ul').forEach(function(ul) {
            new ResizeObserver(function() {
                var first = ul.firstElementChild;
                if (first && ul.offsetHeight > first.offsetHeight * 1.5) {
                    relayout();
                }
            }).observe(ul);
        });
    }
})();
JS
    , true);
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
    $page->requires->js_init_code(theme_unilearn_frontpage_js(), true);
}

/**
 * Homepage JS (see theme_unilearn_frontpage).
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
        if (cls) {
            svg.setAttribute('class', cls);
        }
        paths.forEach(function(p) {
            var path = document.createElementNS(ns, 'path');
            path.setAttribute('d', p.d);
            path.setAttribute('fill', 'none');
            path.setAttribute('stroke', p.stroke || 'currentColor');
            path.setAttribute('stroke-width', p.width || '3');
            path.setAttribute('stroke-linecap', 'round');
            path.setAttribute('stroke-linejoin', p.join || 'round');
            svg.appendChild(path);
        });
        return svg;
    };

    // HP1: [section, highlighted phrase, word with curved stroke] – case-insensitive match.
    var accents = [
        ['#as-660102ea62207012355371', 'skills', 'skills'],
        ['#as-660256e537a4241201385', 'Categories', 'Categories'],
        ['#as-6605c9023d829878765191', 'Courses', 'Courses'],
        ['#as-66070fe8378bcc59873633', "We've Got Answers!", "We've"],
        ['#as-6608971b5432a419105383', 'Start Learning', 'Start']
    ];
    accents.forEach(function(a) {
        var h = document.querySelector(a[0] + ' .heading');
        if (!h || h.querySelector('.ul-accent')) {
            return;
        }
        var walker = document.createTreeWalker(h, NodeFilter.SHOW_TEXT);
        var node;
        while ((node = walker.nextNode())) {
            var at = node.nodeValue.toLowerCase().lastIndexOf(a[1].toLowerCase());
            if (at === -1) {
                continue;
            }
            var phrase = node.nodeValue.substr(at, a[1].length);
            var after = node.splitText(at);
            after.nodeValue = after.nodeValue.substr(a[1].length);
            var accent = document.createElement('span');
            accent.className = 'ul-accent';
            var word = document.createElement('span');
            word.className = 'ul-swoosh';
            word.textContent = phrase.substr(0, a[2].length);
            word.appendChild(makeSvg('0 0 94 13', [{d: 'M2 9.4C27 5.4 58.6 .5 92 2.4', width: '4'}]));
            accent.appendChild(word);
            accent.appendChild(document.createTextNode(phrase.substr(a[2].length)));
            node.parentNode.insertBefore(accent, after);
            break;
        }
    });

    // HP4: pink zigzag left of the heading, orange curved line right of the course grid.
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

    // HT6: homepage motion. Everything below is skipped when the user prefers reduced motion.
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !('IntersectionObserver' in window)) {
        return;
    }
    document.documentElement.classList.add('ul-motion');

    // Hero: label, title, text and button fade up one after another as soon as the page loads.
    var heroCol = document.querySelector('#as-660102ea62207012355371 .moon-column.col-lg-8');
    if (heroCol) {
        heroCol.classList.add('ul-moon-off');
        var seq = heroCol.querySelectorAll('.heading-meta, h1.heading, .moon-text, .moon-button');
        seq.forEach(function(el, i) {
            el.classList.add('ul-seq');
            el.style.animationDelay = (150 + i * 120) + 'ms';
        });
    }

    // "30+ Top Class Courses" pill: the number counts up when it comes into view.
    var countUp = function(el) {
        var raw = el.getAttribute('data-ul-count');
        var m = raw.match(/^(\D*)([\d.,]+)(.*)$/);
        if (!m) {
            return;
        }
        var target = parseFloat(m[2].replace(/,/g, ''));
        var start = null;
        var frame = function(t) {
            if (start === null) {
                start = t;
            }
            var p = Math.min((t - start) / 1400, 1);
            el.textContent = m[1] + Math.round(target * (1 - Math.pow(1 - p, 3))) + m[3];
            if (p < 1) {
                requestAnimationFrame(frame);
            } else {
                el.textContent = raw;
            }
        };
        requestAnimationFrame(frame);
    };
    var counters = [];
    var pillSel = '#page-content .moon-section :is(li, span, div)';
    document.querySelectorAll(pillSel).forEach(function(el) {
        if (el.children.length === 0 && /^\s*\d+\+\s/.test(el.textContent)) {
            el.setAttribute('data-ul-count', el.textContent.trim());
            el.textContent = el.textContent.trim().replace(/^\d+/, '0');
            counters.push(el);
        }
    });

    // Groups that appear one card after another. Moon's own animation on their wrapper is switched off so the
    // cards are not animated twice.
    var groups = [
        ['#as-6601fb9ea4988876502893 .uk-slider-items > *', 80, 0],
        ['#as-660256e537a4241201385 .card', 100, 0],
        ['.ul-featured__card', 100, 3],
        ['#as-660607c601414465154138 .card.rounded-custom', 100, 3],
        ['#as-66070fe8378bcc59873633 .accordion-item', 80, 0]
    ];
    var targets = [];
    groups.forEach(function(g) {
        document.querySelectorAll(g[0]).forEach(function(el, i) {
            var wrap = el.parentElement && el.parentElement.closest('.animate__animated, [data-animation]');
            if (wrap && wrap.closest('.moon-section') === el.closest('.moon-section')) {
                wrap.classList.add('ul-moon-off');
            }
            el.classList.add('ul-reveal');
            el.style.transitionDelay = ((g[2] ? i % g[2] : i) * g[1]) + 'ms';
            targets.push(el);
        });
    });
    // Section titles without a Moon animation (e.g. "Our Trusted Partners").
    document.querySelectorAll('#page-content .moon-section .moon-heading').forEach(function(el) {
        if (!el.closest('.animate__animated, [data-animation], .ul-moon-off, .ul-reveal')
                && !el.closest('#as-660102ea62207012355371')) {
            el.classList.add('ul-reveal');
            targets.push(el);
        }
    });

    // Decorations: the sun turns slowly, the star twinkles, the other shapes float gently.
    var n = 0;
    document.querySelectorAll('#page-content .moon-section .moon-image img').forEach(function(img) {
        var src = decodeURIComponent(img.getAttribute('src') || '');
        if (!/\/(Sun|star|Ellipse[^/]*|Triangular[^/]*|Wave[^/]*|Group \d+)\.png$/i.test(src)) {
            return;
        }
        img.classList.add('ul-deco');
        if (/Sun\.png$/i.test(src)) {
            img.classList.add('ul-spin');
        } else if (/star\.png$/i.test(src)) {
            img.classList.add('ul-twinkle');
        } else {
            img.classList.add('ul-float');
            if (n % 2) {
                img.classList.add('ul-float--alt');
            }
            if (n % 3 === 2) {
                img.classList.add('ul-float--slow');
            }
            img.style.animationDelay = (-1.3 * n) + 's';
            n++;
        }
    });
    document.querySelectorAll('.ul-hp-shape').forEach(function(svg, i) {
        svg.classList.add('ul-float');
        svg.style.animationDelay = (-2 * i) + 's';
    });

    var io = new IntersectionObserver(function(entries) {
        entries.forEach(function(e) {
            if (!e.isIntersecting) {
                return;
            }
            e.target.classList.add('is-in');
            if (e.target.hasAttribute('data-ul-count')) {
                countUp(e.target);
            }
            io.unobserve(e.target);
        });
    }, {threshold: .15, rootMargin: '0px 0px -40px 0px'});
    targets.forEach(function(el) {
        io.observe(el);
    });
    counters.forEach(function(el) {
        io.observe(el);
    });
    // Curved strokes draw in once they are mostly visible.
    var swooshIo = new IntersectionObserver(function(entries) {
        entries.forEach(function(e) {
            if (e.isIntersecting) {
                e.target.classList.add('is-in');
                swooshIo.unobserve(e.target);
            }
        });
    }, {threshold: .6});
    document.querySelectorAll('.ul-swoosh').forEach(function(el) {
        swooshIo.observe(el);
    });
})();
JS;
}

/**
 * Fix the wrong highlighted item in the primary menu (a core/moremenu bug).
 *
 * When the menu runs out of space, Moodle moves items into the "More" button. If the current item is moved there,
 * core wants to highlight "More" but picks the FIRST dropdown toggle of the menu instead
 * (menu.querySelector('[data-bs-toggle="dropdown"]')), e.g. "Home ▾" / "Pages ▾". This JS
 * recalculates after every menu change: a dropdown toggle is highlighted only if it contains the current item.
 *
 * @param moodle_page $page
 */
function theme_unilearn_moremenu_active_fix(moodle_page $page): void {
    $page->requires->js_amd_inline(<<<'JS'
(function() {
    var sel = '[data-bs-toggle="dropdown"]';
    var isCurrent = function(root) {
        return !!root.querySelector('.dropdown-item.active, .dropdown-item[aria-current="true"],' +
            ' .nav-link.active, [data-region="moredropdown"] [aria-current="true"]');
    };
    var fix = function(menu) {
        var nav = menu.querySelector(':scope > ul');
        if (!nav) {
            return;
        }
        Array.prototype.forEach.call(nav.children, function(li) {
            if (!li.classList.contains('dropdown')) {
                return;
            }
            var toggle = li.querySelector(':scope > ' + sel);
            var menuel = li.querySelector(':scope > .dropdown-menu');
            if (!toggle || !menuel) {
                return;
            }
            var on = isCurrent(menuel);
            toggle.classList.toggle('active', on);
            if (on) {
                toggle.setAttribute('aria-current', 'true');
            } else {
                toggle.removeAttribute('aria-current');
            }
        });
    };
    var init = function() {
        document.querySelectorAll('nav.moremenu').forEach(function(menu) {
            fix(menu);
            new MutationObserver(function() {
                fix(menu);
            }).observe(menu, {childList: true, subtree: true});
        });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    window.addEventListener('load', function() {
        document.querySelectorAll('nav.moremenu').forEach(fix);
    });
})();
JS
    );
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
    $page->requires->js_init_code(theme_unilearn_about_motion_js(), true);
}

/**
 * EF1–EF6. About Us page effects: fade in on scroll, counters, gently floating decorations,
 * self-drawing underline, highlighted Popular pricing card. Disabled when the user prefers reduced motion.
 *
 * @return string
 */
function theme_unilearn_about_motion_js(): string {
    return <<<'JS'
(function() {
    var root = document.documentElement;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var canObserve = 'IntersectionObserver' in window;

    // EF4 / AF1 / AD4: "We've Got Answers!" in purple, curved stroke under "We" as in the design.
    var key = "We've Got Answers!";
    document.querySelectorAll('.moon-section h2.heading').forEach(function(h) {
        if (h.querySelector('.ul-swoosh') || h.textContent.indexOf(key) === -1) {
            return;
        }
        h.textContent = h.textContent.replace(key, '');
        var accent = document.createElement('span');
        accent.className = 'ul-accent';
        var word = document.createElement('span');
        word.className = 'ul-swoosh';
        word.textContent = "We've";
        // AD4: curved stroke drawn with SVG (always sharp), only under "We" as in the design (Path 351 image).
        var ns = 'http://www.w3.org/2000/svg';
        var svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('viewBox', '0 0 94 13');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        var path = document.createElementNS(ns, 'path');
        path.setAttribute('d', 'M2 9.4C27 5.4 58.6 .5 92 2.4');
        path.setAttribute('fill', 'none');
        path.setAttribute('stroke', 'currentColor');
        path.setAttribute('stroke-width', '4');
        path.setAttribute('stroke-linecap', 'round');
        svg.appendChild(path);
        word.appendChild(svg);
        accent.appendChild(word);
        accent.appendChild(document.createTextNode(key.replace("We've", '')));
        h.appendChild(accent);
    });

    if (reduce || !canObserve) {
        return;
    }
    root.classList.add('ul-motion');

    // EF1: mark elements that fade in (theme blocks; homepage sections already have Moon animations).
    var groups = [
        ['.ul-about-stat', 100],
        ['.ul-about-instructors .ul-about-head', 0],
        ['.ul-instructor', 100],
        ['.ul-about-pricing .ul-about-head', 0],
        ['.ul-plan', 100]
    ];
    var targets = [];
    groups.forEach(function(g) {
        document.querySelectorAll(g[0]).forEach(function(el, i) {
            el.classList.add('ul-reveal');
            el.style.transitionDelay = (i * g[1]) + 'ms';
            targets.push(el);
        });
    });

    // EF3: gently floating decorations (theme images + decoration images in homepage sections).
    var shapeRe = /(Ellipse|Wave|Group%20(6787|5358)|Group (6787|5358)|Triangular|star\.png|Sun\.png|shape-)/;
    var n = 0;
    document.querySelectorAll('img.ul-shape, .moon-section .moon-image img').forEach(function(img) {
        if (!shapeRe.test(img.getAttribute('src') || '')) {
            return;
        }
        img.classList.add('ul-float');
        if (n % 2) { img.classList.add('ul-float--alt'); }
        if (n % 3 === 2) { img.classList.add('ul-float--slow'); }
        img.style.animationDelay = (-1.3 * n) + 's';
        n++;
    });

    // EF2: counting statistics.
    function countUp(el) {
        var raw = el.getAttribute('data-ul-count') || el.textContent;
        var m = raw.match(/^(\D*)([\d.,]+)(.*)$/);
        if (!m) { return; }
        var target = parseFloat(m[2].replace(/,/g, ''));
        var decimals = (m[2].split('.')[1] || '').length;
        var start = null, duration = 1400;
        function frame(t) {
            if (start === null) { start = t; }
            var p = Math.min((t - start) / duration, 1);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = m[1] + (target * eased).toFixed(decimals) + m[3];
            if (p < 1) { requestAnimationFrame(frame); } else { el.textContent = raw; }
        }
        requestAnimationFrame(frame);
    }
    var counters = document.querySelectorAll('[data-ul-count]');
    counters.forEach(function(el) {
        var raw = el.getAttribute('data-ul-count');
        var m = raw.match(/^(\D*)([\d.,]+)(.*)$/);
        if (m) { el.textContent = m[1] + (0).toFixed((m[2].split('.')[1] || '').length) + m[3]; }
    });

    var io = new IntersectionObserver(function(entries) {
        entries.forEach(function(e) {
            if (!e.isIntersecting) { return; }
            var el = e.target;
            el.classList.add('is-in');
            if (el.hasAttribute('data-ul-count')) { countUp(el); }
            io.unobserve(el);
        });
    }, {threshold: 0.15, rootMargin: '0px 0px -40px 0px'});

    targets.forEach(function(el) { io.observe(el); });
    counters.forEach(function(el) { io.observe(el); });
    document.querySelectorAll('.ul-swoosh').forEach(function(el) { io.observe(el); });
})();
JS;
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

    // BE9: "Other posts" cards fade up one after another when they come into view (section 25 .ul-reveal).
    $page->requires->js_init_code(<<<'JS'
(function() {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !('IntersectionObserver' in window)) {
        return;
    }
    document.documentElement.classList.add('ul-motion');
    var io = new IntersectionObserver(function(entries) {
        entries.forEach(function(e) {
            if (e.isIntersecting) {
                e.target.classList.add('is-in');
                io.unobserve(e.target);
            }
        });
    }, {threshold: .15});
    var items = document.querySelectorAll('.ul-blog-related .ul-event-related-head, .ul-blog-related-grid > *');
    items.forEach(function(el, i) {
        el.classList.add('ul-reveal');
        el.style.transitionDelay = (i ? ((i - 1) % 3) * 100 : 0) + 'ms';
        io.observe(el);
    });
})();
JS, true);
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
 * C6. The single section page (course/section.php) also gets the course secondary menu, like the Course page.
 * Core disables the secondary menu here; page_init runs before Moodle builds the layout, so re-enable it here.
 *
 * @param moodle_page $page
 */
function theme_unilearn_section_page_secondary_nav(moodle_page $page): void {
    if (during_initial_install() || $page->pagelayout !== 'course') {
        return;
    }
    if (strpos((string) $page->pagetype, 'course-view-section-') === 0) {
        $page->set_secondary_navigation(true);
    }
}

/**
 * G5/C2. Move the Edit mode switch (floating at the bottom left) into the header, next to the light/dark switch,
 * on wide screens (>= 992px, when the header shows the user area). Narrow screens keep the floating
 * switch (CSS puts it bottom right).
 * The element itself is moved, so the switch's (React) events are kept.
 *
 * @param moodle_page $page
 */
function theme_unilearn_editmode_switch_in_header(moodle_page $page): void {
    $js = <<<'JS'
(function() {
    var form = document.querySelector('.editmode-switch-form');
    var nav = document.getElementById('usernavigation');
    if (!form || !nav || !window.matchMedia) {
        return;
    }
    var home = form.parentNode;
    var mq = window.matchMedia('(min-width: 992px)');
    var place = function() {
        if (mq.matches) {
            // LX3: always before the user menu; before the light/dark switch when it is already a direct
            // child of the user area (it can be added or moved later, so never rely on it alone).
            var mode = nav.querySelector(':scope > .moon-color-mode');
            var anchor = mode || nav.querySelector(':scope > .usermenu-container');
            nav.insertBefore(form, anchor);
            form.classList.add('ul-in-header');
        } else if (form.parentNode !== home) {
            home.appendChild(form);
            form.classList.remove('ul-in-header');
        }
    };
    place();
    if (mq.addEventListener) {
        mq.addEventListener('change', place);
    }
})();
JS;
    $page->requires->js_init_code($js, true);
}

/**
 * Switch management pages to the "admin" layout, like the Edit course settings page: no banner/
 * breadcrumb, secondary menu at the top.
 *
 * - Courses: every page of the course secondary menu (Settings, Participants, Grades, Activities and the
 *   items under More). The "Course" tab (course/view.php) is unchanged.
 * - QL1: the same for the site home course ("Site home settings": Settings, Participants, Reports,
 *   Question banks, Course reuse, Switch role to...). Only pages that are a tab of its secondary menu,
 *   or site reports, are changed, so public site pages (calendar, blogs, files...) keep their banner.
 * - QL2: site administration pages that use the "report" layout (Cohorts, site reports...).
 * - QL3: question banks and the content bank, which have no secondary menu of their own.
 *
 * page_init is called inside $OUTPUT->header() just before Moodle fixes the body classes and picks
 * the layout file, so changing the layout here is safe. Activity pages (lessons, quizzes...) have
 * a module context and only switch for the non-first tabs of their secondary menu.
 *
 * @param moodle_page $page
 */
function theme_unilearn_use_admin_layout_for_course_pages(moodle_page $page): void {
    // Only change "in course" layouts; leave course, mypublic, popup, embedded... unchanged.
    $sourcelayouts = ['incourse', 'report', 'standard', 'base'];
    // Pages in a course context still keep the banner + breadcrumb.
    $excludedpaths = [
        '/course/view.php',     // Tab "Course".
        '/course/section.php',  // Single section page of a course (part of the Course tab).
        '/enrol/index.php',     // Enrolment page for users not yet enrolled.
    ];
    // QL3: management pages without a secondary menu.
    $managementpaths = [
        '/question/banks.php',
        '/contentbank/index.php',
        '/contentbank/view.php',
        '/contentbank/edit.php',
    ];

    if (during_initial_install() || !in_array($page->pagelayout, $sourcelayouts, true) || !$page->has_set_url()) {
        return;
    }
    $context = $page->context;

    foreach ($managementpaths as $path) {
        if ($page->url->compare(new moodle_url($path), URL_MATCH_BASE)) {
            $page->set_pagelayout('admin');
            return;
        }
    }
    if (!$page->has_secondary_navigation()) {
        return;
    }

    // F3. Activity pages: only the first tab (the activity page itself, e.g. "Forum") keeps the banner.
    // The other tabs of the secondary menu (Reports, Subscriptions, Advanced grading, Logs, Backup...)
    // use the "admin" layout like the Settings tab. Learner-facing pages (discussions, attempts...) are not
    // in the secondary menu, so no tab is selected -> unchanged.
    if ($context->contextlevel == CONTEXT_MODULE) {
        $secondarynav = $page->secondarynav;
        $secondarynav->initialise();
        $active = $secondarynav->find_active_node();
        if ($active && $active->key !== 'modulepage') {
            $page->set_pagelayout('admin');
        }
        return;
    }

    // QL2: site administration pages in the "report" layout.
    if ($context->contextlevel == CONTEXT_SYSTEM) {
        if ($page->pagelayout === 'report') {
            $page->set_pagelayout('admin');
        }
        return;
    }

    if ($context->contextlevel != CONTEXT_COURSE) {
        return;
    }
    foreach ($excludedpaths as $path) {
        if ($page->url->compare(new moodle_url($path), URL_MATCH_BASE)) {
            return;
        }
    }

    // QL1: site home course - only its management pages (a selected tab of the secondary menu, or a report).
    if ($context->instanceid == SITEID) {
        // Switch role and the "Site home settings" overview (/course/admin.php, routed as /course/1/manage)
        // have no selected tab of their own.
        $path = $page->url->get_path();
        $isoverview = preg_match('~/course/(switchrole|admin)\.php$|/course/\d+/manage$~', $path);
        if ($page->pagelayout !== 'report' && !$isoverview) {
            $secondarynav = $page->secondarynav;
            $secondarynav->initialise();
            if (!$secondarynav->find_active_node()) {
                return;
            }
        }
    }
    $page->set_pagelayout('admin');
}

/**
 * UM2. Show the email of the logged in user in the identity card at the top of the user menu
 * (template theme_unilearn/core/user_action_menu_items). The user menu context has no email,
 * so it is filled in here for the user's own menu only.
 *
 * @param moodle_page $page
 */
function theme_unilearn_usermenu_email(moodle_page $page): void {
    global $USER;

    if (during_initial_install() || !isloggedin() || isguestuser() || empty($USER->email)) {
        return;
    }
    $email = json_encode((string) $USER->email, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $js = "(function() {
    var el = document.querySelector('[data-region=\"ul-usermenu-email\"]');
    if (el) {
        el.textContent = {$email};
        el.title = {$email};
    }
})();";
    $page->requires->js_init_code($js, true);
}

function theme_unilearn_get_main_scss_content($theme) {
    global $CFG;
    $scss = theme_unilearn_get_moon_scss_variables();
    $scss .= file_get_contents($CFG->dirroot . '/theme/moon/scss/style.scss');

    $version = $CFG->branch;
    if(isset($version)){
        if ($version >= 500) {
            $scss .= '@import "utility";';
        }else{
            $scss .= '@import "utility4x";';
        }
    }

    $scss .= file_get_contents($CFG->dirroot . '/theme/unilearn/scss/style.scss');

    return $scss;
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

function theme_unilearn_is_course_index() {
    global $SCRIPT;

    // KC6: /course/ and /course/index.php without a category both show the grouped category list
    // (collapsible bars). The flat, paginated card list is used once a category is chosen.
    // Before, only URLs containing "/course/index.php" got the flat list, so the menu link "/course/"
    // and "/course/index.php" showed two different pages.
    return $SCRIPT === '/course/index.php' && optional_param('categoryid', 0, PARAM_INT) > 0;
}

function theme_unilearn_get_setting($setting, $format = false) {
    global $CFG;
    require_once($CFG->dirroot . '/lib/weblib.php');
    static $theme;
    if (empty($theme)) {
        $theme = theme_config::load('unilearn');
    }
    if (empty($theme->settings->$setting)) {
        return false;
    } else if (!$format) {
        return $theme->settings->$setting;
    } else if ($format === 'format_text') {
        return format_text($theme->settings->$setting, FORMAT_PLAIN);
    } else if ($format === 'format_html') {
        return format_text($theme->settings->$setting, FORMAT_HTML, array('trusted' => true, 'noclean' => true));
    } else {
        return format_string($theme->settings->$setting);
    }
}

function theme_unilearn_get_courseprice($courseid) {
    global $DB;
    $usedpayment = '';
    $result = new stdClass;
    $result->hascourseprice = FALSE;
    $result->courseprice = 0;

    $enrol_methods = $DB->get_records( 'enrol', array( 'courseid' => $courseid, 'status' => ENROL_INSTANCE_ENABLED ), '', 'id, enrol, name, sortorder' );
    foreach ($enrol_methods as $method) {
        if (in_array($method->enrol, array('paypal', 'fee', 'stripepayment'))) {
            $result->hascourseprice = TRUE;
            $usedpayment = $method->enrol;
        }
    }
    if ($result->hascourseprice) {
        $result->courseprice = $DB->get_record_sql(
            'SELECT cost, currency FROM {enrol} WHERE courseid = ? AND enrol = ?',
            array($courseid, $usedpayment),
            IGNORE_MULTIPLE
        );
    }
    return $result;
}
/**
 * total student (role = student) 1 course.
 *
 * @param int $courseid
 * @return int
 */
function theme_unilearn_count_students($courseid) {
    global $DB;

    $sql = "SELECT COUNT(*)
              FROM {role_assignments} ra
              JOIN {context} ctx ON ra.contextid = ctx.id
             WHERE ctx.contextlevel = 50
               AND ctx.instanceid = :courseid
               AND ra.roleid = 5"; // 5 = student

    return $DB->count_records_sql($sql, ['courseid' => $courseid]);
}

function theme_unilearn_course_sections(int $courseid): int {
    global $DB;

    if ($courseid <= 0) {
        throw new coding_exception('Invalid course id');
    }
    $count = $DB->count_records('course_sections', ['course' => $courseid]);

    return $count;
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
