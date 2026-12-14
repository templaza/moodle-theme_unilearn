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

namespace theme_unilearn\output;

use context_system;
use moodle_url;

defined('MOODLE_INTERNAL') || die();

/**
 * Dữ liệu cho trang Events (/local/moon/page.php?id=events).
 *
 * Sự kiện là "Sự kiện site" (Site event) trong Lịch Moodle: người quản trị thêm/sửa ở
 * Calendar > New event > Type of event: Site. Từ sự kiện lấy ra:
 *  - Tiêu đề: Event name.
 *  - Thời gian: Date + Duration (bắt đầu - kết thúc).
 *  - Địa điểm: Location.
 *  - Ảnh: ảnh đầu tiên chèn trong Description (không có thì dùng ảnh mặc định của phần tử).
 *  - Số chỗ, điện thoại: dòng "Seats: 850" và "Phone: 1-700-345-6789" trong Description
 *    (chấp nhận cả "Số chỗ:", "Điện thoại:"). Dòng nào không có thì không hiện.
 *
 * @package   theme_unilearn
 * @license   http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
class events {

    /** @var string Thành phần chứa chuỗi ngôn ngữ. */
    const COMPONENT = 'theme_unilearn';

    /** @var string Tham số trang trên URL (tránh trùng "page" của Moodle). */
    const PAGE_PARAM = 'evpage';

    /** @var string[] Nhãn dòng số chỗ trong mô tả (không phân biệt hoa thường). */
    const SEATS_LABELS = ['seats', 'số chỗ', 'so cho'];

    /** @var string[] Nhãn dòng điện thoại trong mô tả. */
    const PHONE_LABELS = ['phone', 'tel', 'điện thoại', 'dien thoai', 'sđt', 'sdt'];

    /**
     * Điều kiện SQL chọn sự kiện hiển thị công khai.
     *
     * @param string $show 'upcoming' (đang và sắp diễn ra) hoặc 'all'
     * @return array [where, params]
     */
    protected static function where(string $show): array {
        $where = "eventtype = :etype AND visible = 1";
        $params = ['etype' => 'site'];
        if ($show !== 'all') {
            // Còn hiện cho tới khi sự kiện kết thúc.
            $where .= " AND (timestart + timeduration) >= :now";
            $params['now'] = time();
        }
        return [$where, $params];
    }

    /**
     * Ngữ cảnh cho template theme_unilearn/events_grid.
     *
     * @param array $options limit, show, buttontext, defaultimage, pagination
     * @return array
     */
    public static function grid_context(array $options): array {
        global $DB;
        $limit = max(1, min(60, (int) ($options['limit'] ?? 9)));
        $show = ($options['show'] ?? 'upcoming') === 'all' ? 'all' : 'upcoming';
        $pagination = !empty($options['pagination']);
        $page = $pagination ? max(0, optional_param(self::PAGE_PARAM, 0, PARAM_INT)) : 0;

        [$where, $params] = self::where($show);
        $total = $DB->count_records_select('event', $where, $params);
        $order = $show === 'all' ? 'timestart DESC, id DESC' : 'timestart ASC, id ASC';
        $records = $DB->get_records_select('event', $where, $params, $order,
            'id, name, description, format, timestart, timeduration, location', $page * $limit, $limit);

        $buttontext = trim((string) ($options['buttontext'] ?? '')) ?: get_string('events_readmore', self::COMPONENT);
        $items = [];
        foreach ($records as $event) {
            $items[] = self::item($event, $buttontext, (string) ($options['defaultimage'] ?? ''));
        }

        $context = [
            'items' => $items,
            'hasitems' => !empty($items),
            'empty' => get_string('events_empty', self::COMPONENT),
            'canmanage' => has_capability('moodle/calendar:manageentries', context_system::instance()),
            'manageurl' => (new moodle_url('/calendar/view.php', ['view' => 'upcoming']))->out(false),
            'managetext' => get_string('events_manage', self::COMPONENT),
        ];
        if ($pagination && $total > $limit) {
            $context['pagingbar'] = self::paging_bar($total, $page, $limit);
        }
        return $context;
    }

    /**
     * Một thẻ sự kiện.
     *
     * @param \stdClass $event
     * @param string $buttontext
     * @param string $defaultimage
     * @return array
     */
    protected static function item(\stdClass $event, string $buttontext, string $defaultimage): array {
        $context = context_system::instance();
        $description = file_rewrite_pluginfile_urls($event->description, 'pluginfile.php', $context->id,
            'calendar', 'event_description', $event->id);
        $meta = self::parse_meta($description);
        $image = self::first_image($description) ?: $defaultimage;
        $name = format_string($event->name, true, ['context' => $context]);

        return [
            'id' => $event->id,
            'name' => $name,
            'url' => self::url($event)->out(false),
            'image' => $image,
            'hasimage' => $image !== '',
            'location' => trim(format_string((string) $event->location, true, ['context' => $context])),
            'date' => self::date_range((int) $event->timestart, (int) $event->timeduration),
            'datetime' => date('c', (int) $event->timestart),
            'seats' => $meta['seats'] !== '' ? get_string('events_seats', self::COMPONENT, $meta['seats']) : '',
            'phone' => $meta['phone'],
            'phonehref' => preg_replace('/[^0-9+]/', '', $meta['phone']),
            'buttontext' => $buttontext,
            'buttonlabel' => get_string('events_readmore_about', self::COMPONENT, $name),
        ];
    }

    /**
     * Liên kết "Read more": trang chi tiết sự kiện của theme.
     *
     * @param \stdClass $event
     * @return moodle_url
     */
    public static function url(\stdClass $event): moodle_url {
        return new moodle_url('/theme/unilearn/event.php', ['id' => $event->id]);
    }

    /**
     * Lấy một sự kiện site đang hiển thị.
     *
     * @param int $id
     * @return \stdClass|null
     */
    public static function get_event(int $id): ?\stdClass {
        global $DB;
        $event = $DB->get_record('event', ['id' => $id, 'eventtype' => 'site', 'visible' => 1],
            'id, name, description, format, timestart, timeduration, location, userid, timemodified');
        return $event ?: null;
    }

    /**
     * Ngữ cảnh cho template theme_unilearn/event_detail (trang /theme/unilearn/event.php?id=…).
     *
     * @param \stdClass $event
     * @param array $options buttontext, defaultimage, related (số sự kiện khác)
     * @return array
     */
    public static function detail_context(\stdClass $event, array $options = []): array {
        global $DB;
        $context = context_system::instance();
        $buttontext = trim((string) ($options['buttontext'] ?? '')) ?: get_string('events_readmore', self::COMPONENT);
        $defaultimage = (string) ($options['defaultimage'] ?? '');
        $card = self::item($event, $buttontext, $defaultimage);

        // Mô tả: bỏ ảnh đầu tiên (đã hiện ở trên) và 2 dòng Seats/Phone (đã có trong ô thông tin).
        $description = file_rewrite_pluginfile_urls($event->description, 'pluginfile.php', $context->id,
            'calendar', 'event_description', $event->id);
        $description = self::strip_detail_extras($description);
        $description = format_text($description, $event->format, ['context' => $context, 'overflowdiv' => false]);

        $end = (int) $event->timestart + (int) $event->timeduration;
        $card['description'] = trim(strip_tags($description, '<img>')) !== '' ? $description : '';
        $card['start'] = userdate((int) $event->timestart, get_string('events_strftimedatetime', self::COMPONENT));
        $card['end'] = (int) $event->timeduration > 0
            ? userdate($end, get_string('events_strftimedatetime', self::COMPONENT)) : '';
        $card['status'] = self::status((int) $event->timestart, $end);
        // Lịch Moodle cần đăng nhập: chỉ hiện nút cho người đã đăng nhập (không phải khách).
        $card['showcalendar'] = isloggedin() && !isguestuser();
        $card['calendarurl'] = (new moodle_url('/calendar/view.php', ['view' => 'day', 'time' => $event->timestart],
            'event_' . $event->id))->out(false);
        $card['listurl'] = (new moodle_url('/local/moon/page.php', ['id' => 'events']))->out(false);
        $card['strings'] = [
            'info' => get_string('events_detail_info', self::COMPONENT),
            'start' => get_string('events_detail_start', self::COMPONENT),
            'end' => get_string('events_detail_end', self::COMPONENT),
            'location' => get_string('events_detail_location', self::COMPONENT),
            'seats' => get_string('events_detail_seats', self::COMPONENT),
            'phone' => get_string('events_detail_phone', self::COMPONENT),
            'calendar' => get_string('events_detail_calendar', self::COMPONENT),
            'back' => get_string('events_detail_back', self::COMPONENT),
            'related' => get_string('events_detail_related', self::COMPONENT),
        ];
        $card['seatsnumber'] = self::parse_meta(file_rewrite_pluginfile_urls($event->description, 'pluginfile.php',
            $context->id, 'calendar', 'event_description', $event->id))['seats'];

        // Sự kiện khác: các sự kiện sắp diễn ra gần nhất, trừ sự kiện đang xem.
        $limit = max(0, min(6, (int) ($options['related'] ?? 3)));
        $related = [];
        if ($limit) {
            [$where, $params] = self::where('upcoming');
            $params['id'] = $event->id;
            $records = $DB->get_records_select('event', $where . ' AND id <> :id', $params, 'timestart ASC, id ASC',
                'id, name, description, format, timestart, timeduration, location', 0, $limit);
            foreach ($records as $record) {
                $related[] = self::item($record, $buttontext, $defaultimage);
            }
        }
        $card['related'] = $related;
        $card['hasrelated'] = !empty($related);
        $card['canmanage'] = has_capability('moodle/calendar:manageentries', $context);
        $card['editurl'] = (new moodle_url('/calendar/view.php', ['view' => 'day', 'time' => $event->timestart]))->out(false);
        $card['edittext'] = get_string('events_detail_edit', self::COMPONENT);

        // ED3: dòng thông tin dưới tiêu đề.
        $author = !empty($event->userid) ? \core_user::get_user($event->userid) : null;
        $words = count(preg_split('/\s+/u', trim(html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            -1, PREG_SPLIT_NO_EMPTY));
        $card['meta'] = [
            ['icon' => 'fa-regular fa-user', 'label' => get_string('events_meta_author', self::COMPONENT),
                'value' => $author ? fullname($author) : get_string('events_meta_admin', self::COMPONENT)],
            ['icon' => 'fa-regular fa-folder-open', 'label' => get_string('events_meta_category', self::COMPONENT),
                'value' => get_string('events_page_title', self::COMPONENT)],
            ['icon' => 'fa-regular fa-clock', 'label' => get_string('events_meta_readtime', self::COMPONENT),
                'value' => get_string('events_meta_mins', self::COMPONENT, max(1, (int) ceil($words / 200)))],
            ['icon' => 'fa-regular fa-calendar', 'label' => get_string('events_meta_published', self::COMPONENT),
                'value' => userdate((int) ($event->timemodified ?: $event->timestart),
                    get_string('events_strftimedate', self::COMPONENT))],
        ];

        // ED6: chia sẻ (Facebook, X thật; YouTube, TikTok là trang mạng xã hội của UniLearn).
        $pageurl = self::url($event)->out(false);
        $card['share'] = [
            ['icon' => 'fa-brands fa-facebook-f', 'label' => 'Facebook',
                'url' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($pageurl), 'external' => true],
            ['icon' => 'fa-brands fa-x-twitter', 'label' => 'X',
                'url' => 'https://twitter.com/intent/tweet?url=' . rawurlencode($pageurl) . '&text=' . rawurlencode($card['name']),
                'external' => true],
            ['icon' => 'fa-brands fa-youtube', 'label' => 'YouTube',
                'url' => trim(get_string('events_social_youtube', self::COMPONENT)) ?: '#', 'external' => false],
            ['icon' => 'fa-brands fa-tiktok', 'label' => 'TikTok',
                'url' => trim(get_string('events_social_tiktok', self::COMPONENT)) ?: '#', 'external' => false],
        ];
        foreach ($card['share'] as &$item) {
            $item['external'] = $item['external'] || preg_match('~^https?://~', $item['url']);
        }
        unset($item);

        // ED7: bản đồ, đếm ngược, nút Join.
        $location = $card['location'];
        $card['hasmap'] = $location !== '';
        $card['mapembed'] = 'https://maps.google.com/maps?q=' . rawurlencode($location) . '&z=15&hl='
            . rawurlencode(str_replace('_', '-', current_language())) . '&output=embed';
        $card['maplink'] = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($location);
        $card['timestart'] = (int) $event->timestart;
        $card['timeend'] = $end;
        $card['joinurl'] = (new moodle_url('/local/moon/page.php', ['id' => 'contact']))->out(false);
        $card['seatstext'] = $card['seatsnumber'] !== ''
            ? get_string('events_seats', self::COMPONENT, $card['seatsnumber']) : '';
        $card['daterange'] = self::date_range((int) $event->timestart, (int) $event->timeduration);
        foreach (['share', 'countdown', 'countdown_value', 'ongoing', 'ended', 'join', 'map', 'days', 'hours',
                'minutes', 'seconds'] as $key) {
            $card['strings'][$key] = get_string('events_detail_' . $key, self::COMPONENT);
        }
        return $card;
    }

    /**
     * Ngữ cảnh cho cột phải (phần tử unilearn_event_sidebar).
     *
     * @param \stdClass $event
     * @return array
     */
    public static function sidebar_context(\stdClass $event): array {
        return self::detail_context($event, ['related' => 0]);
    }

    /**
     * Ngữ cảnh cho mục "Other events" (phần tử unilearn_event_related).
     *
     * @param \stdClass $event
     * @param array $options related, buttontext, defaultimage
     * @return array
     */
    public static function related_context(\stdClass $event, array $options = []): array {
        $ctx = self::detail_context($event, $options);
        return ['hasrelated' => $ctx['hasrelated'], 'related' => $ctx['related'], 'listurl' => $ctx['listurl'],
            'strings' => [
                'related' => $ctx['strings']['related'],
                'relatedlabel' => get_string('events_detail_related_label', self::COMPONENT),
                'viewall' => get_string('events_detail_viewall', self::COMPONENT),
            ]];
    }

    /**
     * Trạng thái: sắp diễn ra / đang diễn ra / đã kết thúc.
     *
     * @param int $start
     * @param int $end
     * @return array
     */
    protected static function status(int $start, int $end): array {
        $now = time();
        $key = $now < $start ? 'upcoming' : ($now <= $end ? 'ongoing' : 'ended');
        return ['key' => $key, 'text' => get_string('events_status_' . $key, self::COMPONENT)];
    }

    /**
     * Bỏ ảnh đầu tiên và các dòng Seats/Phone khỏi mô tả.
     *
     * @param string $html
     * @return string
     */
    public static function strip_detail_extras(string $html): string {
        $html = preg_replace('~<img[^>]*>~i', '', $html, 1);
        $labels = array_map(fn($l) => preg_quote($l, '~'), array_merge(self::SEATS_LABELS, self::PHONE_LABELS));
        $pattern = '~(^|<br\s*/?>|<p[^>]*>|\n)\s*(?:' . implode('|', $labels) . ')\s*[:：][^<\n]*~iu';
        $html = preg_replace($pattern, '$1', $html);
        // Bỏ đoạn rỗng còn lại.
        $html = preg_replace('~<p[^>]*>(\s|&nbsp;|<br\s*/?>)*</p>~i', '', $html);
        return trim($html);
    }

    /**
     * "Tuesday, 18 July 2028 16:58 - Thursday, 21 December 2028 16:58"; cùng ngày thì chỉ ghi giờ kết thúc.
     *
     * @param int $start
     * @param int $duration
     * @return string
     */
    public static function date_range(int $start, int $duration): string {
        $format = get_string('events_strftimedatetime', self::COMPONENT);
        $text = userdate($start, $format);
        if ($duration <= 0) {
            return $text;
        }
        $end = $start + $duration;
        $sameday = userdate($start, '%Y%m%d') === userdate($end, '%Y%m%d');
        $endtext = $sameday ? userdate($end, get_string('strftimetime24', 'langconfig')) : userdate($end, $format);
        return $text . ' - ' . $endtext;
    }

    /**
     * Đọc số chỗ và điện thoại từ mô tả.
     *
     * @param string $html
     * @return array ['seats' => string, 'phone' => string]
     */
    public static function parse_meta(string $html): array {
        $text = html_entity_decode(strip_tags(preg_replace('~<(br|/p|/div|/li)[^>]*>~i', "\n", $html)),
            ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $result = ['seats' => '', 'phone' => ''];
        foreach (preg_split('/\R/u', $text) as $line) {
            if (!preg_match('/^\s*([^:：]{2,20})\s*[:：]\s*(.+?)\s*$/u', $line, $m)) {
                continue;
            }
            $label = \core_text::strtolower(trim($m[1]));
            if ($result['seats'] === '' && in_array($label, self::SEATS_LABELS, true)) {
                $result['seats'] = trim($m[2]);
            } else if ($result['phone'] === '' && in_array($label, self::PHONE_LABELS, true)) {
                $result['phone'] = trim($m[2]);
            }
        }
        return $result;
    }

    /**
     * URL ảnh đầu tiên trong mô tả.
     *
     * @param string $html
     * @return string
     */
    public static function first_image(string $html): string {
        if (preg_match('~<img[^>]+src\s*=\s*["\']([^"\']+)["\']~i', $html, $m)) {
            return clean_param(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), PARAM_URL);
        }
        return '';
    }

    /**
     * Thanh phân trang (dùng chung kiểu với trang Blog).
     *
     * @param int $total
     * @param int $page
     * @param int $perpage
     * @return string
     */
    protected static function paging_bar(int $total, int $page, int $perpage): string {
        global $OUTPUT, $PAGE;
        $url = new moodle_url($PAGE->url);
        $url->remove_params(self::PAGE_PARAM);
        $bar = new \paging_bar($total, $page, $perpage, $url, self::PAGE_PARAM);
        return $OUTPUT->render($bar);
    }
}
