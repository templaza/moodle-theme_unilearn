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
 * Theme configuration for theme_unilearn.
 *
 * @package   theme_unilearn
 * @author    Moon Framework Team https://moonframe.work
 * @copyright Copyright (C) 2026 MoonFrame.work.
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU/GPLv3 or Later
 */
defined('MOODLE_INTERNAL') || die();
use local_moon\library\helper\utilities;
global $CFG;
$THEME->name = 'unilearn';
$THEME->sheets = [];
$THEME->editor_sheets = [];
$THEME->parents = ['boost', 'moon'];
$THEME->enable_dock = false;
$THEME->yuicssmodules = [];
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->errorrenderer = 'theme_unilearn\\error';
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->scss = function ($theme) {
    return theme_unilearn_get_main_scss_content($theme);
};
$THEME->layouts = utilities::get_layouts($THEME->name);
