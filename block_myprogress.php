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
 * Block: a learner's own progress through their units.
 *
 * @package    block_myprogress
 * @copyright  2026 Daniel Maloney
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * My progress: on a course page, each unit of the course with a plain status (Resubmit, Not started, In progress,
 * Being marked, Not yet competent, Competent) and what to do next; on the Dashboard, each of the learner's courses with
 * units achieved. It does no work of its own: the statuses come from Evidence Reporter, so they match what staff see,
 * and results the learner can't see yet show as Being marked.
 *
 * @package    block_myprogress
 * @copyright  2026 Daniel Maloney
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_myprogress extends block_base {
    /**
     * Init.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_myprogress');
    }

    /**
     * On the Dashboard (all the learner's courses) or a course page (that course).
     *
     * @return array
     */
    public function applicable_formats() {
        return ['my' => true, 'course-view' => true, 'all' => false];
    }

    /**
     * One per page.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * No settings.
     *
     * @return bool
     */
    public function has_config() {
        return false;
    }

    /**
     * The learner's progress; on a course page, a short note for staff instead; nothing where there are no units.
     *
     * @return stdClass
     */
    public function get_content() {
        global $OUTPUT, $USER;
        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = (object) ['text' => '', 'footer' => ''];
        if (!isloggedin() || isguestuser() || !class_exists('\report_evidencereporter\local\learner_progress')) {
            return $this->content;
        }
        $courseid = self::get_courseid($this->page);
        if ($courseid) {
            if (!\report_evidencereporter\local\marking::get_units($courseid)) {
                return $this->content;
            }
            if (!\report_evidencereporter\local\learner_progress::is_learner($courseid, (int) $USER->id)) {
                if ($this->page->user_is_editing()) {
                    $this->content->text = html_writer::tag(
                        'p',
                        get_string('staffnote', 'block_myprogress'),
                        ['class' => 'text-muted small mb-0']
                    );
                }
                return $this->content;
            }
            $progress = \report_evidencereporter\local\learner_progress::for_course($courseid, (int) $USER->id);
            $this->content->text = $OUTPUT->render_from_template('block_myprogress/course', self::export_course($progress));
            return $this->content;
        }
        $courses = \report_evidencereporter\local\learner_progress::for_user((int) $USER->id);
        if (!$courses) {
            return $this->content;
        }
        $this->content->text = $OUTPUT->render_from_template('block_myprogress/dashboard', self::export_dashboard($courses));
        return $this->content;
    }

    /**
     * The course the block is showing, or 0 on the Dashboard.
     *
     * @param moodle_page $page
     * @return int
     */
    public static function get_courseid(moodle_page $page): int {
        if (!empty($page->course->id) && (int) $page->course->id !== (int) SITEID && strpos($page->pagetype, 'my-') !== 0) {
            return (int) $page->course->id;
        }
        return 0;
    }

    /**
     * A progress bar's data.
     *
     * @param int $achieved
     * @param int $total
     * @return array
     */
    private static function bar(int $achieved, int $total): array {
        $percent = $total ? (int) round($achieved * 100 / $total) : 0;
        return [
            'percent' => $percent,
            'achieved' => $achieved,
            'total' => $total,
            'summary' => get_string('unitsachieved', 'block_myprogress', (object) ['achieved' => $achieved, 'total' => $total,
                'word' => core_text::strtolower(\report_evidencereporter\local\terms::str('mp_competent'))]),
        ];
    }

    /**
     * Template data for a course page.
     *
     * @param stdClass $progress From learner_progress::for_course()
     * @return array
     */
    public static function export_course(stdClass $progress): array {
        global $USER;
        $units = [];
        foreach ($progress->units as $unit) {
            // Next step: a resubmission first, then a task already started, then one not started.
            $next = null;
            foreach (['resubmit', 'started', 'notstarted'] as $wanted) {
                foreach ($unit->assessments as $assessment) {
                    if ($assessment->status === $wanted && $assessment->url) {
                        $next = ['name' => $assessment->name, 'url' => $assessment->url,
                            'action' => get_string('next_' . $wanted, 'block_myprogress')];
                        break 2;
                    }
                }
            }
            $units[] = [
                'code' => $unit->code,
                'name' => $unit->name,
                'status' => $unit->status,
                'label' => $unit->label,
                'note' => $unit->note,
                'next' => in_array($unit->status, ['competent', 'notyetcompetent', 'marking'], true) ? null : $next,
            ];
        }
        $attention = $progress->counts['resubmit'] ?? 0;
        return [
            'bar' => self::bar($progress->achieved, $progress->total),
            'units' => $units,
            'attention' => $attention ? get_string('attention', 'block_myprogress', $attention) : '',
            'summaryurl' => (new moodle_url('/report/evidencereporter/print.php', ['userid' => $USER->id]))->out(false),
        ];
    }

    /**
     * Template data for the Dashboard.
     *
     * @param stdClass[] $courses From learner_progress::for_user()
     * @return array
     */
    public static function export_dashboard(array $courses): array {
        $items = [];
        foreach ($courses as $course) {
            $chips = [];
            foreach (['resubmit', 'marking'] as $status) {
                if (!empty($course->counts[$status])) {
                    $chips[] = ['status' => $status, 'label' => get_string(
                        'count_' . $status,
                        'block_myprogress',
                        $course->counts[$status]
                    )];
                }
            }
            $items[] = [
                'name' => $course->name,
                'url' => $course->url,
                'bar' => self::bar($course->achieved, $course->total),
                'chips' => $chips,
                'haschips' => (bool) $chips,
            ];
        }
        return ['courses' => $items];
    }
}
