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
use user_picture;

/**
 * Dữ liệu cho các khối của trang About Us (phần tử Moon của theme).
 *
 * Chữ lấy từ file ngôn ngữ (sửa được ở Site administration > Language customisation),
 * số liệu và giảng viên lấy trực tiếp từ cơ sở dữ liệu Moodle.
 *
 * @package   theme_unilearn
 * @license   http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
class about {

    /** @var string Thành phần chứa chuỗi ngôn ngữ. */
    const COMPONENT = 'theme_unilearn';

    /**
     * Lấy chuỗi ngôn ngữ của trang About.
     *
     * @param string $key
     * @return string
     */
    protected static function str(string $key): string {
        return get_string('about_' . $key, self::COMPONENT);
    }

    /**
     * URL ảnh trong pix/about của theme.
     *
     * @param string $name
     * @return string
     */
    protected static function img(string $name): string {
        global $OUTPUT;
        return $OUTPUT->image_url('about/' . $name, 'theme')->out(false);
    }

    /**
     * Ảnh trang trí (pix/about/shape-*.png, cùng bộ ảnh với trang chủ).
     *
     * @param string $filename
     * @return string
     */
    protected static function shape(string $filename): string {
        return self::img('shape-' . $filename);
    }

    /**
     * Người dùng hiện tại có phải quản trị site không (xem được nội dung mẫu chưa xuất bản).
     *
     * @return bool
     */
    protected static function is_admin_preview(): bool {
        return has_capability('moodle/site:config', context_system::instance());
    }

    /**
     * Danh sách vai trò giảng viên.
     *
     * @return array [sql, params]
     */
    protected static function teacher_roles_sql(): array {
        global $DB;
        return $DB->get_in_or_equal(['editingteacher', 'teacher'], SQL_PARAMS_NAMED, 'trole');
    }

    /**
     * Giảng viên thật: người có vai trò giảng viên trong ít nhất một khóa học đang hiển thị.
     *
     * @param int $limit
     * @return array [danh sách bản ghi (id, coursecount), tổng số giảng viên]
     */
    public static function get_teachers(int $limit = 4): array {
        global $DB;
        [$rolesql, $params] = self::teacher_roles_sql();
        $params += ['ctxlevel' => CONTEXT_COURSE, 'siteid' => SITEID];
        $from = "FROM {role_assignments} ra
                 JOIN {role} r ON r.id = ra.roleid AND r.shortname $rolesql
                 JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :ctxlevel
                 JOIN {course} c ON c.id = ctx.instanceid AND c.visible = 1 AND c.id <> :siteid
                 JOIN {user} u ON u.id = ra.userid AND u.deleted = 0 AND u.suspended = 0";
        $records = $DB->get_records_sql(
            "SELECT u.id, COUNT(DISTINCT c.id) AS coursecount $from GROUP BY u.id ORDER BY coursecount DESC, u.id ASC",
            $params, 0, $limit);
        $total = (int) $DB->count_records_sql("SELECT COUNT(DISTINCT u.id) $from", $params);
        return [$records, $total];
    }

    /**
     * Khối giới thiệu + số liệu.
     *
     * @return array
     */
    public static function intro_context(): array {
        global $DB;
        $courses = $DB->count_records_select('course', 'visible = 1 AND id <> :siteid', ['siteid' => SITEID]);
        $categories = $DB->count_records('course_categories', ['visible' => 1]);
        [, $teachers] = self::get_teachers(1);

        $checks = [];
        foreach ([1, 2, 3] as $i) {
            $checks[] = ['text' => self::str('intro_check' . $i)];
        }

        return [
            'label' => self::str('intro_label'),
            'title1' => self::str('intro_title1'),
            'title2' => self::str('intro_title2'),
            'text' => self::str('intro_text'),
            'checks' => $checks,
            'button' => self::str('intro_button'),
            'buttonurl' => (new moodle_url('/course/index.php'))->out(false),
            'img1' => self::img('intro-1'),
            'img2' => self::img('intro-2'),
            'img3' => self::img('intro-3'),
            'img1alt' => self::str('intro_img1_alt'),
            'img2alt' => self::str('intro_img2_alt'),
            'img3alt' => self::str('intro_img3_alt'),
            'stats' => [
                ['icon' => 'fa-solid fa-book-open', 'value' => $courses,
                    'label' => self::str('stat_courses'), 'text' => self::str('stat_courses_text')],
                ['icon' => 'fa-solid fa-layer-group', 'value' => $categories,
                    'label' => self::str('stat_categories'), 'text' => self::str('stat_categories_text')],
                ['icon' => 'fa-solid fa-chalkboard-user', 'value' => $teachers,
                    'label' => self::str('stat_teachers'), 'text' => self::str('stat_teachers_text')],
            ],
        ];
    }

    /**
     * Hàng số liệu riêng (dùng dưới section About lấy từ trang chủ).
     *
     * @return array
     */
    public static function stats_context(): array {
        if (trim(self::str('stats_source')) === 'moodle') {
            return ['stats' => self::intro_context()['stats']];
        }
        $stats = [];
        foreach ([1, 2, 3] as $i) {
            $stats[] = [
                'icon' => self::str('stat' . $i . '_icon'),
                'value' => self::str('stat' . $i . '_value'),
                'label' => self::str('stat' . $i . '_label'),
                'text' => self::str('stat' . $i . '_text'),
            ];
        }
        return ['stats' => $stats];
    }

    /**
     * Khối cảm nhận học viên. Chỉ hiển thị công khai khi đã xuất bản (about_testimonials_published = 1);
     * trước đó chỉ quản trị viên thấy bản xem trước với nội dung mẫu.
     *
     * @return array|null
     */
    public static function testimonials_context(): ?array {
        $published = trim(self::str('testimonials_published')) === '1';
        if (!$published && !self::is_admin_preview()) {
            return null;
        }
        $items = [];
        foreach (range(1, 6) as $i) {
            $quote = trim(self::str('testimonial' . $i . '_quote'));
            if ($quote === '') {
                continue;
            }
            $items[] = [
                'quote' => $quote,
                'name' => self::str('testimonial' . $i . '_name'),
                'role' => self::str('testimonial' . $i . '_role'),
                'avatar' => self::img('avatar-' . $i),
            ];
        }
        if (!$items) {
            return null;
        }
        return [
            'label' => self::str('testimonials_label'),
            'title' => self::str('testimonials_title'),
            'items' => $items,
            'student' => self::img('student'),
            'preview' => !$published,
            'previewnote' => self::str('preview_note'),
        ];
    }

    /**
     * Khối hỏi đáp.
     *
     * @param string $uniqid
     * @return array
     */
    public static function faq_context(string $uniqid): array {
        $items = [];
        foreach (range(1, 5) as $i) {
            $q = trim(self::str('faq' . $i . '_q'));
            if ($q === '') {
                continue;
            }
            $items[] = [
                'id' => $uniqid . '-' . $i,
                'question' => $q,
                'answer' => self::str('faq' . $i . '_a'),
                'open' => $i === 1,
            ];
        }
        return [
            'uniqid' => $uniqid,
            'label' => self::str('faq_label'),
            'title1' => self::str('faq_title1'),
            'title2' => self::str('faq_title2'),
            'items' => $items,
        ];
    }

    /**
     * Khối giảng viên: lấy tự động từ Moodle.
     *
     * @return array|null
     */
    public static function instructors_context(): ?array {
        if (trim(self::str('instructors_source')) !== 'moodle') {
            return self::demo_instructors_context();
        }
        return self::moodle_instructors_context();
    }

    /**
     * Danh sách mạng xã hội hiển thị trên thẻ giảng viên (demo: liên kết '#').
     *
     * @return array
     */
    protected static function socials(): array {
        return [
            ['icon' => 'fa-brands fa-facebook-f', 'label' => 'Facebook', 'url' => '#'],
            ['icon' => 'fa-brands fa-x-twitter', 'label' => 'X', 'url' => '#'],
            ['icon' => 'fa-brands fa-linkedin-in', 'label' => 'LinkedIn', 'url' => '#'],
            ['icon' => 'fa-brands fa-youtube', 'label' => 'YouTube', 'url' => '#'],
        ];
    }

    /**
     * 4 giảng viên demo theo ảnh mẫu (chữ trong file ngôn ngữ, ảnh pix/about/instructor-N.jpg).
     *
     * @return array
     */
    protected static function demo_instructors_context(): array {
        $items = [];
        foreach ([1, 2, 3, 4] as $i) {
            $name = self::str('instructor' . $i . '_name');
            $items[] = [
                'name' => $name,
                'subtitle' => self::str('instructor' . $i . '_role'),
                'haspicture' => true,
                'picture' => self::img('instructor-' . $i),
                'rating' => self::str('instructor' . $i . '_rating'),
                'stars' => [1, 2, 3, 4, 5],
                'socials' => self::socials(),
            ];
        }
        return [
            'label' => self::str('instructors_label'),
            'title' => self::str('instructors_title'),
            'items' => $items,
            'demo' => true,
            'ratinglabel' => self::str('instructor_rating_label'),
            'shapestar' => self::shape('star'),
            'shapetriangle' => self::shape('triangular-5-mint'),
        ];
    }

    /**
     * Giảng viên thật từ Moodle.
     *
     * @return array|null
     */
    protected static function moodle_instructors_context(): ?array {
        global $DB, $PAGE;
        [$records, ] = self::get_teachers(4);
        if (!$records) {
            return null;
        }
        $fields = \core_user\fields::for_userpic()->including('department', 'institution');
        $users = $DB->get_records_list('user', 'id', array_keys($records), '',
            implode(',', array_unique(array_merge(['id'], $fields->get_required_fields()))));
        $canviewprofile = isloggedin() && !isguestuser();

        $items = [];
        foreach ($records as $id => $rec) {
            if (empty($users[$id])) {
                continue;
            }
            $user = $users[$id];
            $picture = new user_picture($user);
            $picture->size = 512;
            $subtitle = trim($user->department ?? '') ?: trim($user->institution ?? '');
            $courses = (int) $rec->coursecount;
            $items[] = [
                'name' => fullname($user),
                'subtitle' => $subtitle,
                'haspicture' => !empty($user->picture),
                'picture' => $picture->get_url($PAGE)->out(false),
                'initials' => \core_text::strtoupper(
                    \core_text::substr($user->firstname ?? '', 0, 1) . \core_text::substr($user->lastname ?? '', 0, 1)),
                'courses' => get_string($courses === 1 ? 'about_instructor_course' : 'about_instructor_courses',
                    self::COMPONENT, $courses),
                'profileurl' => $canviewprofile
                    ? (new moodle_url('/user/profile.php', ['id' => $id]))->out(false) : '',
            ];
        }
        return [
            'label' => self::str('instructors_label'),
            'title' => self::str('instructors_title'),
            'items' => $items,
            'viewprofile' => self::str('instructor_viewprofile'),
            'shapestar' => self::shape('star'),
            'shapetriangle' => self::shape('triangular-5-mint'),
        ];
    }

    /**
     * Khối bảng giá. Giống khối cảm nhận: chỉ công khai khi about_pricing_published = 1.
     *
     * @return array|null
     */
    public static function pricing_context(): ?array {
        $published = trim(self::str('pricing_published')) === '1';
        if (!$published && !self::is_admin_preview()) {
            return null;
        }
        $plans = [];
        foreach ([1, 2, 3] as $i) {
            $features = [];
            foreach (explode("\n", self::str('plan' . $i . '_features')) as $feature) {
                if (trim($feature) !== '') {
                    $features[] = ['text' => trim($feature)];
                }
            }
            $plans[] = [
                'name' => self::str('plan' . $i . '_name'),
                'price' => self::str('plan' . $i . '_price'),
                'period' => self::str('plan' . $i . '_period'),
                'popular' => $i === 2,
                'popularlabel' => self::str('plan_popular'),
                'button' => self::str('plan_button'),
                'featurestitle' => self::str('plan_features_title'),
                'featuresintro' => self::str('plan' . $i . '_intro'),
                'features' => $features,
            ];
        }
        return [
            'label' => self::str('pricing_label'),
            'title' => str_replace('|', ' ', self::str('pricing_title')),
            'titlelines' => array_values(array_filter(array_map('trim', explode('|', self::str('pricing_title'))))),
            'text' => self::str('pricing_text'),
            'plans' => $plans,
            'shapetriangle' => self::shape('triangular-3-purple'),
            'preview' => !$published,
            'previewnote' => self::str('preview_note'),
        ];
    }
}
