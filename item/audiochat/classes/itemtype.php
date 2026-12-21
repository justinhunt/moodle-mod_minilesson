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

namespace minilessonitem_audiochat;

use mod_minilesson\constants;
use mod_minilesson\local\itemtype\item;
use mod_minilesson\utils;
use stdClass;

/**
 * Renderable class for an audiochat item in a minilesson activity.
 *
 * @package    minilessonitem_audiochat
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class itemtype extends item {
    /** @var array Language skills (or "content") this item type focuses on. */
    public static $skills = [constants::SKILL_SPEAKING, constants::SKILL_LISTENING];

    /**
     * This item type has a splash screen, drawn as a centred white card.
     *
     * @return bool
     */
    public function uses_boxed_layout() {
        return true;
    }

    /** Default image avatar */
    public const DEFAULT_AVATAR = 'cutepoodll_small.png';

    /** Preset avatar images in this plugin's pix folder, in the order the form shows them */
    public const PRESET_AVATARS = [
        'audiochatavatar1.jpg',
        'audiochatavatar2.jpg',
        'audiochatavatar3.png',
        'audiochatavatar4.png',
        'audiochatavatar5.png',
        'audiochatavatar6.png',
        'audiochatavatar7.png',
        'audiochatavatar8.png',
        'audiochatavatar9.png',
        'audiochatavatar10.png',
        'audiochatavatar11.png',
        'audiochatavatar12.png',
    ];

    public const INSTRUCTIONS = 'customtext6';

    public const FEEDBACKINSTRUCTIONS = 'customdata3';

    public const ROLE = 'customtext2';

    public const VOICE = 'customtext3';

    public const NATIVE_LANGUAGE = 'customtext4';

    public const TOPIC = 'customtext5';

    public const AIDATA1  = 'customdata1';

    public const AIDATA2  = 'customdata2';

    public const AUTORESPONSE = 'customint4';

    public const ALLOWRETRY  = 'customint5';

    public const INSTRUCTIONSSELECTION = 'customint6';

    public const FEEDBACKSELECTION = 'customint7';

    public const STUDENT_SUBMISSION = 'customint8';

    public const AUDIOAVATAR = 'customtext7';

    /** @var string */
    public const PROVIDER_GEMINI = 'gemini';

    /** @var string */
    public const PROVIDER_OPENAI = 'openai';

    /** @var string */
    public const PROVIDER_CLOUDPOODLL = 'cloudpoodll';

    /** @var string a text chat that is spoken: speech recognition, a text AI and a text to speech voice */
    public const PROVIDER_TEXT = 'text';

    /**
     * The longest instructions, in characters, that are put in a Gemini Live token. Longer ones are sent
     * to the AI as the first turn of the chat instead. Keep in step with the cap in local_cpapi.
     *
     * @var int
     */
    public const MAX_TOKEN_INSTRUCTIONS = 100000;

    /**
     * Default silence, in milliseconds, before the AI decides the student has finished
     * speaking and takes its turn. Used when the admin setting is unset or out of range.
     *
     * @var int
     */
    public const DEFAULT_SILENCEDURATION = 3500;

    /** @var string Gemini Live model used unless an admin picks another. */
    public const DEFAULT_GEMINILIVEMODEL = 'gemini-4-live';

    /** @var int Shortest silence an admin may configure. */
    public const MIN_SILENCEDURATION = 500;

    /** @var int Longest silence an admin may configure. */
    public const MAX_SILENCEDURATION = 30000;

    /** @var string Column: 1 if the AI may end the chat itself (the end_chat tool). */
    public const AICANEND = 'customint9';

    /** @var string File area for the pictures the AI can show (the show_media tool). */
    public const PICTURE_FILEAREA = constants::FILEANSWER . '1_image';

    /** @var string Tool the AI calls to end the conversation. */
    public const TOOL_END = 'end_chat';

    /** @var string Tool the AI calls to show the student a picture. */
    public const TOOL_SHOWMEDIA = 'show_media';

    /** @var string The extended thinking model, which does not support our tools yet. */
    public const GEMINI_EXTENDEDTHINKING_MODEL = 'gemini-3.8-live-extended-thinking';

    /**
     * How long a student may pause before the AI takes its turn, in milliseconds.
     *
     * Applies to both providers, so a lesson paces the same way whichever is behind it.
     * Note this only governs the pause AFTER the student has spoken; it never affects a
     * turn in which they said nothing.
     *
     * @return int
     */
    public static function get_silenceduration() {
        $duration = (int) get_config(constants::M_COMPONENT, 'audiochat_silenceduration');
        if ($duration < self::MIN_SILENCEDURATION || $duration > self::MAX_SILENCEDURATION) {
            return self::DEFAULT_SILENCEDURATION;
        }
        return $duration;
    }

    /**
     * What to tell the user when Cloud Poodll will start no more chats for this account for now.
     *
     * Teachers are told why and what they can do. Students are told only that the chat is not available.
     *
     * @param \context $context the lesson's context
     * @return string
     */
    public static function get_quota_message(\context $context): string {
        $key = has_capability('mod/minilesson:manage', $context) ? 'audiochatquota_teacher' : 'audiochatquota';
        return get_string($key, self::get_component());
    }

    /**
     * The Gemini Live models an admin may choose between.
     *
     * @return string[] model id => label
     */
    public static function get_geminilivemodel_options(): array {
        return [
            'gemini-3.1-flash-live-preview' => 'Gemini 3.1 Flash Live (preview)',
            'gemini-3.8-live' => 'Gemini 3.8 Live',
            'gemini-3.8-live-extended-thinking' => 'Gemini 3.8 Live Extended Thinking',
            'gemini-4-live' => 'Gemini 4 Live',
        ];
    }

    /**
     * The Gemini Live model to connect to, from the admin setting.
     *
     * Falls back to the default if the setting is empty or names a model we do not list.
     *
     * @return string
     */
    public static function get_geminilivemodel(): string {
        $model = get_config(constants::M_COMPONENT, 'geminilivemodel');
        if (!$model || !array_key_exists($model, self::get_geminilivemodel_options())) {
            return self::DEFAULT_GEMINILIVEMODEL;
        }
        return $model;
    }

    /**
     * Whether the AI can be given tools (end the chat, show a picture) with the current provider and model.
     *
     * The extended thinking model needs non blocking tools, and in tests it treated our tools as
     * background tasks: it never said goodbye before ending. So it gets no tools for now.
     *
     * @return bool
     */
    public static function chat_tools_supported(): bool {
        $provider = get_config(constants::M_COMPONENT, 'provider') ?: self::PROVIDER_CLOUDPOODLL;
        if ($provider == self::PROVIDER_OPENAI || $provider == self::PROVIDER_TEXT) {
            return true;
        }
        return self::get_geminilivemodel() !== self::GEMINI_EXTENDEDTHINKING_MODEL;
    }

    /**
     * Keep only the names of tools we know, in a fixed order.
     *
     * @param string|array $names tool names, as an array or a comma separated list
     * @return string[]
     */
    public static function clean_tool_names($names): array {
        if (!is_array($names)) {
            $names = explode(',', (string) $names);
        }
        $names = array_map('trim', $names);
        return array_values(array_intersect([self::TOOL_SHOWMEDIA, self::TOOL_END], $names));
    }

    /**
     * The tool (function) declarations for a chat, in the format the provider expects.
     *
     * The declarations never change from item to item: which pictures there are, and when to use the
     * tools, is in the AI's instructions. So a token service only needs the list of tool names.
     *
     * @param string[] $toolnames from clean_tool_names()
     * @param string $provider self::PROVIDER_OPENAI, or Gemini (also used for Cloud Poodll)
     * @return array the value for the "tools" field of the session setup
     */
    public static function get_tool_declarations(array $toolnames, string $provider): array {
        $toolnames = self::clean_tool_names($toolnames);
        if (empty($toolnames)) {
            return [];
        }
        $openai = $provider == self::PROVIDER_OPENAI;
        $descriptions = [
            self::TOOL_END => 'End the conversation. Say a short goodbye to the student first, then call this. '
                . 'Never say the name of this tool.',
            self::TOOL_SHOWMEDIA => 'Show the student one of the pictures listed in your instructions. '
                . 'Never say the name of this tool.',
        ];
        $filenamedesc = 'The exact file name of the picture, from the list in your instructions.';

        $declarations = [];
        foreach ($toolnames as $name) {
            $declaration = ['name' => $name, 'description' => $descriptions[$name]];
            if ($name == self::TOOL_SHOWMEDIA) {
                $declaration['parameters'] = [
                    'type' => $openai ? 'object' : 'OBJECT',
                    'properties' => [
                        'filename' => ['type' => $openai ? 'string' : 'STRING', 'description' => $filenamedesc],
                    ],
                    'required' => ['filename'],
                ];
            } else if ($openai) {
                // OpenAI wants a parameters object even for a tool that takes none.
                $declaration['parameters'] = ['type' => 'object', 'properties' => new stdClass()];
            }
            if ($openai) {
                $declarations[] = ['type' => 'function'] + $declaration;
            } else {
                $declarations[] = $declaration;
            }
        }
        return $openai ? $declarations : [['functionDeclarations' => $declarations]];
    }

    /**
     * The pictures the teacher uploaded for the AI to show. The AI knows them only by file name.
     *
     * @return stdClass[] each with filename and url, keyed by lower case file name
     */
    public function fetch_chat_pictures(): array {
        $pictures = [];
        if (empty($this->itemrecord->id)) {
            return $pictures;
        }

        $fs = get_file_storage();
        $files = $fs->get_area_files(
            $this->context->id,
            constants::M_COMPONENT,
            self::PICTURE_FILEAREA,
            $this->itemrecord->id,
            'filename',
            false
        );
        foreach ($files as $file) {
            $filename = $file->get_filename();
            $key = \core_text::strtolower($filename);
            $picture = new stdClass();
            $picture->filename = $filename;
            $picture->url = \moodle_url::make_pluginfile_url(
                $this->context->id,
                constants::M_COMPONENT,
                self::PICTURE_FILEAREA,
                $this->itemrecord->id,
                $file->get_filepath(),
                $filename
            )->out(false);
            $pictures[$key] = $picture;
        }
        return $pictures;
    }

    /**
     * The tools this item gives the AI.
     *
     * @param stdClass[] $pictures from fetch_chat_pictures()
     * @return string[]
     */
    public function get_chat_tool_names(array $pictures): array {
        if (!self::chat_tools_supported()) {
            return [];
        }
        $names = [];
        if (!empty($pictures)) {
            $names[] = self::TOOL_SHOWMEDIA;
        }
        if (!empty($this->itemrecord->{self::AICANEND})) {
            $names[] = self::TOOL_END;
        }
        return $names;
    }

    /**
     * Tell the AI about its tools. Added to the end of its instructions.
     *
     * The teacher's own instructions say when to use them (e.g. "when the student buys the apple,
     * show apple.png and end the chat"). This only explains what they do and how to call them.
     *
     * @param string[] $toolnames from get_chat_tool_names()
     * @param stdClass[] $pictures from fetch_chat_pictures()
     * @return string
     */
    public function fetch_tool_instructions(array $toolnames, array $pictures): string {
        if (empty($toolnames)) {
            return '';
        }
        $lines = [];
        $lines[] = 'You have tools that work silently. Never say the name of a tool, and never talk about calling one.';
        if (in_array(self::TOOL_SHOWMEDIA, $toolnames)) {
            $lines[] = 'Call ' . self::TOOL_SHOWMEDIA . ' to show the student a picture on their screen, when these '
                . 'instructions say to, or when a picture clearly helps the conversation. Use one of these exact '
                . 'file names. You cannot see the pictures; the file name says what each one shows:';
            foreach ($pictures as $picture) {
                $lines[] = '- ' . $picture->filename;
            }
        }
        if (in_array(self::TOOL_END, $toolnames)) {
            $lines[] = 'Call ' . self::TOOL_END . ' to end the conversation, when these instructions say it should end, '
                . 'or when the student clearly wants to stop. First say a short goodbye, then call '
                . self::TOOL_END . '. Say nothing after calling it.';
        }
        return implode("\n", $lines);
    }

    /**
     * The class constructor.
     */
    public function __construct($itemrecord, $moduleinstance = false, $context = false) {
        parent::__construct($itemrecord, $moduleinstance, $context);
        $this->needsspeechrec = true;
    }

    /**
     * Export the data for the mustache template.
     *
     * @param \renderer_base $output renderer to be used to render the action bar elements.
     * @return array
     */
    public function export_for_template(\renderer_base $output) {
        $testitem = parent::export_for_template($output);
        $testitem = $this->set_layout($testitem);
        $testitem->itisningxiaregion = false;
        $provider = get_config(constants::M_COMPONENT, 'provider') ?: self::PROVIDER_CLOUDPOODLL;

        // Lets see if we can chat
        $testitem->canchat = false;
        if ($provider == self::PROVIDER_OPENAI) {
            $apikey = get_config(constants::M_COMPONENT, 'openaikey');
            $testitem->provider = get_string('openai', self::get_component());
            $testitem->canchat = !empty($apikey);
        } else if ($provider == self::PROVIDER_GEMINI) {
            $apikey = get_config(constants::M_COMPONENT, 'geminiapikey');
            $testitem->provider = get_string('gemini', self::get_component());
            $testitem->canchat = !empty($apikey);
        } else if ($provider == self::PROVIDER_CLOUDPOODLL) {
            $testitem->provider = get_string('cloudpoodll', self::get_component());
            $testitem->canchat = true;
        } else if ($provider == self::PROVIDER_TEXT) {
            $testitem->provider = get_string('cloudpoodllhybridchat', self::get_component());
            $testitem->canchat = true;
        } else {
            $testitem->provider = get_string('unknown', self::get_component());
            $testitem->canchat = false;
        }

        // If we add a cloud poodll recorder to the page these are also added, but here we just add them manually.
        $testitem->language = $this->language;
        $testitem->region = $this->region;
        // For now cloudpoodll = gemini as far as JS is concerned ..
        // But in PHP cloudpoodll means we fetch the token from cloud poodll (in geminilive.php)
        $testitem->chatprovider = ($provider == self::PROVIDER_CLOUDPOODLL) ? self::PROVIDER_GEMINI : $provider;

        $testitem->itisningxiaregion = $this->region == 'ningxia';

        // Allow retry.
        $testitem->allowretry = $this->itemrecord->{self::ALLOWRETRY} == 1;

        // Replace the placeholders with what we know, first correcting missing placeholder data.
        if (empty($this->itemrecord->{self::ROLE})) {
            $this->itemrecord->{self::ROLE} = get_string('audiochat_role_default', constants::M_COMPONENT);
        }
        // Native language of the student. Work it out before the item setting is replaced by a language code.
        $testitem->audiochatnativelanguage = $this->fetch_student_native_language();
        $this->itemrecord->{self::NATIVE_LANGUAGE} = $this->fetch_item_native_language();
        // The feedback is asked for in the native language. It helps decide the feedback's direction.
        $testitem->feedbackasksrtl = utils::is_rtl($testitem->audiochatnativelanguage);

        // In some cases teachers may not set the topic, so we need to handle that.
        // If the topic is empty, we check if the itemtext is set, otherwise we use 'student choice of topic'.
        if (empty($this->itemrecord->{self::TOPIC})) {
            if (!empty($this->itemrecord->itemtext)) {
                $this->itemrecord->{self::TOPIC} = $this->itemrecord->itemtext;
            } else {
                $this->itemrecord->{self::TOPIC} = 'student choice of topic';
            }
        }

        // The item text is what is shown to the student, the topic is what is passed to AI to be used in the prompt.
        // We need to show something to student, so if its empty we show the topic.
        if (empty($testitem->itemtext)) {
            $testitem->itemtext = $this->itemrecord->{self::TOPIC};
        }

        // Set up the audiochat instructions.
        $testitem->audiochatinstructions = $this->itemrecord->{self::INSTRUCTIONS};
        // If no topic was set, then we use the default topic.
        if (empty($testitem->audiochatinstructions)) {
            $testitem->audiochatinstructions = get_string('audiochat:instructionsprompt_dec1', constants::M_COMPONENT);
        }

        // Replace the placeholders in the audiochat instructions with the actual data.
        $testitem->audiochatinstructions = $this->fill_placeholders(
            $testitem->audiochatinstructions,
            $testitem->audiochatnativelanguage
        );

        // The AI's tools: show a picture, end the chat. The JS and the token service declare the
        // tools; their instructions are added to the AI's instructions here.
        $pictures = $this->fetch_chat_pictures();
        $toolnames = $this->get_chat_tool_names($pictures);
        $testitem->chattoolnames = implode(',', $toolnames);
        $testitem->chattools = self::get_tool_declarations($toolnames, $testitem->chatprovider);
        $testitem->chatpictures = in_array(self::TOOL_SHOWMEDIA, $toolnames) ? array_values($pictures) : [];
        if (!empty($toolnames)) {
            $testitem->audiochatinstructions .= "\n\n" . $this->fetch_tool_instructions($toolnames, $pictures);
        }

        // Set up the audiochat grade instructions.
        $testitem->audiochatgradeinstructions = $this->fill_placeholders(
            (string) $this->itemrecord->{self::FEEDBACKINSTRUCTIONS},
            $testitem->audiochatnativelanguage
        );

        // Set the Auto turn detection to on or off.
        $testitem->audiochat_autoresponse = $this->itemrecord->{self::AUTORESPONSE} ? true : false;

        // How long the student may pause before the AI takes its turn.
        $testitem->audiochat_silenceduration = self::get_silenceduration();

        // AI Voice.
        $testitem->audiochat_voice = $this->itemrecord->{self::VOICE};

        // A text chat needs the speech recogniser and a text to speech voice, and builds the AI's
        // instructions on the server each turn, so they do not go to the browser.
        if ($provider == self::PROVIDER_TEXT) {
            $testitem = $this->export_text_chat($testitem);
        }

        $testitem->totalmarks = $this->itemrecord->{constants::TOTALMARKS};
        if ($this->itemrecord->{constants::TARGETWORDCOUNT} > 0) {
            $testitem->targetwordcount = $this->itemrecord->{constants::TARGETWORDCOUNT};
            $testitem->countwords = true;
        } else {
            $testitem->countwords = false;
        }

        // Replace any template variables in the question text.
        if (!empty($testitem->itemtext)) {
            $search = ['{topic}', '{ai data1}', '{ai data2}'];
            $replace = [
                $this->itemrecord->{self::TOPIC},
                $this->itemrecord->{self::AIDATA1},
                $this->itemrecord->{self::AIDATA2},
            ];
            $testitem->itemtext = str_replace($search, $replace, $testitem->itemtext);
        }

        // We also want to show the question topic.
        $testitem->topic = $this->itemrecord->{self::TOPIC};

        // We might need cmid and itemid to do the AI evaluation by ajax.
        $testitem->itemid = $this->itemrecord->id;
        // Not sure if we need this.
        $testitem->maxtime = $this->itemrecord->timelimit;

        $imgaudioavatar = $this->itemrecord->{self::AUDIOAVATAR} ?
            $this->itemrecord->{self::AUDIOAVATAR} :
            self::DEFAULT_AVATAR;
        $testitem->avatarimage = $output->image_url(
            pathinfo($imgaudioavatar, PATHINFO_FILENAME),
            self::get_component()
        )->out(false);

        return $testitem;
    }

    /**
     * Add what a text chat needs: the speech recogniser's details and the text to speech voice.
     *
     * @param stdClass $testitem the item data so far
     * @return stdClass
     */
    protected function export_text_chat(stdClass $testitem): stdClass {
        $testitem->audiochatinstructions = '';
        $testitem->chattools = [];
        $testitem->ttsvoice = textchat::resolve_voice(
            $this->itemrecord->{self::VOICE},
            $this->moduleinstance->ttslanguage,
            $this->region
        );

        // Where it can, the browser fetches the voice straight from Azure, with a short lived token.
        $testitem->ttsdirectvoice = textchat::resolve_direct_voice(
            $this->itemrecord->{self::VOICE},
            $this->moduleinstance->ttslanguage
        );
        $directtts = $testitem->ttsdirectvoice !== '' ? textchat::fetch_direct_tts($this->region) : null;
        $testitem->ttstoken = $directtts['token'] ?? '';
        $testitem->ttsregion = $directtts['region'] ?? '';
        $testitem->ttslanguage = $this->moduleinstance->ttslanguage;

        // The streaming speech recogniser, as free speaking uses it.
        $tokenobject = utils::fetch_streaming_token($this->moduleinstance->region);
        if ($tokenobject) {
            $testitem->speechtoken = $tokenobject->token;
            $testitem->speechtokenregion = $tokenobject->region;
            $testitem->speechtokenvalidseconds = $tokenobject->validseconds;
            $testitem->speechtokentype = $tokenobject->tokentype;
        } else {
            $testitem->speechtoken = false;
            $testitem->speechtokenregion = '';
            $testitem->speechtokenvalidseconds = 0;
            $testitem->speechtokentype = '';
        }
        if (get_config(constants::M_COMPONENT, 'alternatestreaming')) {
            $testitem->forcestreaming = true;
        }

        // The recorder. Its time limit is for one turn, so a microphone left on does not run for ever.
        return $this->set_cloudpoodll_details($testitem, textchat::MAX_TURN_SECONDS);
    }

    /**
     * The AI's instructions for the chat, with every placeholder filled in.
     *
     * @return string
     */
    public function fetch_chat_instructions(): string {
        $instructions = (string) $this->itemrecord->{self::INSTRUCTIONS};
        if (trim($instructions) === '') {
            $instructions = get_string('audiochat:instructionsprompt_dec1', constants::M_COMPONENT);
        }
        $instructions = $this->fill_placeholders($instructions, $this->fetch_student_native_language());
        if (strpos($instructions, '{student submission}') !== false) {
            $instructions = str_replace('{student submission}', (string) $this->fetch_student_submission(), $instructions);
        }
        return $instructions;
    }

    /**
     * The AI's whole instructions for a Gemini Live chat: the chat instructions, with every
     * placeholder filled in, followed by what its tools do. The same text the page gives the
     * browser as audiochatinstructions, except that {student submission} is filled in here.
     *
     * The server puts this in the token as systemInstruction. Anything the AI is told as a turn of
     * the conversation is dropped when Gemini compresses a long chat, but systemInstruction is kept.
     *
     * @param string[] $toolnames the tools the token declares, from clean_tool_names()
     * @return string
     */
    public function fetch_live_instructions(array $toolnames): string {
        $instructions = $this->fetch_chat_instructions();
        if (!empty($toolnames)) {
            $instructions .= "\n\n" . $this->fetch_tool_instructions($toolnames, $this->fetch_chat_pictures());
        }
        return $instructions;
    }

    /**
     * Validates an import record for this item type.
     *
     * @param \stdClass $newrecord the db-ready import record
     * @param \stdClass $cm the course module
     * @return false|\stdClass false when valid, or an error object with col and message
     */
    public static function validate_import($newrecord, $cm) {
        $error = new \stdClass();
        $error->col = '';
        $error->message = '';

        if (trim((string) $newrecord->{self::INSTRUCTIONS}) == '') {
            $error->col = self::INSTRUCTIONS;
            $error->message = get_string('error:emptyfield', constants::M_COMPONENT);
            return $error;
        }

        if (trim((string) $newrecord->{self::ROLE}) == '') {
            $error->col = self::ROLE;
            $error->message = get_string('error:emptyfield', constants::M_COMPONENT);
            return $error;
        }

        if (trim((string) $newrecord->{self::TOPIC}) == '') {
            $error->col = self::TOPIC;
            $error->message = get_string('error:emptyfield', constants::M_COMPONENT);
            return $error;
        }
        return false;
    }

    /**
     * When and why to choose this item type (agent-facing, used by the aigen web services).
     *
     * @return string
     */
    public static function aigen_fetch_usage() {
        return 'A live spoken conversation with an AI chat partner: the learner talks with the AI about a topic, '
            . 'an image or their own earlier submission, and afterwards the AI grades the conversation and gives '
            . 'feedback. Use it for realistic conversation practice, guided question-and-answer about a picture '
            . 'or passage, or as a follow-up discussion of a freewriting/freespeaking answer. It is the most '
            . 'open-ended speaking item type; for controlled speaking practice use listenrepeat, speechcards '
            . 'or speakinggapfill.';
    }

    /**
     * The agent-facing import field spec for audiochat. Option meanings mirror the authoring form
     * (see custom_definition in itemform.php); keep the two in sync when changing form options.
     *
     * @return array the import spec (usage, fields, fileareas, example)
     */
    public static function aigen_fetch_import_spec() {
        $placeholdernote = 'May contain the placeholders {ai role}, {ai voice}, {target language}, '
            . '{native language}, {feedback language}, {ai data1}, {ai data2}, {student submission} and {topic}. '
            . 'Use {feedback language} for the language feedback is written in: it is the native language, '
            . 'or an easy version of the target language when the two are the same.';

        $fields = static::aigen_common_import_field_specs(['type', 'name', 'visible', 'instructions', 'text',
            'timelimit', 'layout']);
        $fields['type']['example'] = 'audiochat';
        $fields['text']['description'] = 'Text shown above the chat, e.g. the question or topic. When empty, '
            . 'the audiochattopic is shown instead. NOTE: the AI cannot see this text (or the name/instructions) - '
            . 'anything the AI needs must be in audiochattopic, audiochatinstructions or the aidata fields.';

        $ownfields = [
            'audiochattopic' => [
                'description' => 'The discussion topic, inserted where {topic} appears in the AI instructions. '
                    . 'Also displayed to the learner when the "text" field is empty. For a picture discussion, '
                    . 'describe the picture here so the AI knows what the learner is looking at.',
                'example' => 'What did you do last weekend?',
            ],
            'audiochatrole' => [
                'description' => 'The character the AI assumes in the conversation, inserted where {ai role} '
                    . 'appears in the AI instructions.',
                'example' => 'A helpful language teacher',
            ],
            'audiochatinstructions' => [
                'description' => 'The instructions that drive the AI\'s side of the conversation: its role, '
                    . 'what to discuss, how simply to speak, and how/when to end the chat (e.g. "after 3 speaking '
                    . 'turns, thank them and ask them to press the end button", or with aicanendchat=1 "after 3 '
                    . 'speaking turns, say goodbye and end the chat"). ' . $placeholdernote,
                'example' => 'You are {ai role}. You are teaching {target language}. The student is learning to '
                    . 'speak {target language}. Today the discussion topic is: {topic}. Speak simply and '
                    . 'slowly, keep your responses brief, and give the student every opportunity to speak.',
            ],
            'audiochatgradeinstructions' => [
                'required' => false,
                'description' => 'Instructions for grading the finished conversation and writing feedback: '
                    . 'the criteria for a score from 0-100, and the style/language of the feedback text. '
                    . 'When empty, the grade is calculated from the words spoken over the targetwordcount. '
                    . $placeholdernote,
                'example' => 'For the score consider: relevance to the topic "{topic}", fluency and vocabulary '
                    . 'usage. Feedback should be simple and in {feedback language}.',
            ],
            'audiochatvoice' => [
                'description' => 'The AI\'s speaking voice, inserted where {ai voice} appears in the AI '
                    . 'instructions (so the AI knows its own name).',
                'options' => [
                    ['value' => 'alloy', 'meaning' => 'Alloy (default)'],
                    ['value' => 'ash', 'meaning' => 'Ash'],
                    ['value' => 'ballad', 'meaning' => 'Ballad'],
                    ['value' => 'coral', 'meaning' => 'Coral'],
                    ['value' => 'echo', 'meaning' => 'Echo'],
                    ['value' => 'sage', 'meaning' => 'Sage'],
                    ['value' => 'shimmer', 'meaning' => 'Shimmer'],
                    ['value' => 'verse', 'meaning' => 'Verse'],
                    ['value' => 'marin', 'meaning' => 'Marin'],
                    ['value' => 'cedar', 'meaning' => 'Cedar'],
                ],
            ],
            'audiochatnativelanguage' => [
                'description' => 'The learner\'s native language, inserted where {native language} appears, '
                    . 'and used for {feedback language}: '
                    . '"target" (the lesson language), "native" (the lesson\'s native language setting), '
                    . 'or a specific language code such as "ja-JP".',
                'example' => 'native',
            ],
            'audiochataidata1' => [
                'required' => false,
                'description' => 'Free text inserted where {ai data1} appears in the AI instructions, '
                    . 'e.g. a numbered list of questions the AI should ask one at a time.',
            ],
            'audiochataidata2' => [
                'required' => false,
                'description' => 'Free text inserted where {ai data2} appears in the AI instructions.',
            ],
            'studentsubmission' => [
                'description' => 'The id of another item in the same lesson (a freewriting or freespeaking item) '
                    . 'whose response is inserted where {student submission} appears - for follow-up discussion '
                    . 'of the learner\'s own answer. NOTE: item ids are site-specific, so when composing a new '
                    . 'lesson leave this at 0; it can be wired up afterwards in the item editing form.',
                'example' => '0',
            ],
            'totalmarks' => [
                'description' => 'The marks this item is graded out of. Set this explicitly (e.g. 10 or 20): '
                    . 'the import default is 0.',
                'example' => '10',
            ],
            'targetwordcount' => [
                'description' => 'Target number of words the learner should speak. Also the basis of the grade '
                    . 'when audiochatgradeinstructions is empty.',
                'example' => '30',
            ],
            'autoresponse' => [
                'description' => 'Whether the learner\'s audio is auto-submitted when silence is detected. '
                    . 'Many learners find auto-send difficult, so 0 is often the better choice.',
                'options' => [
                    ['value' => '1', 'meaning' => 'Auto-send on silence (default)'],
                    ['value' => '0', 'meaning' => 'The learner presses a button to send each turn'],
                ],
            ],
            'allowretry' => [
                'description' => 'Whether the learner can redo the conversation.',
                'options' => [
                    ['value' => '1', 'meaning' => 'Allow retries (default)'],
                    ['value' => '0', 'meaning' => 'One conversation only'],
                ],
            ],
            'audioavatar' => [
                'description' => 'The avatar image shown for the AI: "' . self::DEFAULT_AVATAR . '" (the default '
                    . 'poodle) or one of the presets "' . implode('", "', self::PRESET_AVATARS) . '".',
                'example' => self::DEFAULT_AVATAR,
            ],
            'aicanendchat' => [
                'description' => 'Whether the AI may end the chat itself, e.g. once a role play task is done. '
                    . 'Say in audiochatinstructions when it should end (e.g. "when the student has paid, say '
                    . 'goodbye and end the chat"). The learner can always end it with the end button.',
                'options' => [
                    ['value' => '0', 'meaning' => 'Only the learner ends the chat (default)'],
                    ['value' => '1', 'meaning' => 'The AI may end the chat too'],
                ],
            ],
        ];
        foreach ($ownfields as $jsonname => $overlay) {
            $fields[$jsonname] = static::aigen_seed_field_spec($jsonname, $overlay);
        }

        $fields['filesid'] = [
            'jsonname' => 'filesid',
            'type' => 'int',
            'required' => false,
            'default' => '',
            'description' => 'Links this item to its entry in the top level "files" object of the payload. '
                . 'Only needed when the chat is about an uploaded picture.',
            'example' => '1',
        ];

        return [
            'usage' => 'Compose one item object per conversation. Everything the AI needs to know must be in '
                . 'audiochattopic, audiochatinstructions, audiochatgradeinstructions and the aidata fields - '
                . 'the AI cannot see the item name, instructions or text. Always tell the AI to speak simply, '
                . 'keep responses brief, and how to end the chat. For a picture discussion, upload the picture '
                . 'in the ' . constants::MEDIAQUESTION . ' file area, describe it in audiochattopic, and put '
                . 'the questions to ask in audiochataidata1.',
            'fields' => array_values($fields),
            'fileareas' => [
                [
                    'filearea' => constants::MEDIAQUESTION,
                    'description' => 'An uploaded image shown to the learner, e.g. the picture the chat is about. '
                        . 'The AI cannot see the image itself - describe it in audiochattopic.',
                    'filenames' => 'Any filename with an image extension (png/jpg/gif/svg).',
                ],
                [
                    'filearea' => self::PICTURE_FILEAREA,
                    'description' => 'Pictures the AI can show to the learner during the chat. The AI cannot see '
                        . 'them and knows each one only by its filename. Say in audiochatinstructions when to show '
                        . 'each one (e.g. "when the student buys the apple, show redapple.png").',
                    'filenames' => 'Short filenames that say what the picture shows, with an image extension, e.g. '
                        . '"redapple.png" or "blackkitten.jpg".',
                ],
            ],
            'example' => [
                'items' => [
                    [
                        'type' => 'audiochat',
                        'name' => 'Audio chat: last weekend',
                        'instructions' => 'Practice speaking with your AI partner about the topic.',
                        'text' => 'What did you do last weekend?',
                        'audiochattopic' => 'What did you do last weekend?',
                        'audiochatrole' => 'A helpful language teacher',
                        'audiochatvoice' => 'sage',
                        'audiochatnativelanguage' => 'native',
                        'audiochatinstructions' => 'You are {ai role}. Your name is {ai voice}. You are teaching '
                            . '{target language}. The student is learning to speak {target language}. Today the '
                            . 'discussion topic is: {topic}. Please discuss it with your student. Speak simply and '
                            . 'slowly. Your responses should be brief. Your aim is to give the student opportunity '
                            . 'to speak. After the student has had 3 speaking turns, thank them and ask them to '
                            . 'press the end button.',
                        'audiochatgradeinstructions' => 'For the score consider: relevance to the topic "{topic}", '
                            . 'fluency and vocabulary usage. Feedback should be simple, and in '
                            . '{feedback language}.',
                        'totalmarks' => 10,
                        'targetwordcount' => 30,
                        'autoresponse' => 0,
                    ],
                ],
            ],
        ];
    }

    /*
     * This is for use with importing, telling import class each column's is, db col name, minilesson specific data type
     */
    public static function get_keycolumns() {
        // Get the basic key columns and customize a little for instances of this item type.
        $keycols = parent::get_keycolumns();
        $keycols['int1'] = [
            'jsonname' => 'totalmarks',
            'type' => 'int',
            'optional' => true,
            'default' => 0,
            'dbname' => constants::TOTALMARKS,
        ];
        $keycols['int2'] = [
            'jsonname' => 'relevance',
            'type' => 'int',
            'optional' => true,
            'default' => 0,
            'dbname' => constants::RELEVANCE,
        ];
        $keycols['int3'] = [
            'jsonname' => 'targetwordcount',
            'type' => 'int',
            'optional' => true,
            'default' => 0,
            'dbname' => constants::TARGETWORDCOUNT,
        ];
        $keycols['int4'] = [
            'jsonname' => 'autoresponse',
            'type' => 'int',
            'optional' => true,
            'default' => 1,
            'dbname' => self::AUTORESPONSE,
        ];
        $keycols['int5'] = [
            'jsonname' => 'allowretry',
            'type' => 'int',
            'optional' => true,
            'default' => 1,
            'dbname' => self::ALLOWRETRY,
        ];
        $keycols['int6'] = [
            'jsonname' => 'gradingselection',
            'type' => 'int',
            'optional' => true,
            'default' => 1,
            'dbname' => self::INSTRUCTIONSSELECTION,
        ];
        $keycols['int7'] = [
            'jsonname' => 'feedbackselection',
            'type' => 'int',
            'optional' => true,
            'default' => 1,
            'dbname' => self::FEEDBACKSELECTION,
        ];
        $keycols['text5'] = [
            'jsonname' => 'audiochattopic',
            'type' => 'string',
            'optional' => false,
            'default' => '',
            'dbname' => self::TOPIC,
        ];
        $keycols['text6'] = [
            'jsonname' => 'audiochatinstructions',
            'type' => 'string',
            'optional' => false,
            'default' => '',
            'dbname' => self::INSTRUCTIONS,
        ];
        $keycols['data3'] = [
            'jsonname' => 'audiochatgradeinstructions',
            'type' => 'string',
            'optional' => false,
            'default' => '',
            'dbname' => self::FEEDBACKINSTRUCTIONS,
        ];
        $keycols['data1'] = [
            'jsonname' => 'audiochataidata1',
            'type' => 'string',
            'optional' => false,
            'default' => '',
            'dbname' => self::AIDATA1,
        ];
        $keycols['data2'] = [
            'jsonname' => 'audiochataidata2',
            'type' => 'string',
            'optional' => false,
            'default' => '',
            'dbname' => self::AIDATA2,
        ];
        $keycols['text2'] = [
            'jsonname' => 'audiochatrole',
            'type' => 'string',
            'optional' => false,
            'default' => '',
            'dbname' => self::ROLE,
        ];
        $keycols['text3'] = [
            'jsonname' => 'audiochatvoice',
            'type' => 'string',
            'optional' => false,
            'default' => '',
            'dbname' => self::VOICE,
        ];
        $keycols['text4'] = [
            'jsonname' => 'audiochatnativelanguage',
            'type' => 'string',
            'optional' => true,
            'default' => constants::AIGRADE_FEEDBACK_NATIVE_LANGUAGE,
            'dbname' => self::NATIVE_LANGUAGE,
        ];
        $keycols['int8'] = [
            'jsonname' => 'studentsubmission',
            'type' => 'int',
            'optional' => true,
            'default' => 0,
            'dbname' => self::STUDENT_SUBMISSION,
        ];
        $keycols['text7'] = [
            'jsonname' => 'audioavatar',
            'type' => 'string',
            'optional' => true,
            'default' => '',
            'dbname' => self::AUDIOAVATAR,
        ];
        $keycols['int9'] = [
            'jsonname' => 'aicanendchat',
            'type' => 'int',
            'optional' => true,
            'default' => 0,
            'dbname' => self::AICANEND,
        ];
        $keycols['fileanswer_image'] = [
            'jsonname' => self::PICTURE_FILEAREA,
            'type' => 'anonymousfile',
            'optional' => true,
            'default' => null,
            'dbname' => false,
        ];
        return $keycols;
    }

    /**
     * This function return the prompt that the generate method requires.
     */
    public static function aigen_fetch_prompt($itemtemplate, $generatemethod) {
        switch ($generatemethod) {
            case 'extract':
                $prompt = "Create an oral discussion topic(text) suitable for {level} level learners of {language} as a follow up activity on the following reading: [{text}] ";
                break;

            case 'reuse':
                // This is a special case where we reuse the existing data, so we do not need a prompt.
                // We don't call AI. So will just return an empty string.
                $prompt = "";
                break;

            case 'generate':
            default:
                $prompt = "Generate an oral discussion topic(text) suitable for {level} level learners of {language} on the topic of: [{topic}] ";
                break;
        }
        return $prompt;
    }

    public function replace_student_submission($instruction) {
        if (empty($instruction)) {
            return false;
        }

        $studentsubmission = $this->fetch_student_submission();
        if ($studentsubmission && !empty($studentsubmission)) {
            $audiochatinstruction = str_replace(
                ['{student submission}'],
                [$studentsubmission],
                $instruction
            );
            return $audiochatinstruction;
        }
        return false;
    }

    /**
     * The native language set on the item, resolved to a language code.
     *
     * @return string
     */
    public function fetch_item_native_language(): string {
        $nativelanguage = $this->itemrecord->{self::NATIVE_LANGUAGE};
        if ($nativelanguage == constants::AIGRADE_FEEDBACK_TARGET_LANGUAGE) {
            $nativelanguage = $this->moduleinstance->ttslanguage;
        } else if ($nativelanguage == constants::AIGRADE_FEEDBACK_NATIVE_LANGUAGE) {
            $nativelanguage = $this->moduleinstance->nativelang;
        }
        // With no native language set ("--" is stored as '0'), use the target language.
        if (empty($nativelanguage)) {
            $nativelanguage = $this->moduleinstance->ttslanguage;
        }
        // If that did not work, set it en-US.
        if (empty($nativelanguage)) {
            $nativelanguage = constants::M_LANG_ENUS;
        }
        return $nativelanguage;
    }

    /**
     * The current student's native language: the item's, unless the item uses the activity's native
     * language, the site lets students set their own (shared with wordcards) and this one has.
     *
     * @return string
     */
    public function fetch_student_native_language(): string {
        $language = utils::fetch_aigrade_feedback_language(
            (string) $this->itemrecord->{self::NATIVE_LANGUAGE},
            $this->moduleinstance,
            get_config(constants::M_COMPONENT)
        );
        // If that did not work, use the item's, which falls back to en-US.
        return empty($language) ? $this->fetch_item_native_language() : $language;
    }

    /**
     * Replace the item placeholders in a prompt with the item's data.
     *
     * {student submission} is not replaced here: it is fetched separately, and only when needed.
     *
     * @param string $text the prompt
     * {feedback language} is the native language, or an easy version of the target language when the
     * native language is the target language.
     *
     * @param string $nativelanguage the student's native language code
     * @return string
     */
    public function fill_placeholders(string $text, string $nativelanguage): string {
        if ($text === '') {
            return '';
        }
        $item = $this->itemrecord;
        $role = !empty($item->{self::ROLE})
            ? $item->{self::ROLE}
            : get_string('audiochat_role_default', constants::M_COMPONENT);
        $topic = $item->{self::TOPIC};
        if (empty($topic)) {
            $topic = !empty($item->itemtext) ? $item->itemtext : 'student choice of topic';
        }
        return str_replace(
            [
                '{ai role}',
                '{ai voice}',
                '{native language}',
                '{feedback language}',
                '{target language}',
                '{topic}',
                '{ai data1}',
                '{ai data2}',
            ],
            [
                $role,
                $item->{self::VOICE},
                $nativelanguage,
                utils::fetch_feedback_language($nativelanguage, $this->language),
                $this->language,
                $topic,
                $item->{self::AIDATA1},
                $item->{self::AIDATA2},
            ],
            $text
        );
    }

    /**
     * The teacher's grading criteria for the chat, with every placeholder filled in.
     *
     * @return string empty if the item is not set up for AI grading
     */
    public function fetch_grade_criteria(): string {
        $criteria = $this->fill_placeholders(
            (string) $this->itemrecord->{self::FEEDBACKINSTRUCTIONS},
            $this->fetch_student_native_language()
        );
        if ($criteria !== '' && strpos($criteria, '{student submission}') !== false) {
            $criteria = str_replace('{student submission}', (string) $this->fetch_student_submission(), $criteria);
        }
        return $criteria;
    }

    public function fetch_student_submission() {
        $submission = $this->itemrecord;
        if (!empty($submission)) {
            $studentsubmissionitemid = $submission->{self::STUDENT_SUBMISSION};
            $attemptrec = utils::latest_attempt(
                $this->moduleinstance->course,
                $this->moduleinstance->id
            );
            $attemptrec = reset($attemptrec);
            // No attempt yet, for example in a preview.
            if (empty($attemptrec)) {
                return '';
            }
            $sessiondatas = json_decode((string) $attemptrec->sessiondata);

            $studentsubmission = '';
            if (!empty($sessiondatas)) {
                foreach ($sessiondatas->steps as $sessiondata) {
                    if ($studentsubmissionitemid == $sessiondata->lessonitemid && !empty($sessiondata->resultsdata)) {
                        $studentsubmission = $sessiondata->resultsdata->rawspeech;
                        break;
                    }
                }
            }
            return $studentsubmission;
        }
        return false;
    }

    public function prepare_instructions_for_ai_grade(stdClass $instructions) {
        $search = ['{topic}', '{ai data1}', '{ai data2}', '{student submission}'];
        $item = $this->itemrecord;
        $studentsubmission = $this->fetch_student_submission();
        $replace = [
            $item->{self::TOPIC},
            $item->{self::AIDATA1},
            $item->{self::AIDATA2},
            $studentsubmission ? $studentsubmission : '',
        ];
        $instructions->feedbackscheme = str_replace($search, $replace, (string) $instructions->feedbackscheme);
        $instructions->markscheme = str_replace($search, $replace, (string) $instructions->markscheme);
    }

    public function prepare_result(stdClass $result, stdClass $itemquizdata) {
        $search = ['{topic}', '{ai data1}', '{ai data2}'];
        $items = $this->itemrecord;
        $context = $this->context;
        $replace = [
            $items->{self::TOPIC},
            $items->{self::AIDATA1},
            $items->{self::AIDATA2},
        ];
        $itemtext = file_rewrite_pluginfile_urls(
            $items->{constants::TEXTQUESTION},
            'pluginfile.php',
            $context->id,
            constants::M_COMPONENT,
            constants::TEXTQUESTION_FILEAREA,
            $items->id
        );
        $itemtext = format_text($itemtext, FORMAT_MOODLE, ['context' => $context]);
        $result->questext = str_replace($search, $replace, $itemtext);
        $result->hascorrectanswer = false;
        $result->hasincorrectanswer = false;
        if (isset($result->resultsdata)) {
            $result->hasanswerdetails = true;
            $result->resultsdatajson = json_encode(
                $result->resultsdata,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        } else {
            $result->hasanswerdetails = false;
        }
    }

    public static function is_configured() {
        return parent::is_configured();

        // Previously we required keys before it could be considered configured.
        // But now with CloudPoodll selected as provider it will work.

        /*
        if (!parent::is_configured()) {
            return false;
        }
        $config = get_config(constants::M_COMPONENT);
        return !empty($config->openaikey) || !empty($config->geminiapikey);
        */
    }

    /**
     * This item type shows its own results page, so on the lesson's last item the next button
     * says "Finish" only there.
     *
     * @return bool
     */
    public function has_results_page() {
        return true;
    }
}
