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

use minilessonitem_smartframe\local\package;
use minilessonitem_smartframe\local\package_exception;
use minilessonitem_smartframe\local\widgetstore;
use minilessonitem_smartframe\local\widgettext;
use mod_minilesson\local\itemtype\item;
use mod_minilesson\constants;
use mod_minilesson\utils;

/**
 * A widget item: an uploaded Poodll Widget Package (one HTML file, or a ZIP of HTML, CSS, JS and media) that
 * runs in a sandboxed iframe, and may report a score. Its files are unpacked into Moodle and served by widget.php
 * (see local\widgetstore).
 *
 * @package    minilessonitem_smartframe
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class itemtype extends item {
    /** @var array Language skills (or "content") this item type focuses on. */
    public static $skills = [constants::SKILL_CONTENT];

    /** @var string File area holding the widget's ZIP or HTML file. */
    public const FILE = 'customfile1';
    /** @var string The published revision (sha256 of the ZIP), '' until published. */
    public const REVISION = 'customtext1';
    /** @var string The interface language: 'auto' or a language tag from the manifest. */
    public const UILANGUAGE = 'customtext2';
    /** @var string The checked manifest, as JSON. */
    public const MANIFEST = 'customdata1';
    /** @var string What to do with a score the widget reports: one of the GRADE_* values. */
    public const GRADEPOLICY = 'customint2';
    /** @var string Import only: the widget as HTML text, saved as the item's widget file. Not a database column. */
    public const WIDGETHTML = 'widgethtml';
    /** @var string Column holding the voice a widget speaks with when it asks for voice A. */
    public const VOICEA = constants::POLLYVOICE;
    /** @var string Column holding the voice for voice B. Empty means the same voice as A. */
    public const VOICEB = 'customtext3';
    /** @var int The longest recording, in seconds, for a widget that listens, when the item sets no time limit. */
    public const LISTEN_DEFAULT_SECONDS = 30;
    /**
     * @var int The longest recording a time limit can allow, in seconds. A request to listen ends after two minutes
     * (the host's longest wait), so a longer recording could not be finished. The free speaking item is for long answers.
     */
    public const LISTEN_MAX_SECONDS = 60;

    /** @var int Ignore the widget's score. */
    public const GRADE_IGNORE = 0;
    /** @var int Save the widget's score with the attempt, but do not count it in the lesson grade. */
    public const GRADE_RECORD = 1;
    /** @var int Count the widget's score in the lesson grade, scaled to the item's total marks. */
    public const GRADE_USE = 2;

    /** @var string The interface language setting that picks a language for each learner. */
    public const UILANGUAGE_AUTO = 'auto';

    /**
     * The stored manifest of this item's widget.
     *
     * @return \stdClass|null
     */
    public function get_manifest(): ?\stdClass {
        $json = $this->itemrecord->{self::MANIFEST} ?? '';
        $manifest = $json ? json_decode($json) : null;
        return $manifest instanceof \stdClass ? $manifest : null;
    }

    /**
     * The voices of this item that the widget may ask the lesson to speak with: the ones its manifest declares,
     * if the item has a voice to speak them in. Empty when the widget does not speak, or has no voice yet.
     *
     * @return string[] 'A' and/or 'B', in that order
     */
    public function get_speak_voices(): array {
        $manifest = $this->get_manifest();
        $declared = $manifest->capabilities->speak ?? [];
        if (!is_array($declared) || $this->get_voice_code('A') === '') {
            return [];
        }
        return array_values(array_intersect(package::VOICES, $declared));
    }

    /**
     * The TTS voice behind one of the item's voices. Voice B falls back to voice A, as in the conversation item.
     *
     * @param string $voice 'A' or 'B'
     * @return string the voice code, or '' if there is none
     */
    public function get_voice_code(string $voice): string {
        $a = trim((string) ($this->itemrecord->{self::VOICEA} ?? ''));
        if ($voice === 'B') {
            $b = trim((string) ($this->itemrecord->{self::VOICEB} ?? ''));
            return $b !== '' ? $b : $a;
        }
        return $voice === 'A' ? $a : '';
    }

    /**
     * The speed option for a spoken text. A widget can ask for slow speech, and otherwise gets the speed the item
     * is set to. It never gets the SSML option, which would send the text to the speech service as markup, and the
     * "no TTS" option is not a speed at all.
     *
     * @param bool $slow whether the widget asked for slow speech
     * @return int one of constants::TTS_NORMAL, TTS_SLOW or TTS_VERYSLOW
     */
    public function get_speak_option(bool $slow): int {
        if ($slow) {
            return constants::TTS_SLOW;
        }
        $option = (int) ($this->itemrecord->{constants::POLLYOPTION} ?? constants::TTS_NORMAL);
        return in_array($option, [constants::TTS_SLOW, constants::TTS_VERYSLOW], true) ? $option : constants::TTS_NORMAL;
    }

    /**
     * Whether the widget declares that it asks the lesson to listen to the learner.
     *
     * @return bool
     */
    public function widget_listens(): bool {
        $manifest = $this->get_manifest();
        return !empty($manifest->capabilities->listen);
    }

    /**
     * Whether the widget declares that it sends details of its result, for the review of the attempt.
     *
     * @return bool
     */
    public function widget_sends_details(): bool {
        $manifest = $this->get_manifest();
        return !empty($manifest->capabilities->details);
    }

    /**
     * The longest a learner may record for a widget that listens, in seconds. The item's time limit, or a short
     * default when it has none, never more than LISTEN_MAX_SECONDS: each recording costs speech recognition.
     *
     * @return int
     */
    public function get_listen_maxtime(): int {
        $seconds = (int) ($this->itemrecord->{constants::TIMELIMIT} ?? 0);
        return $seconds > 0 ? min($seconds, self::LISTEN_MAX_SECONDS) : self::LISTEN_DEFAULT_SECONDS;
    }

    /**
     * Give the item what the lesson's speech recorder needs, if the widget listens and there is a speech service to
     * listen with. It is set up as in the free speaking item, except that nothing is saved: the audio goes to speech
     * recognition and the widget gets the words, not the recording.
     *
     * @param \stdClass $testitem the item data, changed in place
     */
    protected function set_listen_details(\stdClass $testitem): void {
        $testitem->listenavailable = false;
        if (!$this->widget_listens()) {
            return;
        }
        $tokenobject = utils::fetch_streaming_token($this->moduleinstance->region);
        if (!$tokenobject && empty($this->token)) {
            // No speech service to recognise with, so there is no point in offering to listen.
            return;
        }
        $this->set_cloudpoodll_details($testitem, $this->get_listen_maxtime());
        $testitem->speechtoken = $tokenobject ? $tokenobject->token : false;
        $testitem->speechtokenregion = $tokenobject ? $tokenobject->region : '';
        $testitem->speechtokenvalidseconds = $tokenobject ? $tokenobject->validseconds : 0;
        $testitem->speechtokentype = $tokenobject ? $tokenobject->tokentype : '';
        if (get_config(constants::M_COMPONENT, 'alternatestreaming')) {
            $testitem->forcestreaming = true;
        }
        $testitem->listenavailable = true;
    }

    /**
     * Load the item, and say whether it counts towards the lesson grade.
     *
     * The lesson asks $gradeable to decide, for a lesson that is this one item, whether there is a
     * results page to finish on. A widget whose score is ignored has none, like a content page.
     *
     * @param \stdClass $itemrecord
     * @param \stdClass|false $moduleinstance
     * @param \context|false $context
     */
    public function from_record($itemrecord, $moduleinstance = false, $context = false) {
        parent::from_record($itemrecord, $moduleinstance, $context);
        $this->gradeable = $this->grade_policy() !== self::GRADE_IGNORE;
    }

    /**
     * What the lesson does with the widget's score: one of the GRADE_* values.
     *
     * A widget that says it never reports a score is treated as ungraded, whatever the setting says.
     *
     * @return int
     */
    public function grade_policy(): int {
        $policy = (int) ($this->itemrecord->{self::GRADEPOLICY} ?? self::GRADE_IGNORE);
        if ($policy !== self::GRADE_RECORD && $policy !== self::GRADE_USE) {
            return self::GRADE_IGNORE;
        }
        $manifest = $this->get_manifest();
        if (!$manifest || empty($manifest->capabilities->grade)) {
            return self::GRADE_IGNORE;
        }
        return $policy;
    }

    /**
     * Export the data for the mustache template, and for the item's JS.
     *
     * @param \renderer_base $output renderer
     * @return \stdClass
     */
    public function export_for_template(\renderer_base $output) {
        global $CFG;

        $testitem = parent::export_for_template($output);
        $testitem = $this->get_polly_options($testitem);
        $testitem = $this->set_layout($testitem);

        $itemrecord = $this->itemrecord;
        $testitem->widgeturl = '';
        $testitem->widgetbase = '';
        $testitem->widgettitle = '';
        $manifest = $this->get_manifest();
        $revision = $itemrecord->{self::REVISION} ?? '';
        $itemid = (int) ($itemrecord->id ?? 0);

        // A saved item whose widget files are missing (a restored, copied or failed item) gets them now.
        if ($manifest && $itemid && !widgetstore::is_published($this->context, $itemid, $revision, $manifest->entry)) {
            $revision = $this->publish_widget() ? $this->itemrecord->{self::REVISION} : '';
            $manifest = $this->get_manifest();
        }

        if ($manifest && widgetstore::is_revision($revision)) {
            $uilanguage = self::resolve_ui_language(
                $itemrecord->{self::UILANGUAGE} ?? self::UILANGUAGE_AUTO,
                $manifest,
                $this->moduleinstance
            );
            $parentorigin = self::origin_of($CFG->wwwroot);
            $url = new \moodle_url(widgetstore::entry_url($itemid, $revision, $manifest->entry), [
                'lang' => $uilanguage,
                'parentOrigin' => $parentorigin,
            ]);
            $testitem->widgeturl = $url->out(false);
            $testitem->widgetbase = widgetstore::base_url($itemid, $revision);
            $testitem->widgettitle = $manifest->title;
            $testitem->widgetresizes = !empty($manifest->capabilities->resize);
            $testitem->uilanguage = $uilanguage;
            $testitem->parentorigin = $parentorigin;
        }

        // What the widget may ask the lesson to do. The item's JS offers only these.
        $testitem->speakvoices = $this->get_speak_voices();
        $this->set_listen_details($testitem);

        // Result details are shown with the item's result, and the results page lists only items that count in the
        // lesson grade. So a widget is offered the chance to send details only for such an item.
        $testitem->detailsavailable = $this->widget_sends_details() && $this->grade_policy() === self::GRADE_USE;

        $testitem->gradepolicy = $this->grade_policy();
        $testitem->totalmarks = max(1, (int) ($itemrecord->{constants::TOTALMARKS} ?? 1));

        return $testitem;
    }

    /**
     * Pick the interface language for this learner, from the languages the widget offers.
     *
     * 'auto' tries, in order: the learner's own native language preference, the lesson's native language,
     * then the learner's Moodle language. Each is matched exactly, then by its base language (fr-CA takes fr).
     * When nothing matches, the widget's default language is used.
     *
     * @param string $setting the item's setting: 'auto' or a language tag
     * @param \stdClass $manifest the checked manifest
     * @param \stdClass|false $moduleinstance the minilesson
     * @return string a language tag from the manifest
     */
    public static function resolve_ui_language(string $setting, \stdClass $manifest, $moduleinstance): string {
        $offered = $manifest->uiLanguages ?? [];
        $default = $manifest->defaultUiLanguage ?? ($offered[0] ?? 'en');
        if ($setting !== self::UILANGUAGE_AUTO) {
            $wanted = [$setting];
        } else {
            $wanted = [
                get_user_preferences(constants::NATIVELANG_PREF),
                $moduleinstance->nativelang ?? null,
                current_language(),
            ];
        }
        foreach ($wanted as $lang) {
            $tag = is_string($lang) ? package::canonical_lang($lang) : false;
            if (!$tag) {
                continue;
            }
            $match = self::match_language($tag, $offered);
            if ($match) {
                return $match;
            }
        }
        return $default;
    }

    /**
     * Match a language tag to one of a list: exactly, then by base language.
     *
     * @param string $tag the wanted tag
     * @param array $offered the tags on offer
     * @return string|null the matching tag from $offered
     */
    protected static function match_language(string $tag, array $offered): ?string {
        foreach ($offered as $lang) {
            if (strcasecmp($lang, $tag) === 0) {
                return $lang;
            }
        }
        $base = strtolower(explode('-', $tag)[0]);
        foreach ($offered as $lang) {
            if (strtolower($lang) === $base) {
                return $lang;
            }
        }
        foreach ($offered as $lang) {
            if (strtolower(explode('-', $lang)[0]) === $base) {
                return $lang;
            }
        }
        return null;
    }

    /**
     * Save the item, then check and publish its widget.
     *
     * An import may give the widget as HTML text in "widgethtml" (see get_keycolumns()). It becomes the item's
     * widget file here, exactly as if a teacher had uploaded it.
     *
     * @return \stdClass result, as for the parent
     */
    public function update_insert_item() {
        $html = $this->itemrecord->{self::WIDGETHTML} ?? '';
        unset($this->itemrecord->{self::WIDGETHTML});
        if (is_string($html) && $html !== '' && empty($this->itemrecord->{self::FILE})) {
            // New HTML for an item that exists takes the place of the widget it had. (The save only adds files.)
            if (!empty($this->itemrecord->itemid)) {
                get_file_storage()->delete_area_files(
                    $this->context->id,
                    constants::M_COMPONENT,
                    self::FILE,
                    $this->itemrecord->itemid
                );
            }
            $this->itemrecord->{self::FILE} = [self::html_filename($html) => base64_encode($html)];
        }
        $ret = parent::update_insert_item();
        if (!$ret->error && !empty($ret->item->id)) {
            $this->itemrecord->id = $ret->item->id;
            $this->publish_widget();
            $this->settle_voice();
        }
        return $ret;
    }

    /**
     * Give a widget that speaks a real voice when it is saved. The speech cache is keyed by voice, so a voice
     * chosen at random for each request would never hit it. The form always gives a voice; this is for an item
     * that came by another route (an import or an edit through the web services) without one.
     */
    protected function settle_voice(): void {
        global $DB;
        $manifest = $this->get_manifest();
        if (empty($manifest->capabilities->speak) || trim((string) ($this->itemrecord->{self::VOICEA} ?? '')) !== '') {
            return;
        }
        $voices = constants::ALL_VOICES[$this->moduleinstance->ttslanguage] ?? [];
        $code = $voices ? (string) array_key_first($voices) : '';
        if ($code === '') {
            return;
        }
        $this->itemrecord->{self::VOICEA} = $code;
        $DB->set_field(constants::M_QTABLE, self::VOICEA, $code, ['id' => $this->itemrecord->id]);
    }

    /**
     * Remove the published copy of the widget, which is kept outside the item's file areas.
     */
    public function before_delete(): void {
        get_file_storage()->delete_area_files(
            $this->context->id,
            widgetstore::COMPONENT,
            widgetstore::FILEAREA,
            $this->itemrecord->id
        );
    }

    /**
     * Publish the widget again when its file was copied or uploaded on its own.
     */
    public function files_changed(): void {
        $this->publish_widget();
    }

    /**
     * The stored widget file (ZIP or HTML) of this item.
     *
     * @return \stored_file|null
     */
    protected function get_widget_file(): ?\stored_file {
        $fs = get_file_storage();
        $files = $fs->get_area_files(
            $this->context->id,
            constants::M_COMPONENT,
            self::FILE,
            $this->itemrecord->id,
            'id DESC',
            false
        );
        foreach ($files as $file) {
            if (package::is_package_name($file->get_filename())) {
                return $file;
            }
        }
        return null;
    }

    /**
     * Check this item's widget file, publish it, and store its manifest and revision.
     *
     * The authoring form has already checked the file, so failing here means it changed some other way
     * (an import) or the files could not be stored. The item then stays saved, with no revision, and the
     * learner sees a "not available" message rather than a broken frame.
     *
     * @return bool true if the widget is published
     */
    public function publish_widget(): bool {
        global $DB;
        $file = $this->get_widget_file();
        $manifest = null;
        $revision = '';
        $ok = false;
        if ($file) {
            try {
                $package = package::from_stored_file($file);
                $manifest = $package->get_manifest();
                widgetstore::publish($package, $this->context, (int) $this->itemrecord->id);
                $revision = $package->get_revision();
                $ok = true;
            } catch (package_exception $e) {
                debugging(
                    'Widget not published for item ' . $this->itemrecord->id . ': ' . $e->getMessage(),
                    DEBUG_DEVELOPER
                );
            }
        }
        $manifestjson = $manifest ? json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        // A failed retry when the lesson is shown changes nothing, so it writes nothing.
        if (
            ($this->itemrecord->{self::REVISION} ?? '') !== $revision
                || ($this->itemrecord->{self::MANIFEST} ?? '') !== $manifestjson
        ) {
            $DB->update_record(constants::M_QTABLE, (object) [
                'id' => $this->itemrecord->id,
                self::REVISION => $revision,
                self::MANIFEST => $manifestjson,
            ]);
        }
        $this->itemrecord->{self::REVISION} = $revision;
        $this->itemrecord->{self::MANIFEST} = $manifestjson;
        return $ok;
    }

    /**
     * The origin (scheme, host and port) of a URL.
     *
     * @param string $url the URL
     * @return string e.g. "https://school.example.org", or '' if it is not an http(s) URL
     */
    public static function origin_of(string $url): string {
        $bits = parse_url($url);
        if (!$bits || empty($bits['host']) || !in_array($bits['scheme'] ?? '', ['http', 'https'])) {
            return '';
        }
        $origin = $bits['scheme'] . '://' . strtolower($bits['host']);
        if (!empty($bits['port'])) {
            $origin .= ':' . $bits['port'];
        }
        return $origin;
    }

    /**
     * Columns for import and export.
     *
     * @return array
     */
    public static function get_keycolumns() {
        $keycols = parent::get_keycolumns();
        $keycols['int1'] = ['jsonname' => 'totalmarks', 'type' => 'int', 'optional' => true, 'default' => 1,
            'dbname' => constants::TOTALMARKS];
        $keycols['int2'] = ['jsonname' => 'gradepolicy', 'type' => 'int', 'optional' => true,
            'default' => self::GRADE_IGNORE, 'dbname' => self::GRADEPOLICY];
        $keycols['text2'] = ['jsonname' => 'uilanguage', 'type' => 'string', 'optional' => true,
            'default' => self::UILANGUAGE_AUTO, 'dbname' => self::UILANGUAGE];
        $keycols['text3'] = ['jsonname' => 'voiceb', 'type' => 'voice', 'optional' => true, 'default' => null,
            'dbname' => self::VOICEB];
        $keycols['text5'] = ['jsonname' => 'voicea', 'type' => 'voice', 'optional' => true, 'default' => null,
            'dbname' => self::VOICEA];
        $keycols['int4'] = ['jsonname' => 'voiceopt', 'type' => 'voiceopts', 'optional' => true,
            'default' => constants::TTS_NORMAL, 'dbname' => constants::POLLYOPTION];
        $keycols[self::FILE] = ['jsonname' => self::FILE, 'type' => 'anonymousfile', 'optional' => true,
            'default' => null, 'dbname' => false];
        // The widget as HTML text, for agents: base64 costs a model far more to write, and breaks more easily.
        // It is not a column: update_insert_item() saves it as the widget file, and the export writes an HTML
        // widget here (see export_item_adjust()).
        $keycols[self::WIDGETHTML] = ['jsonname' => self::WIDGETHTML, 'type' => 'string', 'optional' => true,
            'default' => '', 'dbname' => self::WIDGETHTML];
        return $keycols;
    }

    /**
     * When and why to choose this item type (agent-facing, used by the aigen web services).
     *
     * @return string
     */
    public static function aigen_fetch_usage() {
        return 'Runs an interactive activity that you write yourself as one self-contained HTML page (HTML, CSS and '
            . 'JavaScript): a game, a simulation, a drag and drop or sorting task, an interactive diagram, anything '
            . 'the other item types can not express. It runs in a sandbox with no network and no storage, and it '
            . 'can report a score to the lesson. Prefer the native item types for what they already do (quizzes, '
            . 'gap fills, speaking, listening, TTS audio): they need no code and teachers can edit them in Moodle, '
            . 'while a widget can only be changed by editing its file. Read the authoring guide before you write one.';
    }

    /**
     * How to write a widget, for an agent that composes one for an import: the instructions teachers give
     * their AI chat (ai/widget-instructions.md), after a preface on how they apply to an import.
     *
     * @return string|null the guide as markdown, or null if the file is missing
     */
    public static function aigen_fetch_authoring_guide() {
        $guidefile = __DIR__ . '/../ai/widget-instructions.md';
        if (!is_readable($guidefile)) {
            return null;
        }
        $guide = file_get_contents($guidefile);
        if ($guide === false) {
            return null;
        }
        $preface = <<<'MD'
# Composing a Smart Frame item for an import

The guide below was written for a teacher's AI chat, where the teacher tries the widget in the chat's preview
and then downloads the file. When you compose a widget item for an import instead:

1. **Write the widget exactly as the guide says:** one self-contained HTML file that follows sections 2 to 8,
   with the manifest block (section 3) and the protocol code (section 6) in it from the start.
2. **Let the teacher try it first if you can.** If you can show an HTML preview (an HTML artifact or canvas),
   show it and make the changes they ask for before you import. Once imported, a change is cheaper if it is
   small (see 7), but a big redesign still means sending the whole page, so settle the design in the preview first.
3. **Go through the export checklist (section 9)** and fix anything that fails.
4. **Put the whole HTML file, as text, in the item's `widgethtml` field.** Escape it as any JSON string
   (quotes, backslashes, newlines). Never base64 it, and do not use the payload's `files` object for it.
5. **Only HTML widgets can be imported.** Draw pictures as inline SVG, CSS or emoji. Do not put photos, audio
   or video in the file as `data:` URIs: they make it huge and slow to send. If the activity needs recordings,
   video or photos, tell the teacher it has to be a ZIP widget (section 10), which they upload on the item's
   form.
6. **Set the score fields:** for a widget that reports a score, set `gradepolicy` to 2 and `totalmarks` to the
   points it is worth in the lesson. For one with no score, leave `gradepolicy` at 0.
7. **To change a widget that is already in a lesson,** do not export and import: an import only adds a new
   item, and the old widget would stay. Read the item with `aigen_get_items`: an HTML widget comes back with its
   page in `widgethtml`. Change the page, keeping the manifest block and the protocol code, and send the whole
   changed page to `aigen_update_items` as `changes: {"widgethtml": "..."}`. It takes the place of the old widget
   in the same item, and the item's other settings stay as they are. For a small change, such as a word, a colour
   or one function, send `edits` instead: `edits: [{"field": "widgethtml", "old_text": "...", "new_text": "..."}]`.
   Each `old_text` must occur exactly once in the page as it is stored (copy it from what you read, with enough
   around it to be unique), and the page that results is checked like any other. Use whole `changes` when you
   rewrite a lot. A page that fails the checks is refused with the reason, and the old widget stays. A ZIP widget
   has no `widgethtml`: tell the teacher to upload the changed ZIP on the item's form.

The import checks the file the same way the upload form does, and refuses the item with the reason if
anything is wrong (no manifest, invalid JSON, not UTF-8, too big, ...). Fix the file and import again.

---


MD;
        return $preface . $guide;
    }

    /**
     * The agent-facing import field spec for widget items.
     *
     * @return array the import spec (usage, fields, fileareas, example)
     */
    public static function aigen_fetch_import_spec() {
        $fields = static::aigen_common_import_field_specs(['type', 'name', 'visible', 'instructions', 'timelimit']);
        $fields['type']['example'] = 'smartframe';
        $fields['timelimit']['description'] = 'The longest recording a learner can make, in seconds, for a widget whose '
            . 'manifest declares capabilities.listen. 0 (the default) means ' . self::LISTEN_DEFAULT_SECONDS
            . ' seconds. The most allowed is ' . self::LISTEN_MAX_SECONDS . '. Not used by a widget that does not listen.';

        $ownfields = [
            'gradepolicy' => [
                'description' => 'What the lesson does with the score the widget reports: 0 = ignore it (for a widget '
                    . 'with no score), 1 = save it with the attempt without counting it in the lesson grade, '
                    . '2 = count it in the lesson grade, scaled to totalmarks. Use 2 for a widget that reports a score.',
                'options' => [
                    ['value' => (string) self::GRADE_IGNORE, 'meaning' => 'Ignore the score (default)'],
                    ['value' => (string) self::GRADE_RECORD, 'meaning' => 'Save the score, but do not count it'],
                    ['value' => (string) self::GRADE_USE, 'meaning' => 'Count the score in the lesson grade'],
                ],
                'example' => '2',
            ],
            'totalmarks' => [
                'description' => 'The points the widget\'s score is worth in the lesson grade when gradepolicy is 2. '
                    . 'The widget reports earned/possible, and the item grade is that ratio times totalmarks.',
                'example' => '4',
            ],
            'uilanguage' => [
                'description' => 'The language of the widget\'s own interface (instructions, buttons, feedback), not '
                    . 'the language being taught. "auto" (the default) picks one of the widget\'s uiLanguages for each '
                    . 'learner: their native language, then the lesson\'s native language, then their Moodle language, '
                    . 'then the widget\'s defaultUiLanguage. Otherwise give one of the tags in the widget manifest\'s '
                    . 'uiLanguages, e.g. "ja".',
                'example' => 'auto',
            ],
            'voicea' => [
                'description' => 'Voice A: the TTS voice a widget speaks with when it asks to speak with voice A. Only '
                    . 'used by a widget whose manifest declares capabilities.speak. A voice display name '
                    . '(case-insensitive) for the lesson language, e.g. "Joanna" or "Matthew" (en-US), or "auto" to let '
                    . 'the server pick one.',
                'example' => 'auto',
            ],
            'voiceb' => [
                'description' => 'Voice B: the TTS voice for a widget\'s second speaker. Leave it out or "auto" for the '
                    . 'same voice as voice A. Give a different voice from voice A (a female and a male voice, say) when '
                    . 'the widget has two speakers.',
                'example' => 'auto',
            ],
            'voiceopt' => [
                'description' => 'Reading speed of the voices. A widget can still ask for slow speech on a request.',
                'default' => 'normal',
                'options' => [
                    ['value' => 'normal', 'meaning' => 'Normal speed (default)'],
                    ['value' => 'slow', 'meaning' => 'Slow reading speed'],
                    ['value' => 'veryslow', 'meaning' => 'Very slow reading speed'],
                ],
            ],
        ];
        foreach ($ownfields as $jsonname => $overlay) {
            $fields[$jsonname] = static::aigen_seed_field_spec($jsonname, $overlay);
        }

        $fields[self::WIDGETHTML] = static::aigen_seed_field_spec(self::WIDGETHTML, [
            'required' => true,
            'description' => 'The whole widget, written as the authoring guide says: one self-contained HTML file '
                . 'with its manifest block, as plain text in a JSON string (not base64). At most '
                . display_size(package::MAX_FILE_BYTES) . '. Required.',
            'example' => '<!doctype html><html lang="en"><head><meta charset="utf-8">...</html>',
        ]);

        return [
            'usage' => 'Compose one item per widget. Write the widget as the authoring guide says (one '
                . 'self-contained HTML file with its manifest block) and put the whole file, as text, in widgethtml. '
                . 'Do not base64 it and do not put it in the files object. The import checks it like the upload form '
                . 'does and refuses the item, with the reason, if it is not a valid widget. For a widget that '
                . 'reports a score set gradepolicy to 2 and totalmarks.',
            'fields' => array_values($fields),
            'fileareas' => [],
            'example' => [
                'items' => [
                    [
                        'type' => 'smartframe',
                        'name' => 'Māori greetings',
                        'instructions' => 'Choose the right greeting for each picture.',
                        'gradepolicy' => 2,
                        'totalmarks' => 4,
                        'uilanguage' => 'auto',
                        self::WIDGETHTML => "<!doctype html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n"
                            . "<script type=\"application/json\" id=\"poodll-widget-manifest\">{...}</script>\n"
                            . "... the rest of the widget ...\n</html>\n",
                    ],
                ],
            ],
        ];
    }

    /**
     * Open the widget of an import record (its widgethtml, or its one widget file), checking it as the upload
     * form does.
     *
     * @param \stdClass $newrecord the db-ready import record, with the payload's files attached as filearea arrays
     * @return package
     * @throws package_exception if there is not exactly one valid widget file
     */
    protected static function import_package($newrecord): package {
        $files = (array) ($newrecord->{self::FILE} ?? []);
        $html = (string) ($newrecord->{self::WIDGETHTML} ?? '');
        if ($html !== '') {
            if ($files) {
                throw new package_exception('error:importboth');
            }
            $path = make_request_directory() . '/widget.html';
            file_put_contents($path, $html);
            return new package($path, 'widget.html');
        }
        if (!$files) {
            throw new package_exception('error:importnofile');
        }
        if (count($files) > 1) {
            throw new package_exception('error:importonefile');
        }
        $filename = (string) array_key_first($files);
        if (!package::is_package_name($filename)) {
            throw new package_exception('error:importnofile');
        }
        $content = base64_decode((string) reset($files), true);
        if ($content === false || $content === '') {
            throw new package_exception('error:importbase64', s($filename));
        }
        $path = make_request_directory() . '/' . (package::is_html_name($filename) ? 'widget.html' : 'widget.zip');
        file_put_contents($path, $content);
        return new package($path, $filename);
    }

    /**
     * Refuse an imported widget item that would not work: a missing or invalid widget file, or a bad gradepolicy.
     *
     * @param \stdClass $newrecord the db-ready import record
     * @param \stdClass $cm the course module
     * @return false|\stdClass false when valid, or an error object with col and message
     */
    public static function validate_import($newrecord, $cm) {
        $error = new \stdClass();
        $error->col = '';
        $error->message = '';

        $policy = $newrecord->{self::GRADEPOLICY} ?? self::GRADE_IGNORE;
        if (!in_array((int) $policy, [self::GRADE_IGNORE, self::GRADE_RECORD, self::GRADE_USE], true)) {
            $error->col = self::GRADEPOLICY;
            $error->message = get_string('error:importgradepolicy', 'minilessonitem_smartframe');
            return $error;
        }
        try {
            self::import_package($newrecord);
        } catch (package_exception $e) {
            $error->col = empty($newrecord->{self::FILE}) ? self::WIDGETHTML : self::FILE;
            $error->message = $e->getMessage();
            return $error;
        }
        return false;
    }

    /**
     * Warn when an imported item asks for an interface language its widget does not have.
     *
     * @param \stdClass $newrecord the db-ready import record
     * @param \stdClass $cm the course module
     * @return array warning messages
     */
    public static function import_warnings($newrecord, $cm) {
        $setting = (string) ($newrecord->{self::UILANGUAGE} ?? self::UILANGUAGE_AUTO);
        if ($setting === '' || $setting === self::UILANGUAGE_AUTO) {
            return [];
        }
        try {
            $offered = self::import_package($newrecord)->get_manifest()->uiLanguages ?? [];
        } catch (package_exception $e) {
            return [];
        }
        $tag = package::canonical_lang($setting);
        if ($tag && self::match_language($tag, $offered)) {
            return [];
        }
        $a = (object) ['lang' => s($setting), 'languages' => s(implode(', ', $offered))];
        return [get_string('warning:importuilanguage', 'minilessonitem_smartframe', $a)];
    }

    /**
     * A file name for a widget given as HTML text: its manifest id, if it makes a file name, else "widget".
     *
     * @param string $html the widget HTML
     * @return string e.g. "maori-greetings.html"
     */
    protected static function html_filename(string $html): string {
        try {
            $path = make_request_directory() . '/widget.html';
            file_put_contents($path, $html);
            $id = (string) ((new package($path, 'widget.html'))->get_manifest()->id ?? '');
        } catch (package_exception $e) {
            $id = '';
        }
        $name = trim(clean_param(substr($id, 0, 60), PARAM_FILE), '. ');
        return ($name !== '' ? $name : 'widget') . '.html';
    }

    /**
     * Export an HTML widget as text in widgethtml, the way agents are asked to import one, so an agent can read
     * and change it. A ZIP widget stays a base64 file. The stored revision and manifest are left out: the
     * import works them out again from the widget.
     *
     * @param \stdClass $itemobj the item's export object, with its files
     * @param \stdClass $itemrecord the item's record
     * @return \stdClass
     */
    public static function export_item_adjust(\stdClass $itemobj, \stdClass $itemrecord): \stdClass {
        $keycols = static::get_keycolumns();
        foreach ([self::REVISION, self::MANIFEST] as $dbname) {
            foreach ($keycols as $keycol) {
                if ($keycol['dbname'] === $dbname) {
                    unset($itemobj->{$keycol['jsonname']});
                }
            }
        }
        $files = $itemobj->files[self::FILE] ?? [];
        if (count($files) === 1 && package::is_html_name((string) array_key_first($files))) {
            $html = base64_decode((string) reset($files));
            if (is_string($html) && mb_check_encoding($html, 'UTF-8')) {
                $itemobj->{self::WIDGETHTML} = $html;
                unset($itemobj->files[self::FILE]);
            }
        }
        return $itemobj;
    }

    /**
     * Clean the result details a widget sent, before the step is stored.
     *
     * The widget's page sends them to the learner's browser, which posts them with the step. Both are untrusted, and
     * a learner can post anything, so the details are cleaned here with the same rules as everything else a widget
     * sends (see widgettext). What is stored is a clean copy, or nothing if the details are not valid or are empty.
     *
     * @param \stdClass $step the posted step
     * @return \stdClass the step to store
     */
    public static function clean_posted_step(\stdClass $step): \stdClass {
        if (!property_exists($step, 'widgetdetails')) {
            return $step;
        }
        $details = widgettext::clean_details($step->widgetdetails);
        if ($details === null || ($details['summary'] === '' && !$details['rows'])) {
            unset($step->widgetdetails);
        } else {
            $step->widgetdetails = $details;
        }
        return $step;
    }

    /**
     * The widget's score shows as the item's score in the review, like any other item. If the widget sent details,
     * they are offered as "answer details" and shown by the smartframeresults template.
     *
     * @param \stdClass $result the step result
     * @param \stdClass $itemquizdata the item's quiz data
     */
    public function prepare_result(\stdClass $result, \stdClass $itemquizdata) {
        $result->hascorrectanswer = false;
        $result->hasincorrectanswer = false;
        $result->hasanswerdetails = false;

        $context = self::build_details_context($result->widgetdetails ?? null);
        if ($context) {
            $result->hasanswerdetails = true;
            $result->resultsdatajson = json_encode($context);
        }
    }

    /**
     * What the results template needs to show the stored details. They were cleaned when the step was posted, so this
     * only copies what has the expected shape (an attempt stored before details existed, or by another route, may
     * not) and works out the flags the template uses. Text is escaped by the template.
     *
     * @param mixed $stored the step's widgetdetails, as decoded from the stored attempt
     * @return \stdClass|null null if there is nothing to show
     */
    public static function build_details_context($stored): ?\stdClass {
        $details = is_object($stored) ? get_object_vars($stored) : (is_array($stored) ? $stored : []);
        $summary = is_string($details['summary'] ?? null) ? $details['summary'] : '';
        $rows = [];
        $list = $details['rows'] ?? [];
        foreach (is_array($list) ? $list : [] as $item) {
            $row = is_object($item) ? get_object_vars($item) : (is_array($item) ? $item : []);
            if (!is_string($row['label'] ?? null)) {
                continue;
            }
            $value = is_string($row['value'] ?? null) ? $row['value'] : '';
            $rows[] = (object) [
                'label' => $row['label'],
                'value' => $value,
                'hasvalue' => $value !== '',
                'isok' => ($row['ok'] ?? null) === true,
                'notok' => ($row['ok'] ?? null) === false,
            ];
        }
        if ($summary === '' && !$rows) {
            return null;
        }
        return (object) [
            'summary' => $summary,
            'hassummary' => $summary !== '',
            'rows' => $rows,
            'hasrows' => (bool) $rows,
        ];
    }
}
