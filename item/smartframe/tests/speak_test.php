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

use minilessonitem_smartframe\external\speak;
use mod_minilesson\constants;
use mod_minilesson\import;
use mod_minilesson\utils;

/**
 * Tests for the web service that speaks text for a widget, and for the voices on the item.
 *
 * The speech service is never called. Each test puts the audio it expects in the speech cache first, under the
 * key that utils::fetch_polly_url() reads, so a request only gets an answer if the text, voice and speed that the
 * service chose are the ones the test says it should have chosen. Anything else would need the network.
 *
 * @package    minilessonitem_smartframe
 * @category   test
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \minilessonitem_smartframe\external\speak
 * @covers     \minilessonitem_smartframe\itemtype
 */
final class speak_test extends \advanced_testcase {
    /** @var \stdClass the course */
    protected $course;

    /** @var \stdClass the lesson's course module */
    protected $cm;

    /** @var \stdClass the lesson's record */
    protected $moduleinstance;

    /** @var \stdClass a learner in the course */
    protected $student;

    /** @var int a counter, so each seeded audio has its own URL */
    protected $urlcount = 0;

    /**
     * A course with a lesson and a learner, and a speech token that needs no network.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->course = $this->getDataGenerator()->create_course();
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->cm = $this->create_lesson('Lesson one');
        $this->moduleinstance = $DB->get_record('minilesson', ['id' => $this->cm->instance], '*', MUST_EXIST);

        set_config('apiuser', 'testuser', constants::M_COMPONENT);
        set_config('apisecret', 'testsecret', constants::M_COMPONENT);
        $tokencache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $tokencache->set('recentpoodlltoken', (object) ['token' => 'faketoken', 'validuntil' => 0]);
        $tokencache->set('recentpoodlluser', 'testuser');
    }

    /**
     * Create an empty lesson in the test course.
     *
     * @param string $name the lesson's name
     * @return \stdClass the course module
     */
    protected function create_lesson(string $name): \stdClass {
        $moduledata = (object) [
            'name' => $name,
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
        return get_coursemodule_from_id('minilesson', $cmid, 0, false, MUST_EXIST);
    }

    /**
     * A widget, as one HTML file.
     *
     * @param array $capabilities the manifest's capabilities
     * @return string
     */
    protected function widget_html(array $capabilities): string {
        $manifest = [
            'schemaVersion' => 1,
            'id' => 'speak-test',
            'title' => 'Speak test',
            'defaultUiLanguage' => 'en',
            'uiLanguages' => ['en'],
            'capabilities' => (object) $capabilities,
        ];
        if (!empty($capabilities['speak'])) {
            $manifest['minimumHostProtocol'] = 2;
        }
        return '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<script type="application/json" id="poodll-widget-manifest">' . json_encode($manifest) . '</script>'
            . '</head><body><p>A widget</p></body></html>';
    }

    /**
     * Add a Smart Frame item to a lesson, through the import, as an AI tool would.
     *
     * @param array $capabilities the widget's capabilities
     * @param array $fields more import fields for the item (voices, speed)
     * @param \stdClass|null $cm the lesson, if not the test's own
     * @return \stdClass the item record
     */
    protected function make_item(array $capabilities, array $fields = [], ?\stdClass $cm = null): \stdClass {
        global $DB;
        $cm = $cm ?: $this->cm;
        $moduleinstance = $DB->get_record('minilesson', ['id' => $cm->instance], '*', MUST_EXIST);
        $item = $fields + [
            'type' => 'smartframe',
            'name' => 'Speaker',
            'instructions' => 'Listen.',
            'voicea' => 'Joanna',
            'voiceb' => 'Matthew',
            'widgethtml' => $this->widget_html($capabilities),
        ];
        $payload = json_decode(json_encode(['items' => [$item], 'files' => (object) []]));
        $import = new import($moduleinstance, \context_module::instance($cm->id), $this->course, $cm);
        $import->set_reader($payload, true);
        $results = $import->import_process();
        $this->assertSame([], $results->errors, 'The test item should import cleanly');
        $records = $DB->get_records(
            constants::M_QTABLE,
            ['minilesson' => $moduleinstance->id],
            'id DESC',
            '*',
            0,
            1
        );
        return reset($records);
    }

    /**
     * Put audio in the speech cache, where utils::fetch_polly_url() looks first. The key is the one it builds from
     * the text, the voice and the speed (it leaves the speed out for normal speed, and keeps the SSML option's key
     * apart, so a request that used it would not find this audio).
     *
     * @param string $text the text exactly as it should reach the speech service
     * @param string $voice the voice code
     * @param int $option the speed option
     * @return string the URL that is now cached for it
     */
    protected function seed_audio(string $text, string $voice, int $option = constants::TTS_NORMAL): string {
        $keyed = [constants::TTS_SLOW, constants::TTS_VERYSLOW, constants::TTS_SSML];
        $speedkey = in_array($option, $keyed, true) ? '|' . $option : '';
        $key = sha1($text . '|ssml|' . $voice . $speedkey);
        $url = 'https://cdn.example.org/pollyfile/' . (++$this->urlcount) . '.mp3';
        \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'polly')->set($key, $url);
        return $url;
    }

    /**
     * Call the web service as the learner.
     *
     * @param \stdClass $item the item
     * @param string $voice
     * @param string $text
     * @param bool $slow
     * @return array the answer
     */
    protected function ask(\stdClass $item, string $voice, string $text, bool $slow = false): array {
        $this->setUser($this->student);
        $result = speak::execute($this->cm->id, $item->id, $voice, $text, $slow);
        return \core_external\external_api::clean_returnvalue(speak::execute_returns(), $result);
    }

    /**
     * The item as the lesson holds it.
     *
     * @param \stdClass $record the item record
     * @return itemtype
     */
    protected function itemtype(\stdClass $record): itemtype {
        global $DB;
        $record = $DB->get_record(constants::M_QTABLE, ['id' => $record->id], '*', MUST_EXIST);
        return utils::fetch_item_from_itemrecord($record, $this->moduleinstance, \context_module::instance($this->cm->id));
    }

    /**
     * The import gives the item its two voices and its speed.
     */
    public function test_item_voices_come_from_the_import(): void {
        $item = $this->make_item(['speak' => ['A', 'B']], ['voiceopt' => 'slow']);
        $this->assertSame('Joanna', $item->{itemtype::VOICEA});
        $this->assertSame('Matthew', $item->{itemtype::VOICEB});
        $this->assertEquals(constants::TTS_SLOW, $item->{constants::POLLYOPTION});
        $itemtype = $this->itemtype($item);
        $this->assertSame('Joanna', $itemtype->get_voice_code('A'));
        $this->assertSame('Matthew', $itemtype->get_voice_code('B'));
        $this->assertSame('', $itemtype->get_voice_code('C'));
        $this->assertSame(['A', 'B'], $itemtype->get_speak_voices());
    }

    /**
     * Voice B is the same as voice A when it is empty, and a voice the widget did not declare is not offered.
     */
    public function test_voices_offered(): void {
        global $DB;
        $item = $this->make_item(['speak' => ['B', 'A', 'A']]);
        $DB->set_field(constants::M_QTABLE, itemtype::VOICEB, '', ['id' => $item->id]);
        $itemtype = $this->itemtype($item);
        $this->assertSame('Joanna', $itemtype->get_voice_code('B'), 'Voice B falls back to voice A');
        $this->assertSame(['A', 'B'], $itemtype->get_speak_voices(), 'Listed once each, in order');

        $only = $this->itemtype($this->make_item(['speak' => ['B']]));
        $this->assertSame(['B'], $only->get_speak_voices());

        $none = $this->itemtype($this->make_item(['resize' => true]));
        $this->assertSame([], $none->get_speak_voices(), 'A widget that does not speak is offered nothing');

        $withoutvoice = $this->make_item(['speak' => ['A']]);
        $DB->set_field(constants::M_QTABLE, itemtype::VOICEA, '', ['id' => $withoutvoice->id]);
        $this->assertSame([], $this->itemtype($withoutvoice)->get_speak_voices(), 'No voice, so nothing to offer');
    }

    /**
     * The speed is the item's, unless the widget asks for slow, and is never the SSML option.
     */
    public function test_speed_options(): void {
        global $DB;
        $item = $this->make_item(['speak' => ['A']]);
        $cases = [
            // Item option => [normal request, slow request].
            [constants::TTS_NORMAL, constants::TTS_NORMAL, constants::TTS_SLOW],
            [constants::TTS_SLOW, constants::TTS_SLOW, constants::TTS_SLOW],
            [constants::TTS_VERYSLOW, constants::TTS_VERYSLOW, constants::TTS_SLOW],
            [constants::TTS_SSML, constants::TTS_NORMAL, constants::TTS_SLOW],
            [constants::TTS_NOTTS, constants::TTS_NORMAL, constants::TTS_SLOW],
            [99, constants::TTS_NORMAL, constants::TTS_SLOW],
        ];
        foreach ($cases as [$setting, $normal, $slow]) {
            $DB->set_field(constants::M_QTABLE, constants::POLLYOPTION, $setting, ['id' => $item->id]);
            $itemtype = $this->itemtype($item);
            $this->assertSame($normal, $itemtype->get_speak_option(false), 'Item option ' . $setting);
            $this->assertSame($slow, $itemtype->get_speak_option(true), 'Slow, item option ' . $setting);
        }
    }

    /**
     * A request is answered with the audio for its text, in the voice and at the speed of the item.
     */
    public function test_speaks_in_the_items_voice_and_speed(): void {
        $item = $this->make_item(['speak' => ['A', 'B']]);
        $urla = $this->seed_audio('Kia ora', 'Joanna');
        $urlb = $this->seed_audio('Kia ora', 'Matthew');
        $slowa = $this->seed_audio('Kia ora', 'Joanna', constants::TTS_SLOW);
        $slowb = $this->seed_audio('Kia ora', 'Matthew', constants::TTS_SLOW);

        $this->assertSame(['status' => 'ok', 'url' => $urla], $this->ask($item, 'A', 'Kia ora'));
        $this->assertSame(['status' => 'ok', 'url' => $urlb], $this->ask($item, 'B', 'Kia ora'));
        $this->assertSame(['status' => 'ok', 'url' => $slowa], $this->ask($item, 'A', 'Kia ora', true));
        $this->assertSame(['status' => 'ok', 'url' => $slowb], $this->ask($item, 'B', 'Kia ora', true));
    }

    /**
     * The item's own speed is used, and the SSML option is never used however the item is set.
     */
    public function test_item_speed_is_used_and_ssml_never(): void {
        global $DB;
        $item = $this->make_item(['speak' => ['A']], ['voiceopt' => 'slow']);
        $normal = $this->seed_audio('Ka kite', 'Joanna');
        $slow = $this->seed_audio('Ka kite', 'Joanna', constants::TTS_SLOW);
        $ssml = $this->seed_audio('Ka kite', 'Joanna', constants::TTS_SSML);
        $this->assertSame($slow, $this->ask($item, 'A', 'Ka kite')['url'], 'The item is set to slow');

        $DB->set_field(constants::M_QTABLE, constants::POLLYOPTION, constants::TTS_SSML, ['id' => $item->id]);
        $this->assertSame($normal, $this->ask($item, 'A', 'Ka kite')['url'], 'SSML becomes normal speed');
        $this->assertNotSame($ssml, $this->ask($item, 'A', 'Ka kite', true)['url']);
    }

    /**
     * Markup and control characters never reach the speech service: the text it is given is plain.
     */
    public function test_text_is_cleaned(): void {
        $item = $this->make_item(['speak' => ['A']]);
        $cases = [
            // What the widget sent => what the speech service should be given.
            '<speak>Hello</speak>' => 'speakHello/speak',
            "<audio src='https://evil.example/x.mp3'/>Hi" => "audio src='https://evil.example/x.mp3'/Hi",
            "Hello\u{202E} wor\u{200B}ld\n\tnow" => 'Hello world now',
            "  lots   of \n\n space  " => 'lots of space',
            'Tom & Jerry' => 'Tom & Jerry',
        ];
        foreach ($cases as $sent => $cleaned) {
            $url = $this->seed_audio($cleaned, 'Joanna');
            $this->assertSame(['status' => 'ok', 'url' => $url], $this->ask($item, 'A', $sent), json_encode($sent));
        }
        // Text over the length limit is cut, not refused.
        $url = $this->seed_audio(str_repeat('a', speak::MAX_TEXT_LENGTH), 'Joanna');
        $this->assertSame($url, $this->ask($item, 'A', str_repeat('a', 5000))['url']);
    }

    /**
     * A NUL byte in the text is refused by Moodle's own parameter check, before the service runs. The page's own
     * cleaner removes it first, so a lesson page never sends one.
     */
    public function test_nul_byte_is_refused_by_the_parameter_check(): void {
        $item = $this->make_item(['speak' => ['A']]);
        $this->seed_audio('nulbyte', 'Joanna');
        $this->expectException(\core\exception\invalid_parameter_exception::class);
        $this->ask($item, 'A', "nul\0byte");
    }

    /**
     * Requests that are not valid are refused before anything is fetched.
     */
    public function test_invalid_requests(): void {
        $item = $this->make_item(['speak' => ['A']]);
        $this->seed_audio('Kia ora', 'Joanna');
        $this->seed_audio('Kia ora', 'Matthew');
        $invalid = ['status' => 'invalid', 'url' => ''];

        $this->assertSame($invalid, $this->ask($item, 'B', 'Kia ora'), 'The widget did not declare voice B');
        $this->assertSame($invalid, $this->ask($item, 'C', 'Kia ora'), 'There is no voice C');
        $this->assertSame($invalid, $this->ask($item, 'a', 'Kia ora'), 'Voice letters are upper case');
        $this->assertSame($invalid, $this->ask($item, '', 'Kia ora'));
        $this->assertSame($invalid, $this->ask($item, 'A', ''));
        $this->assertSame($invalid, $this->ask($item, 'A', "  \n\t "));
        $this->assertSame($invalid, $this->ask($item, 'A', '<<>>'), 'Nothing is left once the markup characters go');
        $this->assertSame($invalid, $this->ask($item, 'A', "\u{200B}\u{202E}"));

        // A widget that does not speak, and an item with no voice.
        $quiet = $this->make_item(['resize' => true]);
        $this->assertSame($invalid, $this->ask($quiet, 'A', 'Kia ora'));
        global $DB;
        $silent = $this->make_item(['speak' => ['A']]);
        $DB->set_field(constants::M_QTABLE, itemtype::VOICEA, '', ['id' => $silent->id]);
        $this->assertSame($invalid, $this->ask($silent, 'A', 'Kia ora'));
    }

    /**
     * An invalid request does not use up the learner's allowance.
     */
    public function test_invalid_requests_are_not_counted(): void {
        $item = $this->make_item(['speak' => ['A']]);
        for ($i = 0; $i < speak::MAX_PER_HOUR + 5; $i++) {
            $this->assertSame('invalid', $this->ask($item, 'A', '')['status']);
        }
        $url = $this->seed_audio('Kia ora', 'Joanna');
        $this->assertSame($url, $this->ask($item, 'A', 'Kia ora')['url']);
    }

    /**
     * The service only works for a Smart Frame item of the lesson it is asked about.
     */
    public function test_wrong_item_or_lesson_is_refused(): void {
        global $DB;
        $item = $this->make_item(['speak' => ['A']]);
        $cm2 = $this->create_lesson('Lesson two');
        $item2 = $this->make_item(['speak' => ['A']], [], $cm2);
        $this->setUser($this->student);

        // An item that is not a Smart Frame.
        $other = $DB->get_record(constants::M_QTABLE, ['id' => $item->id]);
        unset($other->id);
        $other->type = 'page';
        $otherid = $DB->insert_record(constants::M_QTABLE, $other);
        try {
            speak::execute($this->cm->id, $otherid, 'A', 'Kia ora');
            $this->fail('An item of another type should be refused');
        } catch (\dml_missing_record_exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // An item from another lesson.
        try {
            speak::execute($this->cm->id, $item2->id, 'A', 'Kia ora');
            $this->fail('An item of another lesson should be refused');
        } catch (\dml_missing_record_exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Things that do not exist.
        $this->expectException(\dml_missing_record_exception::class);
        speak::execute($this->cm->id, $item->id + 1000, 'A', 'Kia ora');
    }

    /**
     * Someone who cannot view the lesson cannot use the service.
     */
    public function test_needs_access_to_the_lesson(): void {
        $item = $this->make_item(['speak' => ['A']]);
        $this->seed_audio('Kia ora', 'Joanna');
        $stranger = $this->getDataGenerator()->create_user();
        $this->setUser($stranger);
        $this->expectException(\moodle_exception::class);
        speak::execute($this->cm->id, $item->id, 'A', 'Kia ora');
    }

    /**
     * The hourly allowance is per learner and per item.
     */
    public function test_allowance(): void {
        $item = $this->make_item(['speak' => ['A']]);
        $item2 = $this->make_item(['speak' => ['A']]);
        $url = $this->seed_audio('Kia ora', 'Joanna');

        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        for ($i = 0; $i < speak::MAX_PER_HOUR; $i++) {
            $this->assertTrue(speak::count_request($this->student->id, $item->id), 'Request ' . ($i + 1));
        }
        $this->assertFalse(speak::count_request($this->student->id, $item->id), 'Over the allowance');
        $this->assertFalse(speak::count_request($this->student->id, $item->id));

        $this->assertSame(['status' => 'limit', 'url' => ''], $this->ask($item, 'A', 'Kia ora'));
        $this->assertTrue(speak::count_request($this->student->id, $item2->id), 'Another item has its own allowance');
        $this->assertTrue(speak::count_request($other->id, $item->id), 'Another learner has their own allowance');
        $this->assertSame($url, $this->ask($item2, 'A', 'Kia ora')['url']);
    }

    /**
     * Requests that are answered from the cache count too, so a loop of the same text is still stopped.
     */
    public function test_cached_requests_count(): void {
        $item = $this->make_item(['speak' => ['A']]);
        $this->seed_audio('Kia ora', 'Joanna');
        for ($i = 0; $i < speak::MAX_PER_HOUR; $i++) {
            $this->assertSame('ok', $this->ask($item, 'A', 'Kia ora')['status']);
        }
        $this->assertSame('limit', $this->ask($item, 'A', 'Kia ora')['status']);
    }

    /**
     * An item saved with a widget that speaks gets a real voice, the same one every time.
     */
    public function test_a_voice_is_settled_when_the_item_has_none(): void {
        global $DB;
        $item = $this->make_item(['speak' => ['A']]);
        $DB->set_field(constants::M_QTABLE, itemtype::VOICEA, '', ['id' => $item->id]);
        $expected = (string) array_key_first(constants::ALL_VOICES[constants::M_LANG_ENUS]);

        $method = new \ReflectionMethod(itemtype::class, 'settle_voice');
        $method->setAccessible(true);
        $itemtype = $this->itemtype($item);
        $method->invoke($itemtype);
        $this->assertSame($expected, $DB->get_field(constants::M_QTABLE, itemtype::VOICEA, ['id' => $item->id]));
        $this->assertSame($expected, $itemtype->get_voice_code('A'));

        // A voice the teacher chose is left alone.
        $DB->set_field(constants::M_QTABLE, itemtype::VOICEA, 'Matthew', ['id' => $item->id]);
        $method->invoke($this->itemtype($item));
        $this->assertSame('Matthew', $DB->get_field(constants::M_QTABLE, itemtype::VOICEA, ['id' => $item->id]));

        // A widget that does not speak is given nothing.
        $quiet = $this->make_item(['resize' => true]);
        $DB->set_field(constants::M_QTABLE, itemtype::VOICEA, '', ['id' => $quiet->id]);
        $method->invoke($this->itemtype($quiet));
        $this->assertSame('', (string) $DB->get_field(constants::M_QTABLE, itemtype::VOICEA, ['id' => $quiet->id]));
    }

    /**
     * What the item's JS is given: the voices the widget may use.
     */
    public function test_export_gives_the_voices(): void {
        global $PAGE;
        $PAGE->set_url('/mod/minilesson/view.php', ['id' => $this->cm->id]);
        $output = $PAGE->get_renderer('mod_minilesson');
        $speaking = $this->itemtype($this->make_item(['speak' => ['B', 'A']]))->export_for_template($output);
        $this->assertSame(['A', 'B'], $speaking->speakvoices);
        $quiet = $this->itemtype($this->make_item(['resize' => true]))->export_for_template($output);
        $this->assertSame([], $quiet->speakvoices);
    }
}
