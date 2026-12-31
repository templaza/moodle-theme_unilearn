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

use local_moon\kit\palette as moon_palette;
use local_moon\library\framework;
use local_moon\library\helper\registry;

/**
 * Main colour of the settings page for everything that UniLearn paints in its violet.
 *
 * The design holds its colours in scss/_tokens.scss, in scss/_moodle-ui.scss and in the layouts, so a new main colour reached
 * the buttons of Bootstrap only. Here every colour of the design gets its counterpart for the new main colour, with the rules of
 * the Moon theme kit ({@see \local_moon\kit\palette}): it moves to the new hue and keeps its luminance. As long as the site keeps
 * the main colour of moon/presets/default.json, every text comes back unchanged.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license   https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */
class palette {
    /** @var string Main colour of the design, as in moon/presets/default.json. */
    private const MAIN = '#4a1bb8';

    /** @var string Ground of most buttons in the design. */
    private const BUTTON = '#5b2bd6';

    /** @var string The darker step of the main colour. */
    private const DARKER = '#3b1693';

    /** @var string Soft ground that Bootstrap makes of the main colour for the dark mode. */
    private const SUBTLE = '#0f0525';

    /** @var string The main colour in words on a light ground. */
    private const WORDS = '#5422c5';

    /** @var string Soft ground of labels, hovered rows and the like. */
    private const SOFT = '#f3efff';

    /** @var string Shipped value of the field "Indigo". */
    private const INDIGO = '#6610f2';

    /** @var string Main colour that UniLearn 1.0.0 saved for every site, although its pages were violet. Nobody chose it. */
    private const UNCHOSEN = '#6ecdfc';

    /**
     * Colours of the design by the name that tells the palette of Moon how to move them: the main colour as text, lighter and
     * darker steps of it, grounds and lines, texts; "dm" is the dark mode. A colour that is not listed never changes.
     *
     * @var array<string, string[]>
     */
    private const COLOURS = [
        'tk-main-text' => [self::MAIN, self::WORDS],
        'tk-brand-hover' => ['#3b1693', '#6d41e6', '#6a3fe0', '#6d3de8'],
        'tk-ground' => [
            '#1d0061', '#1f0a5c', '#250e5c', '#0a0628', '#2a1683', '#14205e', '#8f6cf0', '#c9a6ec',
            self::SOFT, '#f4f1ff', '#ede7ff', '#e8e0ff', '#e4ddf3', '#f8f6fb', '#faf8ff', '#faf8fd', '#f7f5fb', '#f1ecfb',
            '#efeaf8', '#f1eef7', '#e9e7ee', '#ece8f4', '#eeeaf4', '#ece9f2', '#e6e3ee', '#e6e1ef', '#ddd9e3', '#dcdae0', '#d3cce2',
        ],
        'tk-word-muted' => ['#18171c', '#241f33', '#3c3350', '#77708a', '#6b6880', '#9a97a3'],
        'tk-dm-ground' => [
            '#17141f', '#1e1a29', '#262136', '#302a44', '#110f17', '#151121', '#241e37', '#1a1724',
            '#3a2a6e', '#2a2048', '#221a3a', '#2f1380', '#1d1260', '#101845', self::SUBTLE,
        ],
        'tk-dm-word-muted' => [
            '#c9b8ff', '#e2d9ff', '#d9ccff', '#ddd0ff', '#cbbcff', '#b69cff', '#ece6ff', '#eeebf6', '#a9a3bc',
        ],
    ];

    /** @var array<string, string> Colours in the settings of 1.0.0 => the ones that took their place. */
    private const FORMER = ['#7383f8' => '#4a1bb8', '#4c57a3' => '#6a3fe0', '#6ecdfc' => '#c9b8ff', '#ade3fd' => '#e2d9ff'];

    /** @var string[] Further colours of the drawings behind the banner and the first section of the home page. */
    private const DRAWN = ['#2a1f66', '#4b36c9', '#7c5cff', '#3b82f6'];

    /** @var array<string, string>|null Colours of the design => colours for this site; empty while the main colour is the shipped one. */
    private static ?array $map = null;

    /**
     * SCSS of the theme in the colours of the site.
     *
     * @param string $scss
     * @return string
     */
    public static function scss(string $scss): string {
        $params = framework::get_theme()->get_params();
        $dark = self::chosen($params, 'dark');
        if ($dark !== '') {
            // Buttons of the dark mode, for a site with a main colour of its own there.
            $buttons = self::for_colours($dark, '');
            $scss = preg_replace_callback(
                '/^(\$moon-dark-brand[\w-]*:\s*)(#[0-9a-f]{6})/mi',
                fn(array $m): string => $m[1] . ($buttons[strtolower($m[2])] ?? $m[2]),
                $scss
            );
        }
        return self::recolour($scss, self::map());
    }

    /**
     * SCSS that gives Bootstrap the main colour of the design tokens, which is readable under white words.
     *
     * @return string empty while the main colour is the shipped one
     */
    public static function primary(): string {
        $main = self::map()[self::MAIN] ?? self::MAIN;
        return $main === self::MAIN ? '' : '$primary: ' . $main . ";\n";
    }

    /**
     * Rules for the places that take their colour from Bootstrap or from another field of the settings page.
     *
     * @return string empty while the main colour is the shipped one
     */
    public static function rules(): string {
        $params = framework::get_theme()->get_params();
        $light = self::map()[self::BUTTON] ?? self::BUTTON;
        $out = '';
        if ($light !== self::BUTTON && strtolower((string) $params->get('theme_indigo', self::INDIGO)) === self::INDIGO) {
            // The buttons of the events are painted in the indigo of the settings.
            $out .= ".moon-event-btn:not(:hover, :focus-visible) { background-color: {$light}; }\n";
        }
        $dark = self::chosen($params, 'dark');
        if ($dark !== '') {
            $dark = self::for_colours($dark, '')[self::BUTTON];
            $out .= "html[data-bs-theme=\"dark\"] {\n"
                . "    .form-check-input:checked { border-color: {$dark}; background-color: {$dark}; }\n"
                . "    .moon-event-btn, .calendarmonth .today .day-number-circle { background-color: {$dark}; }\n"
                . "    #page-blog-index div[role=\"main\"] .addbloglink a { background-color: {$dark} !important; }\n"
                . '    --bs-primary-bg-subtle: ' . self::map()[self::SUBTLE] . ";\n}\n";
        }
        return $out;
    }

    /**
     * Styles that Moon writes for the settings and the layout of a page, in the colours of the site. The drawings of the theme that
     * lie behind a section are written into the styles, because a file cannot follow a setting; pictures of the site stay.
     *
     * @param string $css
     * @return string
     */
    public static function css(string $css): string {
        $map = self::map();
        if (!$map) {
            return $css;
        }
        $params = framework::get_theme()->get_params();
        $light = self::drawn(self::chosen($params, 'light'));
        $dark = self::drawn(self::chosen($params, 'dark'));
        $own = '';
        $css = preg_replace_callback(
            '~([^{}]+)(\{[^{}]*)url\((["\']?)[^()"\']*/theme/image\.php[^()"\']*\bunilearn\b[^()"\']*\bdemo(?:/|%2F)([a-z0-9-]+)\3\)~i',
            function (array $m) use ($light, $dark, &$own): string {
                $file = __DIR__ . '/../../pix/demo/' . $m[4] . '.svg';
                if (!is_readable($file)) {
                    return $m[0];
                }
                $url = fn(array $colours): string => 'url("data:image/svg+xml;base64,'
                    . base64_encode(self::recolour(file_get_contents($file), $colours)) . '")';
                if ($dark) {
                    $own .= 'html[data-bs-theme="dark"] :is(' . trim($m[1]) . '){background-image:' . $url($dark) . '}';
                }
                return $light ? $m[1] . $m[2] . $url($light) : $m[0];
            },
            self::recolour($css, $map)
        );
        return $css . $own;
    }

    /**
     * Colours of the drawings for a main colour.
     *
     * @param string $main #rrggbb or empty
     * @return array<string, string>
     */
    private static function drawn(string $main): array {
        return $main === '' ? [] : self::ask(self::moon($main, '', '#ffffff'), ['tk-ground' => self::DRAWN]);
    }

    /**
     * Replace the colours, written as #rrggbb, rgb(), rgba() or as the three numbers of a "-rgb" property.
     *
     * @param string $text
     * @param array<string, string> $map
     * @return string
     */
    private static function recolour(string $text, array $map): string {
        if (!$map) {
            return $text;
        }
        $text = preg_replace_callback(
            '/#[0-9a-f]{6}(?![0-9a-f])/i',
            fn(array $m): string => $map[strtolower($m[0])] ?? $m[0],
            $text
        );
        return preg_replace_callback(
            '/((?:\brgba?\(|-rgb:)\s*)(\d{1,3})(\s*,\s*)(\d{1,3})(\s*,\s*)(\d{1,3})(?!\d)/i',
            function (array $m) use ($map): string {
                $new = $map[sprintf('#%02x%02x%02x', $m[2], $m[4], $m[6])] ?? null;
                if ($new === null) {
                    return $m[0];
                }
                [$red, $green, $blue] = array_map('hexdec', str_split(substr($new, 1), 2));
                return $m[1] . $red . $m[3] . $green . $m[5] . $blue;
            },
            $text
        );
    }

    /**
     * The colours that change on this site.
     *
     * @return array<string, string>
     */
    private static function map(): array {
        if (self::$map === null) {
            $params = framework::get_theme()->get_params();
            self::$map = self::for_colours(self::chosen($params, 'light'), self::chosen($params, 'dark'));
        }
        return self::$map;
    }

    /**
     * All colours of the design for a main colour.
     *
     * @param string $light New main colour as #rrggbb; empty: the one of the design.
     * @param string $dark New main colour of the dark mode; empty: it follows the light one.
     * @return array<string, string>
     */
    public static function for_colours(string $light, string $dark): array {
        if ($light === '' && $dark === '') {
            return [];
        }
        // White words stand on the main colour all over the design, and words in that colour on white and on soft grounds. A light
        // colour is darkened until both are readable; the usual soft ground decides.
        if ($light !== '') {
            $light = self::ask(self::moon($light, '', self::SOFT), ['tk-main-text' => [self::WORDS]])[self::WORDS];
        }
        $map = self::ask(self::moon($light, $dark, '#f8f6fb'), self::COLOURS);
        if ($light !== '') {
            // Buttons have the main colour itself. Under the mouse they get lighter, or darker where white words would fade.
            $map[self::MAIN] = $map[self::BUTTON] = $light;
            foreach (self::COLOURS['tk-brand-hover'] as $colour) {
                $step = $map[$colour];
                $isreadable = self::ask(self::moon($step, '', '#ffffff'), ['tk-main-text' => [self::MAIN]])[self::MAIN] === $step;
                $map[$colour] = $isreadable ? $step : $map[self::DARKER];
            }
            // The ground of the course counts is a little stronger, too strong for a word in a light main colour.
            $map['#ede7ff'] = $map[self::SOFT];
        } else {
            $map[self::BUTTON] = self::BUTTON;
        }
        foreach (self::FORMER as $former => $colour) {
            $map[$former] = $map[$colour];
        }
        return $map;
    }

    /**
     * The palette of Moon for a main colour.
     *
     * @param string $light
     * @param string $dark
     * @param string $page Ground on which the texts have to be readable.
     * @return moon_palette
     */
    private static function moon(string $light, string $dark, string $page): moon_palette {
        $setting = fn(string $one, string $two): array => [
            'theme_primary' => 'custom',
            'theme_primary_custom' => json_encode(['light' => $one ?: self::MAIN, 'dark' => $two ?: self::MAIN]),
        ];
        $brand = '$tk-brand: ' . self::MAIN . ";\n\$tk-page: {$page};\n\$tk-dm-bg: #17141f;\n\$tk-dm-card: #262136;\n";
        return new moon_palette(new registry($setting($light, $dark)), $setting('', ''), $brand);
    }

    /**
     * Ask the palette of Moon for colours.
     *
     * @param moon_palette $palette
     * @param array<string, string[]> $colours Name that tells how a colour moves => colours.
     * @return array<string, string>
     */
    private static function ask(moon_palette $palette, array $colours): array {
        $map = [];
        foreach ($colours as $name => $list) {
            foreach ($list as $colour) {
                $map[$colour] = preg_match('/#[0-9a-f]{6}/i', $palette->apply("\${$name}: {$colour};"), $m) ? $m[0] : $colour;
            }
        }
        return $map;
    }

    /**
     * Main colour that the site has chosen.
     *
     * @param registry $params
     * @param string $mode light or dark
     * @return string #rrggbb, empty while it is the one of the theme
     */
    private static function chosen(registry $params, string $mode): string {
        $name = (string) $params->get('theme_primary', '') ?: 'blue';
        $value = (string) $params->get($name === 'custom' ? 'theme_primary_custom' : 'theme_' . $name, '');
        $value = $value !== '' ? $value : (string) $params->get('theme_blue', '');
        $modes = json_decode($value, true);
        $colour = strtolower(trim((string) (is_array($modes) ? ($modes[$mode] ?? '') : $value)));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $colour, $m)) {
            $colour = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        } else if (preg_match('/^rgba?\(\s*(\d{1,3})[\s,]+(\d{1,3})[\s,]+(\d{1,3})/', $colour, $m)) {
            $colour = sprintf('#%02x%02x%02x', min(255, $m[1]), min(255, $m[2]), min(255, $m[3]));
        }
        // The last two are the defaults of Moon and of UniLearn 1.0.0.
        $isown = preg_match('/^#[0-9a-f]{6}/', $colour) && !in_array(substr($colour, 0, 7), [self::MAIN, '#007bff', self::UNCHOSEN]);
        return $isown ? substr($colour, 0, 7) : '';
    }
}
