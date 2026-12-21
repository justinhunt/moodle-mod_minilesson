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

use mod_minilesson\aimanager;
use mod_minilesson\constants;
use mod_minilesson\utils;
use mod_minilesson\local\aiprompts;

/**
 * The text chat provider for Audio Chat: a text chat that is spoken.
 *
 * The student's speech is turned into text by the speech recogniser, a text AI writes the reply, and
 * the reply is read aloud by a text to speech voice. It costs much less than a live voice session.
 *
 * The server keeps no session. The browser sends the whole conversation each turn, and the AI's
 * instructions are built here from the item, so they never go to the browser.
 *
 * @package    minilessonitem_audiochat
 * @copyright  2026 Justin Hunt
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class textchat {
    /** @var string a woman's voice */
    const FEMALE = 'f';

    /** @var string a man's voice */
    const MALE = 'm';

    /** @var int How many times to ask Cloud Poodll for a reply before giving up. */
    const ATTEMPTS = 2;

    /** @var string Tells Cloud Poodll this call is the AI's opening turn, so it counts one chat. */
    const SUBJECT_START = 'audiochat_start';

    /** @var string Tells Cloud Poodll this call is a later turn of an audio chat. */
    const SUBJECT_TURN = 'audiochat_turn';

    /** @var int The longest a student can speak in one turn, in seconds. */
    const MAX_TURN_SECONDS = 120;

    /** @var int The longest text that is sent for punctuation, in characters. Two minutes of speech is far less. */
    const MAX_PUNCTUATE_LENGTH = 3000;

    /**
     * Whether each voice an item can choose (the live voice names) is a woman's or a man's.
     *
     * @var array
     */
    const VOICE_GENDERS = [
        'alloy' => self::FEMALE,
        'coral' => self::FEMALE,
        'sage' => self::FEMALE,
        'shimmer' => self::FEMALE,
        'marin' => self::FEMALE,
        'ash' => self::MALE,
        'ballad' => self::MALE,
        'echo' => self::MALE,
        'verse' => self::MALE,
        'cedar' => self::MALE,
    ];

    /**
     * The text to speech voices for each lesson language: a woman's and a man's, best first.
     *
     * Azure voices come first because they sound the most natural. The others are for regions
     * that can not use Azure voices. The OpenAI ("Whisper") voices are left out on purpose: outside
     * English they have a foreign accent, most of all on short lines, and chat replies are short.
     *
     * @var array
     */
    const VOICES = [
        'ar-AE' => ['f' => ['ar-AE-Azure-FatimaNeural', 'Hala'], 'm' => ['ar-AE-Azure-HamdanNeural', 'Zayd']],
        'ar-SA' => ['f' => ['ar-MA-Azure-MounaNeural', 'Zeina'], 'm' => ['ar-MA-Azure-JamalNeural', 'ar-XA-Wavenet-B']],
        'eu-ES' => ['f' => ['eu-ES-Azure-AinhoaNeural'], 'm' => ['eu-ES-Azure-AnderNeural']],
        'bg-BG' => ['f' => ['bg-BG-Azure-KalinaNeural'], 'm' => ['bg-BG-Azure-BorislavNeural']],
        'hr-HR' => ['f' => ['hr-HR-Azure-GabrijelaNeural'], 'm' => ['hr-HR-Azure-SreckoNeural']],
        'zh-CN' => ['f' => ['zh-CN-Azure-XiaoxiaoNeural', 'Zhiyu'], 'm' => ['zh-CN-Azure-YunxiNeural']],
        'cs-CZ' => ['f' => ['cs-CZ-Azure-VlastaNeural'], 'm' => ['cs-CZ-Azure-AntoninNeural']],
        'da-DK' => ['f' => ['da-DK-Azure-ChristelNeural', 'Naja'], 'm' => ['da-DK-Azure-JeppeNeural', 'Mads']],
        'nl-NL' => ['f' => ['nl-NL-Azure-FennaNeural', 'Laura', 'Lotte'], 'm' => ['nl-NL-Azure-MaartenNeural', 'Ruben']],
        'nl-BE' => ['f' => ['nl-BE-Azure-DenaNeural', 'Lisa'], 'm' => ['nl-BE-Azure-ArnaudNeural']],
        'de-CH' => ['f' => ['de-CH-Azure-LeniNeural'], 'm' => ['de-CH-Azure-JanNeural']],
        'en-US' => ['f' => ['en-US-Azure-JennyNeural', 'Joanna'], 'm' => ['en-US-Azure-GuyNeural', 'Matthew']],
        'en-GB' => ['f' => ['en-GB-Azure-SoniaNeural', 'Amy'], 'm' => ['en-GB-Azure-RyanNeural', 'Brian']],
        'en-AU' => ['f' => ['en-AU-Azure-NatashaNeural', 'Nicole'], 'm' => ['en-AU-Azure-WilliamNeural', 'Russell']],
        'en-NZ' => ['f' => ['en-NZ-Azure-MollyNeural', 'Aria'], 'm' => ['en-NZ-Azure-MitchellNeural']],
        'en-ZA' => ['f' => ['en-ZA-Azure-LeahNeural', 'Ayanda'], 'm' => ['en-ZA-Azure-LukeNeural']],
        'en-IN' => ['f' => ['en-IN-Azure-NeerjaNeural', 'Aditi'], 'm' => ['en-IN-Azure-PrabhatNeural']],
        'en-IE' => ['f' => ['en-IE-Azure-EmilyNeural'], 'm' => ['en-IE-Azure-ConnorNeural']],
        'en-WL' => ['f' => ['Geraint'], 'm' => ['Geraint']],
        'fil-PH' => ['f' => ['fil-PH-Wavenet-A'], 'm' => ['fil-PH-Wavenet-C']],
        'fi-FI' => ['f' => ['fi-FI-Azure-SelmaNeural', 'Suvi'], 'm' => ['fi-FI-Azure-HarriNeural']],
        'fr-CA' => ['f' => ['fr-CA-Azure-SylvieNeural', 'Chantal'], 'm' => ['fr-CA-Azure-JeanNeural', 'Liam']],
        'fr-FR' => ['f' => ['fr-FR-Azure-DeniseNeural', 'Lea'], 'm' => ['fr-FR-Azure-HenriNeural', 'Mathieu']],
        'de-DE' => ['f' => ['de-DE-Azure-KatjaNeural', 'Vicki'], 'm' => ['de-DE-Azure-ConradNeural', 'Hans']],
        'de-AT' => ['f' => ['de-AT-Azure-IngridNeural', 'Hannah'], 'm' => ['de-AT-Azure-JonasNeural']],
        'el-GR' => ['f' => ['el-GR-Azure-AthinaNeural'], 'm' => ['el-GR-Azure-NestorasNeural']],
        'hi-IN' => ['f' => ['hi-IN-Azure-AnanyaNeural', 'Aditi'], 'm' => ['hi-IN-Azure-AaravNeural']],
        'he-IL' => ['f' => ['he-IL-Azure-HilaNeural'], 'm' => ['he-IL-Azure-AvriNeural']],
        'hu-HU' => ['f' => ['hu-HU-Azure-NoemiNeural'], 'm' => ['hu-HU-Azure-TamasNeural']],
        'id-ID' => ['f' => ['id-ID-Azure-GadisNeural'], 'm' => ['id-ID-Azure-ArdiNeural']],
        'is-IS' => ['f' => ['is-IS-Azure-GudrunNeural', 'Dora'], 'm' => ['is-IS-Azure-GunnarNeural', 'Karl']],
        'it-IT' => ['f' => ['it-IT-Azure-ElsaNeural', 'Bianca'], 'm' => ['it-IT-Azure-DiegoNeural', 'Giorgio']],
        'ja-JP' => ['f' => ['ja-JP-Azure-NanamiNeural', 'Mizuki'], 'm' => ['ja-JP-Azure-KeitaNeural', 'Takumi']],
        'ko-KR' => ['f' => ['ko-KR-Azure-SunHiNeural', 'Seoyeon'], 'm' => ['ko-KR-Azure-InJoonNeural']],
        'lv-LV' => ['f' => ['lv-LV-Azure-EveritaNeural'], 'm' => ['lv-LV-Azure-NilsNeural']],
        'lt-LT' => ['f' => ['lt-LT-Azure-OnaNeural'], 'm' => ['lt-LT-Azure-LeonasNeural']],
        'mk-MK' => ['f' => ['mk-MK-Azure-MarijaNeural'], 'm' => ['mk-MK-Azure-AleksandarNeural']],
        'ms-MY' => ['f' => ['ms-MY-Azure-YasminNeural'], 'm' => ['ms-MY-Azure-OsmanNeural']],
        'no-NO' => ['f' => ['nb-NO-Azure-PernilleNeural', 'Liv'], 'm' => ['nb-NO-Azure-FinnNeural', 'nb-NO-Wavenet-B']],
        'ps-AF' => ['f' => ['ps-AF-Azure-LatifaNeural'], 'm' => ['ps-AF-Azure-GulNawazNeural']],
        'fa-IR' => ['f' => ['fa-IR-Azure-DilaraNeural'], 'm' => ['fa-IR-Azure-FaridNeural']],
        'pl-PL' => ['f' => ['pl-PL-Azure-ZofiaNeural', 'Ewa'], 'm' => ['pl-PL-Azure-MarekNeural', 'Jacek']],
        'pt-BR' => ['f' => ['pt-BR-Azure-FranciscaNeural', 'Camila'], 'm' => ['pt-BR-Azure-AntonioNeural', 'Ricardo']],
        'pt-PT' => ['f' => ['pt-PT-Azure-RaquelNeural', 'Ines'], 'm' => ['pt-PT-Azure-DuarteNeural', 'Cristiano']],
        'ro-RO' => ['f' => ['ro-RO-Azure-AlinaNeural', 'Carmen'], 'm' => ['ro-RO-Azure-EmilNeural']],
        'ru-RU' => ['f' => ['ru-RU-Azure-SvetlanaNeural', 'Tatyana'], 'm' => ['ru-RU-Azure-DmitryNeural', 'Maxim']],
        'es-US' => ['f' => ['es-US-Azure-PalomaNeural', 'Lupe'], 'm' => ['es-US-Azure-AlonsoNeural', 'Miguel']],
        'es-ES' => ['f' => ['es-ES-Azure-ElviraNeural', 'Lucia'], 'm' => ['es-ES-Azure-AlvaroNeural', 'Enrique']],
        'sv-SE' => ['f' => ['sv-SE-Azure-SofieNeural', 'Astrid'], 'm' => ['sv-SE-Azure-MattiasNeural']],
        'sk-SK' => ['f' => ['sk-SK-Azure-ViktoriaNeural'], 'm' => ['sk-SK-Azure-LukasNeural']],
        'sl-SI' => ['f' => ['sl-SI-Azure-PetraNeural'], 'm' => ['sl-SI-Azure-RokNeural']],
        'so-SO' => ['f' => ['so-SO-Azure-UbaxNeural'], 'm' => ['so-SO-Azure-MuuseNeural']],
        'sr-RS' => ['f' => ['sr-RS-Azure-SophieNeural'], 'm' => ['sr-RS-Azure-NicholasNeural']],
        'ta-IN' => ['f' => ['ta-IN-Azure-PallaviNeural'], 'm' => ['ta-IN-Azure-ValluvarNeural']],
        'te-IN' => ['f' => ['te-IN-Azure-ShrutiNeural'], 'm' => ['te-IN-Azure-MohanNeural']],
        'tr-TR' => ['f' => ['tr-TR-Azure-EmelNeural', 'Filiz'], 'm' => ['tr-TR-Azure-AhmetNeural']],
        'uk-UA' => ['f' => ['uk-UA-Azure-PolinaNeural'], 'm' => ['uk-UA-Azure-OstapNeural']],
        'vi-VN' => ['f' => ['vi-VN-Azure-HoaiMyNeural'], 'm' => ['vi-VN-Azure-NamMinhNeural']],
    ];

    /**
     * Azure's generative ("HD") voices, by lesson language, as Azure names them.
     *
     * These are only used when the browser fetches the AI's voice straight from Azure. Each speaks its
     * own language natively. A language that is not here uses its ordinary Azure voice from VOICES.
     */
    public const HD_VOICES = [
        'de-DE' => ['f' => 'de-DE-Seraphina:DragonHDLatestNeural', 'm' => 'de-DE-Florian:DragonHDLatestNeural'],
        // The en-US voices come first of the English ones: any English we have no voice for uses them.
        'en-US' => ['f' => 'en-US-Ava:DragonHDLatestNeural', 'm' => 'en-US-Andrew:DragonHDLatestNeural'],
        'en-GB' => ['f' => 'en-GB-Sonia:DragonHDLatestNeural', 'm' => 'en-GB-Ryan:DragonHDLatestNeural'],
        'en-IN' => ['f' => 'en-IN-Neerja:DragonHDLatestNeural', 'm' => 'en-IN-Arjun:DragonHDLatestNeural'],
        'es-ES' => ['f' => 'es-ES-Ximena:DragonHDLatestNeural', 'm' => 'es-ES-Tristan:DragonHDLatestNeural'],
        'fil-PH' => ['f' => 'fil-PH-Blessica:DragonHDLatestNeural', 'm' => 'fil-PH-Angelo:DragonHDLatestNeural'],
        'fr-CA' => ['f' => 'fr-CA-Sylvie:DragonHDLatestNeural', 'm' => 'fr-CA-Thierry:DragonHDLatestNeural'],
        'fr-FR' => ['f' => 'fr-FR-Vivienne:DragonHDLatestNeural', 'm' => 'fr-FR-Remy:DragonHDLatestNeural'],
        'id-ID' => ['f' => 'id-ID-Gadis:DragonHDLatestNeural', 'm' => 'id-ID-Ardi:DragonHDLatestNeural'],
        'it-IT' => ['f' => 'it-IT-Isabella:DragonHDLatestNeural', 'm' => 'it-IT-Alessio:DragonHDLatestNeural'],
        'ja-JP' => ['f' => 'ja-JP-Nanami:DragonHDLatestNeural', 'm' => 'ja-JP-Masaru:DragonHDLatestNeural'],
        'ko-KR' => ['f' => 'ko-KR-SunHi:DragonHDLatestNeural', 'm' => 'ko-KR-Hyunsu:DragonHDLatestNeural'],
        'ms-MY' => ['f' => 'ms-MY-Yasmin:DragonHDLatestNeural', 'm' => 'ms-MY-Osman:DragonHDLatestNeural'],
        'pt-BR' => ['f' => 'pt-BR-Thalita:DragonHDLatestNeural', 'm' => 'pt-BR-Macerio:DragonHDLatestNeural'],
        'zh-CN' => ['f' => 'zh-CN-Xiaochen:DragonHDLatestNeural', 'm' => 'zh-CN-Yunfan:DragonHDLatestNeural'],
    ];

    /**
     * Where Azure has enough generative voices, each voice a teacher can pick for an item gets its own.
     *
     * By lesson language, then by the item's voice. An item voice that is not here uses HD_VOICES.
     */
    public const HD_VOICES_BY_ITEM_VOICE = [
        'en-US' => [
            'alloy' => 'en-US-Ava:DragonHDLatestNeural',
            'coral' => 'en-US-Emma:DragonHDLatestNeural',
            'sage' => 'en-US-Jenny:DragonHDLatestNeural',
            'shimmer' => 'en-US-Aria:DragonHDLatestNeural',
            'marin' => 'en-US-Phoebe:DragonHDLatestNeural',
            'cedar' => 'en-US-Andrew:DragonHDLatestNeural',
            'ash' => 'en-US-Brian:DragonHDLatestNeural',
            'ballad' => 'en-US-Davis:DragonHDLatestNeural',
            'echo' => 'en-US-Steffan:DragonHDLatestNeural',
            'verse' => 'en-US-Adam:DragonHDLatestNeural',
        ],
        'en-GB' => [
            'coral' => 'en-GB-Ada:DragonHDLatestNeural',
            'marin' => 'en-GB-Ada:DragonHDLatestNeural',
            'ash' => 'en-GB-Ollie:DragonHDLatestNeural',
            'echo' => 'en-GB-Ollie:DragonHDLatestNeural',
        ],
    ];

    /**
     * The Azure voice the browser asks Azure for directly, or an empty string if the language has none.
     *
     * @param string|null $voice the item's voice, e.g. alloy
     * @param string|null $language the lesson's language, e.g. en-US
     * @return string an Azure voice name, e.g. en-US-Ava:DragonHDLatestNeural
     */
    public static function resolve_direct_voice(?string $voice, ?string $language): string {
        $gender = self::VOICE_GENDERS[strtolower(trim((string) $voice))] ?? self::FEMALE;
        $language = (string) $language;

        // 1. A generative voice of this language: the item voice's own if it has one.
        $itemvoice = strtolower(trim((string) $voice));
        if (isset(self::HD_VOICES_BY_ITEM_VOICE[$language][$itemvoice])) {
            return self::HD_VOICES_BY_ITEM_VOICE[$language][$itemvoice];
        }
        if (isset(self::HD_VOICES[$language][$gender])) {
            return self::HD_VOICES[$language][$gender];
        }

        // 2. The ordinary Azure voice of this language. A native voice beats a generative voice of
        // another country, or of another language, speaking with an accent.
        $candidates = array_merge(
            self::VOICES[$language][$gender] ?? [],
            self::VOICES[$language][$gender === self::FEMALE ? self::MALE : self::FEMALE] ?? []
        );
        foreach ($candidates as $candidate) {
            if (strpos($candidate, '-Azure-') !== false) {
                return str_replace('-Azure', '', $candidate);
            }
        }

        // 3. A generative voice of the same language as spoken somewhere else (en-AB uses en-US).
        $base = strtolower((string) strtok($language, '-_'));
        foreach (self::HD_VOICES as $otherlanguage => $voices) {
            if ($base !== '' && strtolower((string) strtok($otherlanguage, '-_')) === $base) {
                return $voices[$gender];
            }
        }
        return '';
    }

    /**
     * What the browser needs to fetch the AI's voice straight from Azure: a short lived token and its region.
     *
     * Null means the voice must come from Cloud Poodll instead, as it does for sites in China.
     *
     * @param string|null $region the lesson's Poodll region
     * @return array|null ['token' => string, 'region' => string]
     */
    public static function fetch_direct_tts(?string $region): ?array {
        if ($region === 'ningxia') {
            return null;
        }
        $tokenobject = utils::fetch_msspeech_token($region);
        if (!$tokenobject || empty($tokenobject->token) || empty($tokenobject->region)) {
            return null;
        }
        // A site's own Azure key can be for a sovereign cloud, which has other endpoints and voices.
        if (strpos($tokenobject->region, 'china') === 0 || strpos($tokenobject->region, 'usgov') === 0) {
            return null;
        }
        return ['token' => $tokenobject->token, 'region' => $tokenobject->region];
    }

    /**
     * The text to speech voice that reads the AI's replies aloud.
     *
     * The item stores one of the live voice names. Here it only decides whether a woman or a man
     * speaks: the voice itself is a native voice of the lesson's language.
     *
     * @param string|null $voice the item's voice, e.g. alloy
     * @param string|null $language the lesson's language, e.g. en-US
     * @param string|null $region the lesson's Poodll region
     * @return string a text to speech voice key
     */
    public static function resolve_voice(?string $voice, ?string $language, ?string $region): string {
        $gender = self::VOICE_GENDERS[strtolower(trim((string) $voice))] ?? self::FEMALE;
        $language = (string) $language;
        // The China region has its own, shorter, list of voices. Elsewhere any voice here can be used.
        $allowed = $region === 'ningxia' ? constants::ALL_VOICES_NINGXIA : null;

        // 1. The voices chosen for this language.
        $found = self::pick_voice($language, $gender, $allowed);
        if ($found !== null) {
            return $found;
        }

        // 2. Any voice the language has, native ones first.
        $langvoices = $allowed === null ? (constants::ALL_VOICES[$language] ?? []) : ($allowed[$language] ?? []);
        $native = array_filter(array_keys($langvoices), function ($key) {
            return strpos((string) $key, 'Whisper') === false;
        });
        if (!empty($native)) {
            return (string) reset($native);
        }
        if (!empty($langvoices)) {
            return (string) array_key_first($langvoices);
        }

        // 3. The same language as spoken somewhere else (en-AB uses an en-US voice).
        $base = strtolower((string) strtok($language, '-_'));
        foreach (array_keys(self::VOICES) as $otherlanguage) {
            if ($base !== '' && strtolower((string) strtok($otherlanguage, '-_')) === $base) {
                $found = self::pick_voice($otherlanguage, $gender, $allowed);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        // 4. Nothing fits, so use an English voice.
        return self::pick_voice(constants::M_LANG_ENUS, $gender, $allowed) ?? 'Joanna';
    }

    /**
     * The best voice we have chosen for a language, of the gender asked for if there is one.
     *
     * @param string $language the language code
     * @param string $gender FEMALE or MALE
     * @param array|null $allowed the only voices that can be used, by language, or null for no limit
     * @return string|null
     */
    protected static function pick_voice(string $language, string $gender, ?array $allowed): ?string {
        if (!isset(self::VOICES[$language])) {
            return null;
        }
        $other = $gender === self::FEMALE ? self::MALE : self::FEMALE;
        foreach ([$gender, $other] as $usegender) {
            foreach (self::VOICES[$language][$usegender] as $candidate) {
                if ($allowed === null || isset($allowed[$language][$candidate])) {
                    return $candidate;
                }
            }
        }
        return null;
    }

    /**
     * The prompt for the AI's next turn in the chat.
     *
     * @param itemtype $item the audio chat item
     * @param string $transcript the chat so far, one turn per line starting "AI:" or "Student:", or ''
     * @param array $pictures the pictures the AI can show, from fetch_chat_pictures()
     * @param string[] $toolnames what the AI can do, from get_chat_tool_names()
     * @param string|null $language the lesson's language code
     * @return string
     */
    public static function build_prompt(
        itemtype $item,
        string $transcript,
        array $pictures,
        array $toolnames,
        ?string $language
    ): string {
        $lang = aiprompts::language_name($language);
        $canshow = in_array(itemtype::TOOL_SHOWMEDIA, $toolnames) && !empty($pictures);
        $canend = in_array(itemtype::TOOL_END, $toolnames);

        $prompt = $item->fetch_chat_instructions() . PHP_EOL . PHP_EOL;
        $prompt .= "You are in a spoken conversation with a student who is learning {$lang}. ";
        $prompt .= 'Your reply is read aloud by a text to speech voice, so write only the words to say: ';
        $prompt .= 'plain sentences with no markdown, no emojis, no lists and no stage directions. ';
        $prompt .= 'Keep each reply short, as people do when they talk. ';
        $prompt .= "The student's lines come from speech recognition, so ignore their spelling and punctuation, ";
        $prompt .= 'and if a line makes no sense, ask the student to say it again.' . PHP_EOL;

        if ($canshow) {
            $prompt .= 'You can show the student a picture on their screen, when the instructions above say to, ';
            $prompt .= 'or when a picture clearly helps the conversation. To show one, put its exact file name in ';
            $prompt .= '"show_media". You cannot see the pictures; the file name says what each one shows. ';
            $prompt .= 'Never say a file name aloud. The pictures are:' . PHP_EOL;
            foreach ($pictures as $picture) {
                $prompt .= '- ' . $picture->filename . PHP_EOL;
            }
        }
        if ($canend) {
            $prompt .= 'You can end the conversation, when the instructions above say it should end, or when the ';
            $prompt .= 'student clearly wants to stop. To end it, say a short goodbye in "reply" and set "end_chat" ';
            $prompt .= 'to true.' . PHP_EOL;
        }

        $prompt .= PHP_EOL;
        if ($transcript === '') {
            $prompt .= 'The conversation has not started yet. Start it now: introduce yourself to the student ';
            $prompt .= 'and explain today\'s topic.' . PHP_EOL;
        } else {
            $prompt .= 'Below, between [[ and ]], is the conversation so far. Each line starts with "AI:" (you) or ';
            $prompt .= '"Student:". Write your next line. Never write the student\'s lines.' . PHP_EOL;
            $prompt .= '[[' . $transcript . ']]' . PHP_EOL;
        }

        $prompt .= PHP_EOL . 'Return a JSON object of the form {"reply": "what you say next"';
        if ($canshow) {
            $prompt .= ', "show_media": "a file name, or an empty string"';
        }
        if ($canend) {
            $prompt .= ', "end_chat": true or false';
        }
        $prompt .= '}.' . PHP_EOL . aiprompts::JSON_ONLY;
        return $prompt;
    }

    /**
     * Ask the AI for its next turn.
     *
     * A site that sends "Grade student submission" requests to a Moodle AI provider has its chat
     * turns go there too. Otherwise they go to Cloud Poodll.
     *
     * @param itemtype $item the audio chat item
     * @param \stdClass $moduleinstance the minilesson
     * @param \context $context the activity context
     * @param string $transcript the chat so far, or '' to start the chat
     * @return array|null reply, showmedia (a picture's file name or '') and endchat, or null on failure
     * @throws \mod_minilesson\local\exception\cloudpoodllquota when Cloud Poodll will start no more chats
     *     for this account for now
     */
    public static function fetch_reply(
        itemtype $item,
        \stdClass $moduleinstance,
        \context $context,
        string $transcript
    ): ?array {
        $pictures = $item->fetch_chat_pictures();
        $toolnames = $item->get_chat_tool_names($pictures);
        $prompt = self::build_prompt($item, $transcript, $pictures, $toolnames, $moduleinstance->ttslanguage);

        if (aimanager::uses_moodle_ai(aimanager::OPTION_GRADE_STUDENT_SUBMISSION)) {
            // The AI manager already asks twice when the reply is not the JSON asked for.
            $aimanager = new aimanager($context->id, $moduleinstance->region, $moduleinstance->ttslanguage);
            $response = $aimanager->call_moodle_ai_json(aimanager::OPTION_GRADE_STUDENT_SUBMISSION, $prompt, ['reply']);
            return self::parse_reply($response, $pictures, $toolnames);
        }

        $params = [
            'action' => 'generate_structured_content',
            'prompt' => $prompt,
            'language' => $moduleinstance->ttslanguage,
            'region' => $moduleinstance->region,
        ];
        // The subject tells Cloud Poodll that these calls are audio chat turns, and which one starts a chat,
        // so it can count chats per account. The AI ignores it. Only the first attempt at the opening turn
        // says "start": a retry of it is logged as a turn, so one chat is never counted twice.
        $start = $transcript === '';
        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            $params['subject'] = $start && $attempt === 1 ? self::SUBJECT_START : self::SUBJECT_TURN;
            $response = aimanager::call_cp_api($params);
            if (utils::is_cp_quota_exceeded($response)) {
                throw new \mod_minilesson\local\exception\cloudpoodllquota($params['subject']);
            }
            $reply = self::parse_reply($response, $pictures, $toolnames);
            if ($reply) {
                return $reply;
            }
        }
        return null;
    }

    /**
     * Read the AI's turn out of its reply, keeping only what this item lets the AI do.
     *
     * @param mixed $response the decoded reply (returnCode and returnMessage), or null/false if the call failed
     * @param array $pictures the pictures the AI can show, keyed by lower case file name
     * @param string[] $toolnames what the AI can do
     * @return array|null reply, showmedia and endchat, or null if the reply can not be used
     */
    public static function parse_reply($response, array $pictures, array $toolnames): ?array {
        if (!$response || !isset($response->returnCode) || $response->returnCode != '0') {
            return null;
        }
        $data = aimanager::extract_json_object((string) ($response->returnMessage ?? ''));
        if (!$data || !isset($data->reply) || !is_string($data->reply)) {
            return null;
        }
        $reply = trim(preg_replace('/\s+/u', ' ', $data->reply));

        $endchat = in_array(itemtype::TOOL_END, $toolnames) && !empty($data->end_chat) && $data->end_chat !== 'false';

        $showmedia = '';
        if (in_array(itemtype::TOOL_SHOWMEDIA, $toolnames) && !empty($data->show_media) && is_string($data->show_media)) {
            $showmedia = self::find_picture($data->show_media, $pictures);
        }

        // Words to say are needed, unless the turn only shows a picture or ends the chat.
        if ($reply === '' && $showmedia === '' && !$endchat) {
            return null;
        }
        return ['reply' => $reply, 'showmedia' => $showmedia, 'endchat' => $endchat];
    }

    /**
     * The file name of the picture the AI asked for, matched with or without its extension.
     *
     * @param string $wanted the name the AI gave
     * @param array $pictures the item's pictures, keyed by lower case file name
     * @return string the picture's real file name, or '' if there is no such picture
     */
    protected static function find_picture(string $wanted, array $pictures): string {
        $wanted = \core_text::strtolower(trim($wanted));
        if (isset($pictures[$wanted])) {
            return $pictures[$wanted]->filename;
        }
        $noext = function ($name) {
            return preg_replace('/\.[^.]+$/', '', $name);
        };
        foreach ($pictures as $key => $picture) {
            if ($noext($key) === $noext($wanted)) {
                return $picture->filename;
            }
        }
        return '';
    }

    /**
     * Add punctuation to what the student said. A browser's own speech recognition gives none.
     *
     * The words must come back as they went: if the AI changed any, or failed, the text is returned as it was.
     *
     * @param string $spoken what the student said
     * @param \stdClass $moduleinstance the lesson
     * @param \context $context the lesson's context
     * @return string
     */
    public static function punctuate(string $spoken, \stdClass $moduleinstance, \context $context): string {
        if (trim($spoken) === '') {
            return $spoken;
        }
        $punctuated = null;
        if (aimanager::uses_moodle_ai(aimanager::OPTION_GRADE_STUDENT_SUBMISSION)) {
            $aimanager = new aimanager($context->id, $moduleinstance->region, $moduleinstance->ttslanguage);
            $response = $aimanager->call_moodle_ai_json(
                aimanager::OPTION_GRADE_STUDENT_SUBMISSION,
                aiprompts::punctuation($spoken, $moduleinstance->ttslanguage),
                ['passage']
            );
            if ($response->returnCode === 0 && is_string($response->data->passage ?? null)) {
                $punctuated = $response->data->passage;
            }
        } else {
            $response = aimanager::call_cp_api([
                'action' => 'add_punctuation',
                'prompt' => $spoken,
                'language' => $moduleinstance->ttslanguage,
                'region' => $moduleinstance->region,
                'subject' => 'none',
            ]);
            if ($response && isset($response->returnCode) && $response->returnCode == '0') {
                $punctuated = (string) ($response->returnMessage ?? '');
            }
        }
        if ($punctuated === null || self::words_only($punctuated) !== self::words_only($spoken)) {
            return $spoken;
        }
        return trim($punctuated);
    }

    /**
     * The letters and digits of a text, in lower case, with everything else taken out.
     *
     * @param string $text
     * @return string
     */
    protected static function words_only(string $text): string {
        return \core_text::strtolower((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', $text));
    }
}
