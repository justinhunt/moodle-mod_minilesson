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

namespace minilessonitem_smartframe;

use mod_minilesson\constants;
use mod_minilesson\import;
use mod_minilesson\utils;

/**
 * Tests for the details of a result that a widget sends: when the widget is offered the chance to send them, how a
 * posted step is cleaned before it is stored, and how the stored details are shown.
 *
 * A step is whatever the learner's browser posts, so the cleaning has to happen on the server when it is posted. The
 * hostile strings are the ones in tests/fixtures/hostile.json, which the JavaScript tests use too.
 *
 * @package    minilessonitem_smartframe
 * @category   test
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \minilessonitem_smartframe\itemtype
 * @covers     \mod_minilesson\utils::clean_step_for_item
 */
final class details_test extends \advanced_testcase {
    /** @var \stdClass the course */
    protected $course;

    /** @var \stdClass the lesson's course module */
    protected $cm;

    /** @var \stdClass the lesson's record */
    protected $moduleinstance;

    /**
     * A course with an empty lesson.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->course = $this->getDataGenerator()->create_course();
        $moduledata = (object) [
            'name' => 'Lesson one',
            'modulename' => 'minilesson',
            'pagelayout' => 'standard',
            'showqtitles' => 1,
            'maxattempts' => 0,
            'ttslanguage' => constants::M_LANG_ENUS,
            'region' => 'useast1',
            'transcriber' => constants::TRANSCRIBER_AUTO,
            'richtextprompt' => 0,
            'containerwidth' => constants::M_CONTWIDTH_COMPACT,
            'activitylink' => 0,
            'foriframe' => 0,
            'grade' => 100,
            'visible' => 1,
            'nativelang' => constants::M_LANG_ENUS,
            'nativetranslation' => 0,
            'nextbuttonalign' => constants::M_NEXTBUTTON_DEFAULT,
            'showitemreview' => 1,
        ];
        $cmid = utils::create_instance($moduledata, $this->course, 0);
        $this->cm = get_coursemodule_from_id('minilesson', $cmid, 0, false, MUST_EXIST);
        $this->moduleinstance = $DB->get_record('minilesson', ['id' => $this->cm->instance], '*', MUST_EXIST);
    }

    /**
     * Add a Smart Frame item whose widget has the given capabilities, through the import as an AI tool would.
     *
     * @param array $capabilities the widget's capabilities
     * @param array $fields more import fields for the item
     * @return \stdClass the item record
     */
    protected function make_item(array $capabilities, array $fields = []): \stdClass {
        global $DB;
        $manifest = [
            'schemaVersion' => 1,
            'id' => 'details-test',
            'title' => 'Details test',
            'defaultUiLanguage' => 'en',
            'uiLanguages' => ['en'],
            'minimumHostProtocol' => 2,
            'capabilities' => (object) $capabilities,
        ];
        $html = '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<script type="application/json" id="poodll-widget-manifest">' . json_encode($manifest) . '</script>'
            . '</head><body><p>A widget</p></body></html>';
        $item = $fields + [
            'type' => 'smartframe',
            'name' => 'Detailed',
            'instructions' => 'Do it.',
            'widgethtml' => $html,
        ];
        $payload = json_decode(json_encode(['items' => [$item], 'files' => (object) []]));
        $import = new import($this->moduleinstance, \context_module::instance($this->cm->id), $this->course, $this->cm);
        $import->set_reader($payload, true);
        $results = $import->import_process();
        $this->assertSame([], $results->errors, 'The test item should import cleanly');
        $records = $DB->get_records(
            constants::M_QTABLE,
            ['minilesson' => $this->moduleinstance->id],
            'id DESC',
            '*',
            0,
            1
        );
        return reset($records);
    }

    /**
     * What the lesson hands to the item's JS for an item.
     *
     * @param \stdClass $record the item record
     * @return \stdClass the exported item
     */
    protected function export(\stdClass $record): \stdClass {
        global $PAGE;
        $PAGE->set_url('/mod/minilesson/view.php', ['id' => $this->cm->id]);
        return $this->item($record)->export_for_template($PAGE->get_renderer('mod_minilesson'));
    }

    /**
     * The item as an object.
     *
     * @param \stdClass $record the item record
     * @return itemtype
     */
    protected function item(\stdClass $record): itemtype {
        global $DB;
        $record = $DB->get_record(constants::M_QTABLE, ['id' => $record->id], '*', MUST_EXIST);
        return utils::fetch_item_from_itemrecord($record, $this->moduleinstance, \context_module::instance($this->cm->id));
    }

    /**
     * The hostile strings.
     *
     * @return array of name => text
     */
    protected function hostile_strings(): array {
        $fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/hostile.json'));
        $this->assertNotNull($fixture, 'The hostile fixture should be valid JSON');
        $strings = [];
        foreach ($fixture->strings as $case) {
            $strings[$case->name] = $case->value;
        }
        return $strings;
    }

    /**
     * What must hold for any text of the details that was stored: no markup, no links, no control characters.
     *
     * @param mixed $text the text
     * @param string $name the case, for the failure message
     */
    protected function assert_clean($text, string $name): void {
        $this->assertIsString($text, $name);
        $this->assertDoesNotMatchRegularExpression('/[<>]/', $text, $name);
        $this->assertDoesNotMatchRegularExpression('/[\p{Cc}\p{Cf}\p{Cs}\p{Co}\p{Cn}]/u', $text, $name);
        foreach (['://', 'javascript:', 'www.'] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $text, $name . ': ' . $bad);
        }
    }

    /**
     * The details are offered to a widget that declares them, and only when the item counts in the lesson grade,
     * because the results page lists only such items.
     */
    public function test_details_are_offered_only_where_they_can_be_shown(): void {
        $caps = ['grade' => true, 'details' => true];
        $this->assertTrue($this->export($this->make_item($caps, ['gradepolicy' => 2]))->detailsavailable);
        $this->assertFalse($this->export($this->make_item($caps, ['gradepolicy' => 1]))->detailsavailable);
        $this->assertFalse($this->export($this->make_item($caps, ['gradepolicy' => 0]))->detailsavailable);
        $this->assertFalse(
            $this->export($this->make_item(['grade' => true], ['gradepolicy' => 2]))->detailsavailable,
            'A widget that does not declare details is not offered them'
        );
        $this->assertFalse(
            $this->export($this->make_item(['details' => true], ['gradepolicy' => 2]))->detailsavailable,
            'A widget that never reports a score is never graded, so its details would never be shown'
        );
    }

    /**
     * Good details are stored as a clean copy and nothing else in the step is touched.
     */
    public function test_good_details_are_kept_and_the_rest_of_the_step_is_left_alone(): void {
        $step = (object) [
            'index' => 0, 'hasgrade' => true, 'totalitems' => 10, 'correctitems' => 7, 'grade' => 70,
            'widgetscore' => (object) ['earned' => 7, 'possible' => 10],
            'somethingelse' => 'as posted',
            'widgetdetails' => (object) [
                'summary' => '7 of 10 words',
                'unexpected' => 'dropped',
                'rows' => [
                    (object) ['label' => 'kia ora', 'value' => "said 'kiora'", 'ok' => false, 'extra' => 'dropped'],
                    (object) ['label' => 'whanau', 'ok' => true],
                ],
            ],
        ];
        $result = itemtype::clean_posted_step($step);
        $this->assertSame([
            'summary' => '7 of 10 words',
            'rows' => [
                ['label' => 'kia ora', 'value' => "said 'kiora'", 'ok' => false],
                ['label' => 'whanau', 'value' => '', 'ok' => true],
            ],
        ], $result->widgetdetails);
        $this->assertSame(70, $result->grade);
        $this->assertSame('as posted', $result->somethingelse);
        $this->assertSame(7, $result->widgetscore->earned);
    }

    /**
     * Details that are not in the right shape, or say nothing, are not stored.
     */
    public function test_details_in_the_wrong_shape_or_empty_are_dropped(): void {
        $bad = [
            'text' => 'details', 'a number' => 5, 'true' => true, 'null' => null, 'a list' => ['summary'],
            'rows that are an object' => (object) ['rows' => (object) ['a' => (object) ['label' => 'a']]],
            'too many rows' => (object) ['rows' => array_fill(0, 21, (object) ['label' => 'a'])],
            'a summary that is a number' => (object) ['summary' => 5],
            'a row with no label' => (object) ['rows' => [(object) ['value' => 'b']]],
            'an ok that is text' => (object) ['rows' => [(object) ['label' => 'a', 'ok' => 'yes']]],
            'a row that is a string' => (object) ['rows' => ['a']],
            'nothing' => (object) [],
            'only empty text' => (object) ['summary' => '  <>  ', 'rows' => []],
        ];
        foreach ($bad as $name => $details) {
            $step = itemtype::clean_posted_step((object) ['index' => 0, 'grade' => 50, 'widgetdetails' => $details]);
            $this->assertFalse(property_exists($step, 'widgetdetails'), $name);
            $this->assertSame(50, $step->grade, $name);
        }
        $nodetails = (object) ['index' => 0, 'grade' => 50];
        $this->assertEquals($nodetails, itemtype::clean_posted_step(clone $nodetails));
    }

    /**
     * Every string in the details is cleaned like all text from a widget, and cut to its limit.
     */
    public function test_hostile_text_in_the_details_is_cleaned_and_cut(): void {
        foreach ($this->hostile_strings() as $name => $text) {
            $step = itemtype::clean_posted_step((object) ['index' => 0, 'widgetdetails' => (object) [
                'summary' => $text,
                'rows' => [(object) ['label' => $text, 'value' => $text, 'ok' => null]],
            ]]);
            if (!property_exists($step, 'widgetdetails')) {
                continue;
            }
            $this->assert_clean($step->widgetdetails['summary'], 'summary: ' . $name);
            $this->assert_clean($step->widgetdetails['rows'][0]['label'], 'label: ' . $name);
            $this->assert_clean($step->widgetdetails['rows'][0]['value'], 'value: ' . $name);
        }

        $huge = str_repeat('x', 100000);
        $step = itemtype::clean_posted_step((object) ['index' => 0, 'widgetdetails' => (object) [
            'summary' => $huge, 'rows' => array_fill(0, 20, (object) ['label' => $huge, 'value' => $huge]),
        ]]);
        $details = $step->widgetdetails;
        $this->assertSame(200, \core_text::strlen($details['summary']));
        $this->assertCount(20, $details['rows']);
        $this->assertSame(80, \core_text::strlen($details['rows'][0]['label']));
        $this->assertSame(200, \core_text::strlen($details['rows'][0]['value']));
        $this->assertLessThan(8000, strlen(json_encode($details)), 'What can be stored for one item is small');
    }

    /**
     * A step is cleaned by the type of item it belongs to, found by its index, and by no other.
     */
    public function test_a_step_is_cleaned_by_the_item_it_belongs_to(): void {
        $items = [(object) ['type' => 'smartframe'], (object) ['type' => 'multichoice'], (object) ['type' => 'nosuchtype']];
        $make = fn(int|string|null $index) => (object) [
            'index' => $index, 'widgetdetails' => (object) ['summary' => '<b>hi</b>', 'rows' => []],
        ];

        $cleaned = utils::clean_step_for_item($make(0), $items);
        $this->assertSame(['summary' => 'bhi/b', 'rows' => []], $cleaned->widgetdetails);

        // The same details on a step of another type of item are not this item type's business.
        $other = utils::clean_step_for_item($make(1), $items);
        $this->assertEquals((object) ['summary' => '<b>hi</b>', 'rows' => []], $other->widgetdetails);
        $this->assertEquals($make(2), utils::clean_step_for_item($make(2), $items), 'A type that is not installed');
        foreach ([5, -1, '0', null] as $index) {
            $this->assertEquals(
                $make($index),
                utils::clean_step_for_item($make($index), $items),
                'index ' . var_export($index, true)
            );
        }
        $step = (object) ['grade' => 5];
        $this->assertEquals($step, utils::clean_step_for_item(clone $step, $items), 'A step with no index');
        $this->assertEquals($make(0), utils::clean_step_for_item($make(0), []), 'A lesson with no items');
    }

    /**
     * The whole way: a learner's browser posts a step with hostile details, and what is stored is clean.
     */
    public function test_a_posted_step_is_stored_clean(): void {
        global $DB;
        $caps = ['grade' => true, 'details' => true];
        $this->make_item($caps, ['gradepolicy' => 2, 'name' => 'First']);
        $this->make_item($caps, ['gradepolicy' => 2, 'name' => 'Second']);
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($student);
        // The learner has an attempt under way, as they do once they have opened the lesson.
        utils::create_new_attempt($this->moduleinstance->course, $this->moduleinstance->id);

        $hostile = '<img src=x onerror=alert(1)> https://evil.example/a?b=c javascript:alert(1) www.evil.example';
        $stepdata = (object) [
            'index' => 0, 'hasgrade' => true, 'totalitems' => 10, 'correctitems' => 7, 'grade' => 70,
            'widgetdetails' => (object) [
                'summary' => $hostile,
                'rows' => [(object) ['label' => $hostile, 'value' => $hostile, 'ok' => false]],
            ],
        ];
        [$success] = utils::update_step_grade($this->cm->id, $stepdata);
        $this->assertTrue($success);

        // The second item's step has details that are not valid, so it is stored without them.
        $second = (object) ['index' => 1, 'hasgrade' => true, 'totalitems' => 1, 'correctitems' => 1, 'grade' => 100,
            'widgetdetails' => 'not an object'];
        utils::update_step_grade($this->cm->id, $second);

        $attempt = $DB->get_record(constants::M_ATTEMPTSTABLE, ['moduleid' => $this->moduleinstance->id, 'userid' => $student->id]);
        $steps = json_decode($attempt->sessiondata)->steps;
        $stored = $steps[0]->widgetdetails;
        $this->assertSame(['summary', 'rows'], array_keys(get_object_vars($stored)));
        $this->assert_clean($stored->summary, 'summary');
        $this->assert_clean($stored->rows[0]->label, 'label');
        $this->assert_clean($stored->rows[0]->value, 'value');
        $this->assertFalse($stored->rows[0]->ok);
        $this->assertSame(70, $steps[0]->grade, 'The score is stored as posted');
        $this->assertFalse(property_exists($steps[1], 'widgetdetails'));
        $this->assertStringNotContainsString('evil.example', $attempt->sessiondata);
        $this->assertStringNotContainsString('<img', $attempt->sessiondata);
    }

    /**
     * Steps of other types of item go through the same web service and are stored exactly as before: a speech item
     * and an item with no speech, both with a field that looks like Smart Frame's details.
     */
    public function test_steps_of_other_item_types_are_stored_as_posted(): void {
        global $DB;
        $this->make_item(['grade' => true, 'details' => true], ['gradepolicy' => 2]);
        foreach (['multichoice', 'listenrepeat'] as $order => $type) {
            $DB->insert_record(constants::M_QTABLE, (object) [
                'minilesson' => $this->moduleinstance->id, 'type' => $type, 'name' => $type, 'itemorder' => $order + 2,
                'passagehash' => '', 'timecreated' => time(), 'timemodified' => time(),
            ]);
        }
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($student);
        utils::create_new_attempt($this->moduleinstance->course, $this->moduleinstance->id);

        $lookalike = (object) ['summary' => '<b>as posted</b>', 'rows' => 'not even a list'];
        foreach ([1, 2] as $index) {
            $step = (object) ['index' => $index, 'hasgrade' => true, 'totalitems' => 4, 'correctitems' => 3, 'grade' => 75,
                'widgetdetails' => $lookalike, 'resultsdata' => (object) ['anything' => 'goes']];
            [$success] = utils::update_step_grade($this->cm->id, $step);
            $this->assertTrue($success);
        }
        $attempt = $DB->get_record(constants::M_ATTEMPTSTABLE, ['moduleid' => $this->moduleinstance->id, 'userid' => $student->id]);
        // The first item has no step, so the steps are stored as an object keyed by item number.
        $steps = (array) json_decode($attempt->sessiondata)->steps;
        foreach ([1, 2] as $index) {
            $this->assertEquals($lookalike, $steps[$index]->widgetdetails, 'Item type ' . $index . ' is not touched');
            $this->assertSame('goes', $steps[$index]->resultsdata->anything);
            $this->assertSame(75, $steps[$index]->grade);
        }
        $this->assertGreaterThan(0, (int) $attempt->sessionscore, 'The attempt is still graded from the steps');
    }

    /**
     * The results page shows stored details, and tolerates whatever is stored.
     */
    public function test_stored_details_are_offered_for_the_results_page(): void {
        $item = $this->item($this->make_item(['grade' => true, 'details' => true], ['gradepolicy' => 2]));
        $stored = json_decode(json_encode([
            'summary' => '7 of 10 words',
            'rows' => [
                ['label' => 'kia ora', 'value' => 'said kiora', 'ok' => false],
                ['label' => 'whanau', 'value' => '', 'ok' => true],
                ['label' => 'tena koe', 'value' => 'no mark'],
            ],
        ]));
        $result = (object) ['index' => 0, 'hasgrade' => true, 'widgetdetails' => $stored];
        $item->prepare_result($result, new \stdClass());
        $this->assertTrue($result->hasanswerdetails);
        $this->assertFalse($result->hascorrectanswer);
        $context = json_decode($result->resultsdatajson);
        $this->assertTrue($context->hassummary);
        $this->assertSame('7 of 10 words', $context->summary);
        $this->assertTrue($context->hasrows);
        $this->assertCount(3, $context->rows);
        $this->assertTrue($context->rows[0]->notok);
        $this->assertFalse($context->rows[0]->isok);
        $this->assertTrue($context->rows[0]->hasvalue);
        $this->assertTrue($context->rows[1]->isok);
        $this->assertFalse($context->rows[1]->hasvalue);
        $this->assertFalse($context->rows[2]->isok);
        $this->assertFalse($context->rows[2]->notok);

        // Nothing stored, or nothing that can be shown.
        foreach (
            [null, 'text', 5, [], (object) [], (object) ['summary' => 5, 'rows' => 'x'],
                (object) ['rows' => ['a', 5, (object) ['value' => 'no label'], (object) ['label' => ['x']]]]] as $odd
        ) {
            $result = (object) ['index' => 0, 'hasgrade' => true, 'widgetdetails' => $odd];
            $item->prepare_result($result, new \stdClass());
            $this->assertFalse($result->hasanswerdetails, var_export($odd, true));
            $this->assertFalse(isset($result->resultsdatajson));
        }
        $result = (object) ['index' => 0, 'hasgrade' => true];
        $item->prepare_result($result, new \stdClass());
        $this->assertFalse($result->hasanswerdetails, 'No details stored');

        // Rows that cannot be read are skipped, and the ones that can are kept.
        $result = (object) ['widgetdetails' => (object) ['rows' => ['a', (object) ['label' => 'kept', 'ok' => true]]]];
        $item->prepare_result($result, new \stdClass());
        $this->assertCount(1, json_decode($result->resultsdatajson)->rows);
    }

    /**
     * The results template writes everything escaped, so even details that were stored some other way cannot add markup.
     */
    public function test_the_results_template_escapes_everything(): void {
        global $PAGE;
        $PAGE->set_url('/mod/minilesson/view.php', ['id' => $this->cm->id]);
        $output = $PAGE->get_renderer('mod_minilesson');
        $context = itemtype::build_details_context((object) [
            'summary' => '<script>alert(1)</script>',
            'rows' => [
                (object) ['label' => '<img src=x onerror=alert(2)>', 'value' => '<b>bold</b>', 'ok' => false],
                (object) ['label' => 'fine', 'value' => 'said "fine"', 'ok' => true],
                (object) ['label' => 'plain'],
            ],
        ]);
        $html = $output->render_from_template('minilessonitem_smartframe/smartframeresults', $context);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<b>bold', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(2)&gt;', $html);
        $this->assertStringContainsString(get_string('fromactivity', 'minilessonitem_smartframe'), $html, 'Labelled');
        $this->assertStringContainsString(get_string('detailsrowok', 'minilessonitem_smartframe'), $html);
        $this->assertStringContainsString(get_string('detailsrownotok', 'minilessonitem_smartframe'), $html);
        $this->assertSame(1, substr_count($html, 'fa-check'));
        $this->assertSame(1, substr_count($html, 'fa-times'));
        $this->assertSame(3, substr_count($html, 'minilessonitem_smartframe_results_row'));
        $this->assertSame(6, substr_count($html, 'dir="auto"'), 'The summary, labels and values have their own direction');
    }
}
