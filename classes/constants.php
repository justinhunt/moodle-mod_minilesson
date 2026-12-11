<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Created by PhpStorm.
 * User: ishineguy
 * Date: 2018/06/16
 * Time: 19:31
 */

namespace mod_minilesson;

defined('MOODLE_INTERNAL') || die();

class constants {

    // component name, db tables, things that define app
    const M_COMPONENT = 'mod_minilesson';

    const M_DEFAULT_CLOUDPOODLL = "cloud.poodll.com";
    const M_FILEAREA_SUBMISSIONS = 'submission';
    const M_TABLE = 'minilesson';
    const M_ATTEMPTSTABLE = 'minilesson_attempt';
    const M_AITABLE = 'minilesson_ai_result';
    const M_QTABLE = 'minilesson_rsquestions';
    const M_MEDIA_CACHE_TABLE = 'minilesson_media_cache';
    const M_TEMPL_USAGES_TABLE = 'minilesson_template_usages';
    const M_AUTHTABLE = 'minilesson_auth';
    const M_CORRECTPHONES_TABLE = 'minilesson_correctphones';
    const M_CPAGESUBMISSIONS_TABLE = 'minilesson_cpagesubmissions';
    const M_CPAGELIKES_TABLE = 'minilesson_cpagelikes';
    /** @var string One row per chat agent conversation (one teacher, one lesson). */
    const M_CHATAGENTCONV_TABLE = 'minilesson_chatagent_conv';
    /** @var string One row per message in a chat agent conversation. */
    const M_CHATAGENTMSG_TABLE = 'minilesson_chatagent_msg';
    /** @var string One row per chat agent model call, for measuring how the agent behaves. */
    const M_CHATAGENTMETRIC_TABLE = 'minilesson_chatagent_metric';
    const M_MODNAME = 'minilesson';
    const M_URL = '/mod/minilesson';
    const M_PATH = '/mod/minilesson';
    const M_CLASS = 'mod_minilesson';
    const M_PLUGINSETTINGS = '/admin/settings.php?section=modsettingminilesson';

    // Chargebee details for the in-app free trial (see cbcredentials/fetchcbpage.php).
    const M_CB_SITE = 'poodllcom';
    const M_CB_TRIAL_PRICEID = 'Poodll-Free-Trial-USD-Daily';

    const M_STATE_COMPLETE = 1;
    const M_STATE_INCOMPLETE = 0;

    const M_NOITEMS_CONT = 'mod_minilesson_noitems_cont';
    const M_ITEMS_CONT = 'mod_minilesson_items_cont';
    const M_ITEMS_TABLE = 'mod_minilesson_qpanel';

    const M_USE_DATATABLES = 0;
    const M_USE_PAGEDTABLES = 1;

    const M_NEURALVOICES = [
        "Amy",
        "Emma",
        "Brian",
        "Arthur",
        "Olivia",
        "Aria",
        "Ayanda",
        "Ivy",
        "Joanna",
        "Kendra",
        "Kimberly",
        "Salli",
        "Joey",
        "Justin",
        "Kevin",
        "Matthew",
        "Camila",
        "Lupe",
        "Pedro",
        "Gabrielle",
        "Vicki",
        "Seoyeon",
        "Takumi",
        "Lucia",
        "Lea",
        "Remi",
        "Bianca",
        "Laura",
        "Kajal",
        "Suvi",
        "Liam",
        "Daniel",
        "Hannah",
        "Camila",
        "Ida",
        "Kazuha",
        "Tomoko",
        "Elin",
        "Hala",
        "Zayd",
        "Lisa",
    ];

    // grading options
    const M_GRADEHIGHEST = 0;
    const M_GRADELOWEST = 1;
    const M_GRADELATEST = 2;
    const M_GRADEAVERAGE = 3;
    const M_GRADENONE = 4;
    // accuracy adjustment method options
    const ACCMETHOD_NONE = 0;
    const ACCMETHOD_AUTO = 1;
    const ACCMETHOD_FIXED = 2;
    const ACCMETHOD_NOERRORS = 3;
    // what to display to user when reviewing activity options
    const POSTATTEMPT_NONE = 0;
    const POSTATTEMPT_EVAL = 1;
    const POSTATTEMPT_EVALERRORS = 2;
    const RELEVANCE = "customint2";
    const RELEVANCETYPE_NONE = 0;
    const RELEVANCETYPE_QUESTION = 1;
    const RELEVANCETYPE_MODELANSWER = 2;
    // Constants for RS Questions
    const NONE = 0;
    const TYPE_TEXTPROMPT_LONG = 'multichoicelong';

    const TYPE_MULTIAUDIO = 'multiaudio';
    const TYPE_MULTICHOICE = 'multichoice';
    const TYPE_MULTICHOICEQUIZ = 'multichoicequiz';
    const TYPE_PAGE = 'page';
    const TYPE_DICTATIONCHAT = 'dictationchat';
    const TYPE_LGAPFILL = 'listeninggapfill';
    const TYPE_TGAPFILL = 'typinggapfill';
    const TYPE_SGAPFILL = 'speakinggapfill';
    const TYPE_PGAPFILL = 'passagegapfill';
    const TYPE_COMPQUIZ = 'comprehensionquiz';
    const TYPE_H5P = 'h5p';
    const TYPE_DICTATION = 'dictation';
    const TYPE_SPEECHCARDS = 'speechcards';
    const TYPE_LISTENREPEAT = 'listenrepeat';
    const TYPE_SMARTFRAME = 'smartframe';
    const TYPE_SHORTANSWER = 'shortanswer';
    const TYPE_SPACEGAME = 'spacegame';
    const TYPE_FREEWRITING = 'freewriting';
    const TYPE_FREESPEAKING = 'freespeaking';
    const TYPE_FLUENCY = 'fluency';
    const TYPE_PASSAGEREADING = 'passagereading';
    const TYPE_CONVERSATION = 'conversation';
    const TYPE_AUDIOCHAT = 'audiochat';
    const TYPE_WORDSHUFFLE = 'wordshuffle';
    const TYPE_SCATTER = 'scatter';
    const TYPE_SLIDES = 'slides';
    const TYPE_FICTION = 'fiction';
    const TYPE_SHADOW = 'shadow';
    const TYPE_CARDS = 'cards';
    const TYPE_WORDCARDS = 'wordcards';
    const AUDIOSTORYMETA = 'itemaudiofname';
    const AUDIOSTORYZOOMANDPAN = 'itemaudiostoryzoom';
    const ZOOMANDPAN_NONE = 0;
    const ZOOMANDPAN_LITE = 1;
    const ZOOMANDPAN_MEDIUM = 2;
    const ZOOMANDPAN_MORE = 3;
    const AUDIOPROMPT = 'audioitem';
    const AUDIOANSWER = 'audioanswer';
    const AUDIOMODEL = 'audiomodel';
    const CORRECTANSWER = 'correctanswer';
    const AUDIOPROMPT_FILEAREA = 'audioitem';
    const TEXTPROMPT_FILEAREA = 'textitem';
    const TEXTQUESTION = 'itemtext';
    const TEXTINSTRUCTIONS = 'iteminstructions';
    const TEXTQUESTION_FORMAT = 'itemtextformat';
    const TTSQUESTION = 'itemtts';
    const TTSQUESTIONVOICE = 'itemttsvoice';
    const TTSQUESTIONOPTION = 'itemttsoption';
    const TTSAUTOPLAY = 'itemttsautoplay';
    const TTSDIALOG = 'itemttsdialog';
    const TTSPASSAGE = 'itemttspassage';
    const NATIVELANGCHOOSER = 'itemnativelangchooser';
    const AUDIOSTORY = 'itemaudiostory';
    const AUDIOSTORYTIMES = 'itemaudiostorytimes';
    const TTSDIALOGOPTS = 'itemttsdialogopts';
    const TTSPASSAGEOPTS = 'itemttspassageopts';

    const TTSDIALOGVOICEA = 'itemttsdialogvoicea';
    const TTSDIALOGVOICEB = 'itemttsdialogvoiceb';
    const TTSDIALOGVOICEC = 'itemttsdialogvoicec';
    const TTSDIALOGLABELA = 'itemttsdialoglabela';
    const TTSDIALOGLABELB = 'itemttsdialoglabelb';
    const TTSDIALOGLABELC = 'itemttsdialoglabelc';
    const TTSDIALOGVISIBLE = 'itemttsdialogvisible';
    const TTSPASSAGEVOICE = 'itemttspassagevoice';
    const TTSPASSAGESPEED = 'itemttspassagespeed';

    /** @var string The reading passage media prompt: the passage, as HTML. */
    const READINGPASSAGE = 'itemreadingpassage';
    /** @var string The reading passage options (glossary, height, paragraph numbers, mark all), packed as JSON. */
    const READINGPASSAGEOPTS = 'itemreadingpassageopts';
    /** @var string Unpacked option: the glossary, one "term|definition|other forms" per line. */
    const READINGPASSAGEGLOSSARY = 'itemreadingpassageglossary';
    /** @var string Unpacked option: the height the passage box starts at, in pixels. 0 fits the passage. */
    const READINGPASSAGEHEIGHT = 'itemreadingpassageheight';
    /** @var string Unpacked option: number the paragraphs. */
    const READINGPASSAGEPARANUMBERS = 'itemreadingpassageparanumbers';
    /** @var string Unpacked option: mark every occurrence of a glossary word, not only the first. */
    const READINGPASSAGEMARKALL = 'itemreadingpassagemarkall';
    /** @var int The height the passage box starts at, unless the teacher sets another. */
    const READINGPASSAGE_DEFAULTHEIGHT = 300;
    /** @var int The lowest the passage box can be made, in pixels. */
    const READINGPASSAGE_MINHEIGHT = 150;
    /** @var int The most glossary entries a reading passage uses. */
    const READINGPASSAGE_MAXGLOSSARY = 200;
    /**
     * @var string[] Languages whose glossary words are found anywhere in the text, because they do not put
     * spaces between words (or, for Korean, attach particles to them).
     */
    const NOSPACE_LANGS = ['ja', 'zh', 'ko', 'th', 'lo', 'km', 'my', 'yu'];

    const MEDIAQUESTION = 'itemmedia';
    /** @var string Show the uploaded image, video or audio at the full width of the item, not the usual 400px at most. */
    const MEDIAFULLWIDTH = 'itemmediafullwidth';
    const QUESTIONTEXTAREA = 'itemtextarea';
    const YTVIDEOID = 'itemytid';
    const YTVIDEOSTART = 'itemytstart';
    const YTVIDEOEND = 'itemytend';
    const MEDIAIFRAME = 'customdata5';
    const TEXTANSWER = 'customtext';
    const FILEANSWER = 'customfile';
    const CUSTOMDATA = 'customdata';
    const CUSTOMINT = 'customint';
    const POLLYVOICE = 'customtext5';
    const POLLYOPTION = 'customint4';
    const CONFIRMCHOICE = 'customint3';
    const AIGRADE_INSTRUCTIONS = 'customtext6';

    const AIGRADE_FEEDBACK = 'customtext2';
    const AIGRADE_FEEDBACK_LANGUAGE = 'customtext4';
    const AIGRADE_MODELANSWER = 'customtext3';

    // Markers for grading dropdown lists that tell MiniLesson to use activity lang for feedback
    const AIGRADE_FEEDBACK_TARGET_LANGUAGE = 'target';
    const AIGRADE_FEEDBACK_NATIVE_LANGUAGE = 'native';

    const PENALIZEHINTS = 'customint2';
    const GAPFILLHINTRTL = 'customint6';
    const WORDSHUFFLEHINTRTL = 'customint6';
    const SCATTERHINTRTL = 'customint6';
    const FLUENCYHINTRTL = 'customint7';
    const ALTERNATES = 'customtext2';
    const TARGETWORDCOUNT = 'customint3';
    const TOTALMARKS = 'customint1';
    const TEXTQUESTION_FILEAREA = 'itemarea';
    const TEXTANSWER_FILEAREA = 'customtextfilearea';
    const PASSAGEPICTURE = 'passagepicture';
    const PASSAGEPICTURE_FILEAREA = 'passagepicture';
    const TIMELIMIT = 'timelimit';
    const GAPFILLALLOWRETRY = 'customint3';
    const FLUENCYCORRECTTHRESHOLD = 'customint3';
    const NOPASTING = 'customint4';
    const GAPFILLHIDESTARTPAGE = 'customint5';
    const WORDSHUFFLEHIDESTARTPAGE = 'customint5';
    const WORDSHUFFLESHUFFLEORDER = 'customint1';
    const GAPFILLSHUFFLEORDER = 'customint1';
    const CARDSSHUFFLEORDER = 'customint1';
    const SG_INCLUDEMATCHING = 'customint3';
    const SG_ALIENCOUNT_MULTICHOICE = 'customint1';
    const SG_ALIENCOUNT_MATCHING = 'customint2';
    const SG_ALLOWRETRY = 'customint4';

    const MAXANSWERS = 4;
    const MAXCUSTOMTEXT = 12;
    const MAXCUSTOMDATA = 5;
    const MAXCUSTOMINT = 15;

    const ITEMTEXTAREA_EDOPTIONS = ['trusttext' => 0, 'noclean' => 1, 'maxfiles' => 0];
    const READSENTENCE = 'customint2';
    const IGNOREPUNCTUATION = 'customint2';
    const SHOWTEXTPROMPT = 'customint1';
    const TEXTPROMPT_WORDS = 1;
    const TEXTPROMPT_DOTS = 0;

    const LISTENORREAD = 'customint2';
    const LISTENORREAD_READ = 0;
    const LISTENORREAD_LISTEN = 1;
    const LISTENORREAD_LISTENANDREAD = 2;
    const LISTENORREAD_IMAGE = 3;

    const LAYOUT = 'layout';
    const LAYOUT_AUTO = 0;
    const LAYOUT_HORIZONTAL = 1;
    const LAYOUT_VERTICAL = 2;
    const LAYOUT_MAGAZINE = 3;

    const TTS_NORMAL = 0;
    const TTS_SLOW = 1;
    const TTS_VERYSLOW = 2;
    const TTS_SSML = 3;
    const TTS_NOTTS = 4;

    const ALL_VOICES_NINGXIA = [
        self::M_LANG_ARAE => ['Hala' => 'Hala', 'Zayd' => 'Zayd'],
        self::M_LANG_ARSA => ['Zeina' => 'Zeina', 'ar-XA-Wavenet-B' => 'Amir_g', 'ar-XA-Wavenet-A' => 'Salma_g', 'ar-MA-Azure-JamalNeural' => 'Jamal_a', 'ar-MA-Azure-MounaNeural' => 'Mouna_a'],
        self::M_LANG_ZHCN => ['Zhiyu' => 'Zhiyu'],
        self::M_LANG_DADK => ['Naja' => 'Naja', 'Mads' => 'Mads'],
        self::M_LANG_NLNL => ["Ruben" => "Ruben", "Lotte" => "Lotte", "Laura" => "Laura"],
        self::M_LANG_NLBE => ["Lisa" => "Lisa"],
        self::M_LANG_ENUS => [
            'Joey' => 'Joey',
            'Justin' => 'Justin',
            'Matthew' => 'Matthew',
            'en-US-LemonFox-puck' => 'Puck',
            'Ivy' => 'Ivy',
            'Joanna' => 'Joanna',
            'Kendra' => 'Kendra',
            'Kimberly' => 'Kimberly',
            'Salli' => 'Salli',
            'en-US-LemonFox-nova' => 'Tiffany',
        ],
        self::M_LANG_ENGB => ['Brian' => 'Brian', 'Amy' => 'Amy', 'Emma' => 'Emma'],
        self::M_LANG_ENAU => ['Russell' => 'Russell', 'Nicole' => 'Nicole'],
        self::M_LANG_ENIN => ['Aditi' => 'Aditi', 'Raveena' => 'Raveena'],
        self::M_LANG_ENWL => ["Geraint" => "Geraint"],
        self::M_LANG_FIFI => ['Suvi' => 'Suvi'],
        self::M_LANG_FRCA => ['Chantal' => 'Chantal'],
        self::M_LANG_FRFR => ['Mathieu' => 'Mathieu', 'Celine' => 'Celine', 'Lea' => 'Lea'],
        self::M_LANG_DEDE => ['Hans' => 'Hans', 'Marlene' => 'Marlene', 'Vicki' => 'Vicki'],
        self::M_LANG_DEAT => ['Hannah' => 'Hannah'],
        self::M_LANG_HIIN => ["Aditi" => "Aditi"],
        self::M_LANG_ISIS => ['Dora' => 'Dora', 'Karl' => 'Karl'],
        self::M_LANG_ITIT => ['Carla' => 'Carla', 'Bianca' => 'Bianca', 'Giorgio' => 'Giorgio'],
        self::M_LANG_JAJP => ['Takumi' => 'Takumi', 'Mizuki' => 'Mizuki'],
        self::M_LANG_KOKR => ['Seoyeon' => 'Seoyeon'],
        self::M_LANG_NONO => ['Liv' => 'Liv'],
        self::M_LANG_PSAF => ['ps-AF-Azure-GulNawazNeural' => 'GulNawaz_a', 'ps-AF-Azure-LatifaNeural' => 'Latifa_a'],
        self::M_LANG_PLPL => ['Ewa' => 'Ewa', 'Maja' => 'Maja', 'Jacek' => 'Jacek', 'Jan' => 'Jan'],
        self::M_LANG_PTBR => ['Ricardo' => 'Ricardo', 'Vitoria' => 'Vitoria', 'Camila' => 'Camila'],
        self::M_LANG_PTPT => ["Ines" => "Ines", 'Cristiano' => 'Cristiano'],
        self::M_LANG_RORO => ['Carmen' => 'Carmen'],
        self::M_LANG_RURU => ["Tatyana" => "Tatyana", "Maxim" => "Maxim"],
        self::M_LANG_ESUS => ['Miguel' => 'Miguel', 'Penelope' => 'Penelope', 'Lupe' => 'Lupe', 'Pedro' => 'Pedro'],
        self::M_LANG_ESES => ['Enrique' => 'Enrique', 'Conchita' => 'Conchita', 'Lucia' => 'Lucia'],
        self::M_LANG_SVSE => ['Astrid' => 'Astrid'],
        self::M_LANG_SOSO => ['so-SO-Azure-UbaxNeural' => 'Ubax_a', 'so-SO-Azure-MuuseNeural' => 'Muuse_a'],
        self::M_LANG_TRTR => ['Filiz' => 'Filiz'],
    ];

    const ALL_VOICES = [
        self::M_LANG_ARAE => ['Hala' => 'Hala', 'Zayd' => 'Zayd', 'ar-AE-Azure-FatimaNeural' => 'Fatima_a', 'ar-AE-Azure-HamdanNeural' => 'Hamdan_a', 'ar-AE-Whisper-alloy' => 'Alloy (ar)', 'ar-AE-Whisper-shimmer' => 'Shimmer (ar)', 'ar-AE-Whisper-nova' => 'Nova (ar)'],
        self::M_LANG_ARSA => ['Zeina' => 'Zeina', 'ar-MA-Azure-JamalNeural' => 'Jamal_a', 'ar-XA-Wavenet-B' => 'Amir_g', 'ar-XA-Wavenet-A' => 'Salma_g', 'ar-MA-Azure-MounaNeural' => 'Mouna_a', 'ar-SA-Whisper-alloy' => 'Alloy (ar)', 'ar-SA-Whisper-shimmer' => 'Shimmer (ar)', 'ar-SA-Whisper-nova' => 'Nova (ar)'],
        self::M_LANG_EUES => ['eu-ES-Azure-AinhoaNeural' => 'Ainhoa_a', 'eu-ES-Azure-AnderNeural' => 'Ander_a'],
        self::M_LANG_BGBG => ['bg-BG-Standard-A' => 'Mila_g', 'bg-BG-Azure-KalinaNeural' => 'Kalina_a', 'bg-BG-Azure-BorislavNeural' => 'Borislav_a', 'bg-BG-Whisper-alloy' => 'Alloy (bg)', 'bg-BG-Whisper-shimmer' => 'Shimmer (bg)', 'bg-BG-Whisper-nova' => 'Nova (bg)'], // nikolai
        self::M_LANG_HRHR => ['hr-HR-Azure-GabrijelaNeural' => 'Gabrijela_a', 'hr-HR-Azure-SreckoNeural' => 'Srecko_a', 'hr-HR-Whisper-alloy' => 'Marko', 'hr-HR-Whisper-shimmer' => 'Ivana', 'hr-HR-Whisper-nova' => 'Nova (hr)'],
        self::M_LANG_ZHCN => ['Zhiyu' => 'Zhiyu', 'zh-CN-Azure-XiaoxiaoNeural' => 'Xiaoxiao_a', 'zh-CN-Azure-YunxiNeural' => 'Yunxi_a', 'zh-CN-Azure-XiaochenNeural' => 'Xiaochen_a', 'zh-CN-Azure-YunyangNeural' => 'Yunyang_a', 'zh-CN-Whisper-alloy' => 'Alloy (zh)', 'zh-CN-Whisper-shimmer' => 'Shimmer (zh)', 'zh-CN-Whisper-nova' => 'Nova (zh)'],
        self::M_LANG_CSCZ => ['cs-CZ-Wavenet-A' => 'Zuzana_g', 'cs-CZ-Standard-A' => 'Karolina_g', 'cs-CZ-Azure-VlastaNeural' => 'Vlasta_a', 'cs-CZ-Azure-AntoninNeural' => 'Antonin_a', 'cs-CZ-Whisper-alloy' => 'Alloy (cs)', 'cs-CZ-Whisper-shimmer' => 'Shimmer (cs)', 'cs-CZ-Whisper-nova' => 'Nova (cs)'],
        self::M_LANG_DADK => ['Naja' => 'Naja', 'Mads' => 'Mads', 'da-DK-Azure-ChristelNeural' => 'Christel_a', 'da-DK-Azure-JeppeNeural' => 'Jeppe_a', 'da-DK-Whisper-alloy' => 'Alloy (da)', 'da-DK-Whisper-shimmer' => 'Shimmer (da)', 'da-DK-Whisper-nova' => 'Nova (da)'],
        self::M_LANG_NLNL => ["Ruben" => "Ruben", "Lotte" => "Lotte", "Laura" => "Laura", 'nl-NL-Azure-FennaNeural' => 'Fenna_a', 'nl-NL-Azure-MaartenNeural' => 'Maarten_a', 'nl-NL-Azure-ColetteNeural' => 'Colette_a', 'nl-NL-Whisper-alloy' => 'Alloy (nl)', 'nl-NL-Whisper-shimmer' => 'Shimmer (nl)', 'nl-NL-Whisper-nova' => 'Nova (nl)'],
        self::M_LANG_NLBE => ["nl-BE-Wavenet-B" => "Marc_g", "nl-BE-Wavenet-A" => "Marie_g", "Lisa" => "Lisa", 'nl-BE-Azure-DenaNeural' => 'Dena_a', 'nl-BE-Azure-ArnaudNeural' => 'Arnaud_a', 'nl-BE-Whisper-alloy' => 'Alloy (nl)', 'nl-BE-Whisper-shimmer' => 'Shimmer (nl)', 'nl-BE-Whisper-nova' => 'Nova (nl)'],
        self::M_LANG_DECH => ['de-CH-Azure-LeniNeural' => 'Leni_a', 'de-CH-Azure-JanNeural' => 'Jan_a'],
        self::M_LANG_ENUS => [
            'Joey' => 'Joey',
            'Justin' => 'Justin',
            'Kevin' => 'Kevin',
            'Matthew' => 'Matthew',
            'en-US-Chirp3-HD-Achird' => 'Achird++',
            'en-US-LemonFox-puck' => 'Puck++',
            'en-US-Chirp3-HD-Fenrir' => 'Fenrir++',
            'en-US-Chirp3-HD-Charon' => 'Charon++',
            'Ivy' => 'Ivy',
            'Joanna' => 'Joanna',
            'Kendra' => 'Kendra',
            'Kimberly' => 'Kimberly',
            'Salli' => 'Salli',
            'en-US-Whisper-alloy' => 'Ricky++',
            'en-US-Whisper-onyx' => 'Ed++',
            'en-US-Whisper-nova' => 'Tiffany++',
            'en-US-Whisper-shimmer' => 'Tammy++',
            'en-US-Chirp3-HD-Despina' => 'Despina++',
            'en-US-Chirp3-HD-Aoede' => 'Aoede++',
            'en-US-Chirp3-HD-Sulafat' => 'Sulafat++',
        ],
        self::M_LANG_ENGB => ['Brian' => 'Brian', 'Amy' => 'Amy', 'Emma' => 'Emma', 'Arthur' => 'Arthur', 'en-GB-Whisper-alloy' => 'Alloy (en)', 'en-GB-Whisper-shimmer' => 'Shimmer (en)', 'en-GB-Whisper-nova' => 'Nova (en)'],
        self::M_LANG_ENAU => ['Russell' => 'Russell', 'Nicole' => 'Nicole', 'Olivia' => 'Olivia', 'en-AU-Azure-NatashaNeural' => 'Natasha_a', 'en-AU-Azure-WilliamNeural' => 'William_a', 'en-AU-Azure-AnnetteNeural' => 'Annette_a', 'en-AU-Azure-DarrenNeural' => 'Darren_a', 'en-AU-Whisper-alloy' => 'Alloy (en)', 'en-AU-Whisper-shimmer' => 'Shimmer (en)', 'en-AU-Whisper-nova' => 'Nova (en)'],
        self::M_LANG_ENNZ => ['Aria' => 'Aria', 'en-NZ-Azure-MollyNeural' => 'Molly_a', 'en-NZ-Azure-MitchellNeural' => 'Mitchell_a', 'en-NZ-Whisper-alloy' => 'Alloy (en)', 'en-NZ-Whisper-shimmer' => 'Shimmer (en)', 'en-NZ-Whisper-nova' => 'Nova (en)'],
        self::M_LANG_ENZA => ['Ayanda' => 'Ayanda', 'en-ZA-Azure-LeahNeural' => 'Leah_a', 'en-ZA-Azure-LukeNeural' => 'Luke_a', 'en-ZA-Whisper-alloy' => 'Alloy (en)', 'en-ZA-Whisper-shimmer' => 'Shimmer (en)', 'en-ZA-Whisper-nova' => 'Nova (en)'],
        self::M_LANG_ENIN => ['Aditi' => 'Aditi', 'Raveena' => 'Raveena', 'Kajal' => 'Kajal', 'en-IN-Azure-NeerjaNeural' => 'Neerja_a', 'en-IN-Azure-PrabhatNeural' => 'Prabhat_a', 'en-IN-Azure-KavyaNeural' => 'Kavya_a', 'en-IN-Azure-KunalNeural' => 'Kunal_a', 'en-IN-Whisper-alloy' => 'Alloy (en)', 'en-IN-Whisper-shimmer' => 'Shimmer (en)', 'en-IN-Whisper-nova' => 'Nova (en)'],
        self::M_LANG_ENIE => ['en-IE-Azure-EmilyNeural' => 'Emily_a', 'en-IE-Azure-ConnorNeural' => 'Connor_a'],
        self::M_LANG_ENWL => ["Geraint" => "Geraint", 'en-WL-Whisper-alloy' => 'Alloy (en)', 'en-WL-Whisper-shimmer' => 'Shimmer (en)', 'en-WL-Whisper-nova' => 'Nova (en)'],
            // constants::M_LANG_ENAB => [],
        self::M_LANG_FILPH => ['fil-PH-Wavenet-A' => 'Darna_g', 'fil-PH-Wavenet-B' => 'Reyna_g', 'fil-PH-Wavenet-C' => 'Bayani_g', 'fil-PH-Wavenet-D' => 'Ernesto_g', 'fil-PH-Whisper-alloy' => 'Alloy (fil)', 'fil-PH-Whisper-shimmer' => 'Shimmer (fil)', 'fil-PH-Whisper-nova' => 'Nova (fil)'],
        self::M_LANG_FIFI => ['Suvi' => 'Suvi', 'fi-FI-Wavenet-A' => 'Kaarina_g', 'fi-FI-Azure-SelmaNeural' => 'Selma_a', 'fi-FI-Azure-HarriNeural' => 'Harri_a', 'fi-FI-Whisper-alloy' => 'Alloy (fi)', 'fi-FI-Whisper-shimmer' => 'Shimmer (fi)', 'fi-FI-Whisper-nova' => 'Nova (fi)'],
        self::M_LANG_FRCA => ['Chantal' => 'Chantal', 'Gabrielle' => 'Gabrielle', 'Liam' => 'Liam', 'fr-CA-Azure-SylvieNeural' => 'Sylvie_a', 'fr-CA-Azure-JeanNeural' => 'Jean_a', 'fr-CA-Azure-AntoineNeural' => 'Antoine_a', 'fr-CA-Whisper-alloy' => 'Alloy (fr)', 'fr-CA-Whisper-shimmer' => 'Shimmer (fr)', 'fr-CA-Whisper-nova' => 'Nova (fr)'],
        self::M_LANG_FRFR => ['Mathieu' => 'Mathieu', 'Celine' => 'Celine', 'Lea' => 'Lea', 'Remi' => 'Remi', 'fr-FR-Whisper-alloy' => 'Alloy (fr)', 'fr-FR-Whisper-shimmer' => 'Shimmer (fr)', 'fr-FR-Whisper-nova' => 'Nova (fr)'],
        self::M_LANG_DEDE => ['Hans' => 'Hans', 'Marlene' => 'Marlene', 'Vicki' => 'Vicki', 'Daniel' => 'Daniel', 'de-DE-Whisper-alloy' => 'Alloy (de)', 'de-DE-Whisper-shimmer' => 'Shimmer (de)', 'de-DE-Whisper-nova' => 'Nova (de)'],
        self::M_LANG_DEAT => ['Hannah' => 'Hannah', 'de-AT-Azure-IngridNeural' => 'Ingrid_a', 'de-AT-Azure-JonasNeural' => 'Jonas_a', 'de-AT-Whisper-alloy' => 'Alloy (de)', 'de-AT-Whisper-shimmer' => 'Shimmer (de)', 'de-AT-Whisper-nova' => 'Nova (de)'],
        self::M_LANG_ELGR => ['el-GR-Wavenet-A' => 'Sophia_g', 'el-GR-Standard-A' => 'Isabella_g', 'el-GR-Azure-AthinaNeural' => 'Athina_a', 'el-GR-Azure-NestorasNeural' => 'Nestoras_a', 'el-GR-Whisper-alloy' => 'Alloy (el)', 'el-GR-Whisper-shimmer' => 'Shimmer (el)', 'el-GR-Whisper-nova' => 'Nova (el)'],
        self::M_LANG_HIIN => ["Aditi" => "Aditi", 'hi-IN-Azure-AnanyaNeural' => 'Ananya_a', 'hi-IN-Azure-AaravNeural' => 'Aarav_a', 'hi-IN-Azure-AartiNeural' => 'Aarti_a', 'hi-IN-Azure-ArjunNeural' => 'Arjun_a', 'hi-IN-Whisper-alloy' => 'Alloy (hi)', 'hi-IN-Whisper-shimmer' => 'Shimmer (hi)', 'hi-IN-Whisper-nova' => 'Nova (hi)'],
        self::M_LANG_HEIL => ['he-IL-Wavenet-A' => 'Sarah_g', 'he-IL-Wavenet-B' => 'Noah_g', 'he-IL-Azure-HilaNeural' => 'Hila_a', 'he-IL-Azure-AvriNeural' => 'Avri_a', 'he-IL-Whisper-alloy' => 'Alloy (he)', 'he-IL-Whisper-shimmer' => 'Shimmer (he)', 'he-IL-Whisper-nova' => 'Nova (he)'],
        self::M_LANG_HUHU => ['hu-HU-Wavenet-A' => 'Eszter_g', 'hu-HU-Azure-NoemiNeural' => 'Noemi_a', 'hu-HU-Azure-TamasNeural' => 'Tamas_a', 'hu-HU-Whisper-alloy' => 'Alloy (hu)', 'hu-HU-Whisper-shimmer' => 'Shimmer (hu)', 'hu-HU-Whisper-nova' => 'Nova (hu)'],

        self::M_LANG_IDID => ['id-ID-Wavenet-A' => 'Guntur_g', 'id-ID-Wavenet-B' => 'Bhoomik_g', 'id-ID-Azure-GadisNeural' => 'Gadis_a', 'id-ID-Azure-ArdiNeural' => 'Ardi_a', 'id-ID-Whisper-alloy' => 'Alloy (id)', 'id-ID-Whisper-shimmer' => 'Shimmer (id)', 'id-ID-Whisper-nova' => 'Nova (id)'],
        self::M_LANG_ISIS => ['Dora' => 'Dora', 'Karl' => 'Karl', 'is-IS-Azure-GudrunNeural' => 'Gudrun_a', 'is-IS-Azure-GunnarNeural' => 'Gunnar_a', 'is-IS-Whisper-alloy' => 'Alloy (is)', 'is-IS-Whisper-shimmer' => 'Shimmer (is)', 'is-IS-Whisper-nova' => 'Nova (is)'],
        self::M_LANG_ITIT => ['Carla' => 'Carla', 'Bianca' => 'Bianca', 'Giorgio' => 'Giorgio', 'it-IT-Azure-ElsaNeural' => 'Elsa_a', 'it-IT-Azure-DiegoNeural' => 'Diego_a', 'it-IT-Azure-IsabellaNeural' => 'Isabella_a', 'it-IT-Azure-BenignoNeural' => 'Benigno_a', 'it-IT-Whisper-alloy' => 'Alloy (it)', 'it-IT-Whisper-shimmer' => 'Shimmer (it)', 'it-IT-Whisper-nova' => 'Nova (it)'],
        self::M_LANG_JAJP => ['Takumi' => 'Takumi', 'Mizuki' => 'Mizuki', 'Kazuha' => 'Kazuha', 'Tomoko' => 'Tomoko', 'ja-JP-Whisper-alloy' => 'Alloy (ja)', 'ja-JP-Whisper-shimmer' => 'Shimmer (ja)', 'ja-JP-Whisper-nova' => 'Nova (ja)'],
        self::M_LANG_KOKR => ['Seoyeon' => 'Seoyeon', 'ko-KR-Azure-SunHiNeural' => 'SunHi_a', 'ko-KR-Azure-InJoonNeural' => 'InJoon_a', 'ko-KR-Azure-JiMinNeural' => 'JiMin_a', 'ko-KR-Azure-BongJinNeural' => 'BongJin_a', 'ko-KR-Whisper-alloy' => 'Alloy (ko)', 'ko-KR-Whisper-shimmer' => 'Shimmer (ko)', 'ko-KR-Whisper-nova' => 'Nova (ko)'],
        self::M_LANG_LVLV => ['lv-LV-Standard-A' => 'Janis_g', 'lv-LV-Azure-EveritaNeural' => 'Everita_a', 'lv-LV-Azure-NilsNeural' => 'Nils_a', 'lv-LV-Whisper-alloy' => 'Alloy (lv)', 'lv-LV-Whisper-shimmer' => 'Shimmer (lv)', 'lv-LV-Whisper-nova' => 'Nova (lv)'],
        self::M_LANG_LTLT => ['lt-LT-Standard-A' => 'Matas_g', 'lt-LT-Azure-OnaNeural' => 'Ona_a', 'lt-LT-Azure-LeonasNeural' => 'Leonas_a', 'lt-LT-Whisper-alloy' => 'Alloy (lt)', 'lt-LT-Whisper-shimmer' => 'Shimmer (lt)', 'lt-LT-Whisper-nova' => 'Nova (lt)'],
        self::M_LANG_MINZ => ['mi-NZ-Whisper-alloy' => 'Tane', 'mi-NZ-Whisper-shimmer' => 'Aroha', 'mi-NZ-Whisper-nova' => 'Nova (mi)'],
        self::M_LANG_MKMK => ['mk-MK-Azure-MarijaNeural' => 'Marija_a', 'mk-MK-Azure-AleksandarNeural' => 'Aleksandar_a', 'mk-MK-Whisper-alloy' => 'Trajko', 'mk-MK-Whisper-shimmer' => 'Marija', 'mk-MK-Whisper-nova' => 'Nova (mk)'],
        self::M_LANG_MSMY => ['ms-MY-Azure-YasminNeural' => 'Yasmin_a', 'ms-MY-Azure-OsmanNeural' => 'Osman_a', 'ms-MY-Whisper-alloy' => 'Afsah', 'ms-MY-Whisper-shimmer' => 'Siti', 'ms-MY-Whisper-nova' => 'Nova (ms)'],
        self::M_LANG_NONO => ['Liv' => 'Liv', 'Ida' => 'Ida', 'nb-NO-Wavenet-B' => 'Lars_g', 'nb-NO-Wavenet-A' => 'Hedda_g', 'nb-NO-Wavenet-D' => 'Anders_g', 'no-NO-Whisper-alloy' => 'Alloy (no)', 'no-NO-Whisper-shimmer' => 'Shimmer (no)', 'no-NO-Whisper-nova' => 'Nova (no)'],
        self::M_LANG_PSAF => ['ps-AF-Azure-GulNawazNeural' => 'GulNawaz_a', 'ps-AF-Azure-LatifaNeural' => 'Latifa_a', 'ps-AF-Whisper-alloy' => 'Alloy (ps)', 'ps-AF-Whisper-shimmer' => 'Shimmer (ps)', 'ps-AF-Whisper-nova' => 'Nova (ps)'],
        self::M_LANG_FAIR => ['fa-IR-Azure-FaridNeural' => 'Farid_a', 'fa-IR-Azure-DilaraNeural' => 'Dilara_a', 'fa-IR-Whisper-alloy' => 'Alloy (fa)', 'fa-IR-Whisper-shimmer' => 'Shimmer (fa)', 'fa-IR-Whisper-nova' => 'Nova (fa)'],
        self::M_LANG_PLPL => ['Ewa' => 'Ewa', 'Maja' => 'Maja', 'Jacek' => 'Jacek', 'Jan' => 'Jan', 'pl-PL-Whisper-alloy' => 'Alloy (pl)', 'pl-PL-Whisper-shimmer' => 'Shimmer (pl)', 'pl-PL-Whisper-nova' => 'Nova (pl)'],
        self::M_LANG_PTBR => ['Ricardo' => 'Ricardo', 'Vitoria' => 'Vitoria', 'Camila' => 'Camila', 'pt-BR-Azure-FranciscaNeural' => 'Francisca_a', 'pt-BR-Azure-AntonioNeural' => 'Antonio_a', 'pt-BR-Azure-BrendaNeural' => 'Brenda_a', 'pt-BR-Azure-DonatoNeural' => 'Donato_a', 'pt-BR-Whisper-alloy' => 'Alloy (pt)', 'pt-BR-Whisper-shimmer' => 'Shimmer (pt)', 'pt-BR-Whisper-nova' => 'Nova (pt)'],
        self::M_LANG_PTPT => ["Ines" => "Ines", 'Cristiano' => 'Cristiano', 'pt-PT-Azure-RaquelNeural' => 'Raquel_a', 'pt-PT-Azure-DuarteNeural' => 'Duarte_a', 'pt-PT-Azure-FernandaNeural' => 'Fernanda_a', 'pt-PT-Whisper-alloy' => 'Alloy (pt)', 'pt-PT-Whisper-shimmer' => 'Shimmer (pt)', 'pt-PT-Whisper-nova' => 'Nova (pt)'],
        self::M_LANG_RORO => ['Carmen' => 'Carmen', 'ro-RO-Wavenet-A' => 'Sorina_g', 'ro-RO-Azure-AlinaNeural' => 'Alina_a', 'ro-RO-Azure-EmilNeural' => 'Emil_a', 'ro-RO-Whisper-alloy' => 'Alloy (ro)', 'ro-RO-Whisper-shimmer' => 'Shimmer (ro)', 'ro-RO-Whisper-nova' => 'Nova (ro)'],
        self::M_LANG_RURU => ["Tatyana" => "Tatyana", "Maxim" => "Maxim", "ru-RU-Azure-SvetlanaNeural" => 'Svetlana_a', "ru-RU-Azure-DmitryNeural" => "Dmitry_a", "ru-RU-Azure-DariyaNeural" => "Dariya_a", 'ru-RU-Whisper-alloy' => 'Alloy (ru)', 'ru-RU-Whisper-shimmer' => 'Shimmer (ru)', 'ru-RU-Whisper-nova' => 'Nova (ru)'],
        self::M_LANG_ESUS => ['Miguel' => 'Miguel', 'Penelope' => 'Penelope', 'Lupe' => 'Lupe', 'Pedro' => 'Pedro', 'es-US-Whisper-alloy' => 'Alloy (es)', 'es-US-Whisper-shimmer' => 'Shimmer (es)', 'es-US-Whisper-nova' => 'Nova (es)'],
        self::M_LANG_ESES => ['Enrique' => 'Enrique', 'Conchita' => 'Conchita', 'Lucia' => 'Lucia', 'es-ES-Azure-ElviraNeural' => 'Elvira_a', 'es-ES-Azure-AlvaroNeural' => 'Alvaro_a', 'es-ES-Azure-AbrilNeural' => 'Abril_a', 'es-ES-Azure-ArnauNeural' => 'Arnau_a', 'es-ES-Whisper-alloy' => 'Alloy (es)', 'es-ES-Whisper-shimmer' => 'Shimmer (es)', 'es-ES-Whisper-nova' => 'Nova (es)'],
        self::M_LANG_SVSE => ['Astrid' => 'Astrid', 'Elin' => 'Elin', 'sv-SE-Azure-SofieNeural' => 'Sofie_a', 'sv-SE-Azure-MattiasNeural' => 'Mattias_a', 'sv-SE-Azure-HilleviNeural' => 'Hillevi_a', 'sv-SE-Whisper-alloy' => 'Alloy (sv)', 'sv-SE-Whisper-shimmer' => 'Shimmer (sv)', 'sv-SE-Whisper-nova' => 'Nova (sv)'],
        self::M_LANG_SKSK => ['sk-SK-Wavenet-A' => 'Laura_g', 'sk-SK-Standard-A' => 'Natalia_g', 'sk-SK-Azure-ViktoriaNeural' => 'Viktoria_a', 'sk-SK-Azure-LukasNeural' => 'Lukas_a', 'sk-SK-Whisper-alloy' => 'Alloy (sk)', 'sk-SK-Whisper-shimmer' => 'Shimmer (sk)', 'sk-SK-Whisper-nova' => 'Nova (sk)'],
        self::M_LANG_SLSI => ['sl-SI-Azure-PetraNeural' => 'Petra_a', 'sl-SI-Azure-RokNeural' => 'Rok_a', 'sl-SI-Whisper-alloy' => 'Vid', 'sl-SI-Whisper-shimmer' => 'Pia', 'sl-SI-Whisper-nova' => 'Nova (sl)'],
        self::M_LANG_SOSO => ['so-SO-Azure-UbaxNeural' => 'Ubax_a', 'so-SO-Azure-MuuseNeural' => 'Muuse_a', 'so-SO-Whisper-alloy' => 'Alloy (so)', 'so-SO-Whisper-shimmer' => 'Shimmer (so)', 'so-SO-Whisper-nova' => 'Nova (so)'],
        self::M_LANG_SRRS => ['sr-RS-Standard-A' => 'Milena_g', 'sr-RS-Azure-SophieNeural' => 'Sophie_a', 'sr-RS-Azure-NicholasNeural' => 'Nicholas_a', 'sr-RS-Whisper-alloy' => 'Alloy (sr)', 'sr-RS-Whisper-shimmer' => 'Shimmer (sr)', 'sr-RS-Whisper-nova' => 'Nova (sr)'],
        self::M_LANG_TAIN => ['ta-IN-Wavenet-A' => 'Dyuthi_g', 'ta-IN-Wavenet-B' => 'Bhoomik_g', 'ta-IN-Azure-PallaviNeural' => 'Pallavi_a', 'ta-IN-Azure-ValluvarNeural' => 'Valluvar_a', 'ta-IN-Whisper-alloy' => 'Alloy (ta)', 'ta-IN-Whisper-shimmer' => 'Shimmer (ta)', 'ta-IN-Whisper-nova' => 'Nova (ta)'],
        self::M_LANG_TEIN => ['te-IN-Standard-A' => 'Anandi_g', 'te-IN-Standard-B' => 'Kai_g', 'te-IN-Azure-ShrutiNeural' => 'Shruti_a', 'te-IN-Azure-MohanNeural' => 'Mohan_a', 'te-IN-Whisper-alloy' => 'Alloy (te)', 'te-IN-Whisper-shimmer' => 'Shimmer (te)', 'te-IN-Whisper-nova' => 'Nova (te)'],
        self::M_LANG_TRTR => ['Filiz' => 'Filiz', 'tr-TR-Azure-EmelNeural' => 'Emel_a', 'tr-TR-Azure-AhmetNeural' => 'Ahmet_a', 'tr-TR-Whisper-alloy' => 'Alloy (tr)', 'tr-TR-Whisper-shimmer' => 'Shimmer (tr)', 'tr-TR-Whisper-nova' => 'Nova (tr)'],
        self::M_LANG_UKUA => ['uk-UA-Wavenet-A' => 'Katya_g', 'uk-UA-Azure-PolinaNeural' => 'Polina_a', 'uk-UA-Azure-OstapNeural' => 'Ostap_a', 'uk-UA-Whisper-alloy' => 'Alloy (uk)', 'uk-UA-Whisper-shimmer' => 'Shimmer (uk)', 'uk-UA-Whisper-nova' => 'Nova (uk)'],
        self::M_LANG_VIVN => ['vi-VN-Wavenet-A' => 'Huyen_g', 'vi-VN-Wavenet-B' => 'Duy_g', 'vi-VN-Azure-HoaiMyNeural' => 'HoaiMy_a', 'vi-VN-Azure-NamMinhNeural' => 'NamMinh_a', 'vi-VN-Whisper-alloy' => 'Alloy (vi)', 'vi-VN-Whisper-shimmer' => 'Shimmer (vi)', 'vi-VN-Whisper-nova' => 'Nova (vi)'],
    ];

    // CSS ids/classes
    const M_RECORD_BUTTON = 'mod_minilesson_record_button';
    const M_START_BUTTON = 'mod_minilesson_start_button';
    const M_READING_AUDIO_URL = 'mod_minilesson_readingaudiourl';
    const M_DRAFT_CONTROL = 'mod_minilesson_draft_control';
    const M_PROGRESS_CONTAINER = 'mod_minilesson_progress_cont';
    const M_HIDER = 'mod_minilesson_hider';
    const M_STOP_BUTTON = 'mod_minilesson_stop_button';
    const M_WHERETONEXT_CONTAINER = 'mod_minilesson_wheretonext_cont';
    const M_RECORD_BUTTON_CONTAINER = 'mod_minilesson_record_button_cont';
    const M_START_BUTTON_CONTAINER = 'mod_minilesson_start_button_cont';
    const M_STOP_BUTTON_CONTAINER = 'mod_minilesson_stop_button_cont';
    const M_RECORDERID = 'therecorderid';
    const M_RECORDING_CONTAINER = 'mod_minilesson_recording_cont';
    const M_RECORDER_CONTAINER = 'mod_minilesson_recorder_cont';
    const M_DUMMY_RECORDER = 'mod_minilesson_dummy_recorder';
    const M_RECORDER_INSTRUCTIONS_RIGHT = 'mod_minilesson_recorder_instr_right';
    const M_RECORDER_INSTRUCTIONS_LEFT = 'mod_minilesson_recorder_instr_left';
    const M_INSTRUCTIONS_CONTAINER = 'mod_minilesson_instructions_cont';
    const M_PASSAGE_CONTAINER = 'mod_minilesson_passage_cont';
    const M_MSV_MODE = 'mod_minilesson_msvmode';
    const M_QUICK_MODE = 'mod_minilesson_spotcheckmode';
    const M_GRADING_MODE = 'mod_minilesson_gradingmode';
    const M_QUIZ_CONTAINER = 'mod_minilesson_quiz_cont';
    const M_QUIZ_PLACEHOLDER = 'mod_minilesson_placeholder';
    const M_QUIZ_SKELETONBOX = 'mod_minilesson_skeleton_box';
    const M_POSTATTEMPT = 'mod_minilesson_postattempt';
    const M_FEEDBACK_CONTAINER = 'mod_minilesson_feedback_cont';
    const M_ERROR_CONTAINER = 'mod_minilesson_error_cont';
    const M_GRADING_ERROR_CONTAINER = 'mod_minilesson_grading_error_cont';
    const M_GRADING_ERROR_IMG = 'mod_minilesson_grading_error_img';
    const M_GRADING_ERROR_SCORE = 'mod_minilesson_grading_error_score';

    const M_GRADING_QUIZ_CONTAINER = 'mod_minilesson_grading_quiz_cont';
    const M_TWOCOL_CONTAINER = 'mod_minilesson_twocol_cont';
    const M_TWOCOL_QUIZ_CONTAINER = 'mod_minilesson_twocol_quiz_cont';
    const M_TWOCOL_PLAYER_CONTAINER = 'mod_minilesson_twocol_player_cont';
    const M_TWOCOL_PLAYER = 'mod_minilesson_twocol_player';
    const M_TWOCOL_LEFTCOL = 'mod_minilesson_leftcol';
    const M_TWOCOL_RIGHTCOL = 'mod_minilesson_rightcol';
    const M_GRADING_QUIZ_SCORE = 'mod_minilesson_grading_quiz_score';
    const M_GRADING_ACCURACY_CONTAINER = 'mod_minilesson_grading_accuracy_cont';
    const M_GRADING_ACCURACY_IMG = 'mod_minilesson_grading_accuracy_img';
    const M_GRADING_ACCURACY_SCORE = 'mod_minilesson_grading_accuracy_score';
    const M_GRADING_SESSION_SCORE = 'mod_minilesson_grading_session_score';
    const M_GRADING_SESSIONSCORE_CONTAINER = 'mod_minilesson_grading_sessionscore_cont';
    const M_GRADING_ERRORRATE_SCORE = 'mod_minilesson_grading_errorrate_score';
    const M_GRADING_ERRORRATE_CONTAINER = 'mod_minilesson_grading_errorrate_cont';
    const M_GRADING_SCRATE_SCORE = 'mod_minilesson_grading_scrate_score';
    const M_GRADING_SCRATE_CONTAINER = 'mod_minilesson_grading_scrate_cont';
    const M_GRADING_SCORE = 'mod_minilesson_grading_score';
    const M_GRADING_PLAYER_CONTAINER = 'mod_minilesson_grading_player_cont';
    const M_GRADING_PLAYER = 'mod_minilesson_grading_player';
    const M_GRADING_ACTION_CONTAINER = 'mod_minilesson_grading_action_cont';
    const M_GRADING_FORM_SESSIONTIME = 'mod_minilesson_grading_form_sessiontime';
    const M_GRADING_FORM_SESSIONSCORE = 'mod_minilesson_grading_form_sessionscore';
    const M_GRADING_FORM_SESSIONENDWORD = 'mod_minilesson_grading_form_sessionendword';
    const M_GRADING_FORM_SESSIONERRORS = 'mod_minilesson_grading_form_sessionerrors';
    const M_GRADING_FORM_NOTES = 'mod_minilesson_grading_form_notes';
    const M_HIDDEN_PLAYER = 'mod_minilesson_hidden_player';
    const M_HIDDEN_PLAYER_BUTTON = 'mod_minilesson_hidden_player_button';
    const M_HIDDEN_PLAYER_BUTTON_ACTIVE = 'mod_minilesson_hidden_player_button_active';
    const M_HIDDEN_PLAYER_BUTTON_PAUSED = 'mod_minilesson_hidden_player_button_paused';
    const M_HIDDEN_PLAYER_BUTTON_PLAYING = 'mod_minilesson_hidden_player_button_playing';
    const M_EVALUATED_MESSAGE = 'mod_minilesson_evaluated_message';
    const M_QR_PLAYER = 'mod_minilesson_qr_player';
    const M_LINK_BOX = 'mod_minilesson_link_box';
    const M_LINK_BOX_TITLE = 'mod_minilesson_link_box_title';
    const M_NOITEMS_MSG = 'mod_minilesson_noitems_msg';

    // languages
    const M_LANG_ENUS = 'en-US';
    const M_LANG_ENGB = 'en-GB';
    const M_LANG_ENAU = 'en-AU';
    const M_LANG_ENNZ = 'en-NZ';
    const M_LANG_ENZA = 'en-ZA';
    const M_LANG_ENIN = 'en-IN';
    const M_LANG_ESUS = 'es-US';
    const M_LANG_ESES = 'es-ES';
    const M_LANG_FRCA = 'fr-CA';
    const M_LANG_FRFR = 'fr-FR';
    const M_LANG_DEDE = 'de-DE';
    const M_LANG_DEAT = 'de-AT';
    const M_LANG_ITIT = 'it-IT';
    const M_LANG_PTBR = 'pt-BR';

    const M_LANG_DADK = 'da-DK';
    const M_LANG_FILPH = 'fil-PH';

    const M_LANG_KOKR = 'ko-KR';
    const M_LANG_HIIN = 'hi-IN';
    const M_LANG_ARAE = 'ar-AE';
    const M_LANG_ARSA = 'ar-SA';
    const M_LANG_ZHCN = 'zh-CN';
    const M_LANG_NLNL = 'nl-NL';
    const M_LANG_NLBE = 'nl-BE';
    const M_LANG_ENIE = 'en-IE';
    const M_LANG_ENWL = 'en-WL';
    const M_LANG_ENAB = 'en-AB';
    const M_LANG_FAIR = 'fa-IR';
    const M_LANG_DECH = 'de-CH';
    const M_LANG_HEIL = 'he-IL';
    const M_LANG_IDID = 'id-ID';
    const M_LANG_JAJP = 'ja-JP';
    const M_LANG_MSMY = 'ms-MY';
    const M_LANG_PTPT = 'pt-PT';
    const M_LANG_RURU = 'ru-RU';
    const M_LANG_TAIN = 'ta-IN';
    const M_LANG_TEIN = 'te-IN';
    const M_LANG_TRTR = 'tr-TR';
    const M_LANG_NONO = 'no-NO';
    const M_LANG_NBNO = 'nb-NO';
    const M_LANG_NNNO = 'nn-NO';
    const M_LANG_PSAF = 'ps-AF';
    const M_LANG_PLPL = 'pl-PL';
    const M_LANG_RORO = 'ro-RO';
    const M_LANG_SVSE = 'sv-SE';

    const M_LANG_UKUA = 'uk-UA';
    const M_LANG_EUES = 'eu-ES';
    const M_LANG_FIFI = 'fi-FI';
    const M_LANG_HUHU = 'hu-HU';

    const M_LANG_MINZ = 'mi-NZ';
    const M_LANG_BGBG = 'bg-BG';
    const M_LANG_CSCZ = 'cs-CZ';
    const M_LANG_ELGR = 'el-GR';
    const M_LANG_HRHR = 'hr-HR';
    const M_LANG_LTLT = 'lt-LT';
    const M_LANG_LVLV = 'lv-LV';
    const M_LANG_SKSK = 'sk-SK';
    const M_LANG_SLSI = 'sl-SI';
    const M_LANG_SOSO = 'so-SO';
    const M_LANG_TIER = 'ti-ER';
    const M_LANG_ZHTW = 'zh-TW';
    const M_LANG_ISIS = 'is-IS';
    const M_LANG_MKMK = 'mk-MK';
    const M_LANG_SRRS = 'sr-RS';
    const M_LANG_VIVN = 'vi-VN';

    const M_PROMPT_SEPARATE = 0;
    const M_PROMPT_RICHTEXT = 1;

    const TRANSCRIBER_NONE = 0;
    const TRANSCRIBER_AUTO = 1;
    const TRANSCRIBER_POODLL = 2;


    const M_PUSH_NONE = 0;
    const M_PUSH_PASSAGE = 1;
    const M_PUSH_ALTERNATIVES = 2;
    const M_PUSH_QUESTIONS = 3;
    const M_PUSH_LEVEL = 4;

    const M_QUIZ_FINISHED = "mod_minilesson_quiz_finished";
    const M_QUIZ_REATTEMPT = "mod_minilesson_quiz_reattempt";

    const M_ANIM_FANCY = 0;
    const M_ANIM_PLAIN = 1;

    const M_CONTWIDTH_COMPACT = 'compact';
    const M_CONTWIDTH_WIDE = 'wide';
    const M_CONTWIDTH_FULL = 'full';
    const M_NEXTBUTTON_DEFAULT = 'default';
    const M_NEXTBUTTON_CENTER = 'center';
    const M_STANDARD_FONTS = [
        "Arial",
        "Arial Black",
        "Verdana",
        "Tahoma",
        "Trebuchet MS",
        "Impact",
        "Times New Roman",
        "Didot",
        "Georgia",
        "American Typewriter",
        "Andalé Mono",
        "Courier",
        "Lucida Console",
        "Monaco",
        "Bradley Hand",
        "Brush Script MT",
        "Luminari",
        "Comic Sans MS",
    ];

    const M_GOOGLE_FONTS = ["Andika"];

    const M_ST_SRC_RECORD = 1;
    const M_ST_SRC_UPLOAD = 2;
    const M_ST_SRC_STT = 3;
    // Finish screen options.
    const FINISHSCREEN_SIMPLE = 1;
    const FINISHSCREEN_FULL = 0;
    const FINISHSCREEN_CUSTOM = 2;
    // Push Options.
    const M_PUSH_TRANSCRIBER = 1;
    const M_PUSH_SHOWITEMREVIEW = 2;
    const M_PUSH_MAXATTEMPTS = 4;
    const M_PUSH_REGION = 5;
    const M_PUSH_LESSONFONT = 6;
    const M_PUSH_FINISHSCREENCUSTOM = 7;
    const M_PUSH_FINISHSCREEN = 8;
    const M_PUSH_CSSKEY = 9;
    const M_PUSH_CONTAINERWIDTH = 10;
    const M_PUSH_ITEMS = 11;
    const M_PUSH_ALLOWCONTINUEATTEMPTS = 12;
    const M_PUSH_NATIVELANG = 13;
    const M_PUSH_NEXTBUTTONALIGN = 14;
    const M_PUSH_ITEMRETRY = 15;

    /**
     * No push mode selected.
     */
    const PUSHMODE_NONE = 0;

    /**
     * Push mode that matches on the module name.
     */
    const PUSHMODE_MODULENAME = 1;
    /**
     * Push mode to all minilessons in the course.
     */
    const PUSHMODE_COURSE = 2;
    /**
     * Push mode to all minilessons in the site.
     */
    const PUSHMODE_SITE = 3;
    const M_LANG_SAMPLES = [
        self::M_LANG_ARAE => 'عندما يكون الطقس مشمسًا، دعنا نخرج للتنزه في الحديقة.',
        self::M_LANG_ARSA => 'عندما يكون الطقس مشمسًا، دعنا نخرج للتنزه في الحديقة.',
        self::M_LANG_EUES => 'Eguraldi eguzkitsua egiten duenean, goazen parkean paseatzera.',
        self::M_LANG_BGBG => 'Когато времето е слънчево, нека се разходим в парка.',
        self::M_LANG_HRHR => 'Kad je sunčano vrijeme, idemo u šetnju parkom.',
        self::M_LANG_ZHCN => '天气晴朗的时候，我们去公园散步吧。',
        self::M_LANG_CSCZ => 'Až bude slunečné počasí, pojďme se projít do parku.',
        self::M_LANG_DADK => 'Når vejret er solrigt, lad os gå en tur i parken.',
        self::M_LANG_NLNL => 'Als het zonnig is, gaan we een wandeling maken in het park.',
        self::M_LANG_NLBE => 'Als het zonnig is, gaan we een wandeling maken in het park.',
        self::M_LANG_ENUS => 'When the weather is sunny, let\'s go for a walk in the park.',
        self::M_LANG_ENGB => 'When the weather is sunny, let\'s go for a walk in the park.',
        self::M_LANG_ENAU => 'When the weather is sunny, let\'s go for a walk in the park.',
        self::M_LANG_ENNZ => 'When the weather is sunny, let\'s go for a walk in the park.',
        self::M_LANG_ENZA => 'When the weather is sunny, let\'s go for a walk in the park.',
        self::M_LANG_ENIN => 'When the weather is sunny, let\'s go for a walk in the park.',
        self::M_LANG_ENIE => 'When the weather is sunny, let\'s go for a walk in the park.',
        self::M_LANG_ENWL => 'When the weather is sunny, let\'s go for a walk in the park.',
        self::M_LANG_ENAB => 'When the weather is sunny, let\'s go for a walk in the park.',
        self::M_LANG_FAIR => 'وقتی هوا آفتابی است، بیایید در پارک قدم بزنیم.',
        self::M_LANG_FILPH => 'Kapag maaraw ang panahon, mamasyal tayo sa parke.',
        self::M_LANG_FIFI => 'Kun on aurinkoista, mennään puistoon kävelylle.',
        self::M_LANG_FRCA => 'Quand il fait beau, on va se promener dans le parc.',
        self::M_LANG_FRFR => 'Quand il fait beau, allons nous promener dans le parc.',
        self::M_LANG_DEDE => 'Wenn das Wetter sonnig ist, machen wir einen Spaziergang im Park.',
        self::M_LANG_DEAT => 'Wenn das Wetter sonnig ist, machen wir einen Spaziergang im Park.',
        self::M_LANG_DECH => 'Wenn das Wetter sonnig ist, machen wir einen Spaziergang im Park.',
        self::M_LANG_HIIN => 'जब मौसम सुहाना हो तो चलो पार्क में टहलने चलें।.',
        self::M_LANG_ELGR => 'Όταν ο καιρός είναι ηλιόλουστος, ας πάμε μια βόλτα στο πάρκο.',
        self::M_LANG_HEIL => 'כשמזג ​​האוויר שמשי, בואו נצא לטייל בפארק.',
        self::M_LANG_HUHU => 'Amikor süt az idő, menjünk sétálni a parkban.',
        self::M_LANG_IDID => 'Jika cuaca cerah, mari kita berjalan-jalan di taman.',
        self::M_LANG_ISIS => 'Þegar sólin skín, förum við í göngutúr í garðinum.',
        self::M_LANG_ITIT => 'Quando il tempo è soleggiato, andiamo a fare una passeggiata al parco.',
        self::M_LANG_JAJP => '天気が晴れたら公園に散歩に行きましょう。',
        self::M_LANG_KOKR => '날씨가 맑으면 공원에 산책하러 가자.',
        self::M_LANG_LTLT => 'Kai oras saulėtas, eikime pasivaikščioti po parką.',
        self::M_LANG_LVLV => 'Kad laiks ir saulains, dosimies pastaigā pa parku.',
        self::M_LANG_MINZ => 'Ka paki te rangi, me haere tatou ki te hīkoi i te papa.',
        self::M_LANG_MSMY => 'Bila cuaca cerah, jom kita jalan-jalan di taman.',
        self::M_LANG_MKMK => 'Кога времето е сончево, ајде да одиме на прошетка во паркот.',
        self::M_LANG_NONO => 'Når det er sol, la oss gå en tur i parken.',
        self::M_LANG_NBNO => 'Når det er sol, la oss gå en tur i parken.',
        self::M_LANG_NNNO => 'Når det er sol, lat oss gå ein tur i parken.',
        self::M_LANG_PSAF => 'کله چې هوا لمر وي، راځئ چې په پارک کې ګرځو.',
        self::M_LANG_PLPL => 'Gdy pogoda jest słoneczna, chodźmy na spacer do parku.',
        self::M_LANG_PTBR => 'Quando o tempo estiver ensolarado, vamos dar uma volta no parque.',
        self::M_LANG_PTPT => 'Quando o tempo estiver soalheiro, vamos dar uma volta ao parque.',
        self::M_LANG_RORO => 'Când vremea e însorită, hai să mergem la o plimbare în parc.',
        self::M_LANG_RURU => 'Когда погода солнечная, давайте прогуляемся в парке.',
        self::M_LANG_SOSO => 'Marka cimiladu qoraxdu tahay, aan u soconno beerta dhexdeeda.',
        self::M_LANG_ESUS => 'Cuando el clima esté soleado, salgamos a caminar por el parque.',
        self::M_LANG_ESES => 'Cuando el clima esté soleado, salgamos a caminar por el parque.',
        self::M_LANG_SKSK => 'Keď bude slnečné počasie, poďme sa prejsť do parku.',
        self::M_LANG_SLSI => 'Ko bo sončno vreme, gremo na sprehod v park.',
        self::M_LANG_SRRS => 'Кад је време сунчано, хајде да прошетамо парком.',
        self::M_LANG_SVSE => 'När vädret är soligt, låt oss gå en promenad i parken.',
        self::M_LANG_TAIN => 'வானிலை வெயிலாக இருக்கும்போது, ​​பூங்காவில் நடந்து செல்வோம்.',
        self::M_LANG_TEIN => 'వాతావరణం ఎండగా ఉన్నప్పుడు, పార్కులో నడకకు వెళ్దాం.',
        self::M_LANG_TRTR => 'Hava güneşli olunca parkta yürüyüşe çıkalım.',
        self::M_LANG_UKUA => 'Коли погода сонячна, давайте погуляємо в парку.',
        self::M_LANG_VIVN => 'Khi trời nắng, chúng ta hãy đi dạo trong công viên.',
    ];

    const MAX_AI_PROMPTS = 6;

    /** @var int The most image prompts one import payload may ask the server to generate. */
    const MAX_IMPORT_IMAGE_PROMPTS = 12;

    /**
     * The item types that ship with MiniLesson.
     *
     * This is NOT the list of item types available on a site and must not be used as one - item
     * types are subplugins, so a site can have item types that are not listed here, and listing
     * an item type here does not install it. To enumerate item types use
     * {@see \mod_minilesson\utils::fetch_itemtypes()}, which reads the installed subplugins.
     * Retained for reference and for backwards compatibility with existing callers.
     */
    const ITEMTYPES = [
        self::TYPE_PAGE,
        self::TYPE_MULTICHOICE,
        self::TYPE_DICTATION,
        self::TYPE_SPEECHCARDS,
        self::TYPE_LISTENREPEAT,
        self::TYPE_MULTIAUDIO,
        self::TYPE_SHORTANSWER,
        self::TYPE_LGAPFILL,
        self::TYPE_TGAPFILL,
        self::TYPE_SGAPFILL,
        self::TYPE_SPACEGAME,
        self::TYPE_FREESPEAKING,
        self::TYPE_FREEWRITING,
        self::TYPE_PASSAGEREADING,
        self::TYPE_PGAPFILL,
        self::TYPE_H5P,
        self::TYPE_WORDSHUFFLE,
        self::TYPE_SCATTER,
        self::TYPE_FLUENCY,
        self::TYPE_AUDIOCHAT,
        self::TYPE_DICTATIONCHAT,
        self::TYPE_SLIDES,
        self::TYPE_FICTION,
        self::TYPE_SHADOW,
        self::TYPE_CARDS,
        self::TYPE_WORDCARDS,
        self::TYPE_MULTICHOICEQUIZ,
      // constants::TYPE_SMARTFRAME,
      // constants::TYPE_COMPQUIZ,
      // constants::TYPE_CONVERSATION,
    ];

    // Language skills (and "content") that an item type can focus on.
    // "content" is not a skill: it applies to item types (e.g. slides, page) that present
    // material without setting the student a task.
    const SKILL_LISTENING = 'listening';
    const SKILL_SPEAKING = 'speaking';
    const SKILL_READING = 'reading';
    const SKILL_WRITING = 'writing';
    const SKILL_PRONUNCIATION = 'pronunciation';
    const SKILL_VOCABULARY = 'vocabulary';
    const SKILL_GRAMMAR = 'grammar';
    const SKILL_CONTENT = 'content';

    const SKILLS = [
        self::SKILL_LISTENING,
        self::SKILL_SPEAKING,
        self::SKILL_READING,
        self::SKILL_WRITING,
        self::SKILL_PRONUNCIATION,
        self::SKILL_VOCABULARY,
        self::SKILL_GRAMMAR,
        self::SKILL_CONTENT,
    ];

    const RESPONSE_TYPE = [
        'audiorecorder' => 1,
        'text' => 2,
    ];

    const NATIVELANG_PREF = "poodll_nativelang";

    const KEYBOARD_LAYOUT_COMPACT = [
        self::M_LANG_FRFR => 'à â æ ç é è ê ë î ï ô œ ù û ü ÿ',
        self::M_LANG_FRCA => 'à â æ ç é è ê ë î ï ô œ ù û ü ÿ',
        self::M_LANG_DEDE => 'ä ö ü ß',
        self::M_LANG_DEAT => 'ä ö ü ß',
        self::M_LANG_DECH => 'ä ö ü ß',
        self::M_LANG_ESES => 'á é í ó ú ü ñ ¿ ¡',
        self::M_LANG_ESUS => 'á é í ó ú ü ñ ¿ ¡',
        self::M_LANG_ITIT => 'à è é ì ò ù',
        self::M_LANG_PTPT => 'á â ã à ç é ê í ó ô õ ú',
        self::M_LANG_PTBR => 'á â ã à ç é ê í ó ô õ ú',
        self::M_LANG_DADK => 'æ ø å',
        self::M_LANG_NONO => 'æ ø å',
        self::M_LANG_SVSE => 'å ä ö',
        self::M_LANG_FIFI => 'ä ö',
        self::M_LANG_ISIS => 'á ð é í ó ú ý þ æ ö',
        self::M_LANG_PLPL => 'ą ć ę ł ń ó ś ź ż',
        self::M_LANG_CSCZ => 'á č ď é ě í ň ó ř š ť ú ů ý ž',
        self::M_LANG_HUHU => 'á é í ó ö ő ú ü ű',
        self::M_LANG_RORO => 'ă â î ș ț',
        self::M_LANG_TRTR => 'ç ğ ı İ ö ş ü',
    ];

    const SUBPLUGINTYPES = [
        'item' => 'minilessonitem',
    ];
}
