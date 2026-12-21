[![Github All Releases](https://img.shields.io/github/downloads/templaza/moodle-theme_unilearn/total.svg)](https://github.com/templaza/moodle-theme_unilearn/releases)
[![GitHub release](https://img.shields.io/github/release/templaza/moodle-theme_unilearn.svg)](https://github.com/templaza/moodle-theme_unilearn/releases)
[![License: GPL v3](https://img.shields.io/badge/License-GPL%20v3-blue.svg)](http://www.gnu.org/licenses/gpl-3.0)

# UniLearn - A Modern Education Theme for Moodle

UniLearn is an education theme for Moodle LMS, built on Boost and the Moon Framework (`local_moon`).

## Features
* Moodle 5 Compatible
* Built for Moodle 4, Moodle 5
* Drag and Drop Layout Builder
* Sub-layouts Builder
* Advanced Responsive Controls
* Advanced Typography Controls
* Unlimited Custom Code
* Logo and Header Options
* Enhanced User Experience
* Import/Export Settings
* Only Enable What You Need
* Social Icons & Share
* Sass ready
* Responsive & Accessible Design
* Refactored Codebase
* RTL Support
* Light & Dark Color Mode
* Transform Color Mode (Light to Dark or Dark to Light)
* SVG Logo Support
* Customize Breakpoint
* Many widgets integrated
* Advanced Custom SCSS & CSS
* Animation Effects
* Cursor Effects

## Requirements
* Moodle: 4.3 or higher (tested on 5.x)
* PHP: 8.1+
* Moon Framework (`local_moon`): 1.0.21 or higher

UniLearn is a child theme of Boost. No other theme is needed.

Images in the demo layouts are lightweight placeholders (`pix/demo`). Replace them with your own images in the Moon layout builder.

## Ready after installation
On a new Moodle site (no courses and no site events yet), installing UniLearn:
* makes UniLearn the site theme and turns off Moodle's own front page lists (the UniLearn home page lists the courses),
* imports the demo content with the demo site settings (see below) on the first page you open after the installation,
* hides the empty default category ("Category 1").

On a site that already has courses, UniLearn only sets the main menu (if the menu is empty); import the demo content yourself if you want it.

## Demo content
Go to **Site administration > Appearance > Themes > UniLearn demo content** and click **Import demo content**,
or run `php theme/unilearn/cli/import_demo.php --settings --theme` (`--help` lists the options).

The import adds 4 course categories, 10 courses with their activities, a demo instructor, 6 blog entries and
9 events. It only adds content: nothing is deleted, and running it again skips what already exists. The demo
images are placeholders of the right size; replace them with your own.

**Remove demo content** on the same page (or `php theme/unilearn/cli/import_demo.php --remove`) deletes the demo
items again and restores the site settings and layouts the import changed. Courses you added to a demo category
are kept, and so is that category.

## Installation
1. Download and install the Moon Framework (`local_moon.zip`) from the [Moon Framework releases page](https://github.com/templaza/moodle-local_moon/releases/latest).
2. Download the latest release of UniLearn (`theme_unilearn.zip`) from the [UniLearn releases page](https://github.com/templaza/moodle-theme_unilearn/releases/latest).
3. Go to your Moodle site and navigate to Site administration > Plugins > Install plugins.
4. Upload the downloaded zip file (`local_moon.zip` and `theme_unilearn.zip`) and follow the on-screen instructions to complete the installation.
5. After installation, go to Site administration > Appearance > Themes > Select theme and choose "UniLearn" as your active theme.
6. You can now start customizing your Moodle site using the Moon Framework's features and options.

## Links
* [Official Website](https://moonframe.work)
* [Documentation](https://docs.moonframe.work)

## Browser Support
| ![Chrome](https://raw.githubusercontent.com/alrra/browser-logos/master/src/chrome/chrome_48x48.png)|![Firefox](https://raw.githubusercontent.com/alrra/browser-logos/master/src/firefox/firefox_48x48.png)|![Edge](https://raw.githubusercontent.com/alrra/browser-logos/master/src/edge/edge_48x48.png)|![Safari](https://raw.githubusercontent.com/alrra/browser-logos/master/src/safari/safari_48x48.png)|
| :---: | :---:	|:---:|:---:|
| &nbsp;&nbsp;Chrome 64+&nbsp;&nbsp; | &nbsp;&nbsp;Firefox 58+&nbsp;&nbsp; | &nbsp;&nbsp;Edge 14+&nbsp;&nbsp; | &nbsp;&nbsp;Safari 10+ &nbsp;&nbsp; |