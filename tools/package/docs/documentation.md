---
title: "UniLearn – Moodle Theme Documentation"
---

# UniLearn – Moodle Theme Documentation

Thank you for purchasing **UniLearn**, a modern education theme for Moodle built on the **Moon Framework**. This guide covers installation, demo content and the main settings. Online documentation: <https://docs.moonframe.work>.

- Theme version: **{{THEME_RELEASE}}**  ·  Moon Framework (local_moon) version: **{{MOON_RELEASE}}**
- Author: TemPlaza / Moon Framework Team – <https://moonframe.work>

## 1. Requirements

| | Minimum |
|---|---|
| Moodle | 5.1 to 5.3 |
| PHP | The PHP version your Moodle needs (8.2 or higher for Moodle 5.1 and 5.2, 8.3 or higher for Moodle 5.3) |
| Database | MySQL / MariaDB or PostgreSQL (any database Moodle supports) |
| Plugin | Moon Framework `local_moon` {{MOON_RELEASE}} (included in this package) |

UniLearn is a child of Moodle's core **Boost** theme. It does not need any other theme.

## 2. Package contents

```
UniLearn-v{{THEME_RELEASE}}/
├── 1-Plugins/
│   ├── local_moon.zip        Moon Framework (install FIRST)
│   └── theme_unilearn.zip    UniLearn theme
├── 2-Documentation/          This documentation (HTML and Markdown)
├── Licensing.txt
├── Credits.txt
└── Changelog.txt
```

## 3. Installation

> Always back up your site (database and moodledata) before you install or update plugins.

### 3.1 Install the Moon Framework (local_moon)

1. Log in to your Moodle site as an administrator.
2. Go to **Site administration › Plugins › Install plugins**.
3. Upload `1-Plugins/local_moon.zip` and click **Install plugin from the ZIP file**.
4. Check the validation report, click **Continue**, then **Upgrade Moodle database now**.

### 3.2 Install the UniLearn theme

1. Go to **Site administration › Plugins › Install plugins** again.
2. Upload `1-Plugins/theme_unilearn.zip` and finish the installation the same way.

**Without web upload:** extract the zips on the server instead – `moon` goes to `<moodle>/local/moon` and `unilearn` goes to `<moodle>/theme/unilearn` (on Moodle 5.1+ with the `public/` folder: `<moodle>/public/local/moon` and `<moodle>/public/theme/unilearn`). Then open **Site administration › Notifications** to finish.

### 3.3 Open your site

**New Moodle site** (no courses yet): nothing else to do. UniLearn becomes the site theme and, on the first page you open after the installation, it imports the demo content and the demo menus (see 4). Open your home page.

> Moodle 5.3 and later ask every visitor of a new site to log in and turn the Home page off. On a new site UniLearn turns *Force users to log in* off and *Enable Home* on, so visitors see your home page. Change them back in Site administration if your site must stay private.

**Site that already has courses**: UniLearn only sets the main menu if yours is empty and does not add content. Activate the theme, then import the demo content yourself if you want it (section 4):

1. Go to **Site administration › Appearance › Themes**.
2. Click **Use theme** under **Unilearn** and confirm with **Continue**.
3. Go to **Site administration › Development › Purge caches** and click **Purge all caches**.

> If course, category or user themes are allowed (Site administration › Appearance › Themes › Theme settings), a course or user may still use another theme.

## 4. Demo content

UniLearn ships its demo content inside the theme (`theme/unilearn/demo`). On a new site it is imported automatically on the first page after the installation, so you see a real website before you configure anything. On any other site you import it in one step.

| Added | Details |
|---|---|
| Course categories | UX/UI Design, Business, Photoshop, Data Science |
| Courses | 10 courses with a course image, topics and 72 activities (pages, links, forums, assignments), completion tracking and self enrolment |
| Instructor | Demo teacher "Jenny Vu" (cannot log in), teacher in every demo course |
| Blog | 6 blog entries with an image and tags |
| Events | 9 upcoming site events with images, location, seats and phone |
| Demo site settings | Main menu, user menu, "My courses" and site-wide blogs (optional, see below) |
| Front page | Moodle's own front page lists are turned off: the UniLearn home page shows the courses itself (new site only) |

On a new site the empty default category ("Category 1") is also hidden.

### 4.1 Import the demo content

1. Go to **Site administration › Appearance › Themes › UniLearn demo content**.
2. Tick **Also apply the demo site settings** to get the UniLearn menus (your previous values are saved and restored when you remove the demo), and **Make UniLearn the site theme** if needed.
3. Click **Import demo content** and wait for the list of added items.

From the command line (run from the Moodle folder):

```
php theme/unilearn/cli/import_demo.php --settings --theme
php theme/unilearn/cli/import_demo.php --help
```

The import only adds content: nothing on the site is deleted, and running it again skips what already exists. The home page category cards, the course lists and the footer links are pointed at the demo categories automatically.

### 4.2 Remove the demo content

On the same page click **Remove demo content** (or run `php theme/unilearn/cli/import_demo.php --remove`). It deletes the demo courses, categories, events, blog entries and instructor (marked with the ID number / UUID `unilearn-demo-…`), puts the layouts back as they were and restores the site settings the import replaced. Courses you added to a demo category are kept, and so is that category. "Category 1" is shown again.

**Use it as a starting point.** You can also keep the demo items and edit them like any other Moodle course, event or blog entry. **Remove demo content** deletes them even after you have edited or renamed them: copy what you want to keep into a course, category or event of your own first.

**Images:** all demo images are light placeholders of the right size: layout images in `theme/unilearn/pix/demo`, course, event, blog and instructor images in `theme/unilearn/demo/images`. Replace them with your own in the Moon layout builder (widget › Image › Upload), in each course's settings (Course image), in the events and in the blog entries.

## 5. Settings

### 5.1 Theme options panel

Go to **Site administration › Appearance › Themes › Unilearn** (or open `your-site/local/moon/index.php?theme=unilearn`). The Moon panel contains:

- **Basic** – preloader, back to top, color mode (light / dark / auto), favicon and web manifest.
- **Header** – logo, header mode, sticky header, off-canvas menu.
- **Layouts** – the drag-and-drop layout builder for every page type (see 5.3).
- **Theming / Colors / Typography** – colors for light and dark mode, fonts, sizes. To change the main color, open
  **Theming** and set the color that **Primary** points to (Blue). Links, banners, footer and dark mode follow it. A light color
  is made a little darker, so that words on it and in it stay readable. Your logo and your pictures keep their colors.
- **Social profiles, Contact information, Custom code** (CSS, SCSS, JavaScript), **Presets** – import / export of all settings.

Click **Save** at the top right after each change. Full reference: <https://docs.moonframe.work>.

### 5.2 Main menu

UniLearn sets this menu with the demo site settings, or when it is installed and your menu is empty. To change it, go to **Site administration › Appearance › Advanced theme settings › Custom menu items**:

```
Pages
-About Us|/local/moon/page.php?id=about
Courses
-All courses|/course/
-Course search|/course/search.php
Event
-Events|/local/moon/page.php?id=events
-Calendar|/calendar/view.php?view=upcoming
Blog|/blog/
Contact|/local/moon/page.php?id=contact
```

### 5.3 Pages and layouts

| Page | Address | Layout to edit |
|---|---|---|
| Home | `/` | Frontpage |
| About Us | `/local/moon/page.php?id=about` | About |
| Events | `/local/moon/page.php?id=events` | Events |
| Contact | `/local/moon/page.php?id=contact` | Contact |
| Course / category / course page | Moodle pages | Course, Course category, In course |
| Blog entry, Login, Dashboard, Admin, Reports | Moodle pages | Blog entry, Login, Standard, Admin, Report |

To edit a page: theme panel › **Layouts** › choose the layout › edit sections, rows, columns and widgets › **Save**. Header, top bar and footer are **sub-layouts** shared by all pages (Layouts › Sub-layouts).

### 5.4 Logo and favicon

Theme panel › **Header › Logo**: upload the default logo, the logo for dark mode and the mobile logo (SVG supported). Favicon: **Basic › Favicon**.

### 5.5 Homepage widgets

- **Featured courses** – shows the newest courses of the site. To show chosen categories instead, set *Source* to *Category* and pick the categories; also the number of courses and columns.
- **Categories grid** – each card has an image, title, text and link (for example `/course/index.php?categoryid=2`).
- **Testimonials, Partners (image carousel), FAQ (accordion)** – edit the items in the widget.

### 5.6 Contact page

Edit the **Contact** layout: the **Contact info** widget holds e-mail, phone and address (empty fields use the UniLearn defaults) and the **Map** widget holds the address shown on the map. For Google Maps, add your API key in the theme panel (see <https://docs.moonframe.work>).

### 5.7 Events page

The Events page lists upcoming **site** events from the Moodle calendar. Add an event with **Calendar › New event**, type of event *Site*:

- **Event name, Date, Duration** – title and time (start – end).
- **Location** – the venue.
- **Description** – the first image you insert becomes the event image (otherwise the default image of the Events widget is used). Lines such as `Seats: 850` and `Phone: 1-700-345-6789` are shown in the event's info box.

Each event has its own detail page (`/local/moon/event.php?id=…`).

### 5.8 Translation

All texts can be translated with Moodle's language customisation: **Site administration › Language › Language customisation**, components `theme_unilearn` and `local_moon`. Texts typed inside the layout builder are edited in the layout itself. RTL languages are supported.

## 6. Updating

1. Back up your site.
2. Install the new `local_moon.zip` first, then `theme_unilearn.zip` (Install plugins page – Moodle detects the update), or replace the folders on the server.
3. Open **Site administration › Notifications** and purge caches.

Your layouts and settings are kept. Export a preset (theme panel › Presets › Export) before a big update to be safe.

## 7. Troubleshooting

| Problem | Fix |
|---|---|
| "Missing dependency local_moon" | Install `local_moon.zip` first, then the theme. |
| No demo content on a new site | Open any page once after the installation, or import it on *UniLearn demo content* (section 4.1). |
| Demo import stops on a slow server | Run it from the command line (4.1); running it again continues where it stopped. |
| Visitors only see the login page | Site administration › search "forcelogin": turn off *Force users to log in*; on Moodle 5.3+ also turn on *Enable Home* (search "enablemyhome"). |
| The site looks dark | Visitors can switch light/dark mode with the switch in the header. Default: theme panel › Basic › Color mode. |
| Styles look broken after an update | Site administration › Development › **Purge all caches**. |
| Images missing after moving the site | Run *Search and replace* (`/admin/tool/replace/index.php`) from the old URL to the new one, then purge caches. |
| Site in a subfolder (`https://example.com/moodle`) | Supported; purge caches after setting `$CFG->wwwroot`. |
| Upload of the zip fails | Increase `upload_max_filesize` and `post_max_size` in php.ini (at least 32M) or extract the zip on the server (3.2). |
| Blank page / error | Enable *Debug messages: DEVELOPER* (Site administration › Development › Debugging) and send us the message. |

## 8. Support

Before you contact support, please have your purchase code, Moodle version, PHP version and a description or screenshot of the problem ready.

- Documentation: <https://docs.moonframe.work>
- Website: <https://moonframe.work>

## 9. Credits and license

See `Credits.txt` and `Licensing.txt`. PHP and JavaScript code is licensed under GNU GPL v3 or later. The theme ships lightweight placeholder images and demo content; replace them with your own before you go live.
