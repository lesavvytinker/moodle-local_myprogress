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

namespace block_myprogress;

#[\PHPUnit\Framework\Attributes\CoversClass(\block_myprogress::class)]
/**
 * Tests for the My progress block.
 *
 * @package    block_myprogress
 * @category   test
 * @copyright  2026 Daniel Maloney
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_myprogress
 */
final class block_test extends \advanced_testcase {
    /**
     * Load the block class.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/myprogress/block_myprogress.php');
        parent::setUpBeforeClass();
    }

    /**
     * A learner sees each unit's status, what to do next, and their courses on the Dashboard.
     */
    public function test_export(): void {
        $this->resetAfterTest();
        set_config('enabled', 1, 'core_competency');
        \report_evidencereporter\local\sms_export::reset_cache();
        $gen = $this->getDataGenerator();
        $cgen = $gen->get_plugin_generator('core_competency');
        $scale = $gen->create_scale(['scale' => 'Not yet competent,Competent']);
        $config = json_encode([['scaleid' => $scale->id], ['id' => 2, 'scaledefault' => 1, 'proficient' => 1]]);
        $fw = $cgen->create_framework(['scaleid' => $scale->id, 'scaleconfiguration' => $config]);
        $course = $gen->create_course(['fullname' => 'CHC52025 Term 1']);
        $units = [];
        foreach (['U1', 'U2'] as $code) {
            $units[$code] = (int) $cgen->create_competency(['competencyframeworkid' => $fw->get('id'),
                'idnumber' => $code, 'shortname' => 'Unit ' . $code])->get('id');
            $cgen->create_competency(['competencyframeworkid' => $fw->get('id'), 'idnumber' => $code . '.1',
                'parentid' => $units[$code]]);
            $cgen->create_course_competency(['courseid' => $course->id, 'competencyid' => $units[$code]]);
        }
        $assign = $gen->create_module('assign', ['course' => $course->id, 'name' => 'Case study']);
        $cgen->create_course_module_competency(['cmid' => $assign->cmid, 'competencyid' => $units['U2']]);
        $learner = $gen->create_and_enrol($course, 'student');
        $this->setAdminUser();
        \core_competency\api::grade_competency_in_course($course, $learner->id, $units['U1'], 2);

        $this->setUser($learner);
        $progress = \report_evidencereporter\local\learner_progress::for_course((int) $course->id, (int) $learner->id);
        $data = \block_myprogress::export_course($progress);
        $this->assertSame(50, $data['bar']['percent']);
        $this->assertSame('1 of 2 units competent', $data['bar']['summary']);
        $this->assertSame(['competent', 'notstarted'], array_column($data['units'], 'status'));
        $this->assertNull($data['units'][0]['next'], 'Nothing to do for a competent unit');
        $this->assertSame('Start: Case study', $data['units'][1]['next']['action'] . ': ' . $data['units'][1]['next']['name']);
        $this->assertSame('', $data['attention']);
        $this->assertStringContainsString('/report/evidencereporter/print.php', $data['summaryurl']);

        $dashboard = \block_myprogress::export_dashboard(
            \report_evidencereporter\local\learner_progress::for_user((int) $learner->id)
        );
        $this->assertSame('CHC52025 Term 1', $dashboard['courses'][0]['name']);
        $this->assertFalse($dashboard['courses'][0]['haschips']);

        // The progress bar follows Evidence Reporter's terminology profile.
        set_config('profile', 'highered', 'report_evidencereporter');
        $this->assertSame('1 of 2 units achieved', \block_myprogress::export_course($progress)['bar']['summary']);
        set_config('profile', 'auvet', 'report_evidencereporter');

        // A unit to resubmit is called out.
        $progress->counts['resubmit'] = 1;
        $progress->units[1]->status = 'resubmit';
        $progress->units[1]->assessments[0]->status = 'resubmit';
        $data = \block_myprogress::export_course($progress);
        $this->assertSame('Resubmit', $data['units'][1]['next']['action']);
        $this->assertStringContainsString('1 unit(s) need resubmitting', $data['attention']);
    }
}
