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
 * Tests for what the lesson gives an item whose widget asks it to listen to the learner.
 *
 * The recorder itself runs in the browser, so these cover the part that is decided on the server: whether the
 * widget is offered the microphone at all, how long a recording may be, and that nothing is saved.
 * The speech token is put in the token cache first, so no test goes to the network.
 *
 * @package    minilessonitem_smartframe
 * @category   test
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \minilessonitem_smartframe\itemtype
 */
final class listen_test extends \advanced_testcase {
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
     * Give the site a speech token that needs no network.
     */
    protected function give_speech_token(): void {
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $cache->set('assemblyaitoken_useast1', (object) [
            'tokentype' => 'assemblyai',
            'token' => 'speechtoken123',
            'region' => 'useast1',
            'validuntil' => time() + HOURSECS,
        ]);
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
            'id' => 'listen-test',
            'title' => 'Listen test',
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
            'name' => 'Listener',
            'instructions' => 'Say it.',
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
     * The item as the lesson page holds it, and what it hands to the item's JS.
     *
     * @param \stdClass $record the item record
     * @param string $token the Cloud Poodll token the lesson page would have given the item ('' for none)
     * @return \stdClass the exported item
     */
    protected function export(\stdClass $record, string $token = 'cptoken'): \stdClass {
        global $DB, $PAGE;
        $PAGE->set_url('/mod/minilesson/view.php', ['id' => $this->cm->id]);
        $output = $PAGE->get_renderer('mod_minilesson');
        $record = $DB->get_record(constants::M_QTABLE, ['id' => $record->id], '*', MUST_EXIST);
        $item = utils::fetch_item_from_itemrecord($record, $this->moduleinstance, \context_module::instance($this->cm->id));
        if ($token !== '') {
            $item->set_token($token);
        }
        return $item->export_for_template($output);
    }

    /**
     * Only a widget whose manifest declares it is offered the microphone.
     */
    public function test_only_a_widget_that_declares_listen_is_offered_it(): void {
        $this->give_speech_token();
        $this->assertTrue($this->export($this->make_item(['listen' => true]))->listenavailable);
        $this->assertFalse($this->export($this->make_item(['listen' => false]))->listenavailable);
        $this->assertFalse($this->export($this->make_item(['resize' => true]))->listenavailable);
    }

    /**
     * A widget that does not listen gets no recorder settings at all, so no speech token is put on the page for it.
     */
    public function test_a_quiet_widget_gets_no_speech_settings(): void {
        $this->give_speech_token();
        $exported = $this->export($this->make_item(['resize' => true]));
        $this->assertFalse(isset($exported->speechtoken));
        $this->assertFalse(isset($exported->cloudpoodlltoken));
        $this->assertFalse(isset($exported->maxtime));
    }

    /**
     * The recorder is set up the way free speaking's is, except that nothing is saved.
     */
    public function test_recorder_settings(): void {
        $this->give_speech_token();
        $exported = $this->export($this->make_item(['listen' => true]));
        $this->assertTrue($exported->listenavailable);
        $this->assertSame('speechtoken123', $exported->speechtoken);
        $this->assertSame('assemblyai', $exported->speechtokentype);
        $this->assertSame('useast1', $exported->speechtokenregion);
        $this->assertGreaterThan(0, $exported->speechtokenvalidseconds);
        $this->assertSame(constants::M_LANG_ENUS, $exported->language);
        $this->assertSame('useast1', $exported->region);
        // The audio is not kept: the recorder is never told to save or transcode it.
        $this->assertFalse(isset($exported->savemedia));
        $this->assertFalse(isset($exported->transcode));
        $this->assertFalse(isset($exported->expiredays));
    }

    /**
     * The alternative streaming setting is passed on as on the other speech items.
     */
    public function test_alternate_streaming_setting(): void {
        $this->give_speech_token();
        $record = $this->make_item(['listen' => true]);
        $this->assertFalse(!empty($this->export($record)->forcestreaming));
        set_config('alternatestreaming', 1, constants::M_COMPONENT);
        $this->assertTrue($this->export($record)->forcestreaming);
    }

    /**
     * A recording is as long as the item's time limit, a short default without one, and never over a minute.
     */
    public function test_recording_limit(): void {
        $this->give_speech_token();
        $this->assertSame(itemtype::LISTEN_DEFAULT_SECONDS, $this->export($this->make_item(['listen' => true]))->maxtime);
        $this->assertSame(45, $this->export($this->make_item(['listen' => true], ['timelimit' => 45]))->maxtime);
        $this->assertSame(
            itemtype::LISTEN_MAX_SECONDS,
            $this->export($this->make_item(['listen' => true], ['timelimit' => 3600]))->maxtime
        );
        $this->assertSame(
            itemtype::LISTEN_DEFAULT_SECONDS,
            $this->export($this->make_item(['listen' => true], ['timelimit' => -5]))->maxtime
        );
        $this->assertLessThan(120, itemtype::LISTEN_MAX_SECONDS, 'The host ends a request after two minutes');
    }

    /**
     * Without a speech service there is nothing to listen with, so the widget is not offered it: no streaming token
     * and no Cloud Poodll token on the page.
     */
    public function test_not_offered_without_a_speech_service(): void {
        $record = $this->make_item(['listen' => true]);
        $exported = $this->export($record, '');
        $this->assertFalse($exported->listenavailable);
        $this->assertFalse(isset($exported->speechtoken));
    }

    /**
     * With a Cloud Poodll token but no streaming token the recorder uploads the audio for recognition, as the other
     * speech items do on such a site, so the widget is still offered the microphone.
     */
    public function test_offered_with_only_a_site_token(): void {
        $exported = $this->export($this->make_item(['listen' => true]), 'cptoken');
        $this->assertTrue($exported->listenavailable);
        $this->assertFalse($exported->speechtoken);
        $this->assertSame('', $exported->speechtokentype);
    }

    /**
     * The AI tools are told what the time limit means for this item.
     */
    public function test_time_limit_is_in_the_import_spec(): void {
        $spec = itemtype::aigen_fetch_import_spec();
        $fields = array_column($spec['fields'], null, 'jsonname');
        $this->assertArrayHasKey('timelimit', $fields);
        $description = $fields['timelimit']['description'];
        $this->assertStringContainsString('capabilities.listen', $description);
        $this->assertStringContainsString((string) itemtype::LISTEN_MAX_SECONDS, $description);
    }
}
