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
 * Parent theme: boost
 *
 * @package   theme_unilearn
 * @copyright HiBootstrap
 *
 */

defined('MOODLE_INTERNAL') || die();
global $CFG;

require_once($CFG->dirroot . "/blog/renderer.php");

/**
 * Blog renderer
 */
class theme_unilearn_core_blog_renderer  extends core_blog_renderer  {

    /**
     * Renders a blog entry
     *
     * @param blog_entry $entry
     * @return string The table HTML
     */
    public function render_blog_entry(blog_entry $entry) {

        global $CFG;

        $syscontext = context_system::instance();

        $stredit = get_string('edit');
        $strdelete = get_string('delete');
        $actual_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
        $isdetailpage = (optional_param('entryid', 0, PARAM_INT) == $entry->id);

        // BL1–BL5: the list page uses compact cards (image, date, title, excerpt).
        if (!$isdetailpage) {
            return $this->render_blog_card($entry);
        }

        // Header.
        $mainclass = 'forumpost blog_entry blog clearfix w-100 ';
        if (!$isdetailpage) {
            // Header.
            $col_class = 'col-lg-4 col-sm-6 ';

            if ($entry->renderable->unassociatedentry) {
                $col_class .= 'draft';
            } else {
                $col_class .= $entry->publishstate;
            }
            $get_column = isset($_GET['column']) ? $_GET['column'] : $col_class;
            if($get_column){
                if($get_column == 1){
                    $col_class = 'col-lg-12 col-sm-12 ';
                }elseif($get_column == 2){
                    $col_class = 'col-lg-6 col-sm-12 ';
                }elseif($get_column == 3){
                    $col_class = 'col-lg-4 col-sm-12 ';
                }
            }
            $o = $this->output->container_start($col_class);
        } else {
            $o = $this->output->container_start('col-12');
        }

        if ($entry->renderable->unassociatedentry) {
            $mainclass .= 'draft';
        } else {
            $mainclass .= $entry->publishstate;
        }
        $o .= $this->output->container_start($mainclass, 'b' . $entry->id);

        // Attachments.
        $attachmentsoutputs = array();
        if ($entry->renderable->attachments) {
            foreach ($entry->renderable->attachments as $attachment) {
                $o .= $this->render($attachment, false);
            }
        }

        $o .= $this->output->container_start('header clearfix');



        $o .= $this->output->container_start('topic starter header clearfix');

        // Post by.
        $by = new stdClass();
        $fullname = fullname($entry->renderable->user, has_capability('moodle/site:viewfullnames', $syscontext));
        $userurlparams = array('id' => $entry->renderable->user->id, 'course' => $this->page->course->id);
        $by->name = html_writer::link(new moodle_url('/user/view.php', $userurlparams), $fullname);

        $by->date = userdate($entry->created);
        $o .= $this->output->container(get_string('bynameondate', 'forum', $by), 'author');

        // Title.
        $titlelink = html_writer::tag('h3', html_writer::link(new moodle_url('/blog/index.php',
            array('entryid' => $entry->id)),
            format_string($entry->subject)));
        $o .= $this->output->container($titlelink, 'subject');


        // Adding external blog link.
        if (!empty($entry->renderable->externalblogtext)) {
            $o .= $this->output->container($entry->renderable->externalblogtext, 'externalblog');
        }

        // Closing subject tag and header tag.
        $o .= $this->output->container_end();
        $o .= $this->output->container_end();

        // Post content.
        $o .= $this->output->container_start('maincontent clearfix');

        // Entry.
        $o .= $this->output->container_start('no-overflow content ');

        // Determine text for publish state.
        switch ($entry->publishstate) {
            case 'draft':
                $blogtype = get_string('publishtonoone', 'blog');
                break;
            case 'site':
                $blogtype = get_string('publishtosite', 'blog');
                break;
            case 'public':
                $blogtype = get_string('publishtoworld', 'blog');
                break;
            default:
                $blogtype = '';
                break;

        }
        $o .= $this->output->container($blogtype, 'audience');

        // Body.
        if ( strpos($actual_link, '/index.php?entryid') == false ) {
            $summary = isset($entry->summary) ? strip_tags($entry->summary) : '';
            $words = $summary !== '' ? preg_split('/\s+/', trim($summary)) : [];
            $excerpttxt = !empty($words) ? implode(' ', array_slice($words, 0, 15)) : '';
            $o .= $excerpttxt;
        } else {
            $o .= format_text($entry->summary, $entry->summaryformat, array('overflowdiv' => true));
        }

        if (!empty($entry->uniquehash)) {
            // Uniquehash is used as a link to an external blog.
            $url = clean_param($entry->uniquehash, PARAM_URL);
            if (!empty($url)) {
                $o .= $this->output->container_start('externalblog');
                $o .= html_writer::link($url, get_string('linktooriginalentry', 'blog'));
                $o .= $this->output->container_end();
            }
        }



        // User picture.
        $o .= $this->output->container_start('left picture header');
        $o .= $this->output->user_picture($entry->renderable->user);
        $o .= $this->output->container_end();

        // Links to tags.
        $o .= $this->output->tag_list(core_tag_tag::get_item_tags('core', 'post', $entry->id));

        // Add associations.
        if (!empty($CFG->useblogassociations) && !empty($entry->renderable->blogassociations)) {

            // First find and show the associated course.
            $assocstr = '';
            $coursesarray = array();
            foreach ($entry->renderable->blogassociations as $assocrec) {
                if ($assocrec->contextlevel == CONTEXT_COURSE) {
                    $coursesarray[] = $this->output->action_icon($assocrec->url, $assocrec->icon, null, array(), true);
                }
            }
            if (!empty($coursesarray)) {
                $assocstr .= get_string('associated', 'blog', get_string('course')) . ': ' . implode(', ', $coursesarray);
            }

            // Now show mod association.
            $modulesarray = array();
            foreach ($entry->renderable->blogassociations as $assocrec) {
                if ($assocrec->contextlevel == CONTEXT_MODULE) {
                    $str = get_string('associated', 'blog', $assocrec->type) . ': ';
                    $str .= $this->output->action_icon($assocrec->url, $assocrec->icon, null, array(), true);
                    $modulesarray[] = $str;
                }
            }
            if (!empty($modulesarray)) {
                if (!empty($coursesarray)) {
                    $assocstr .= '<br/>';
                }
                $assocstr .= implode('<br/>', $modulesarray);
            }

            // Adding the asociations to the output.
            $o .= $this->output->container($assocstr, 'tags');
        }

        if ($entry->renderable->unassociatedentry) {
            $o .= $this->output->container(get_string('associationunviewable', 'blog'), 'noticebox');
        }

        // Commands.
        $o .= $this->output->container_start('commands');
        if ($entry->renderable->usercanedit) {

            // External blog entries should not be edited.
            if (empty($entry->uniquehash)) {
                $o .= html_writer::link(new moodle_url('/blog/edit.php',
                                array('action' => 'edit', 'entryid' => $entry->id)),
                                $stredit) . ' | ';
            }
            $o .= html_writer::link(new moodle_url('/blog/edit.php',
                            array('action' => 'delete', 'entryid' => $entry->id)),
                            $strdelete) . ' | ';
        }

        // Permalink.
        $entryurl = new moodle_url('/blog/index.php', [
            'entryid' => $entry->id
        ]);

        $o .= html_writer::link(
            $entryurl,
            get_string('permalink', 'blog')
        );

        $o .= $this->output->container_end();


        // Share Social - Detail page only.
        if ($isdetailpage) {

            // Get the blog URL and title.
            $shareurl = $entryurl->out(false);
            $sharetitle = format_string($entry->subject);

            // Facebook share URL.
            $facebookurl = new moodle_url(
                'https://www.facebook.com/sharer/sharer.php',
                ['u' => $shareurl]
            );

            // LinkedIn share URL.
            $linkedinurl = new moodle_url(
                'https://www.linkedin.com/sharing/share-offsite/',
                ['url' => $shareurl]
            );

            // X share URL.
            $xurl = new moodle_url(
                'https://twitter.com/intent/tweet',
                [
                    'url' => $shareurl,
                    'text' => $sharetitle
                ]
            );

            // Share Social wrapper.
            $o .= $this->output->container_start('share-social');

            $o .= html_writer::tag(
                'span',
                'Share this article:',
                ['class' => 'share-social__title']
            );

            $o .= html_writer::link(
                $facebookurl,
                'Facebook',
                [
                    'class' => 'share-social__button share-social__button--facebook',
                    'target' => '_blank',
                    'rel' => 'noopener noreferrer'
                ]
            );

            $o .= html_writer::link(
                $linkedinurl,
                'LinkedIn',
                [
                    'class' => 'share-social__button share-social__button--linkedin',
                    'target' => '_blank',
                    'rel' => 'noopener noreferrer'
                ]
            );

            $o .= html_writer::link(
                $xurl,
                'X',
                [
                    'class' => 'share-social__button share-social__button--x',
                    'target' => '_blank',
                    'rel' => 'noopener noreferrer'
                ]
            );

            $o .= $this->output->container_end();
        }


        // Last modification.
        if ($entry->created != $entry->lastmodified) {
            $o .= $this->output->container(' [ '.get_string('modified').': '.userdate($entry->lastmodified).' ]');
        }

        // Comments.
        if (!empty($entry->renderable->comment)) {
            $o .= $entry->renderable->comment->output(true);
        }

        $o .= $this->output->container_end();

        // Closing maincontent div.
        $o .= $this->output->container('&nbsp;', 'side options');
        $o .= $this->output->container_end();

        $o .= $this->output->container_end();
        $o .= $this->output->container_end();

        return $o;
    }

    /**
     * BL1–BL5: entry card on the blog list page.
     *
     * Only the (clickable) image, date label, title and excerpt. Icon edit/delete buttons are only shown
     * to users with permission. The entry detail page still uses the full render_blog_entry().
     *
     * @param blog_entry $entry
     * @return string
     */
    protected function render_blog_card(blog_entry $entry) {
        $entryurl = new moodle_url('/blog/index.php', ['entryid' => $entry->id]);
        $title = format_string($entry->subject);
        $state = $entry->renderable->unassociatedentry ? 'draft' : $entry->publishstate;

        // Column: keep the ?column= parameter as before.
        $colclass = 'col-lg-4 col-sm-6 ';
        $column = optional_param('column', 0, PARAM_INT);
        if ($column == 1) {
            $colclass = 'col-lg-12 col-sm-12 ';
        } else if ($column == 2) {
            $colclass = 'col-lg-6 col-sm-12 ';
        } else if ($column == 3) {
            $colclass = 'col-lg-4 col-sm-12 ';
        }

        // Image: first image attachment.
        $imageurl = '';
        if (!empty($entry->renderable->attachments)) {
            foreach ($entry->renderable->attachments as $attachment) {
                if (!empty($attachment->file) && $attachment->file->is_valid_image()) {
                    $imageurl = $attachment->url;
                    break;
                }
            }
        }

        // Icon edit/delete buttons (BL5).
        $actions = '';
        if ($entry->renderable->usercanedit) {
            if (empty($entry->uniquehash)) {
                $actions .= html_writer::link(
                    new moodle_url('/blog/edit.php', ['action' => 'edit', 'entryid' => $entry->id]),
                    $this->output->pix_icon('i/edit', get_string('edit')),
                    ['class' => 'blog-card-action', 'title' => get_string('edit')]
                );
            }
            $actions .= html_writer::link(
                new moodle_url('/blog/edit.php', ['action' => 'delete', 'entryid' => $entry->id]),
                $this->output->pix_icon('t/delete', get_string('delete')),
                ['class' => 'blog-card-action blog-card-action-delete', 'title' => get_string('delete')]
            );
            $actions = html_writer::div($actions, 'blog-card-actions');
        }

        $o = html_writer::start_div($colclass . $state);
        $o .= html_writer::start_tag('article', [
            'class' => 'forumpost blog_entry blog blog-card ' . $state,
            'id' => 'b' . $entry->id,
        ]);

        if ($imageurl || $actions) {
            $o .= html_writer::start_div('blog-card-media' . ($imageurl ? '' : ' blog-card-media-empty'));
            if ($imageurl) {
                $o .= html_writer::link($entryurl,
                    html_writer::empty_tag('img', ['src' => $imageurl, 'alt' => '', 'loading' => 'lazy']),
                    ['class' => 'blog-card-image', 'tabindex' => '-1', 'aria-hidden' => 'true']);
            }
            $o .= $actions;
            $o .= html_writer::end_div();
        }

        $o .= html_writer::start_div('blog-card-body');

        // Date label (BL2): "November 10, 2026".
        $date = userdate($entry->created, '%B %d, %Y');
        $o .= html_writer::div(
            $this->output->pix_icon('i/calendar', '', 'moodle', ['class' => 'blog-card-date-icon']) .
            html_writer::tag('time', $date, ['datetime' => date('c', $entry->created)]),
            'blog-card-date'
        );

        $o .= html_writer::tag('h3', html_writer::link($entryurl, $title), ['class' => 'blog-card-title']);

        if (!empty($entry->renderable->externalblogtext)) {
            $o .= $this->output->container($entry->renderable->externalblogtext, 'externalblog');
        }

        // Excerpt (BL3): take enough text; CSS clamps it to 3 lines with "…".
        $summary = isset($entry->summary) ? trim(preg_replace('/\s+/u', ' ',
            html_entity_decode(strip_tags($entry->summary), ENT_QUOTES, 'UTF-8'))) : '';
        if ($summary !== '') {
            $o .= html_writer::tag('p', s(shorten_text($summary, 220)), ['class' => 'blog-card-excerpt']);
        }

        if ($entry->renderable->unassociatedentry) {
            $o .= $this->output->container(get_string('associationunviewable', 'blog'), 'noticebox');
        }

        $o .= html_writer::end_div();
        $o .= html_writer::end_tag('article');
        $o .= html_writer::end_div();

        return $o;
    }

    /**
     * Renders an entry attachment
     *
     * Print link for non-images and returns images as HTML
     *
     * @param blog_entry_attachment $attachment
     * @return string List of attachments depending on the $return input
     */
    public function render_blog_entry_attachment(blog_entry_attachment $attachment) {

        $syscontext = context_system::instance();

        // Image attachments don't get printed as links.
        $attrs = array('src' => $attachment->url, 'alt' => '');
        $o = html_writer::empty_tag('img', $attrs);
        $class = 'attachedimages';

        return $this->output->container($o, $class);
    }
}