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
 * Utils for minilesson plugin
 *
 * @package    mod_minilesson
 * @copyright  2020 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_minilesson;

defined('MOODLE_INTERNAL') || die();

use context_module;
use mod_minilesson\constants;


/**
 * Functions used generally across this mod
 *
 * @package    mod_minilesson
 * @copyright  2015 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class utils {
    /**
     * A cached streaming speech token is only handed out if it has at least this many seconds left. A token about
     * to expire would make the page refresh it almost at once, and again when the refresh hands back the same
     * cached token, and each refresh costs the recording audio.
     */
    const STREAMING_TOKEN_MINLIFE = 2 * MINSECS;
    /**
     * How long, in seconds, to wait before sending a Gemini Live token request the AI's instructions again, once
     * a Cloud Poodll server has refused them.
     */
    const INSTRUCTIONS_RETRY_SECONDS = 900;

    /**
     * What Cloud Poodll says in returnMessage when it refuses a request because the account has used all
     * it may in the current period.
     */
    const CP_QUOTA_EXCEEDED = 'quota_exceeded';

    /**
     * Whether a decoded Cloud Poodll reply is a refusal because the account's limit was reached.
     *
     * @param mixed $response the decoded reply (returnCode and returnMessage), or null/false
     * @return bool
     */
    public static function is_cp_quota_exceeded($response): bool {
        return is_object($response)
            && isset($response->returnCode) && $response->returnCode != 0
            && isset($response->returnMessage) && $response->returnMessage === self::CP_QUOTA_EXCEEDED;
    }


    public static function get_cloud_poodll_server() {
        $conf = get_config(constants::M_COMPONENT);
        if (isset($conf->cloudpoodllserver) && !empty($conf->cloudpoodllserver)) {
            return 'https://' . $conf->cloudpoodllserver;
        } else {
            return 'https://' . constants::M_DEFAULT_CLOUDPOODLL;
        }
    }

    // we need to consider legacy client side URLs and cloud hosted ones
    public static function make_audio_url($filename, $contextid, $component, $filearea, $itemid) {
        // we need to consider legacy client side URLs and cloud hosted ones
        if (strpos($filename, 'http') === 0) {
            $ret = $filename;
        } else {
            $ret = \moodle_url::make_pluginfile_url(
                $contextid,
                $component,
                $filearea,
                $itemid,
                '/',
                $filename
            );
        }
        return $ret;
    }


    /*
     * Do we need to build a language model for this passage?
     *
     */
    public static function needs_lang_model($moduleinstance, $passage) {
        switch ($moduleinstance->region) {
            case 'capetown':
            case 'bahrain':
            case 'tokyo':
            case 'useast1':
            case 'dublin':
            case 'sydney':
            default:
                $shortlang = self::fetch_short_lang($moduleinstance->ttslanguage);
                return ($shortlang == 'en' ||
                    $shortlang == 'de' ||
                    $shortlang == 'fr' ||
                    $shortlang == 'ru' ||
                    $shortlang == 'eu' ||
                    $shortlang == 'pl' ||
                    $shortlang == 'fi' ||
                    $shortlang == 'it' ||
                    $shortlang == 'pt' ||
                    $shortlang == 'uk' ||
                    $shortlang == 'hu' ||
                    $shortlang == 'ro' ||
                    $shortlang == 'es') && trim($passage) !== "";
        }
    }

    /*
     * Hash the passage and compare
     *
     */
    public static function fetch_passagehash($ttslanguage, $passage) {

        $cleanpassage = self::fetch_clean_passage($passage);

        // number or odd char converter
        $shortlang = self::fetch_short_lang($ttslanguage);
        if ($shortlang == 'en' || $shortlang == 'de') {
            // find numbers in the passage, and then replace those with words in the target text
            switch ($shortlang) {
                case 'en':
                    $cleanpassage = alphabetconverter::numbers_to_words_convert($cleanpassage, $cleanpassage, $shortlang);
                    break;
                case 'de':
                    $cleanpassage = alphabetconverter::eszett_to_ss_convert($cleanpassage, $cleanpassage);
                    break;
            }
        }

        if (!empty($cleanpassage)) {
            return sha1($cleanpassage);
        } else {
            return false;
        }
    }

    public static function fetch_short_lang($longlang) {
        if (\core_text::strlen($longlang) <= 2) {
            return $longlang;
        }
        if ($longlang == "fil-PH") {
            return "fil";
        }
        $shortlang = substr($longlang, 0, 2);
        return $shortlang;
    }

    /*
     * Hash the passage and compare
     *
     */
    public static function fetch_clean_passage($passage) {
        $sentences = explode(PHP_EOL, $passage);
        $usesentences = [];
        // look out for display text sep. by pipe chars in string
        foreach ($sentences as $sentence) {
            $sentencebits = explode('|', $sentence);
            if (count($sentencebits) > 1) {
                $usesentences[] = trim($sentencebits[1]);
            } else {
                $usesentences[] = $sentence;
            }
        }
        $usepassage = implode(PHP_EOL, $usesentences);

        $cleantext = diff::cleanText($usepassage);
        if (!empty($cleantext)) {
            return $cleantext;
        } else {
            return false;
        }
    }


    /*
     * Build a language model for this text
     *
     */
    public static function fetch_lang_model($passage, $language, $region) {
        $usepassage = self::fetch_clean_passage($passage);
        if ($usepassage === false) {
            return false;
        }

        // get our 2 letter lang code
        $shortlang = self::fetch_short_lang($language);

        // find digits in original passage, and convert number words to digits in the target passage
        $usepassage = alphabetconverter::numbers_to_words_convert($usepassage, $usepassage, $shortlang);

        // other conversions
        switch ($shortlang) {
            case 'de':
                // find eszetts in original passage, and convert ss words to eszetts in the target passage
                $params["passage"] = alphabetconverter::eszett_to_ss_convert($usepassage, $usepassage);
                break;
        }

        $conf = get_config(constants::M_COMPONENT);
        if (!empty($conf->apiuser) && !empty($conf->apisecret)) {
            $token = self::fetch_token($conf->apiuser, $conf->apisecret);
            // $token = self::fetch_token('russell', 'Password-123',true);

            if (empty($token)) {
                return false;
            }
            $url = self::get_cloud_poodll_server() . "/webservice/rest/server.php";
            $params["wstoken"] = $token;
            $params["wsfunction"] = 'local_cpapi_generate_lang_model';
            $params["moodlewsrestformat"] = 'json';
            $params["passage"] = $usepassage;
            $params["language"] = $language;
            $params["region"] = $region;

            $resp = self::curl_fetch($url, $params, 'post');
            $respobj = json_decode($resp);
            $ret = new \stdClass();
            if (isset($respobj->returnCode)) {
                $ret->success = $respobj->returnCode == '0' ? true : false;
                $ret->payload = $respobj->returnMessage;
            } else {
                $ret->success = false;
                $ret->payload = "unknown problem occurred";
            }
            return $ret;
        } else {
            return false;
        }
    }

    // Reset the item order for a minilesson. (gaps may have appeared after deletions/insertions).
    public static function reset_item_order($minilessonid) {
        global $DB;

        $allitems = $DB->get_records(constants::M_QTABLE, ['minilesson' => $minilessonid], 'itemorder ASC');
        if ($allitems && count($allitems) > 0) {
            $i = 0;
            foreach ($allitems as $theitem) {
                $i++;
                $theitem->itemorder = $i + 1;
                $DB->update_record(constants::M_QTABLE, $theitem);
            }
        }
    }

    public static function xxx_update_final_grade($cmid, $stepresults, $attemptid) {

        global $USER, $DB;

        $result = false;
        $message = '';
        $returndata = false;

        $cm = get_coursemodule_from_id(constants::M_MODNAME, $cmid, 0, false, MUST_EXIST);
        $moduleinstance = $DB->get_record(constants::M_MODNAME, ['id' => $cm->instance], '*', MUST_EXIST);
        $attempt = $DB->get_record(constants::M_ATTEMPTSTABLE, ['id' => $attemptid, 'userid' => $USER->id]);

        $correctitems = 0;
        $totalitems = 0;
        foreach ($stepresults as $result) {
            if ($result->hasgrade) {
                $correctitems += $result->correctitems;
                $totalitems += $result->totalitems;
            }
        }
        $totalpercent = round($correctitems / $totalitems, 2) * 100;

        if ($attempt) {
            // grade quiz results
            // $useresults = json_decode($stepresults);
            // $answers = $useresults->answers;
            // $comp_test =  new comprehensiontest($cm);
            // $score= $comp_test->grade_test($answers);
            $attempt->sessionscore = $totalpercent;
            $attempt->sessiondata = json_encode($stepresults);

            $result = $DB->update_record(constants::M_ATTEMPTSTABLE, $attempt);
            if ($result) {
                $returndata = '';
                minilesson_update_grades($moduleinstance, $USER->id, false);
            } else {
                $message = 'unable to update attempt record';
            }
        } else {
            $message = 'no attempt of that id for that user';
        }
        // return_to_page($result,$message,$returndata);
        return [$result, $message, $returndata];
    }

    /**
     * Let the type of item a step belongs to clean it (see item::clean_posted_step()).
     *
     * @param \stdClass $stepdata the posted step
     * @param array $items the lesson's item records, in order. A step's index is its item's place in this list.
     * @return \stdClass the step to store
     */
    public static function clean_step_for_item(\stdClass $stepdata, array $items): \stdClass {
        $index = $stepdata->index ?? null;
        $itemrecord = is_int($index) ? (array_values($items)[$index] ?? null) : null;
        $itemtypeclass = $itemrecord ? static::fetch_itemtype_classname($itemrecord->type) : null;
        return $itemtypeclass ? $itemtypeclass::clean_posted_step($stepdata) : $stepdata;
    }

    public static function update_step_grade($cmid, $stepdata) {

        global $CFG, $USER, $DB;

        $message = '';
        $returndata = false;

        $cm = get_coursemodule_from_id(constants::M_MODNAME, $cmid, 0, false, MUST_EXIST);
        $modulecontext = \context_module::instance($cm->id);
        $moduleinstance = $DB->get_record(constants::M_MODNAME, ['id' => $cm->instance], '*', MUST_EXIST);
        $attempts = $DB->get_records(constants::M_ATTEMPTSTABLE, ['moduleid' => $moduleinstance->id, 'userid' => $USER->id], 'id DESC');

        // Get or create attempt.
        if (!$attempts) {
            $latestattempt = self::create_new_attempt($moduleinstance->course, $moduleinstance->id);
        } else {
            $latestattempt = reset($attempts);
        }

        // Get or create sessiondata.
        if (empty($latestattempt->sessiondata)) {
            $sessiondata = new \stdClass();
            $sessiondata->steps = [];
        } else {
            $sessiondata = json_decode($latestattempt->sessiondata);
        }

        // if sessiondata is not an array, reconstruct it as an array
        if (!is_array($sessiondata->steps)) {
            $sessiondata->steps = self::remake_steps_as_array($sessiondata->steps);
        }
        $comptest = new comprehensiontest($cm);

        // The item type cleans what its own browser code posted, if it needs to, before it is stored.
        $stepdata = self::clean_step_for_item($stepdata, $comptest->fetch_items());

        // add our latest step to session
        $sessiondata->steps[$stepdata->index] = $stepdata;

        // grade quiz results
        $totalitems = $comptest->fetch_item_count();

        // raise step submitted event
        $latestattempt->sessiondata = json_encode($sessiondata);
        \mod_minilesson\event\step_submitted::create_from_attempt($latestattempt, $modulecontext, $stepdata->index)->trigger();

        // close out the attempt and update the grade
        // there should never be more steps than items
        // [hack] but there seem to be times when there are fewer( when an update_step_grade failed or didnt arrive),
        // so we also allow the final item. Though it's not ideal because we will have missed one or more
        // An item retried from the finish page changes a finished attempt, so that is graded again too.
        $wascomplete = $latestattempt->status == constants::M_STATE_COMPLETE;
        if ($wascomplete || $totalitems <= count($sessiondata->steps) || $stepdata->index == $totalitems - 1) {
            $newgrade = true;
            $latestattempt->sessionscore = self::calculate_session_score($sessiondata->steps);
            $latestattempt->status = constants::M_STATE_COMPLETE;
            \mod_minilesson\event\attempt_submitted::create_from_attempt($latestattempt, $modulecontext)->trigger();
        } else {
            $newgrade = false;
        }

        // update the record
        $result = $DB->update_record(constants::M_ATTEMPTSTABLE, $latestattempt);
        if ($result) {
            $returndata = '';
            if ($newgrade) {
                require_once($CFG->dirroot . constants::M_PATH . '/lib.php');
                minilesson_update_grades($moduleinstance, $USER->id, false);
                // tell JS about the grade situation
            }
        } else {
            $message = 'unable to update attempt record';
        }

        // return_to_page($result,$message,$returndata);
        return [$result, $message, $returndata];
    }

    /**
     * Whether the learner may go back to single items of this attempt from the finish page.
     *
     * Retrying changes the finished attempt instead of starting a new one, so it is only allowed
     * while the learner could still make a new attempt.
     *
     * @param \stdClass $moduleinstance the minilesson record
     * @param \stdClass $attempt the attempt shown on the finish page
     * @param bool $canattempt whether the learner may make a new attempt
     * @return bool
     */
    public static function can_retry_items($moduleinstance, $attempt, $canattempt) {
        return !empty($moduleinstance->itemretry) && $canattempt && is_object($attempt)
            && $attempt->status == constants::M_STATE_COMPLETE;
    }

    /**
     * Whether a step of an attempt still belongs to the item now at the same position in the lesson.
     *
     * Steps are stored by position, so if the lesson was changed after the attempt, the item there may be
     * another one. Steps from before lessonitemid was recorded for every item can not be checked, and pass.
     *
     * @param \stdClass $step the step from the attempt's sessiondata
     * @param \stdClass|null $quizitem the item's data from comprehensiontest::fetch_test_data_for_js()
     * @return bool
     */
    public static function step_matches_item($step, $quizitem) {
        if (empty($quizitem)) {
            return false;
        }
        if (empty($step->lessonitemid)) {
            return true;
        }
        return $step->lessonitemid == $quizitem->id;
    }

    // JSON stringify functions will make objects(not arrays) if keys are not sequential
    // sometimes we seem to miss a step. Remedying that with this function prevents an all out disaster.
    // But we should not miss steps
    public static function remake_steps_as_array($stepsobject) {
        if (is_array($stepsobject)) {
            return $stepsobject;
        } else {
            $steps = [];
            foreach ($stepsobject as $key => $value) {
                if (is_numeric($key)) {
                    $key = intval($key);
                    $steps[$key] = $value;
                }
            }
            return $steps;
        }
    }

    public static function calculate_session_score($steps) {
        $results = array_filter($steps, function ($step) {
            return $step->hasgrade;
        });
        $correctitems = 0;
        $totalitems = 0;
        $penalty = 0;
        foreach ($results as $result) {
            $correctitems += $result->correctitems;
            $totalitems += $result->totalitems;
            if (isset($result->penalty)) {
                $penalty += $result->penalty;
            }
        }
        if ($totalitems == 0) {
            $totalpercent = 0;
        } else {
            $totalpercent = round(($correctitems / $totalitems) * 100, 0);
            $totalpercent -= $penalty;
        }
        return max(0, $totalpercent);
    }


    public static function create_new_attempt($courseid, $moduleid) {
        global $DB, $USER;

        $newattempt = new \stdClass();
        $newattempt->courseid = $courseid;
        $newattempt->moduleid = $moduleid;
        $newattempt->status = constants::M_STATE_INCOMPLETE;
        $newattempt->userid = $USER->id;
        $newattempt->timecreated = time();
        $newattempt->timemodified = time();

        $newattempt->id = $DB->insert_record(constants::M_ATTEMPTSTABLE, $newattempt);
        return $newattempt;
    }

    // De accent and other processing so our auto transcript will match the passage
    public static function remove_accents_and_poormatchchars($text, $language) {
        switch ($language) {
            case constants::M_LANG_UKUA:
                $ret = str_replace(
                    ["е́", "о́", "у́", "а́", "и́", "я́", "ю́", "Е́", "О́", "У́", "А́", "И́", "Я́", "Ю́", "“", "”", "'", "́"],
                    ["е", "о", "у", "а", "и", "я", "ю", "Е", "О", "У", "А", "И", "Я", "Ю", "\"", "\"", "’", ""],
                    $text
                );
                break;
            default:
                $ret = $text;
        }
        return $ret;
    }


    // are we willing and able to transcribe submissions?
    public static function can_transcribe($instance) {

        // we default to true
        // but it only takes one no ....
        $ret = true;

        // The regions that can transcribe
        switch ($instance->region) {
            default:
                $ret = true;
        }

        return $ret;
    }

    // see if this is truly json or some error
    public static function is_json($string) {
        if (!$string) {
            return false;
        }
        if (empty($string)) {
            return false;
        }
        if (is_array($string) || is_object($string)) {
            return false;
        }
        json_decode($string);
        return (json_last_error() == JSON_ERROR_NONE);
    }

    /**
     * Whether the chat agent can be used on this site at all.
     *
     * One question asked in one place: the tab, the entry point buttons and the web services all
     * call this, so a site with the agent switched off or without a usable provider shows nothing
     * rather than offering a panel that cannot answer.
     *
     * @return bool
     */
    public static function chatagent_available(): bool {
        if (empty(get_config(constants::M_COMPONENT, 'chatagentenabled'))) {
            return false;
        }
        return self::chatagent_driver()->is_available();
    }

    /**
     * The chat agent provider this site is configured to use.
     *
     * The one place that turns the chatagentprovider setting into a driver, so a new provider
     * means a new case here and a new class - and nothing else.
     *
     * @return \mod_minilesson\local\chatagent\provider_driver
     */
    public static function chatagent_driver() {
        $provider = get_config(constants::M_COMPONENT, 'chatagentprovider');
        switch ($provider) {
            case 'ownkey':
                return new \mod_minilesson\local\chatagent\gemini_driver();
            default:
                // Cloud Poodll is the default, and an unset or unrecognised setting falls back to
                // it rather than failing, so a downgrade cannot leave the agent unable to start.
                return new \mod_minilesson\local\chatagent\cloudpoodll_driver();
        }
    }

    // we use curl to fetch transcripts from AWS and Tokens from cloudpoodll
    // this is our helper
    public static function curl_fetch($url, $postdata = false, $method = 'get', $timeout = false) {
        global $CFG;

        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        if ($timeout) {
            $curl->setopt(['CURLOPT_TIMEOUT' => $timeout]);
        }

        if ($method == 'get') {
            $result = $curl->get($url, $postdata);
        } else {
            $result = $curl->post($url, $postdata);
        }
        return $result;
    }

    /**
     * The language AI feedback is given in, for free writing, free speaking and audio chat.
     *
     * @param string $feedbacksetting the item's feedback language setting: "target", "native" or a language code
     * @param \stdClass $moduleinstance the minilesson record
     * @param \stdClass $conf the minilesson config
     * @return string a locale code, e.g. ja-JP
     */
    public static function fetch_aigrade_feedback_language($feedbacksetting, $moduleinstance, $conf) {
        $feedbacklanguage = $feedbacksetting;
        if ($feedbacklanguage == constants::AIGRADE_FEEDBACK_TARGET_LANGUAGE) {
            $feedbacklanguage = $moduleinstance->ttslanguage;
        } else if ($feedbacklanguage == constants::AIGRADE_FEEDBACK_NATIVE_LANGUAGE) {
            $feedbacklanguage = $moduleinstance->nativelang;
        }
        // With no native language set ("--" is stored as '0'), feedback is in the target language.
        if (empty($feedbacklanguage)) {
            $feedbacklanguage = $moduleinstance->ttslanguage;
        }

        // The learner's own native language replaces the activity's, where the item gives feedback in the
        // activity's native language: set to "native", or (in older items) to that language's code. An item
        // set to the target language, or to any other language, keeps it.
        $feedbackshort = self::fetch_short_lang($feedbacklanguage);
        $tonative = $feedbacksetting == constants::AIGRADE_FEEDBACK_NATIVE_LANGUAGE
            || ($feedbacksetting != constants::AIGRADE_FEEDBACK_TARGET_LANGUAGE
                && !empty($moduleinstance->nativelang)
                && $feedbackshort == self::fetch_short_lang($moduleinstance->nativelang));
        if (!empty($conf->setnativelanguage) && !empty($moduleinstance->nativetranslation) && $tonative) {
            $userprefdeflanguage = get_user_preferences(constants::NATIVELANG_PREF);
            if (!empty($userprefdeflanguage)) {
                // Poodll WordCards stores 2 letter codes, but Poodll AI expects a locale code.
                $feedbacklanguage = self::lang_to_locale($userprefdeflanguage);
            }
        }

        return $feedbacklanguage;
    }

    /**
     * Call a Cloud Poodll web service function and return the JSON decoded response.
     *
     * @param string $functionname the web service function to call
     * @param array $params parameters to pass to the web service function
     * @return mixed JSON decoded response object, or false if credentials or token are unavailable
     */
    public static function call_cloudpoodll($functionname, $params = []) {
        $conf = get_config(constants::M_COMPONENT);
        if (empty($conf->apiuser) || empty($conf->apisecret)) {
            return false;
        }
        $token = self::fetch_token($conf->apiuser, $conf->apisecret);
        if (empty($token)) {
            return false;
        }
        $url = self::get_cloud_poodll_server() . '/webservice/rest/server.php';
        $params['wstoken'] = $token;
        $params['wsfunction'] = $functionname;
        $params['moodlewsrestformat'] = 'json';
        $resp = self::curl_fetch($url, $params, 'post');
        return json_decode($resp);
    }

    // This is called from the settings page and we do not want to make calls out to cloud.poodll.com on settings
    // page load, for performance and stability issues. So if the cache is empty and/or no token, we just show a
    // "refresh token" links
    public static function fetch_token_for_display($apiuser, $apisecret) {
        global $CFG;

        // First check that we have an API id and secret
        // refresh token
        $refresh = \html_writer::link(
            $CFG->wwwroot . '/mod/minilesson/refreshtoken.php',
            get_string('refreshtoken', constants::M_COMPONENT)
        ) . '<br>';

        $message = '';
        $apiuser = trim($apiuser);
        $apisecret = trim($apisecret);
        if (empty($apiuser)) {
            $message .= get_string('noapiuser', constants::M_COMPONENT) . '<br>';
        }
        if (empty($apisecret)) {
            $message .= get_string('noapisecret', constants::M_COMPONENT);
        }

        if (!empty($message)) {
            return $refresh . $message;
        }

        // Fetch from cache and process the results and display
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $tokenobject = $cache->get('recentpoodlltoken');

        // if we have no token object the creds were wrong ... or something
        if (!($tokenobject)) {
            $message = get_string('notokenincache', constants::M_COMPONENT);
            // if we have an object but its no good, creds werer wrong ..or something
        } else if (!property_exists($tokenobject, 'token') || empty($tokenobject->token)) {
            $message = get_string('credentialsinvalid', constants::M_COMPONENT);
            // if we do not have subs, then we are on a very old token or something is wrong, just get out of here.
        } else if (!property_exists($tokenobject, 'subs')) {
            $message = 'No subscriptions found at all';
        }
        if (!empty($message)) {
            return $refresh . $message;
        }

        // we have enough info to display a report. Lets go.
        foreach ($tokenobject->subs as $sub) {
            $sub->expiredate = date('d/m/Y', $sub->expiredate);
            $message .= get_string('displaysubs', constants::M_COMPONENT, $sub) . '<br>';
        }
        // Is app authorised
        if (in_array(constants::M_COMPONENT, $tokenobject->apps)) {
            $message .= get_string('appauthorised', constants::M_COMPONENT) . '<br>';
        } else {
            $message .= get_string('appnotauthorised', constants::M_COMPONENT) . '<br>';
        }

        return $refresh . $message;
    }

    // We need a Poodll token to make all this recording and transcripts happen
    public static function fetch_token($apiuser, $apisecret, $force = false) {

        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $tokenobject = $cache->get('recentpoodlltoken');
        $tokenuser = $cache->get('recentpoodlluser');
        $apiuser = trim($apiuser);
        $apisecret = trim($apisecret);
        $now = time();

        // if we got a token and its less than expiry time
        // use the cached one
        if ($tokenobject && $tokenuser && $tokenuser == $apiuser && !$force) {
            if ($tokenobject->validuntil == 0 || $tokenobject->validuntil > $now) {
                // $hoursleft= ($tokenobject->validuntil-$now) / (60*60);
                return $tokenobject->token;
            }
        }

        // Send the request & save response to $resp
        $tokenurl = self::get_cloud_poodll_server() . "/local/cpapi/poodlltoken.php";
        $postdata = [
            'username' => $apiuser,
            'password' => $apisecret,
            'service' => 'cloud_poodll',
        ];
        $tokenresponse = self::curl_fetch($tokenurl, $postdata, 'post');
        if ($tokenresponse) {
            $respobject = json_decode($tokenresponse);
            if ($respobject && property_exists($respobject, 'token')) {
                $token = $respobject->token;
                // store the expiry timestamp and adjust it for diffs between our server times
                if ($respobject->validuntil) {
                    $validuntil = $respobject->validuntil - ($respobject->poodlltime - $now);
                    // we refresh one hour out, to prevent any overlap
                    $validuntil = $validuntil - (1 * HOURSECS);
                } else {
                    $validuntil = 0;
                }

                $tillrefreshhoursleft = ($validuntil - $now) / (60 * 60);

                // cache the token
                $tokenobject = new \stdClass();
                $tokenobject->token = $token;
                $tokenobject->validuntil = $validuntil;
                $tokenobject->subs = false;
                $tokenobject->apps = false;
                $tokenobject->sites = false;
                if (property_exists($respobject, 'subs')) {
                    $tokenobject->subs = $respobject->subs;
                }
                if (property_exists($respobject, 'apps')) {
                    $tokenobject->apps = $respobject->apps;
                }
                if (property_exists($respobject, 'sites')) {
                    $tokenobject->sites = $respobject->sites;
                }

                $cache->set('recentpoodlltoken', $tokenobject);
                $cache->set('recentpoodlluser', $apiuser);
            } else {
                $token = '';
                if ($respobject && property_exists($respobject, 'error')) {
                    // ERROR = $resp_object->error
                }
            }
        } else {
            $token = '';
        }
        return $token;
    }

    // check token and tokenobject(from cache)
    // return error message or blank if its all ok
    public static function fetch_token_error($token) {
        global $CFG;

        // check token authenticated
        if (empty($token)) {
            $message = get_string(
                'novalidcredentials',
                constants::M_COMPONENT,
                $CFG->wwwroot . constants::M_PLUGINSETTINGS
            );
            return $message;
        }

        // Fetch from cache and process the results and display.
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $tokenobject = $cache->get('recentpoodlltoken');

        // we should not get here if there is no token, but lets gracefully die, [v unlikely]
        if (!($tokenobject)) {
            $message = get_string('notokenincache', constants::M_COMPONENT);
            return $message;
        }

        // We have an object but its no good, creds were wrong ..or something. [v unlikely]
        if (!property_exists($tokenobject, 'token') || empty($tokenobject->token)) {
            $message = get_string('credentialsinvalid', constants::M_COMPONENT);
            return $message;
        }
        // if we do not have subs.
        if (!property_exists($tokenobject, 'subs')) {
            $message = get_string('nosubscriptions', constants::M_COMPONENT);
            return $message;
        }
        // Is app authorised?
        if (!property_exists($tokenobject, 'apps') || !in_array(constants::M_COMPONENT, $tokenobject->apps)) {
            $message = get_string('appnotauthorised', constants::M_COMPONENT);
            return $message;
        }

        // just return empty if there is no error.
        return '';
    }

    // stage remote processing job ..just logging really
    public static function stage_remote_process_job($language, $cmid) {

        global $CFG, $USER;

        $token = false;
        $conf = get_config(constants::M_COMPONENT);
        if (!empty($conf->apiuser) && !empty($conf->apisecret)) {
            $token = self::fetch_token($conf->apiuser, $conf->apisecret);
        }
        if (!$token || empty($token)) {
            return false;
        }

        $host = parse_url($CFG->wwwroot, PHP_URL_HOST);
        if (!$host) {
            $host = "unknown";
        }
        // owner
        $owner = hash('md5', $USER->username);
        $ownercomphash = hash('md5', $USER->username . constants::M_COMPONENT . $cmid . date("Y-m-d"));

        // The REST API we are calling
        $functionname = 'local_cpapi_stage_remoteprocess_job';

        // log.debug(params);
        $params = [];
        $params['wstoken'] = $token;
        $params['wsfunction'] = $functionname;
        $params['moodlewsrestformat'] = 'json';
        $params['appid'] = constants::M_COMPONENT;
        $params['region'] = $conf->awsregion;
        $params['host'] = $host;
        $params['s3outfilename'] = $ownercomphash; // we just want a unique value per session here
        $params['owner'] = $owner;
        $params['transcode'] = '0';
        $params['transcoder'] = 'default';
        $params['transcribe'] = '0';
        $params['subtitle'] = '0';
        $params['language'] = $language;
        $params['vocab'] = 'none';
        $params['s3path'] = '/';
        $params['mediatype'] = 'other';
        $params['notificationurl'] = 'none';
        $params['sourcemimetype'] = 'unknown';

        $serverurl = self::get_cloud_poodll_server() . '/webservice/rest/server.php';
        $response = self::curl_fetch($serverurl, $params, 'post');
        if (!self::is_json($response)) {
            return false;
        }
        $payloadobject = json_decode($response);

        // returnCode > 0  indicates an error
        if (isset($payloadobject->returnCode) && $payloadobject->returnCode > 0) {
            return false;
            // if all good, then lets just return true
        } else if (isset($payloadobject->returnCode) && $payloadobject->returnCode === 0) {
            return true;
        } else {
            return false;
        }
    }

    public static function fetch_regions_azure() {
        return [
            'australiacentral' => 'Australia Central',
            'australiaeast' => 'Australia East',
            'australiasoutheast' => 'Australia Southeast',
            'brazilsouth' => 'Brazil South',
            'brazilsoutheast' => 'Brazil Southeast',
            'canadacentral' => 'Canada Central',
            'canadaeast' => 'Canada East',
            'centralindia' => 'Central India',
            'centralus' => 'Central US',
            'chinaeast' => 'China East',
            'chinaeast2' => 'China East 2',
            'chinaeast3' => 'China East 3',
            'chinanorth' => 'China North',
            'chinanorth2' => 'China North 2',
            'chinanorth3' => 'China North 3',
            'eastasia' => 'East Asia',
            'eastus' => 'East US',
            'eastus2' => 'East US 2',
            'francecentral' => 'France Central',
            'germanywestcentral' => 'Germany West Central',
            'israelcentral' => 'Israel Central',
            'italynorth' => 'Italy North',
            'japaneast' => 'Japan East',
            'japanwest' => 'Japan West',
            'koreacentral' => 'Korea Central',
            'mexicocentral' => 'Mexico Central',
            'newzealandnorth' => 'New Zealand North',
            'northcentralus' => 'North Central US',
            'northeurope' => 'North Europe',
            'polandcentral' => 'Poland Central',
            'qatarcentral' => 'Qatar Central',
            'southafricanorth' => 'South Africa North',
            'southcentralus' => 'South Central US',
            'southeastasia' => 'Southeast Asia',
            'southindia' => 'South India',
            'spaincentral' => 'Spain Central',
            'swedencentral' => 'Sweden Central',
            'switzerlandnorth' => 'Switzerland North',
            'uaenorth' => 'UAE North',
            'uksouth' => 'UK South',
            'ukwest' => 'UK West',
            'westcentralus' => 'West Central US',
            'westeurope' => 'West Europe',
            'westus2' => 'West US 2',
            'westus3' => 'West US 3',
        ];
    }

    // Fetch the azure streaming token (locally .. not from cloudpoodll)
    public static function fetch_azure_token() {
        $conf = get_config(constants::M_COMPONENT);

        $apikey = $conf->azureapikey;
        $apiregion = $conf->azureapiregion;
        if (empty($apikey) || empty($apiregion)) {
            return false;
        }

        // if we already have a token just use that
        $now = time();
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $tokenobject = $cache->get('azuretoken' . '_' . $apiregion);
        if ($tokenobject && isset($tokenobject->validuntil) && $tokenobject->validuntil > $now + self::STREAMING_TOKEN_MINLIFE) {
            // For js we set the valid number of seconds.
            $tokenobject->validseconds = $tokenobject->validuntil - $now;
            return $tokenobject;
        }

        // The REST API we are calling.
        // We need to get the ms region from the poodll region.
        $apidomain = 'microsoft.com';
        if (strpos($apiregion, 'china') === 0) {
            $apidomain = 'azure.cn';
        } else if (strpos($apiregion, 'usgov') === 0) {
            $apidomain = 'azure.us';
        }
        $fetchurl = 'https://' . $apiregion . '.api.cognitive.' . $apidomain . '/sts/v1.0/issueToken';
        $c = new \curl();
        $options = [
            'CURLOPT_HTTPHEADER' => [
                'Ocp-Apim-Subscription-Key: ' . $apikey,
                'Content-Length: 0',
            ],
            'CURLOPT_POSTFIELDS' => '',
            'CURLOPT_POST' => true,
        ];

        $response = $c->post($fetchurl, '', $options);

        if (!$response) {
            return false;
        } else {
            $azuretoken = $response;
            // Cache the token.
            $tokenobject = new \stdClass();
            $tokenobject->token = $azuretoken;
            $tokenobject->tokentype = 'azure';
            $tokenobject->region = $apiregion;
            // Azure tokens are valid for 10 minutes (600 seconds).
            $tokenobject->validuntil = $now + (9 * MINSECS);
            $cache->set('azuretoken' . '_' . $apiregion, $tokenobject);
            // For js we set the valid number of seconds.
            $tokenobject->validseconds = $tokenobject->validuntil - $now;
            return $tokenobject;
        }
    }

    /**
     * Fetch a Gemini Live token from Cloud Poodll.
     *
     * @param int $contextid the lesson's context id
     * @param string $voice the Gemini voice
     * @param bool $disablevad true when Auto Send is off
     * @param string $resumehandle session resumption handle, when reconnecting
     * @param int $silencedurationms silence that ends a turn in auto mode
     * @param string $turnmode auto or hybrid
     * @param string $model the Gemini Live model
     * @param string $inputlanguage language hint for the transcript
     * @param string $tools comma separated tool names
     * @param string $instructions the AI's instructions, for the token's systemInstruction. If the Cloud
     *     Poodll server does not accept them (an older one), the token is fetched without them.
     * @return string|false the token response as a JSON string. Its "instructions" is true only when the
     *     server put the instructions in the token. False if no token could be fetched.
     * @throws \mod_minilesson\local\exception\cloudpoodllquota when the account may start no more chats for now.
     *     Not retried, so the instructions are never wrongly blamed for the refusal.
     */
    public static function fetch_cloudpoodll_audiochat_token(
        $contextid,
        $voice,
        $disablevad,
        $resumehandle = '',
        $silencedurationms = 0,
        $turnmode = '',
        $model = '',
        $inputlanguage = '',
        $tools = '',
        $instructions = ''
    ) {

        $cloudpoodlltoken = false;
        $conf = get_config(constants::M_COMPONENT);
        if (!empty($conf->apiuser) && !empty($conf->apisecret)) {
            $cloudpoodlltoken = self::fetch_token($conf->apiuser, $conf->apisecret);
        }
        if (!$cloudpoodlltoken || empty($cloudpoodlltoken)) {
            return false;
        }

        // Poodll region.
        $poodllregion = $conf->awsregion;

        // The REST API we are calling.
        $functionname = 'local_cpapi_fetch_geminilive_token';

        // log.debug(params);
        $params = [];
        $params['wstoken'] = $cloudpoodlltoken;
        $params['wsfunction'] = $functionname;
        $params['moodlewsrestformat'] = 'json';
        $params['region'] = $poodllregion;
        $params['voice'] = $voice;
        $params['disablevad'] = $disablevad;
        // How the turn is delimited, and how long a pause ends it in auto mode. The
        // cloud endpoint bakes both into the token; disablevad is still sent so an
        // older cloud server that does not know these two keeps working.
        $params['silencedurationms'] = $silencedurationms;
        $params['turnmode'] = $turnmode;
        // Resume handle for session resumption; the cloud endpoint must bake this
        // into the token's bidiGenerateContentSetup for the Constrained endpoint.
        if ($resumehandle !== '') {
            $params['resumehandle'] = $resumehandle;
        }
        // The Gemini Live model the admin chose, and the language hint for the transcript
        // of the student's speech. The cloud endpoint bakes both into the token and returns
        // them with it, so the client's setup matches. Sent only when set, but a cloud server
        // that predates them rejects unknown keys, so it must be updated first.
        if ($model !== '') {
            $params['model'] = $model;
        }
        if ($inputlanguage !== '') {
            $params['inputlanguage'] = $inputlanguage;
        }
        // The AI's tools (comma separated names, e.g. "show_media,end_chat"). The cloud endpoint must
        // bake their declarations into the token: the Constrained endpoint drops tools the client
        // declares itself. Sent only when the item uses tools, as an older cloud server rejects the key.
        if ($tools !== '') {
            $params['tools'] = $tools;
        }

        $serverurl = self::get_cloud_poodll_server() . '/webservice/rest/server.php';

        // The AI's instructions, to go in the token as systemInstruction. A cloud server that predates
        // the key rejects the whole call (unknown keys are invalid parameters), so if it fails with the
        // instructions we try again without them, and remember for a while that this server cannot take
        // them. The caller sees from the "instructions" flag in the reply whether they are in the token.
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $unsupportedkey = 'audiochatinstructions_unsupported';
        $unsupportedsince = (int) $cache->get($unsupportedkey);
        $trywithinstructions = $instructions !== '' && time() - $unsupportedsince > self::INSTRUCTIONS_RETRY_SECONDS;
        if ($trywithinstructions) {
            $thetoken = self::call_cloudpoodll_token_function($serverurl, $params + ['instructions' => $instructions]);
            if ($thetoken !== false) {
                return $thetoken;
            }
        }
        $thetoken = self::call_cloudpoodll_token_function($serverurl, $params);
        if ($thetoken !== false && $trywithinstructions) {
            // Worked without the instructions and not with them.
            $cache->set($unsupportedkey, time());
        }
        return $thetoken;
    }

    /**
     * Call a Cloud Poodll web service that returns a token, and give back the token.
     *
     * @param string $serverurl the web service address
     * @param array $params the request
     * @return string|false the token response (a JSON string), or false if the call failed
     * @throws \mod_minilesson\local\exception\cloudpoodllquota when the account's limit was reached
     */
    protected static function call_cloudpoodll_token_function($serverurl, $params) {
        $response = self::curl_fetch($serverurl, $params, 'post');

        if (!self::is_json($response)) {
            return false;
        }
        $payloadobject = json_decode($response);
        if (self::is_cp_quota_exceeded($payloadobject)) {
            throw new \mod_minilesson\local\exception\cloudpoodllquota($params['wsfunction'] ?? '');
        }
        if (isset($payloadobject->returnCode) && $payloadobject->returnCode == 0 && isset($payloadobject->returnMessage)) {
            return $payloadobject->returnMessage;
        }
        return false;
    }


    // Fetch the streaming token for the region and language.
    public static function fetch_streaming_token($poodllregion) {
        global $CFG;

        // Where token can be fetched from cloudpoodll we do that.
        // BYOT ala azure (bring your own tokens)have a separate implementation .

        $token = false;
        // try for an azure token
        $token = self::fetch_azure_token();

        // If the token was set, return it. Else lets fall back to assemblyai.
        if ($token) {
            return $token;
        } else {
            $tokentype = 'assemblyai';
        }

        // If we already have a token just use that.
        $now = time();
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $tokenobject = $cache->get($tokentype . 'token' . '_' . $poodllregion);
        if ($tokenobject && isset($tokenobject->validuntil) && $tokenobject->validuntil > $now + self::STREAMING_TOKEN_MINLIFE) {
            // For js we set the valid number of seconds
            $tokenobject->validseconds = $tokenobject->validuntil - $now;
            return $tokenobject;
        }

        $cloudpoodlltoken = false;
        $conf = get_config(constants::M_COMPONENT);
        if (!empty($conf->apiuser) && !empty($conf->apisecret)) {
            $cloudpoodlltoken = self::fetch_token($conf->apiuser, $conf->apisecret);
        }
        if (!$cloudpoodlltoken || empty($cloudpoodlltoken)) {
            return false;
        }

        // The REST API we are calling.
        $functionname = 'local_cpapi_fetch_some_token';

        // log.debug(params);
        $params = [];
        $params['wstoken'] = $cloudpoodlltoken;
        $params['wsfunction'] = $functionname;
        $params['moodlewsrestformat'] = 'json';
        $params['region'] = $poodllregion;
        $params['tokentype'] = $tokentype;

        $serverurl = self::get_cloud_poodll_server() . '/webservice/rest/server.php';
        $response = self::curl_fetch($serverurl, $params, 'post');

        if (!self::is_json($response)) {
            return false;
        } else {
            $payloadobject = json_decode($response);
            if (isset($payloadobject->returnCode) && $payloadobject->returnCode == 0 && isset($payloadobject->returnMessage)) {
                $thetoken = $payloadobject->returnMessage;
                // cache the token
                $tokenobject = new \stdClass();
                $tokenobject->tokentype = $tokentype;
                $tokenobject->token = $thetoken;
                $tokenobject->region = $poodllregion;
                $tokenobject->validuntil = $now + (10 * MINSECS);
                $cache->set($tokentype . 'token' . '_' . $poodllregion, $tokenobject);
                // For js we set the valid number of seconds
                $tokenobject->validseconds = $tokenobject->validuntil - $now;
                return $tokenobject;
            } else {
                return false;
            }
        }
    }

    // Fetch the appropriate azure region for the given poodll region
    public static function fetch_ms_region($poodllregion) {

        switch ($poodllregion) {
            case 'ningxia':
            case 'chinaeast2':
                return 'chinaeast2';

            case 'capetown':
            case 'southafricanorth':
                // return 'southafricanorth';

            case 'bahrain':
            case 'dublin':
            case 'frankfurt':
            case 'london':
            case 'westeurope':
                return 'westeurope';

            case 'tokyo':
            case 'useast1':
            case 'ottawa':
            case 'saopaulo':
            case 'singapore':
            case 'mumbai':
            case 'sydney':
            case 'eastus':
            default:
                return 'eastus';
        }
    }

    // Fetch the streaming token for the region and language
    // MSSpeech is just for fluency. It is an Azure Speech key but its for backwards compat.
    // Notably it serves cloud hosted tokens which currently do not support ningxia/chinaeast2 region.
    public static function fetch_msspeech_token($poodllregion) {
        // If we have our own azure key use that. (otherwise we get it from cloudpoodll).
        // It maye be safer from China to use cloudpoodll because the speech assessment SDK may not be in China.
        $conf = get_config(constants::M_COMPONENT);
        $apikey = $conf->azureapikey;
        $apiregion = $conf->azureapiregion;
        $tokenobject = false;
        if (!empty($apikey) && !empty($apiregion)) {
            $tokenobject = self::fetch_azure_token();
        }
        if ($tokenobject) {
            return $tokenobject;
        }

        // Users in China with no Azure key, should use the global endpoint though it might fail, because its better than nothing
        // if we have a cached token just use that
        $now = time();
        $msregion = self::fetch_ms_region($poodllregion);
        // fetch_msspeech_token does not have a ningxia region so it returns a global key.(24/12/2025)
        // so we need to change the region from chinaeast2 to eastus here. Otherwise in js it will use the wrong endpoint for the token.
        // later we will switch to the fetch_azure_key and do away with this.
        if ($msregion == 'chinaeast2') {
            $msregion = 'eastus';
        }

        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $tokenobject = $cache->get('msspeechtoken' . '_' . $msregion);
        if ($tokenobject && isset($tokenobject->validuntil) && $tokenobject->validuntil > $now + self::STREAMING_TOKEN_MINLIFE) {
            // For js we set the valid number of seconds
            $tokenobject->validseconds = $tokenobject->validuntil - $now;
            return $tokenobject;
        }

        $cloudpoodlltoken = false;
        $conf = get_config(constants::M_COMPONENT);
        if (!empty($conf->apiuser) && !empty($conf->apisecret)) {
            $cloudpoodlltoken = self::fetch_token($conf->apiuser, $conf->apisecret);
        }
        if (!$cloudpoodlltoken || empty($cloudpoodlltoken)) {
            return false;
        }

        // The REST API we are calling.
        $functionname = 'local_cpapi_fetch_msspeech_token';

        // log.debug(params);
        $params = [];
        $params['wstoken'] = $cloudpoodlltoken;
        $params['wsfunction'] = $functionname;
        $params['moodlewsrestformat'] = 'json';
        $params['region'] = $msregion;

        $serverurl = self::get_cloud_poodll_server() . '/webservice/rest/server.php';
        $response = self::curl_fetch($serverurl, $params, 'post');
        if (!self::is_json($response)) {
            return false;
        } else {
            $payloadobject = json_decode($response);
            if ($payloadobject->returnCode == 0 && isset($payloadobject->returnMessage)) {
                $msspeechtoken = $payloadobject->returnMessage;
                // cache the token
                $tokenobject = new \stdClass();
                $tokenobject->token = $msspeechtoken;
                $tokenobject->tokentype = 'msspeech';
                $tokenobject->region = $msregion;
                // MS speech tokens are only valid for 10 minutes.
                // So we just cache for 9 mins.
                $tokenobject->validuntil = $now + (9 * MINSECS);
                $cache->set('msspeechtoken' . '_' . $msregion, $tokenobject);
                // For js we set the valid number of seconds
                $tokenobject->validseconds = $tokenobject->validuntil - $now;
                return $tokenobject;
            } else {
                return false;
            }
        }
    }

    public static function evaluate_transcript($transcript, $itemid, $cmid) {
        global $CFG, $USER, $DB, $OUTPUT;

        $token = false;
        $conf = get_config(constants::M_COMPONENT);
        if (!empty($conf->apiuser) && !empty($conf->apisecret)) {
            $token = self::fetch_token($conf->apiuser, $conf->apisecret);
        }
        if (!$token || empty($token)) {
            return false;
        }
        $cm = get_coursemodule_from_id(constants::M_MODNAME, $cmid, 0, false, MUST_EXIST);
        $moduleinstance = $DB->get_record(constants::M_MODNAME, ['id' => $cm->instance], '*', MUST_EXIST);
        $item = $DB->get_record(constants::M_QTABLE, ['id' => $itemid, 'minilesson' => $moduleinstance->id], '*', MUST_EXIST);

        $feedbacklanguage = self::fetch_aigrade_feedback_language(
            $item->{constants::AIGRADE_FEEDBACK_LANGUAGE},
            $moduleinstance,
            $conf
        );

        // AI Grade
        $maxmarks = $item->{constants::TOTALMARKS};
        $itemtypeclass = self::fetch_itemtype_classname($item->type);
        $isspeech = $itemtypeclass ? $itemtypeclass::ai_grade_uses_speech() : true;
        $instructions = new \stdClass();
        $instructions->feedbackscheme = $item->{constants::AIGRADE_FEEDBACK};
        $instructions->feedbacklanguage = $feedbacklanguage;
        $instructions->markscheme = $item->{constants::AIGRADE_INSTRUCTIONS};
        $instructions->maxmarks = $maxmarks;
        $instructions->questiontext = strip_tags($item->itemtext);
        $instructions->modeltext = $item->{constants::AIGRADE_MODELANSWER};

        $instance = self::fetch_item_from_itemrecord($item, $moduleinstance);
        $instance->prepare_instructions_for_ai_grade($instructions);

        // The grader is told the feedback language as a code, which it turns into a language name.
        // "easy en-US" would not survive that, so the easy version is asked for in the prompt text instead.
        $promptfeedbacklanguage = self::fetch_feedback_language($feedbacklanguage, $moduleinstance->ttslanguage);
        $instructions->feedbackscheme = str_replace(
            '{feedback language}',
            $promptfeedbacklanguage,
            (string) $instructions->feedbackscheme
        );
        if (trim($instructions->feedbackscheme) !== '' && $promptfeedbacklanguage !== $feedbacklanguage) {
            $instructions->feedbackscheme = rtrim($instructions->feedbackscheme)
                . ' Give feedback in ' . $promptfeedbacklanguage . '.';
        }

        $cmcontext = context_module::instance($cm->id);
        $aigraderesults = self::fetch_ai_grade(
            $cmcontext->id,
            $moduleinstance->region,
            $moduleinstance->ttslanguage,
            $isspeech,
            $transcript,
            $instructions
        );

        // Mark up AI Grade corrections
        if ($aigraderesults && isset($aigraderesults->correctedtext)) {
            // if we have corrections mark those up and return them
            $markupdirection = "r2l";
            list($grammarerrors, $grammarmatches, $insertioncount) = self::fetch_grammar_correction_diff($transcript, $aigraderesults->correctedtext, $markupdirection);
            $aigraderesults->markedupcorrections = aitranscriptutils::render_passage($aigraderesults->correctedtext, 'corrections');
            // We also mark up the passage, but in the case of speech, it may have punctuation added to it.
            // Because chrome transcribes with no punctuatiuon.
            // In that case, we use the submitted text, which is the original text with punctuation.
            if ($isspeech && isset($aigraderesults->submittedtext) && !empty($aigraderesults->submittedtext)) {
                $aigraderesults->markeduppassage = aitranscriptutils::render_passage($aigraderesults->submittedtext, 'passage');
            } else {
                $aigraderesults->markeduppassage = aitranscriptutils::render_passage($transcript, 'passage');
            }

            $aigraderesults->grammarerrors = $grammarerrors;
            $aigraderesults->grammarmatches = $grammarmatches;
            $aigraderesults->insertioncount = $insertioncount;
        }
        // The student's text and the corrections are in the lesson language, so they are shown in
        // its direction (see get_text_direction()). The feedback direction comes from the feedback
        // itself, because the AI does not always write in the language it was asked for.
        if ($aigraderesults) {
            $aigraderesults->contentdir = self::get_text_direction($moduleinstance->ttslanguage);
            $aigraderesults->contentlang = $moduleinstance->ttslanguage;
            if (!empty($aigraderesults->feedback)) {
                $aigraderesults->feedbackdir = self::detect_text_direction($aigraderesults->feedback, $feedbacklanguage);
            }
        }

        // STATS
        $userlanguage = false;
        $targetembedding = false;
        $targettopic = false;
        $targetwords = [];
        if ($item->{constants::RELEVANCE} == constants::RELEVANCETYPE_QUESTION) {
            $targettopic = strip_tags($item->itemtext);
        } else {
            $targetembedding = $item->{constants::AIGRADE_MODELANSWER};
        }
        $textanalyser = new textanalyser(
            $cmcontext->id,
            $token,
            $transcript,
            $moduleinstance->region,
            $moduleinstance->ttslanguage,
            $targetembedding,
            $userlanguage,
            $targettopic
        );
        // If aigraderesults is null, make it an object so we can add stats to it.
        // Maybe that is not the best way to go about it ...
        if (!$aigraderesults) {
            $aigraderesults = new \stdClass();
        }
        $aigraderesults->stats = $textanalyser->process_some_stats($targetwords);

        return $aigraderesults;
    }
    public static function is_rtl($language) {
        switch ($language) {
            case constants::M_LANG_ARAE:
            case constants::M_LANG_ARSA:
            case constants::M_LANG_FAIR:
            case constants::M_LANG_HEIL:
            case constants::M_LANG_PSAF:
                return true;
            default:
                return false;
        }
    }

    /**
     * The writing direction of a language, for an HTML dir attribute.
     *
     * Lesson text should get its direction from a dir attribute, never from a CSS direction rule.
     * On a right to left site Moodle flips every CSS direction rule in the theme, plugin styles
     * included, so a rule cannot keep a passage left to right, or right to left, on all sites.
     * The dir attribute is not touched, and the browser lays out text and punctuation from it.
     *
     * @param string $language A language code, e.g. en-US or ar-SA.
     * @return string 'rtl' or 'ltr'
     */
    public static function get_text_direction($language) {
        return self::is_rtl($language) ? 'rtl' : 'ltr';
    }

    /**
     * The writing direction of AI feedback, for an HTML dir attribute.
     *
     * The AI does not always write in the language it was asked for, so that language alone cannot
     * decide. Nor can dir="auto", which goes by the first letter: Arabic feedback often starts with a
     * quoted English phrase. So we count letters, and lean towards the requested language: feedback
     * asked for in a right to left language stays right to left while a fifth of its letters are in a
     * right to left script (the rest being quoted examples); otherwise it takes a majority.
     *
     * @param string|array $text The text, or a list of lines.
     * @param string $language The language the feedback was asked for, e.g. ar-SA.
     * @return string 'rtl' or 'ltr'
     */
    public static function detect_text_direction($text, $language = '') {
        if (is_array($text)) {
            $text = implode(' ', array_filter($text, 'is_string'));
        }
        $text = (string) $text;
        // Hebrew, Arabic, Syriac, Thaana, NKo and the other right to left scripts up to U+08FF,
        // plus the Hebrew and Arabic presentation forms.
        $rtlletters = preg_match_all('/[\x{0590}-\x{08FF}\x{FB1D}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $text);
        $allletters = preg_match_all('/\p{L}/u', $text);
        if ($allletters == 0) {
            return self::get_text_direction($language);
        }
        $threshold = self::is_rtl($language) ? 0.2 : 0.5;
        return $rtlletters / $allletters > $threshold ? 'rtl' : 'ltr';
    }

    // This function takes the 2-character language code ($lang) as input and returns the corresponding locale code.
    public static function lang_to_locale($lang) {
        switch ($lang) {
            case 'ar':
                return 'ar-AE'; // Assuming Arabic (Modern Standard) is the default
            case 'en':
                return 'en-US'; // Assuming US English is the default
            case 'es':
                return 'es-ES'; // Assuming Spanish (Spain) is the default
            case 'fr':
                return 'fr-FR'; // Assuming French (France) is the default
            case 'id':
                return 'id-ID'; // Assuming Indonesian (Indonesia) is the default
            case 'ja':
                return 'ja-JP'; // Assuming Japanese (Japan) is the default
            case 'ko':
                return 'ko-KR'; // Assuming Korean (South Korea) is the default
            case 'pt':
                return 'pt-BR'; // Assuming Brazilian Portuguese is the default
            case 'ru':
            case 'rus':
                return 'ru-RU'; // Assuming Russian (Russia) is the default
            case 'zh':
                return 'zh-CN'; // Assuming Chinese (Simplified, China) is the default
            case 'zh_tw':
                return 'zh-TW'; // Assuming Chinese (Traditional, Taiwan) is the default
            case 'af':
                return 'af-ZA'; // Assuming Afrikaans (South Africa) is the default
            case 'bn':
                return 'bn-BD'; // Assuming Bengali (Bangladesh) is the default
            case 'bs':
                return 'bs-Latn-BA'; // Assuming Bosnian (Latin, Bosnia and Herzegovina) is the default
            case 'bg':
                return 'bg-BG'; // Assuming Bulgarian (Bulgaria) is the default
            case 'ca':
                return 'ca-ES'; // Assuming Catalan (Spain) is the default
            case 'hr':
                return 'hr-HR'; // Assuming Croatian (Croatia) is the default
            case 'cs':
                return 'cs-CZ'; // Assuming Czech (Czech Republic) is the default
            case 'da':
                return 'da-DK'; // Assuming Danish (Denmark) is the default
            case 'nl':
                return 'nl-NL'; // Assuming Dutch (Netherlands) is the default
            case 'fi':
                return 'fi-FI'; // Assuming Finnish (Finland) is the default
            case 'de':
                return 'de-DE'; // Assuming German (Germany) is the default
            case 'el':
                return 'el-GR'; // Assuming Greek (Greece) is the default
            case 'ht':
                return 'ht-HT'; // Assuming Haitian Creole (Haiti) is the default
            case 'he':
                return 'he-IL'; // Assuming Hebrew (Israel) is the default
            case 'hi':
                return 'hi-IN'; // Assuming Hindi (India) is the default
            case 'hu':
                return 'hu-HU'; // Assuming Hungarian (Hungary) is the default
            case 'is':
                return 'is-IS'; // Assuming Icelandic (Iceland) is the default
            case 'it':
                return 'it-IT'; // Assuming Italian (Italy) is the default
            case 'lv':
                return 'lv-LV'; // Assuming Latvian (Latvia) is the default
            case 'lt':
                return 'lt-LT'; // Assuming Lithuanian (Lithuania) is the default
            case 'ms':
                return 'ms-MY'; // Assuming Malay (Malaysia) is the default
            case 'mt':
                return 'mt-MT'; // Assuming Maltese (Malta) is the default
            case 'nb':
                return 'nb-NO'; // Assuming Norwegian Bokmål (Norway) is the default
            case 'fa':
                return 'fa-IR'; // Assuming Persian (Iran) is the default
            case 'pl':
                return 'pl-PL'; // Assuming Polish (Poland) is the default
            case 'ro':
                return 'ro-RO'; // Assuming Romanian (Romania) is the default
            case 'sr':
                return 'sr-Latn-RS'; // Assuming Serbian (Latin, Serbia) is the default
            case 'sk':
                return 'sk-SK'; // Assuming Slovak (Slovakia) is the default
            case 'sl':
                return 'sl-SI'; // Assuming Slovenian (Slovenia) is the default
            case 'sw':
                return 'sw-KE'; // Assuming Swahili (Kenya) is the default
            case 'sv':
                return 'sv-SE'; // Assuming Swedish (Sweden) is the default
            case 'ta':
                return 'ta-IN'; // Assuming Tamil (India) is the default
            case 'tr':
                return 'tr-TR'; // Assuming Turkish (Turkey) is the default
            case 'uk':
                return 'uk-UA'; // Assuming Ukrainian (Ukraine) is the default
            case 'ur':
                return 'ur-PK'; // Assuming Urdu (Pakistan) is the default
            case 'cy':
                return 'cy-GB'; // Assuming Welsh (United Kingdom) is the default
            case 'vi':
                return 'vi-VN'; // Assuming Vietnamese (Vietnam) is the default
            case 'so':
                return 'so-SO'; // Somali.
            case 'ti':
                return 'ti-ER'; // Assuming Tigrinya (Eritrea) is the default.
            default:
                return $lang; // If no match, return the original lang code
        }
    }


    public static function fetch_grammar_correction_diff($selftranscript, $correction, $direction = 'l2r') {

        // turn the passage and transcript into an array of words
        $alternatives = diff::fetchAlternativesArray('');
        $wildcards = diff::fetchWildcardsArray($alternatives);

        // the direction of diff depends on which text we want to mark up. Because we only highlight
        // this is because if we show the pre-text (eg student typed text) we can not highlight corrections .. they are not there
        // if we show post-text (eg corrections) we can not highlight mistakes .. they are not there
        // the diffs tell us where the diffs are with relation to text A
        // NB this is not a language direction thing(arabic hebrew etc), its a markup direction thing
        if ($direction == 'l2r') {
            $passagebits = diff::fetchWordArray($selftranscript);
            $transcriptbits = diff::fetchWordArray($correction);
        } else {
            $passagebits = diff::fetchWordArray($correction);
            $transcriptbits = diff::fetchWordArray($selftranscript);
        }

        // fetch sequences of transcript/passage matched words
        // then prepare an array of "differences"
        $passagecount = count($passagebits);
        $transcriptcount = count($transcriptbits);
        // rough estimate of insertions
        $insertioncount = $transcriptcount - $passagecount;
        if ($insertioncount < 0) {
            $insertioncount = 0;
        }

        $language = constants::M_LANG_ENUS;
        $sequences = diff::fetchSequences($passagebits, $transcriptbits, $alternatives, $language);

        // fetch diffs
        $diffs = diff::fetchDiffs($sequences, $passagecount, $transcriptcount);
        $diffs = diff::applyWildcards($diffs, $passagebits, $wildcards);

        // from the array of differences build error data, match data, markers, scores and metrics
        $errors = new \stdClass();
        $matches = new \stdClass();
        $currentword = 0;
        $lastunmodified = 0;
        // loop through diffs
        foreach ($diffs as $diff) {
            $currentword++;
            switch ($diff[0]) {
                case Diff::UNMATCHED:
                    // we collect error info so we can count and display them on passage
                    $error = new \stdClass();
                    $error->word = $passagebits[$currentword - 1];
                    $error->wordnumber = $currentword;
                    $errors->{$currentword} = $error;
                    break;

                case Diff::MATCHED:
                    // we collect match info so we can play audio from selected word
                    $match = new \stdClass();
                    $match->word = $passagebits[$currentword - 1];
                    $match->pposition = $currentword;
                    $match->tposition = $diff[1];
                    $match->audiostart = 0;// not meaningful when processing corrections
                    $match->audioend = 0;// not meaningful when processing corrections
                    $match->altmatch = $diff[2];// not meaningful when processing corrections
                    $matches->{$currentword} = $match;
                    $lastunmodified = $currentword;
                    break;

                default:
                    // do nothing
                    // should never get here
            }
        }
        $sessionendword = $lastunmodified;

        // discard errors that happen after session end word.
        $errorcount = 0;
        $finalerrors = new \stdClass();
        foreach ($errors as $key => $error) {
            if ($key < $sessionendword) {
                $finalerrors->{$key} = $error;
                $errorcount++;
            }
        }
        // finalise and serialise session errors
        $sessionerrors = json_encode($finalerrors);
        $sessionmatches = json_encode($matches);

        return [$sessionerrors, $sessionmatches, $insertioncount];
    }

    // fetch the AI Grade
    public static function fetch_ai_grade($contextid, $region, $ttslanguage, $isspeech, $studentresponse, $instructions) {
        $aimanager = new aimanager($contextid, $region, $ttslanguage);
        $payloadobject = $isspeech ?
            $aimanager->autograde_speech($studentresponse, $instructions) :
            $aimanager->autograde_text($studentresponse, $instructions);
        if (!$payloadobject) {
            return false;
        }

        // returnCode > 0  indicates an error
        if (!isset($payloadobject->returnCode) || $payloadobject->returnCode > 0) {
            return false;
            // if all good, then lets return
        } else if ($payloadobject->returnCode === 0) {
            $autograderesponse = $payloadobject->returnMessage;
            // clean up the correction a little
            if (\core_text::strlen($autograderesponse) > 0 && self::is_json($autograderesponse)) {
                $autogradeobj = json_decode($autograderesponse);
                if (isset($autogradeobj->feedback) && $autogradeobj->feedback == null) {
                    unset($autogradeobj->feedback);
                }
                if (isset($autogradeobj->marks) && $autogradeobj->marks == null) {
                    unset($autogradeobj->marks);
                }
                return $autogradeobj;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }


    /*
     * Turn a passage with text "lines" into html "brs"
     *
     * @param String The passage of text to convert
     * @param String An optional pad on each replacement (needed for processing when marking up words as spans in passage)
     * @return String The converted passage of text
     */
    public static function lines_to_brs($passage, $seperator = '') {
        // see https://stackoverflow.com/questions/5946114/how-to-replace-newline-or-r-n-with-br
        return str_replace("\r\n", $seperator . '<br>' . $seperator, $passage);
        // this is better but we can not pad the replacement and we need that
        // return nl2br($passage);
    }


    // take a json string of session errors/self-corrections, and count how many there are.
    public static function count_objects($items) {
        $objects = json_decode($items);
        if ($objects) {
            $thecount = count(get_object_vars($objects));
        } else {
            $thecount = 0;
        }
        return $thecount;
    }

    /**
     * Returns the link for the related activity
     * @return stdClass
     */
    public static function fetch_next_activity($activitylink) {
        global $DB;
        $ret = new \stdClass();
        $ret->url = false;
        $ret->label = false;
        if (!$activitylink) {
            return $ret;
        }

        $module = $DB->get_record('course_modules', ['id' => $activitylink]);
        if ($module) {
            $modname = $DB->get_field('modules', 'name', ['id' => $module->module]);
            if ($modname) {
                $instancename = $DB->get_field($modname, 'name', ['id' => $module->instance]);
                if ($instancename) {
                    $ret->url = new \moodle_url('/mod/' . $modname . '/view.php', ['id' => $activitylink]);
                    $ret->label = get_string('activitylinkname', constants::M_COMPONENT, $instancename);
                }
            }
        }
        return $ret;
    }

    public static function get_region_options() {
        return [
            "useast1" => get_string("useast1", constants::M_COMPONENT),
            "tokyo" => get_string("tokyo", constants::M_COMPONENT),
            "sydney" => get_string("sydney", constants::M_COMPONENT),
            "dublin" => get_string("dublin", constants::M_COMPONENT),
            "capetown" => get_string("capetown", constants::M_COMPONENT),
            "bahrain" => get_string("bahrain", constants::M_COMPONENT),
            "ottawa" => get_string("ottawa", constants::M_COMPONENT),
            "frankfurt" => get_string("frankfurt", constants::M_COMPONENT),
            "london" => get_string("london", constants::M_COMPONENT),
            "saopaulo" => get_string("saopaulo", constants::M_COMPONENT),
            "singapore" => get_string("singapore", constants::M_COMPONENT),
            "mumbai" => get_string("mumbai", constants::M_COMPONENT),
            "ningxia" => get_string("ningxia", constants::M_COMPONENT),
        ];
    }



    public static function get_timelimit_options() {
        return [
            0 => get_string("notimelimit", constants::M_COMPONENT),
            30 => get_string("xsecs", constants::M_COMPONENT, '30'),
            45 => get_string("xsecs", constants::M_COMPONENT, '45'),
            60 => get_string("onemin", constants::M_COMPONENT),
            90 => get_string("oneminxsecs", constants::M_COMPONENT, '30'),
            120 => get_string("xmins", constants::M_COMPONENT, '2'),
            150 => get_string("xminsecs", constants::M_COMPONENT, ['minutes' => 2, 'seconds' => 30]),
            180 => get_string("xmins", constants::M_COMPONENT, '3'),
        ];
    }

    public static function get_aiprompt_options($promptfield) {
        $maxprompts = constants::MAX_AI_PROMPTS;
        switch ($promptfield) {
            case 'FREESPEAKING_GRADINGSELECTION':
                $configstring = 'freespeaking_gradingpromptheading_';
                break;
            case 'FREESPEAKING_FEEDBACKSELECTION':
                $configstring = 'freespeaking_feedbackpromptheading_';
                break;
            case 'FREEWRITING_GRADINGSELECTION':
                $configstring = 'freewriting_gradingpromptheading_';
                break;
            case 'FREEWRITING_FEEDBACKSELECTION':
                $configstring = 'freewriting_feedbackpromptheading_';
                break;
            case 'AUDIOCHAT_INSTRUCTIONSSELECTION':
                $configstring = 'audiochat_instructionspromptheading_';
                break;
            case 'AUDIOCHAT_FEEDBACKSELECTION':
                $configstring = 'audiochat_feedbackpromptheading_';
                break;
        }
        $ret = [];
        $ret[0] = '--';
        for ($i = 1; $i <= $maxprompts; $i++) {
            $heading = get_config(constants::M_COMPONENT, $configstring . $i);
            if (!empty($heading)) {
                $ret[$i] = $heading;
            }
        }
        return $ret;
    }

    // Insert spaces in between segments in order to create "words"
    public static function segment_japanese($passage) {
        $segments = \mod_minilesson\jp\Analyzer::segment($passage);
        return implode(" ", $segments);
    }

    // convert a phrase or word to a series of phonetic characters that we can use to compare text/spoken
    // the segments will usually just return the phrase , but in japanese we want to segment into words
    public static function fetch_phones_and_segments($phrase, $language, $region = 'tokyo', $segmented = true) {
        global $CFG;

        // first we check if the phrase is segmented with a pipe
        // if we have a pipe prompt = array[0] and response = array[1]
        $phrasebits = explode('|', $phrase);
        if (count($phrasebits) > 1) {
            $phrase = trim($phrasebits[1]);
        }

        switch ($language) {
            case constants::M_LANG_ENUS:
            case constants::M_LANG_ENAB:
            case constants::M_LANG_ENAU:
            case constants::M_LANG_ENNZ:
            case constants::M_LANG_ENZA:
            case constants::M_LANG_ENIN:
            case constants::M_LANG_ENIE:
            case constants::M_LANG_ENWL:
            case constants::M_LANG_ENGB:
                $phrasebits = explode(' ', $phrase);
                $phonebits = [];
                foreach ($phrasebits as $phrasebit) {
                    $phonebits[] = metaphone($phrasebit);
                }
                if ($segmented) {
                    $phonetic = implode(' ', $phonebits);
                    $segments = $phrase;
                } else {
                    $phonetic = implode('', $phonebits);
                    $segments = $phrase;
                }
                $phonesandsegments = [$phonetic, $segments];
                // the resulting phonetic string will look like this: 0S IS A TK IT IS A KT WN TW 0T IS A MNK
                // but "one" and "won" result in diff phonetic strings and non english support is not there so
                // really we want to put an IPA database on services server and poll as we do for katakanify
                // see: https://github.com/open-dict-data/ipa-dict
                // and command line searchable dictionaries https://github.com/open-dsl-dict/ipa-dict-dsl based on those
                // gdcl :    https://github.com/dohliam/gdcl
                break;
            case constants::M_LANG_JAJP:
                // fetch katakana/hiragana if the JP
                $katakanifyurl = self::fetch_lang_server_url($region, 'katakanify');

                // results look like this:

                /*
                    {
                        "status": true,
                        "message": "Katakanify complete.",
                        "data": {
                            "status": true,
                            "results": [
                                "元気な\t形容詞,*,ナ形容詞,ダ列基本連体形,元気だ,げんきな,代表表記:元気だ/げんきだ",
                                "男の子\t名詞,普通名詞,*,*,男の子,おとこのこ,代表表記:男の子/おとこのこ カテゴリ:人 ドメイン:家庭・暮らし",
                                "は\t助詞,副助詞,*,*,は,は,連語",
                                "いい\t動詞,*,子音動詞ワ行,基本連用形,いう,いい,連語",
                                "こ\t接尾辞,動詞性接尾辞,カ変動詞,未然形,くる,こ,連語",
                                "です\t判定詞,*,判定詞,デス列基本形,だ,です,連語",
                                "。\t特殊,句点,*,*,。,。,連語",
                                "EOS",
                                ""
                            ]
                        }
                    }
                */

                // for Japanese we want to segment it into "words"
                // $passage = utils::segment_japanese($phrase);

                // First check if the phrase is in our cache
                // TO DO make a proper cache definition ...https://docs.moodle.org/dev/Cache_API#Getting_a_cache_object
                // fails on Japanese sometimes .. error unserialising on $cache->get .. which kills modal form submission
                $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'jpphrases');
                $phrasekey = sha1($phrase);
                try {
                    $phonesandsegments = $cache->get($phrasekey);
                } catch (\Exception $e) {
                    // fails on japanese for some reason, but we cant dwell on it,
                    $phonesandsegments = false;
                }
                // if we have phones and segments cached, yay
                if ($phonesandsegments) {
                    return $phonesandsegments;
                }

                // send out for the phonetic processing for japanese text
                // turn numbers into hankaku first // this could be skipped possibly
                // transcripts are usually hankaku but phonetics shouldnt be different either way
                // except they seem to come back as numbers if zenkaku which is better than ni ni for 22
                $phrase = mb_convert_kana($phrase, "n");
                $postdata = ['passage' => $phrase];
                $results = self::curl_fetch($katakanifyurl, $postdata, 'post');
                if (!self::is_json($results)) {
                    return false;
                }

                $jsonresults = json_decode($results);
                $nodes = [];
                $words = [];
                if ($jsonresults && $jsonresults->status == true) {
                    foreach ($jsonresults->data->results as $result) {
                        $bits = preg_split("/\t+/", $result);
                        if (count($bits) > 1) {
                            $nodes[] = $bits[1];
                            $words[] = $bits[0];
                        }
                    }
                }

                // process nodes
                $katakanaarray = [];
                $segmentarray = [];
                $nodeindex = -1;
                foreach ($nodes as $n) {
                    $nodeindex++;
                    $analysis = explode(',', $n);
                    if (count($analysis) > 5) {
                        switch ($analysis[0]) {
                            case '記号':
                                $segmentcount = count($segmentarray);
                                if ($segmentcount > 0) {
                                    $segmentarray[$segmentcount - 1] .= $words[$nodeindex];
                                }
                                break;
                            default:
                                $reading = '*';
                                if (count($analysis) > 7) {
                                    $reading = $analysis[7];
                                }
                                if ($reading != '*') {
                                    $katakanaarray[] = $reading;
                                } else if ($analysis[1] == '数') {
                                    // numbers dont get phoneticized
                                    $katakanaarray[] = $words[$nodeindex];
                                } else {
                                    // if we don't have a reading, we just use the word katakanified, fingers crossed
                                    // this occurs for hiragana that does not look like anything e.g びよういんえ
                                    $katakanaarray[] = mb_convert_kana($words[$nodeindex], "C");
                                }
                                $segmentarray[] = $words[$nodeindex];
                        }
                    }
                }
                if ($segmented) {
                    $phonetic = implode(' ', $katakanaarray);
                    $segments = implode(' ', $segmentarray);
                } else {
                    $phonetic = implode('', $katakanaarray);
                    $segments = implode('', $segmentarray);
                }
                // cache results, so the same data coming again returns faster and saves traffic
                $phonesandsegments = [$phonetic, $segments];
                $cache->set($phrasekey, $phonesandsegments);
                break;

            default:
                $phonetic = '';
                $segments = $phrase;
                $phonesandsegments = [$phonetic, $segments];
        }
        return $phonesandsegments;
    }

    // fetch lang server url, services incl. 'transcribe' , 'lm', 'lt', 'spellcheck', 'katakanify'
    public static function fetch_lang_server_url($region, $service = 'transcribe') {
        switch ($region) {
            case 'useast1':
                $ret = 'https://useast.ls.poodll.com/';
                break;
            case 'ningxia':
                $ret = 'https://ningxia.ls.poodll.cn/';
                break;
            default:
                $ret = 'https://' . $region . '.ls.poodll.com/';
        }
        return $ret . $service;
    }

    public static function fetch_options_reportstable() {
        $options = [
            constants::M_USE_DATATABLES => get_string("reporttableajax", constants::M_COMPONENT),
            constants::M_USE_PAGEDTABLES => get_string("reporttablepaged", constants::M_COMPONENT),
        ];
        return $options;
    }

    public static function fetch_options_transcribers() {
        $options = [
            constants::TRANSCRIBER_AUTO => get_string("transcriber_auto", constants::M_COMPONENT),
            constants::TRANSCRIBER_POODLL => get_string("transcriber_poodll", constants::M_COMPONENT),
        ];
        return $options;
    }

    public static function fetch_options_finishscreen() {
        $options = [
            constants::FINISHSCREEN_SIMPLE => get_string("finishscreen_simple", constants::M_COMPONENT),
            constants::FINISHSCREEN_FULL => get_string("finishscreen_full", constants::M_COMPONENT),
            constants::FINISHSCREEN_CUSTOM => get_string("finishscreen_custom", constants::M_COMPONENT),
        ];
        return $options;
    }

    public static function fetch_options_animations() {
        return [
            constants::M_ANIM_FANCY => get_string('anim_fancy', constants::M_COMPONENT),
            constants::M_ANIM_PLAIN => get_string('anim_plain', constants::M_COMPONENT),
        ];
    }

    public static function fetch_options_textprompt() {
        $options = [
            constants::TEXTPROMPT_DOTS => get_string("textprompt_dots", constants::M_COMPONENT),
            constants::TEXTPROMPT_WORDS => get_string("textprompt_words", constants::M_COMPONENT),
        ];
        return $options;
    }

    public static function fetch_options_yesno() {
        $yesnooptions = [1 => get_string('yes'), 0 => get_string('no')];
        return $yesnooptions;
    }

    public static function fetch_options_listenorread() {
        $options = [
            constants::LISTENORREAD_READ => get_string("listenorread_read", constants::M_COMPONENT),
            constants::LISTENORREAD_LISTEN => get_string("listenorread_listen", constants::M_COMPONENT),
            constants::LISTENORREAD_LISTENANDREAD => get_string("listenorread_listenandread", constants::M_COMPONENT),
            constants::LISTENORREAD_IMAGE => get_string("listenorread_image", constants::M_COMPONENT),
        ];
        return $options;
    }


    public static function fetch_pagelayout_options() {
        $options = [
            'incourse' => 'incourse',
            'standard' => 'standard',
            'embedded' => 'embedded',
            'popup' => 'popup',
        ];
        return $options;
    }


    public static function pack_ttspassageopts($data) {
        $opts = new \stdClass();
        // This is probably over caution, but just in case the data comes in wrong, we want to fall back on something
        if (isset($data->{constants::TTSPASSAGEVOICE})) {
            $opts->{constants::TTSPASSAGEVOICE} = $data->{constants::TTSPASSAGEVOICE};
            $opts->{constants::TTSPASSAGESPEED} = $data->{constants::TTSPASSAGESPEED};
        } else {
            $opts->{constants::TTSPASSAGEVOICE} = 'Salli';
            $opts->{constants::TTSPASSAGESPEED} = constants::TTS_NORMAL;
        }
        $optsjson = json_encode($opts);
        return $optsjson;
    }

    public static function unpack_ttspassageopts($data) {
        if (!self::is_json($data->{constants::TTSPASSAGEOPTS})) {
            return $data;
        }
        $opts = json_decode($data->{constants::TTSPASSAGEOPTS});

        // Overcaution follows ....
        if (isset($opts->{constants::TTSPASSAGESPEED})) {
            $data->{constants::TTSPASSAGESPEED} = $opts->{constants::TTSPASSAGESPEED};
        } else {
            $data->{constants::TTSPASSAGESPEED} = false;
        }
        if (isset($opts->{constants::TTSPASSAGEVOICE})) {
            $data->{constants::TTSPASSAGEVOICE} = $opts->{constants::TTSPASSAGEVOICE};
        } else {
            $data->{constants::TTSPASSAGEVOICE} = "Salli";
        }

        return $data;
    }
    /**
     * Read a reading passage glossary written as lines: "term|definition" or "term|definition|other forms",
     * with the other forms (other spellings that show the same entry) separated by commas.
     *
     * Lines with no term or no definition are skipped, and a term listed twice keeps its first entry.
     *
     * @param string|array|null $raw the lines, as text or as an array of lines
     * @return array of ['term' => string, 'definition' => string, 'forms' => string[]]
     */
    public static function parse_readingpassage_glossary($raw): array {
        if (is_array($raw) || is_object($raw)) {
            $raw = implode("\n", array_map('strval', (array) $raw));
        }
        $entries = [];
        $seen = [];
        foreach (preg_split('/\R/u', (string) $raw) as $line) {
            $parts = explode('|', $line);
            $term = self::super_trim(strip_tags($parts[0]));
            $forms = [];
            if (count($parts) >= 3) {
                $forms = self::clean_readingpassage_forms(explode(',', array_pop($parts)), $term);
            }
            $definition = self::super_trim(strip_tags(implode('|', array_slice($parts, 1))));
            if ($term === '' || $definition === '') {
                continue;
            }
            $key = \core_text::strtolower($term);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $entries[] = ['term' => $term, 'definition' => $definition, 'forms' => $forms];
            if (count($entries) >= constants::READINGPASSAGE_MAXGLOSSARY) {
                break;
            }
        }
        return $entries;
    }

    /**
     * Tidy the other forms of a glossary term: no tags, no empty ones, no repeats and not the term itself.
     *
     * @param array $forms the forms as given
     * @param string $term the term they belong to
     * @return string[]
     */
    protected static function clean_readingpassage_forms(array $forms, string $term): array {
        $clean = [];
        $seen = [\core_text::strtolower($term) => true];
        foreach ($forms as $form) {
            if (!is_scalar($form)) {
                continue;
            }
            $form = self::super_trim(strip_tags((string) $form));
            $key = \core_text::strtolower($form);
            if ($form === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $clean[] = $form;
        }
        return $clean;
    }

    /**
     * Write reading passage glossary entries as lines, the way parse_readingpassage_glossary() reads them.
     *
     * @param array $entries of ['term' => string, 'definition' => string, 'forms' => string[]]
     * @return string one entry per line
     */
    public static function readingpassage_glossary_lines(array $entries): string {
        $lines = [];
        foreach ($entries as $entry) {
            $line = $entry['term'] . '|' . $entry['definition'];
            if (!empty($entry['forms'])) {
                $line .= '|' . implode(', ', $entry['forms']);
            } else if (strpos($entry['definition'], '|') !== false) {
                // The last pipe of a line with two or more starts the other forms, so say there are none.
                $line .= '|';
            }
            $lines[] = $line;
        }
        return implode(PHP_EOL, $lines);
    }

    /**
     * A reading passage as HTML. Editor content is stored as HTML, but imported content may be plain text:
     * blank lines are then paragraph breaks (the paragraph numbers need real paragraphs) and other line
     * ends are line breaks.
     *
     * @param string $passage the passage as stored
     * @return string HTML
     */
    public static function readingpassage_html(string $passage): string {
        if (preg_match('~<(p|br|div|h[1-6]|ul|ol|li|blockquote|table)\b~i', $passage)) {
            return $passage;
        }
        $paragraphs = preg_split('/\R\s*\R/u', trim($passage), -1, PREG_SPLIT_NO_EMPTY);
        return implode('', array_map(function ($paragraph) {
            return '<p>' . nl2br(trim($paragraph)) . '</p>';
        }, $paragraphs));
    }

    /**
     * The reading passage glossary entries stored in an item's packed options.
     *
     * @param \stdClass $itemrecord the item's row
     * @return array of ['term' => string, 'definition' => string, 'forms' => string[]]
     */
    public static function get_readingpassage_glossary($itemrecord): array {
        $packed = $itemrecord->{constants::READINGPASSAGEOPTS} ?? null;
        if (empty($packed) || !self::is_json($packed)) {
            return [];
        }
        $opts = json_decode($packed);
        if (!is_object($opts) || empty($opts->glossary) || !is_array($opts->glossary)) {
            return [];
        }
        $entries = [];
        foreach ($opts->glossary as $entry) {
            $term = self::super_trim((string) ($entry->term ?? ''));
            $definition = self::super_trim((string) ($entry->definition ?? ''));
            if ($term === '' || $definition === '') {
                continue;
            }
            $forms = self::clean_readingpassage_forms((array) ($entry->forms ?? []), $term);
            $entries[] = ['term' => $term, 'definition' => $definition, 'forms' => $forms];
        }
        return $entries;
    }

    /**
     * Pack the reading passage options (glossary, height, paragraph numbers, mark all) into JSON for the DB.
     * Options that are not set get their defaults.
     *
     * @param \stdClass $data holds the unpacked options (see unpack_readingpassageopts())
     * @return string JSON
     */
    public static function pack_readingpassageopts($data) {
        $opts = new \stdClass();
        $opts->glossary = self::parse_readingpassage_glossary($data->{constants::READINGPASSAGEGLOSSARY} ?? '');
        $height = $data->{constants::READINGPASSAGEHEIGHT} ?? null;
        if ($height === null || $height === '' || !is_numeric($height)) {
            $height = constants::READINGPASSAGE_DEFAULTHEIGHT;
        }
        $height = (int) $height;
        if ($height > 0) {
            $height = max(constants::READINGPASSAGE_MINHEIGHT, $height);
        } else {
            $height = 0;
        }
        $opts->height = $height;
        $opts->paranumbers = empty($data->{constants::READINGPASSAGEPARANUMBERS}) ? 0 : 1;
        $markall = $data->{constants::READINGPASSAGEMARKALL} ?? 1;
        $opts->markall = empty($markall) ? 0 : 1;
        return json_encode($opts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Unpack the reading passage options onto the record, one property per option. Unlike the TTS passage,
     * this always sets every option (the defaults when nothing is stored), so that an export can tell a
     * default from a set value.
     *
     * @param \stdClass $data the item's row, or form data made from it
     * @return \stdClass the same object, with the options set
     */
    public static function unpack_readingpassageopts($data) {
        $opts = null;
        $packed = $data->{constants::READINGPASSAGEOPTS} ?? null;
        if (!empty($packed) && self::is_json($packed)) {
            $opts = json_decode($packed);
        }
        if (!is_object($opts)) {
            $opts = new \stdClass();
        }
        $glossary = self::readingpassage_glossary_lines(self::get_readingpassage_glossary($data));
        // An empty glossary is null, the "nothing here" that an export of a list of lines expects.
        $data->{constants::READINGPASSAGEGLOSSARY} = $glossary === '' ? null : $glossary;
        $data->{constants::READINGPASSAGEHEIGHT} = isset($opts->height)
            ? (int) $opts->height : constants::READINGPASSAGE_DEFAULTHEIGHT;
        $data->{constants::READINGPASSAGEPARANUMBERS} = empty($opts->paranumbers) ? 0 : 1;
        $data->{constants::READINGPASSAGEMARKALL} = (isset($opts->markall) && empty($opts->markall)) ? 0 : 1;
        return $data;
    }

    public static function pack_ttsdialogopts($data) {
        $opts = new \stdClass();
        // more overcaution
        if (isset($data->{constants::TTSDIALOGVISIBLE})) {
            $opts->{constants::TTSDIALOGVISIBLE} = $data->{constants::TTSDIALOGVISIBLE};
        } else {
            $opts->{constants::TTSDIALOGVISIBLE} = false;
        }
        // loop through A,B and C slots and put the data together
        $voiceslots = [constants::TTSDIALOGVOICEA, constants::TTSDIALOGVOICEB, constants::TTSDIALOGVOICEC];
        foreach ($voiceslots as $slot) {
            if (isset($data->{$slot})) {
                $opts->{$slot} = $data->{$slot};
            } else {
                $opts->{$slot} = "Salli";
            }
        }

        // Speaker labels. Store blank when not set; a blank label falls back to the
        // speakera/b/c language string at display time.
        $labelslots = [constants::TTSDIALOGLABELA, constants::TTSDIALOGLABELB, constants::TTSDIALOGLABELC];
        foreach ($labelslots as $slot) {
            $opts->{$slot} = isset($data->{$slot}) ? trim($data->{$slot}) : '';
        }

        $optsjson = json_encode($opts);
        return $optsjson;
    }
    public static function unpack_ttsdialogopts($data) {
        if (!self::is_json($data->{constants::TTSDIALOGOPTS})) {
            return $data;
        }
        // more overcaution
        $opts = json_decode($data->{constants::TTSDIALOGOPTS});
        if (isset($opts->{constants::TTSDIALOGVISIBLE})) {
            $data->{constants::TTSDIALOGVISIBLE} = $opts->{constants::TTSDIALOGVISIBLE};
        } else {
            $data->{constants::TTSDIALOGVISIBLE} = false;
        }

        // loop through A,B and C slots and put the data together
        $voiceslots = [constants::TTSDIALOGVOICEA, constants::TTSDIALOGVOICEB, constants::TTSDIALOGVOICEC];
        foreach ($voiceslots as $slot) {
            if (isset($opts->{$slot})) {
                $data->{$slot} = $opts->{$slot};
            } else {
                $data->{$slot} = "Salli";
            }
        }

        // Speaker labels (may be absent on older records; default to blank).
        $labelslots = [constants::TTSDIALOGLABELA, constants::TTSDIALOGLABELB, constants::TTSDIALOGLABELC];
        foreach ($labelslots as $slot) {
            $data->{$slot} = isset($opts->{$slot}) ? $opts->{$slot} : '';
        }

        return $data;
    }

    public static function split_into_words($thetext) {
        $thetext = preg_replace('/\s+/', ' ', trim($thetext));
        if ($thetext == '') {
            return [];
        }
        return explode(' ', $thetext);
    }

    public static function split_into_sentences($thetext, $withlinebreaks = false) {

        // In TTS passage and maybe other places we want to keep the line breaks.
        if ($withlinebreaks) {
            $thetext = preg_replace('/[^\S\r\n]+/', ' ', self::super_trim($thetext));
            if ($thetext == '') {
                return [];
            }
            preg_match_all('/([^\r\n\.!\?]+[\.!\?"\']+)|([^\r\n\.!\?"\']+$)|([\r\n]+)/', $thetext, $matches);
            return $matches[0];
        } else {
            $thetext = preg_replace('/\s+/', ' ', self::super_trim($thetext));
            if ($thetext == '') {
                return [];
            }
            preg_match_all('/([^\.!\?]+[\.!\?"\']+)|([^\.!\?"\']+$)/', $thetext, $matches);
            return array_filter($matches[0], function ($sentence) {
                return trim($sentence) !== '';
            });
        }
    }

    /**
     * Whether a TTS voice suits a lesson's TTS language: it is one of that language's voices, or of the same
     * language in another region (an en-GB voice suits an en-US lesson). A voice code we do not know, and a
     * lesson language with no voice list, are given the benefit of the doubt.
     *
     * @param string|null $voicecode the stored voice code
     * @param string|null $langcode the lesson's TTS language, e.g. en-US
     * @return bool
     */
    public static function voice_fits_language($voicecode, $langcode): bool {
        $voicecode = (string) $voicecode;
        $langcode = (string) $langcode;
        if ($voicecode === '' || !isset(constants::ALL_VOICES[$langcode])) {
            return true;
        }
        $base = strtolower(strtok($langcode, '-_'));
        $known = false;
        foreach (constants::ALL_VOICES as $lang => $langvoices) {
            if (!isset($langvoices[$voicecode])) {
                continue;
            }
            $known = true;
            if (strtolower(strtok((string) $lang, '-_')) === $base) {
                return true;
            }
        }
        return !$known;
    }

    public static function fetch_auto_voice($langcode) {
        $showall = false;
        $voices = self::get_tts_voices($langcode, $showall);
        $autoindex = array_rand($voices);
        return $voices[$autoindex];
    }

    // can speak neural?
    public static function can_speak_neural($voice, $region) {
        // check if the region is supported
        switch ($region) {
            case "useast1":
            case "tokyo":
            case "sydney":
            case "dublin":
            case "ottawa":
            case "capetown":
            case "frankfurt":
            case "london":
            case "singapore":
            case "mumbai":
                // ok
                break;
            default:
                return false;
        }

        // check if the voice is supported
        if (in_array($voice, constants::M_NEURALVOICES)) {
            return true;
        } else {
            return false;
        }
    }

    public static function get_relevance_options() {
        $ret = [
            constants::RELEVANCETYPE_NONE => get_string('relevancetype_none', constants::M_COMPONENT),
            constants::RELEVANCETYPE_QUESTION => get_string('relevancetype_question', constants::M_COMPONENT),
            constants::RELEVANCETYPE_MODELANSWER => get_string('relevancetype_modelanswer', constants::M_COMPONENT),
        ];
        return $ret;
    }

    public static function get_tts_options($nossml = false, $nottsoption = false) {
        $ret = [
            constants::TTS_NORMAL => get_string('ttsnormal', constants::M_COMPONENT),
            constants::TTS_SLOW => get_string('ttsslow', constants::M_COMPONENT),
            constants::TTS_VERYSLOW => get_string('ttsveryslow', constants::M_COMPONENT),
        ];
        if (!$nossml) {
            $ret += [constants::TTS_SSML => get_string('ttsssml', constants::M_COMPONENT)];
        }
        if ($nottsoption) {
            $ret += [constants::TTS_NOTTS => get_string('tts_notts', constants::M_COMPONENT)];
        }
        return $ret;
    }

    public static function get_tts_voices($langcode, $showall, $region = 'useast1') {
        switch ($region) {
            case "ningxia":
                $alllang = constants::ALL_VOICES_NINGXIA;
                break;
            case "useast1":
            case "tokyo":
            case "sydney":
            case "dublin":
            case "ottawa":
            case "capetown":
            case "frankfurt":
            case "london":
            case "singapore":
            case "mumbai":
            default:
                $alllang = constants::ALL_VOICES;
        }

        if (array_key_exists($langcode, $alllang) && !$showall) {
            return $alllang[$langcode];
        } else if ($showall) {
            $usearray = [];

            // add current language first (in some cases there is no TTS for the lang)
            if (isset($alllang[$langcode])) {
                foreach ($alllang[$langcode] as $v => $thevoice) {
                    $neuraltag = in_array($v, constants::M_NEURALVOICES) ? ' (+)' : '';
                    $usearray[$v] = get_string(strtolower($langcode), constants::M_COMPONENT) . ': ' . $thevoice . $neuraltag;
                }
            }
            // then all the rest
            foreach ($alllang as $lang => $voices) {
                if ($lang == $langcode) {
                    continue;
                }
                foreach ($voices as $v => $thevoice) {
                    $neuraltag = in_array($v, constants::M_NEURALVOICES) ? ' (+)' : '';
                    $usearray[$v] = get_string(strtolower($lang), constants::M_COMPONENT) . ': ' . $thevoice . $neuraltag;
                }
            }
            return $usearray;
        } else {
            return $alllang[constants::M_LANG_ENUS];
        }
    }

    public static function get_nice_voices($ttslanguage, $region) {
        // Get all the best voices (neural/whisper/azure)
        $langvoices = self::get_tts_voices($ttslanguage, false, $region);
        $nicevoices = [];
        foreach ($langvoices as $voicekey => $voice) {
            if (
                strpos($voicekey, 'Whisper') !== false ||
                strpos($voicekey, 'Azure') !== false ||
                in_array($voicekey, constants::M_NEURALVOICES)
            ) {
                $nicevoices[$voicekey] = $voice;
            }
        }
        if (count($nicevoices) == 0) {
            // If we have no nice voices, all the voices are nice voices.
            $nicevoices = $langvoices;
        }
        return $nicevoices;
    }

    public static function get_lang_options() {
        return [
            constants::M_LANG_ARAE => get_string('ar-ae', constants::M_COMPONENT),
            constants::M_LANG_ARSA => get_string('ar-sa', constants::M_COMPONENT),
            constants::M_LANG_EUES => get_string('eu-es', constants::M_COMPONENT),
            constants::M_LANG_BGBG => get_string('bg-bg', constants::M_COMPONENT),
            constants::M_LANG_HRHR => get_string('hr-hr', constants::M_COMPONENT),
            constants::M_LANG_ZHCN => get_string('zh-cn', constants::M_COMPONENT),
            constants::M_LANG_CSCZ => get_string('cs-cz', constants::M_COMPONENT),
            constants::M_LANG_DADK => get_string('da-dk', constants::M_COMPONENT),
            constants::M_LANG_NLNL => get_string('nl-nl', constants::M_COMPONENT),
            constants::M_LANG_NLBE => get_string('nl-be', constants::M_COMPONENT),
            constants::M_LANG_ENUS => get_string('en-us', constants::M_COMPONENT),
            constants::M_LANG_ENGB => get_string('en-gb', constants::M_COMPONENT),
            constants::M_LANG_ENAU => get_string('en-au', constants::M_COMPONENT),
            constants::M_LANG_ENNZ => get_string('en-nz', constants::M_COMPONENT),
            constants::M_LANG_ENZA => get_string('en-za', constants::M_COMPONENT),
            constants::M_LANG_ENIN => get_string('en-in', constants::M_COMPONENT),
            constants::M_LANG_ENIE => get_string('en-ie', constants::M_COMPONENT),
            constants::M_LANG_ENWL => get_string('en-wl', constants::M_COMPONENT),
            constants::M_LANG_ENAB => get_string('en-ab', constants::M_COMPONENT),
            constants::M_LANG_FILPH => get_string('fil-ph', constants::M_COMPONENT),
            constants::M_LANG_FIFI => get_string('fi-fi', constants::M_COMPONENT),
            constants::M_LANG_FRCA => get_string('fr-ca', constants::M_COMPONENT),
            constants::M_LANG_FRFR => get_string('fr-fr', constants::M_COMPONENT),
            constants::M_LANG_DEDE => get_string('de-de', constants::M_COMPONENT),
            constants::M_LANG_DEAT => get_string('de-at', constants::M_COMPONENT),
            constants::M_LANG_DECH => get_string('de-ch', constants::M_COMPONENT),
            constants::M_LANG_HIIN => get_string('hi-in', constants::M_COMPONENT),
            constants::M_LANG_ELGR => get_string('el-gr', constants::M_COMPONENT),
            constants::M_LANG_HEIL => get_string('he-il', constants::M_COMPONENT),
            constants::M_LANG_HUHU => get_string('hu-hu', constants::M_COMPONENT),
            constants::M_LANG_IDID => get_string('id-id', constants::M_COMPONENT),
            constants::M_LANG_ISIS => get_string('is-is', constants::M_COMPONENT),
            constants::M_LANG_ITIT => get_string('it-it', constants::M_COMPONENT),
            constants::M_LANG_JAJP => get_string('ja-jp', constants::M_COMPONENT),
            constants::M_LANG_KOKR => get_string('ko-kr', constants::M_COMPONENT),
            constants::M_LANG_LTLT => get_string('lt-lt', constants::M_COMPONENT),
            constants::M_LANG_LVLV => get_string('lv-lv', constants::M_COMPONENT),
            constants::M_LANG_MINZ => get_string('mi-nz', constants::M_COMPONENT),
            constants::M_LANG_MSMY => get_string('ms-my', constants::M_COMPONENT),
            constants::M_LANG_MKMK => get_string('mk-mk', constants::M_COMPONENT),
            constants::M_LANG_NONO => get_string('no-no', constants::M_COMPONENT),
            constants::M_LANG_PSAF => get_string('ps-af', constants::M_COMPONENT),
            constants::M_LANG_PLPL => get_string('pl-pl', constants::M_COMPONENT),
            constants::M_LANG_FAIR => get_string('fa-ir', constants::M_COMPONENT),
            constants::M_LANG_PTBR => get_string('pt-br', constants::M_COMPONENT),
            constants::M_LANG_PTPT => get_string('pt-pt', constants::M_COMPONENT),
            constants::M_LANG_RORO => get_string('ro-ro', constants::M_COMPONENT),
            constants::M_LANG_RURU => get_string('ru-ru', constants::M_COMPONENT),
            constants::M_LANG_SOSO => get_string('so-so', constants::M_COMPONENT),
            constants::M_LANG_ESUS => get_string('es-us', constants::M_COMPONENT),
            constants::M_LANG_ESES => get_string('es-es', constants::M_COMPONENT),
            constants::M_LANG_SKSK => get_string('sk-sk', constants::M_COMPONENT),
            constants::M_LANG_SLSI => get_string('sl-si', constants::M_COMPONENT),
            constants::M_LANG_SRRS => get_string('sr-rs', constants::M_COMPONENT),
            constants::M_LANG_SVSE => get_string('sv-se', constants::M_COMPONENT),
            constants::M_LANG_TAIN => get_string('ta-in', constants::M_COMPONENT),
            constants::M_LANG_TEIN => get_string('te-in', constants::M_COMPONENT),
            constants::M_LANG_TRTR => get_string('tr-tr', constants::M_COMPONENT),
            constants::M_LANG_UKUA => get_string('uk-ua', constants::M_COMPONENT),
            constants::M_LANG_VIVN => get_string('vi-vn', constants::M_COMPONENT),

        ];
    }

    /**
     * Languages a learner can pick as their first language.
     *
     * This is the taught-language list plus languages we can only translate into, not teach in.
     * They are kept out of get_lang_options() because that list also drives the TTS voice pickers,
     * the speech tester and the item forms, where a language with no voices does not belong.
     *
     * @return array of language code => display name
     */
    public static function get_nativelang_options() {
        $langs = [];
        // Walk the taught languages so the extra ones can be slotted into alphabetical order,
        // rather than landing at the end of the list where nobody would look for them.
        foreach (self::get_lang_options() as $langcode => $langname) {
            $langs[$langcode] = $langname;
            // No TTS or speech recognition for these, so they are offered as a first language only.
            if ($langcode === constants::M_LANG_TEIN) {
                $langs[constants::M_LANG_TIER] = get_string('ti-er', constants::M_COMPONENT);
            }
            if ($langcode === constants::M_LANG_ZHCN) {
                $langs[constants::M_LANG_ZHTW] = get_string('zh-tw', constants::M_COMPONENT);
            }
        }
        return $langs;
    }

    /**
     * The language to ask AI to write feedback in, for use inside a prompt.
     *
     * Some schools do not want the learner's first language used, so they set it to the target
     * language. Feedback is then in the language being learned, so we ask for an easy version of it
     * that the learner can follow. Only use this for prompt text: translation, RTL checks and anything
     * that maps a language code to a name need the plain code.
     *
     * @param string $nativelang the learner's native language code, '' or '0' if not set
     * @param string $targetlang the language the lesson teaches
     * @return string the native language code, or "easy <targetlang>" if both are the same language
     *                or the native language is not set
     */
    public static function fetch_feedback_language($nativelang, $targetlang) {
        $nativelang = (string) $nativelang;
        $targetlang = (string) $targetlang;
        if ($targetlang === '') {
            return $nativelang;
        }
        // The '0' value is the "--" option: no native language, so we use the target language.
        if ($nativelang === '' || $nativelang === '0') {
            return 'easy ' . $targetlang;
        }
        // Compare the base language, so that en-GB and en-US count as the same.
        $basenative = strtolower(explode('-', $nativelang)[0]);
        $basetarget = strtolower(explode('-', $targetlang)[0]);
        if ($basenative === $basetarget) {
            return 'easy ' . $targetlang;
        }
        return $nativelang;
    }

    public static function has_compact_layout($langcode) {
        return array_key_exists($langcode, constants::KEYBOARD_LAYOUT_COMPACT);
    }

    public static function get_compact_keys($langcode) {
        if (self::has_compact_layout($langcode)) {
            return constants::KEYBOARD_LAYOUT_COMPACT[$langcode];
        }
        return '';
    }

    public static function get_shortlang_options() {
        // return an array of short language codes and the most common 4 letter lang codes for each
        // we need this mainly for matching moodle lang codes to minilesson lang codes
        return [
            'ar' => constants::M_LANG_ARAE,
            'eu' => constants::M_LANG_EUES,
            'bg' => constants::M_LANG_BGBG,
            'hr' => constants::M_LANG_HRHR,
            'zh' => constants::M_LANG_ZHCN,
            'zh_tw' => constants::M_LANG_ZHTW,
            'cs' => constants::M_LANG_CSCZ,
            'da' => constants::M_LANG_DADK,
            'nl' => constants::M_LANG_NLNL,
            'en' => constants::M_LANG_ENUS,
            'fi' => constants::M_LANG_FIFI,
            'fr' => constants::M_LANG_FRFR,
            'de' => constants::M_LANG_DEDE,
            'hi' => constants::M_LANG_HIIN,
            'el' => constants::M_LANG_ELGR,
            'he' => constants::M_LANG_HEIL,
            'hu' => constants::M_LANG_HUHU,
            'id' => constants::M_LANG_IDID,
            'is' => constants::M_LANG_ISIS,
            'it' => constants::M_LANG_ITIT,
            'ja' => constants::M_LANG_JAJP,
            'ko' => constants::M_LANG_KOKR,
            'lt' => constants::M_LANG_LTLT,
            'lv' => constants::M_LANG_LVLV,
            'ms' => constants::M_LANG_MSMY,
            'mk' => constants::M_LANG_MKMK,
            'no' => constants::M_LANG_NONO,
            'pl' => constants::M_LANG_PLPL,
            'pt' => constants::M_LANG_PTBR,
            'ro' => constants::M_LANG_RORO,
            'ru' => constants::M_LANG_RURU,
            'es' => constants::M_LANG_ESES,
            'sv' => constants::M_LANG_SVSE,
            'tr' => constants::M_LANG_TRTR,
            'vi' => constants::M_LANG_VIVN,
            'uk' => constants::M_LANG_UKUA,
            'so' => constants::M_LANG_SOSO,
            'ti' => constants::M_LANG_TIER,
        ];
    }

    public static function get_prompttype_options() {
        return [
            constants::M_PROMPT_SEPARATE => get_string('prompt-separate', constants::M_COMPONENT),
            constants::M_PROMPT_RICHTEXT => get_string('prompt-richtext', constants::M_COMPONENT),
        ];
    }

    public static function get_containerwidth_options() {
        return [
            constants::M_CONTWIDTH_COMPACT => get_string('contwidth-compact', constants::M_COMPONENT),
            constants::M_CONTWIDTH_WIDE => get_string('contwidth-wide', constants::M_COMPONENT),
            constants::M_CONTWIDTH_FULL => get_string('contwidth-full', constants::M_COMPONENT),
        ];
    }

    /**
     * Options for where the next page button sits under each item.
     *
     * @return array position key => display name
     */
    public static function get_nextbuttonalign_options() {
        return [
            constants::M_NEXTBUTTON_DEFAULT => get_string('nextbuttonalign-default', constants::M_COMPONENT),
            constants::M_NEXTBUTTON_CENTER => get_string('nextbuttonalign-center', constants::M_COMPONENT),
        ];
    }

    public static function add_mform_elements($mform, $context, $cmid, $setuptab = false) {
        global $CFG, $COURSE;
        $dateoptions = ['optional' => true];
        $config = get_config(constants::M_COMPONENT);

        // if this is setup tab we need to add a field to tell it the id of the activity
        if ($setuptab) {
            $mform->addElement('hidden', 'n');
            $mform->setType('n', PARAM_INT);
        }

        // -------------------------------------------------------------------------------
        // Adding the "general" fieldset, where all the common settings are showed
        $mform->addElement('header', 'general', get_string('general', 'form'));

        // Adding the standard "name" field
        $mform->addElement('text', 'name', get_string('minilessonname', constants::M_COMPONENT), ['size' => '64']);
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEAN);
        }
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'minilessonname', constants::M_COMPONENT);

        // Adding the standard "intro" and "introformat" fields
        // we do not support this in tabs
        if (!$setuptab) {
            $label = get_string('moduleintro');
            $mform->addElement('editor', 'introeditor', $label, ['rows' => 10], [
                'maxfiles' => EDITOR_UNLIMITED_FILES,
                'noclean' => true,
                'context' => $context,
                'subdirs' => true,
            ]);
            $mform->setType('introeditor', PARAM_RAW); // no XSS prevention here, users must be trusted
            $mform->addElement('advcheckbox', 'showdescription', get_string('showdescription'));
            $mform->addHelpButton('showdescription', 'showdescription');
        }

        // page layout options
        $layoutoptions = self::fetch_pagelayout_options();
        $mform->addElement('select', 'pagelayout', get_string('pagelayout', constants::M_COMPONENT), $layoutoptions);
        $mform->setDefault('pagelayout', 'incourse');

        // time target
        $mform->addElement('hidden', 'timelimit', 0);
        $mform->setType('timelimit', PARAM_INT);

        /*
         * Later can add a proper time limit
                $timelimit_options = \mod_minilesson\utils::get_timelimit_options();
                $mform->addElement('select', 'timelimit', get_string('timelimit', constants::M_COMPONENT),
                    $timelimit_options);
                $mform->setDefault('timelimit',60);
        */

        // add other editors
        // could add files but need the context/mod info. So for now just rich text
        $config = get_config(constants::M_COMPONENT);

        // The passage
        // $edfileoptions = minilesson_editor_with_files_options($this->context);
        $ednofileoptions = minilesson_editor_no_files_options($context);
        $opts = ['rows' => '15', 'columns' => '80'];

        // welcome message [just kept cos its a pain in the butt to do this again from scratch if we ever do]
        /*
        $opts = array('rows'=>'6', 'columns'=>'80');
        $mform->addElement('editor','welcome_editor',get_string('welcomelabel',constants::M_COMPONENT),$opts, $ednofileoptions);
        $mform->setDefault('welcome_editor',array('text'=>$config->defaultwelcome, 'format'=>FORMAT_MOODLE));
        $mform->setType('welcome_editor',PARAM_RAW);
        */

        // showq titles
        $yesnooptions = [1 => get_string('yes'), 0 => get_string('no')];
        $mform->addElement('select', 'showqtitles', get_string('showqtitles', constants::M_COMPONENT), $yesnooptions);
        $mform->setDefault('showqtitles', 0);

        // Show item review.
        $mform->addElement('select', 'showitemreview', get_string('showitemreview', constants::M_COMPONENT), $yesnooptions);
        $mform->addHelpButton('showitemreview', 'showitemreview', constants::M_COMPONENT);
        $mform->setDefault('showitemreview', $config->showitemreview);

        // Attempts
        $attemptoptions = [
            0 => get_string('unlimited', constants::M_COMPONENT),
            1 => '1',
            2 => '2',
            3 => '3',
            4 => '4',
            5 => '5',
        ];
        $mform->addElement('select', 'maxattempts', get_string('maxattempts', constants::M_COMPONENT), $attemptoptions);

        // tts options
        $langoptions = self::get_lang_options();
        $mform->addElement('select', 'ttslanguage', get_string('ttslanguage', constants::M_COMPONENT), $langoptions);
        $mform->setDefault('ttslanguage', $config->ttslanguage);

        // Transcriber.
        $toptions = self::fetch_options_transcribers();
        $mform->addElement(
            'select',
            'transcriber',
            get_string('transcriber', constants::M_COMPONENT),
            $toptions,
            $config->transcriber
        );

        // Region.
        $regionoptions = self::get_region_options();
        $mform->addElement('select', 'region', get_string('awsregion', constants::M_COMPONENT), $regionoptions);
        $mform->setDefault('region', $config->awsregion);

        // Prompt types.
        $prompttypes = self::get_prompttype_options();
        $mform->addElement('select', 'richtextprompt', get_string('prompttype', constants::M_COMPONENT), $prompttypes);
        $mform->addHelpButton('richtextprompt', 'prompttype', constants::M_COMPONENT);
        $mform->setDefault('richtextprompt', $config->prompttype);

        // Native lang options.
        $langoptions = [0 => '--'] + self::get_nativelang_options();
        $mform->addElement('select', 'nativelang', get_string('nativelang', constants::M_COMPONENT), $langoptions);
        $mform->setType('nativelang', PARAM_TEXT);
        $mform->addHelpButton('nativelang', 'nativelang', constants::M_COMPONENT);
        $mform->setDefault('nativelang', $config->nativelang);

        // Native language features: the translate button, local translations and the learner's own native language.
        $mform->addElement(
            'selectyesno',
            'nativetranslation',
            get_string('nativetranslation', constants::M_COMPONENT)
        );
        $mform->setType('nativetranslation', PARAM_INT);
        $mform->addHelpButton('nativetranslation', 'nativetranslation', constants::M_COMPONENT);
        $mform->setDefault('nativetranslation', $config->nativetranslation);

        // Allow continue attempts.
        $mform->addElement('selectyesno', 'allowcontinueattempts', get_string('allowcontinueattempts', constants::M_COMPONENT));
        $mform->setType('allowcontinueattempts', PARAM_INT);
        $mform->addHelpButton('allowcontinueattempts', 'allowcontinueattempts', constants::M_COMPONENT);
        $mform->setDefault('allowcontinueattempts', $config->allowcontinueattempts);

        // Item retry from the finish page.
        $mform->addElement('selectyesno', 'itemretry', get_string('itemretry', constants::M_COMPONENT));
        $mform->setType('itemretry', PARAM_INT);
        $mform->addHelpButton('itemretry', 'itemretry', constants::M_COMPONENT);
        $mform->setDefault('itemretry', $config->itemretry ?? 1);

        // Advanced
        $name = 'advanced';
        $label = get_string($name, 'minilesson');
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, false);

        // Adding the lessonfont field
        $mform->addElement('text', 'lessonfont', get_string('lessonfont', constants::M_COMPONENT), ['size' => '64']);
        $mform->addHelpButton('lessonfont', 'lessonfont', constants::M_COMPONENT);
        $mform->setType('lessonfont', PARAM_TEXT);

        // Add csskey
        $mform->addElement('text', 'csskey', get_string('csskey', constants::M_COMPONENT), ['size' => '8']);
        $mform->setType('csskey', PARAM_TEXT);
        $mform->setDefault('csskey', '');
        $mform->addHelpButton('csskey', 'csskey', constants::M_COMPONENT);

        // Add passagekey
        $mform->addElement('text', 'lessonkey', get_string('lessonkey', constants::M_COMPONENT), ['size' => '8']);
        $mform->setType('lessonkey', PARAM_TEXT);
        $mform->setDefault('lessonkey', '');
        $mform->addHelpButton('lessonkey', 'lessonkey', constants::M_COMPONENT);

        // container width
        $widthoptions = self::get_containerwidth_options();
        $mform->addElement('select', 'containerwidth', get_string('containerwidth', constants::M_COMPONENT), $widthoptions);
        $mform->addHelpButton('containerwidth', 'containerwidth', constants::M_COMPONENT);
        $mform->setDefault('containerwidth', $config->containerwidth);

        // Next button alignment.
        $alignoptions = self::get_nextbuttonalign_options();
        $mform->addElement('select', 'nextbuttonalign', get_string('nextbuttonalign', constants::M_COMPONENT), $alignoptions);
        $mform->addHelpButton('nextbuttonalign', 'nextbuttonalign', constants::M_COMPONENT);
        $mform->setDefault('nextbuttonalign', $config->nextbuttonalign ?? constants::M_NEXTBUTTON_DEFAULT);

        // finishscreen
        $screenoptions = self::fetch_options_finishscreen();
        $mform->addElement('select', 'finishscreen', get_string('finishscreen', constants::M_COMPONENT), $screenoptions);
        $mform->addHelpButton('finishscreen', 'finishscreen', constants::M_COMPONENT);
        $mform->setDefault('finishscreen', $config->finishscreen);

        // custom finish screen
        $mform->addElement('textarea', 'finishscreencustom', get_string('finishscreencustom', constants::M_COMPONENT), ['wrap' => 'virtual', 'style' => 'width: 100%;']);
        $mform->addHelpButton('finishscreencustom', 'finishscreencustom', constants::M_COMPONENT);
        $mform->setType('finishscreencustom', PARAM_RAW);
        $mform->HideIf('finishscreencustom', 'finishscreen', 'neq', constants::FINISHSCREEN_CUSTOM);
        $mform->setDefault('finishscreencustom', $config->finishscreencustom);

        // activity opens closes
        $name = 'activityopenscloses';
        $label = get_string($name, 'minilesson');
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, false);
        // -----------------------------------------------------------------------------

        $name = 'viewstart';
        $label = get_string($name, "minilesson");
        $mform->addElement('date_time_selector', $name, $label, $dateoptions);
        $mform->addHelpButton($name, $name, constants::M_COMPONENT);

        $name = 'viewend';
        $label = get_string($name, "minilesson");
        $mform->addElement('date_time_selector', $name, $label, $dateoptions);
        $mform->addHelpButton($name, $name, constants::M_COMPONENT);

        // Post attempt
        // Get the modules.
        if (!$setuptab) {
            if ($mods = get_course_mods($COURSE->id)) {
                $mform->addElement('header', 'postattemptheader', get_string('postattemptheader', constants::M_COMPONENT));

                $modinstances = [];
                foreach ($mods as $mod) {
                    // Get the module name and then store it in a new array.
                    if ($module = get_coursemodule_from_instance($mod->modname, $mod->instance, $COURSE->id)) {
                        // Exclude this MiniLesson activity (if it's already been saved.)
                        if (!$cmid || $cmid != $mod->id) {
                            $modinstances[$mod->id] = $mod->modname . ' - ' . $module->name;
                        }
                    }
                }
                asort($modinstances); // Sort by module name.
                $modinstances = [0 => get_string('none')] + $modinstances;

                $mform->addElement('select', 'activitylink', get_string('activitylink', 'lesson'), $modinstances);
                $mform->addHelpButton('activitylink', 'activitylink', 'lesson');
                $mform->setDefault('activitylink', 0);
            }
        }
    } //end of add_mform_elements

    public static function prepare_file_and_json_stuff($moduleinstance, $modulecontext) {

        $ednofileoptions = minilesson_editor_no_files_options($modulecontext);
        $editors = minilesson_get_editornames();

        $itemid = 0;
        foreach ($editors as $editor) {
            $moduleinstance = file_prepare_standard_editor((object) $moduleinstance, $editor, $ednofileoptions, $modulecontext, constants::M_COMPONENT, $editor, $itemid);
        }

        return $moduleinstance;
    }//end of prepare_file_and_json_stuff

    public static function clean_ssml_chars($speaktext) {
        // deal with SSML reserved characters
        $speaktext = str_replace("&", "&amp;", $speaktext);
        $speaktext = str_replace("'", "&apos;", $speaktext);
        $speaktext = str_replace('"', "&quot;", $speaktext);
        $speaktext = str_replace("<", "&lt;", $speaktext);
        $speaktext = str_replace(">", "&gt;", $speaktext);
        return $speaktext;
    }

    // fetch the MP3 URL of the text we want read aloud
    // $persist = false is for one-off text, such as a chat reply, that is not worth keeping in the cache
    public static function fetch_polly_url($token, $region, $speaktext, $voiceoption, $voice, $minilessonid = 0, $persist = true) {
        global $USER, $DB;

        // Do a little sanity check
        if (empty($speaktext) || empty($voice) || empty($token)) {
            return false;
        }

        switch ($region) {
            case 'ningxia':
                $useregion = 'ningxia';
                break;
            case 'useast1':
            default:
                $useregion = 'useast1';
        }

        $texttype = 'ssml';
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'polly');
        // The speed option changes the synthesised audio, so it is part of the cache key - except
        // for "normal" (and any unrecognised value, which also renders as normal), which is left
        // out so that cache entries created before the speed option was keyed stay valid. Most
        // audio is normal speed, so this avoids a site-wide re-generation.
        $speedkey = in_array(
            (int) $voiceoption,
            [constants::TTS_SLOW, constants::TTS_VERYSLOW, constants::TTS_SSML],
            true
        ) ? '|' . (int) $voiceoption : '';
        $key = sha1($speaktext . '|' . $texttype . '|' . $voice . $speedkey);
        $pollyurl = $cache->get($key);
        if ($pollyurl && !empty($pollyurl)) {
            return $pollyurl;
        }

        // check minilesson_media_cache
        $dbcache = $DB->get_record(constants::M_MEDIA_CACHE_TABLE, ['hashkey' => $key], '*', IGNORE_MULTIPLE);
        if ($dbcache) {
            $cache->set($key, $dbcache->url);
            return $dbcache->url;
        }

        switch ((int) ($voiceoption)) {
            // slow
            case 1:
                // fetch slightly slower version of speech
                // rate = 'slow' or 'x-slow' or 'medium'
                $speaktext = self::clean_ssml_chars($speaktext);
                $speaktext = '<speak><break time="1000ms"></break><prosody rate="slow">' . $speaktext . '</prosody></speak>';
                break;
            // veryslow
            case 2:
                // fetch slightly slower version of speech
                // rate = 'slow' or 'x-slow' or 'medium'
                $speaktext = self::clean_ssml_chars($speaktext);
                $speaktext = '<speak><break time="1000ms"></break><prosody rate="x-slow">' . $speaktext . '</prosody></speak>';
                break;
            // ssml
            case 3:
                $speaktext = '<speak>' . $speaktext . '</speak>';
                break;

            // normal
            case 0:
            default:
                // fetch slightly slower version of speech
                // rate = 'slow' or 'x-slow' or 'medium'
                $speaktext = self::clean_ssml_chars($speaktext);
                $speaktext = '<speak><break time="1000ms"></break>' . $speaktext . '</speak>';
                break;
        }

        // The REST API we are calling
        $functionname = 'local_cpapi_fetch_polly_url';

        // log.debug(params);
        $params = [];
        $params['wstoken'] = $token;
        $params['wsfunction'] = $functionname;
        $params['moodlewsrestformat'] = 'json';
        $params['text'] = urlencode($speaktext);
        $params['texttype'] = $texttype;
        $params['voice'] = $voice;
        $params['appid'] = constants::M_COMPONENT;
        ;
        $params['owner'] = hash('md5', $USER->username);
        $params['region'] = $useregion;
        $params['engine'] = self::can_speak_neural($voice, $useregion) ? 'neural' : 'standard';
        $serverurl = self::get_cloud_poodll_server() . '/webservice/rest/server.php';
        $response = self::curl_fetch($serverurl, $params, 'post');
        if (!self::is_json($response)) {
            return false;
        }
        $payloadobject = json_decode($response);

        // returnCode > 0  indicates an error
        if (!isset($payloadobject->returnCode) || $payloadobject->returnCode > 0) {
            return false;
            // if all good, then lets do the embed
        } else if ($payloadobject->returnCode === 0) {
            $pollyurl = $payloadobject->returnMessage;
            // if its an S3 URL  then we cache it, yay
            if ($persist && \core_text::strpos($pollyurl, 'pollyfile') > 0) {
                // First cache in Moodle Cache
                $cache->set($key, $pollyurl);
                // Then cache in minilesson db cache
                $dbcache = new \stdClass();
                $dbcache->hashkey = $key;
                $dbcache->url = $pollyurl;
                $dbcache->minilesson = $minilessonid;
                $DB->insert_record(constants::M_MEDIA_CACHE_TABLE, $dbcache);
            }
            return $pollyurl;
        } else {
            return false;
        }
    }

    public static function is_complete($rule, $moduleinstance, $userid) {
        global $DB;
        $status = false;
        switch ($rule) {
            case 'completionwhenfinished':
                $params = ['moduleid' => $moduleinstance->id, 'userid' => $userid];
                $sql = "SELECT  COUNT( id ) AS count
                      FROM {" . constants::M_ATTEMPTSTABLE . "}
                     WHERE userid = :userid AND moduleid = :moduleid" .
                    " AND status=" . constants::M_STATE_COMPLETE;
                $result = $DB->get_field_sql($sql, $params);
                if ($result) {
                    $status = $result > 0;
                }
                break;

            case 'mingrade':
                $params = ['moduleid' => $moduleinstance->id, 'userid' => $userid];
                $sql = "SELECT  MAX( sessionscore  ) AS grade
                      FROM {" . constants::M_ATTEMPTSTABLE . "}
                     WHERE userid = :userid AND moduleid = :moduleid" .
                    " AND status=" . constants::M_STATE_COMPLETE;
                $result = $DB->get_field_sql($sql, $params);
                if ($result) {
                    $status = $result >= $moduleinstance->mingrade;
                }
                break;
        }
        return $status;
    }

    /**
     * @return local\itemtype\item|null
     */
    public static function fetch_item_from_itemrecord($itemrecord, $moduleinstance, $context = false) {
        $itemtypeclass = static::fetch_itemtype_classname($itemrecord->type);
        if (!class_exists($itemtypeclass)) {
            return null;
        }
        return new $itemtypeclass($itemrecord, $moduleinstance, $context);
    }

    /**
     * @return string|local\itemtype\item|null
     */
    public static function fetch_itemtype_classname($itemtype) {
        $itemtypeclass = sprintf("%s\\itemtype", self::get_sub_component($itemtype));
        if (!class_exists($itemtypeclass)) {
            return null;
        }
        return $itemtypeclass;
    }

    /**
     * @return local\itemform\baseform|null
     */
    public static function fetch_itemform_classname($itemtype) {
        $itemformclass = sprintf("%s\\itemform", self::get_sub_component($itemtype));
        if (!class_exists($itemformclass)) {
            return null;
        }
        return $itemformclass;
    }

    public static function do_mb_str_split($string, $splitlength = 1, $encoding = null) {
        // for greater than PHP 7.4
        if (version_compare(PHP_VERSION, '7.4.0', '>=')) {
            // Code for PHP 7.4 and above
            return mb_str_split($string, $splitlength, $encoding);
        }

        // for less than PHP 7.4
        if (null !== $string && !\is_scalar($string) && !(\is_object($string) && \method_exists($string, '__toString'))) {
            trigger_error('mb_str_split(): expects parameter 1 to be string, ' . \gettype($string) . ' given', E_USER_WARNING);
            return null;
        }
        if (null !== $splitlength && !\is_bool($splitlength) && !\is_numeric($splitlength)) {
            trigger_error('mb_str_split(): expects parameter 2 to be int, ' . \gettype($splitlength) . ' given', E_USER_WARNING);
            return null;
        }
        $splitlength = (int) $splitlength;
        if (1 > $splitlength) {
            trigger_error('mb_str_split(): The length of each segment must be greater than zero', E_USER_WARNING);
            return false;
        }
        if (null === $encoding) {
            $encoding = mb_internal_encoding();
        } else {
            $encoding = (string) $encoding;
        }

        if (!in_array($encoding, mb_list_encodings(), true)) {
            static $aliases;
            if ($aliases === null) {
                $aliases = [];
                foreach (mb_list_encodings() as $encoding) {
                    $encodingaliases = mb_encoding_aliases($encoding);
                    if ($encodingaliases) {
                        foreach ($encodingaliases as $alias) {
                            $aliases[] = $alias;
                        }
                    }
                }
            }
            if (!in_array($encoding, $aliases, true)) {
                trigger_error('mb_str_split(): Unknown encoding "' . $encoding . '"', E_USER_WARNING);
                return null;
            }
        }

        $result = [];
        $length = mb_strlen($string, $encoding);
        for ($i = 0; $i < $length; $i += $splitlength) {
            $result[] = mb_substr($string, $i, $splitlength, $encoding);
        }
        return $result;
    }

    public static function super_trim($str) {
        if ($str == null) {
            return '';
        } else {
            $str = trim($str);
            return $str;
        }
    }


    /**
     * @param  $moduledata
     * @return mixed
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \moodle_exception
     * @throws \require_login_exception
     */
    public static function create_instance($moduledata, $course, $section = 1) {
        global $CFG;

        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->libdir . '/filelib.php');
        require_once($CFG->libdir . '/gradelib.php');
        require_once($CFG->libdir . '/completionlib.php');
        require_once($CFG->libdir . '/plagiarismlib.php');
        require_once($CFG->dirroot . '/course/modlib.php');

        // create new cm
        list($module, $context, $cw, $cm, $data) = prepare_new_moduleinfo_data($course, constants::M_MODNAME, $section);

        // add the module info to our moduledata object
        $moduledata->module = $module->id;
        $moduledata->section = $cw->section;

        // not sure id we need these .. but ok..
        $moduledata->add = 1;
        $moduledata->update = 0;
        $moduledata->return = 0;
        $moduledata->type = constants::M_MODNAME;
        $moduledata->sectionreturn = null;

        // update module
        $moduledata = add_moduleinfo($moduledata, $course);
        return $moduledata->coursemodule;
    }//end of function

    // Fetch user context fields for AIGEN processing
    public static function fetch_usercontext_fields($ttslanguage = 'en-US'): array {
        $customdatacount = 10;
        $contextdata = [
            'target_language' => $ttslanguage,
            'user_topic' => '',
            'user_level' => '',
            'user_text' => '',
            'user_keywords' => '',
        ];
        for ($i = 1; $i <= $customdatacount; $i++) {
            $contextdata["user_customdata{$i}"] = '';
        }
        return $contextdata;
    }

    // Extracts fields from a string that are enclosed in curly braces.
    public static function extract_curly_fields(string $input): array {
        preg_match_all('/\{(\w+)\}/', $input, $matches);
        return array_unique($matches[1]); // Remove duplicates
    }

    /**
     * array_key_last polyfill
     *
     * @param mixed $arr
     * @return int|string|null
     */
    public static function array_key_last($arr) {
        if (function_exists('array_key_last')) {
            return array_key_last($arr);
        }
        if (!empty($arr)) {
            return key(array_slice($arr, -1, 1, true));
        }
        return null;
    }

    /**
     * Add ordinal suffix like below listed
     *  1 => 1st
     *  2 => 2nd
     *  3 => 3rd
     * @param int $number
     * @return string
     */
    public static function ordinalsuffix($number): string {
        $ends = ['th', 'st', 'nd', 'rd'];
        if ((($number % 100) >= 11) && (($number % 100) <= 13)) {
            return $number . 'th';
        } else {
            return $number . ($ends[$number % 10] ?? $ends[0]);
        }
    }

    public static function get_lesson_items($lessonid, $itemid) {
        global $DB;

        if (empty($lessonid)) {
            return [];
        }

        // If we are adding an item, itemid will be 0
        if (empty($itemid)) {
            $itemorder = $DB->get_field(constants::M_QTABLE, 'MAX(itemorder)', ['minilesson' => $lessonid]);
            // The predicted itemid of this new item will be max+1
            $itemorder++;
        } else {
            $itemorder = $DB->get_field(constants::M_QTABLE, 'itemorder', ['id' => $itemid]);
        }

        $params = [
            'minilessonid' => $lessonid,
            'itemorder' => $itemorder > 0 ? $itemorder : 0,
        ];
        $alllessonitems = $DB->get_records_select(
            constants::M_QTABLE,
            "minilesson = :minilessonid AND itemorder < :itemorder",
            $params
        );

        // Keep only the item types that collect a student response later items can be given as
        // context. Asking the item types rather than naming them here means a new item type that
        // collects one is included without the parent plugin knowing about it.
        return array_filter($alllessonitems, function($lessonitem) {
            $itemtypeclass = self::fetch_itemtype_classname($lessonitem->type);
            return $itemtypeclass && $itemtypeclass::produces_student_text();
        });
    }

    public static function latest_attempt($courseid, $lessonid) {
        global $USER, $DB;

        if (empty($lessonid) || empty($courseid)) {
            return [];
        }

        $attemptrec = $DB->get_records(constants::M_ATTEMPTSTABLE, [
            'courseid' => $courseid,
            'moduleid' => $lessonid,
            'userid' => $USER->id,
        ], 'id DESC', '*', 0, 1);

        return $attemptrec;
    }

    public static function get_lang_english_name($langcode) {
        // default to the langcode
        $ret = $langcode;

        switch ($langcode) {
            case  constants::M_LANG_ARAE:
                $ret = "Arabic";
                break; // => get_string('ar-ae', constants::M_COMPONENT),
            case  constants::M_LANG_ARSA:
                $ret = "Arabic";
                break; // => get_string('ar-sa', constants::M_COMPONENT),
            case  constants::M_LANG_DADK:
                $ret = "Danish";
                break; // => get_string('da-dk', constants::M_COMPONENT),
            case  constants::M_LANG_DEDE:
                $ret = "German";
                break; // => get_string('de-de', constants::M_COMPONENT),
            case  constants::M_LANG_DECH:
                $ret = "German";
                break; // => get_string('de-ch', constants::M_COMPONENT),
            case  constants::M_LANG_ENUS:
                $ret = "English";
                break; // => get_string('en-us', constants::M_COMPONENT),
            case  constants::M_LANG_ENGB:
                $ret = "English";
                break; // => get_string('en-gb', constants::M_COMPONENT),
            case  constants::M_LANG_ENAU:
                $ret = "English";
                break; // => get_string('en-au', constants::M_COMPONENT),
            case  constants::M_LANG_ENIN:
                $ret = "English";
                break; // => get_string('en-in', constants::M_COMPONENT),
            case  constants::M_LANG_ENIE:
                $ret = "English";
                break; // => get_string('en-ie', constants::M_COMPONENT),
            case  constants::M_LANG_ENWL:
                $ret = "English";
                break; // => get_string('en-wl', constants::M_COMPONENT),
            case  constants::M_LANG_ENAB:
                $ret = "English";
                break; // => get_string('en-ab', constants::M_COMPONENT),
            case  constants::M_LANG_ESUS:
                $ret = "Spanish";
                break; // => get_string('es-us', constants::M_COMPONENT),
            case  constants::M_LANG_ESES:
                $ret = "Spanish";
                break; // => get_string('es-es', constants::M_COMPONENT),
            case  constants::M_LANG_FAIR:
                $ret = "Farsi";
                break; // => get_string('fa-ir', constants::M_COMPONENT),
            case  constants::M_LANG_FILPH:
                $ret = "Tagalog";
                break; // => get_string('fil-ph', constants::M_COMPONENT),
            case  constants::M_LANG_FRCA:
                $ret = "French";
                break; // => get_string('fr-ca', constants::M_COMPONENT),
            case   constants::M_LANG_FRFR:
                $ret = "French";
                break; // => get_string('fr-fr', constants::M_COMPONENT),
            case  constants::M_LANG_HIIN:
                $ret = "Hindi";
                break; // => get_string('hi-in', constants::M_COMPONENT),
            case   constants::M_LANG_HEIL:
                $ret = "Hebrew";
                break; // => get_string('he-il', constants::M_COMPONENT),
            case  constants::M_LANG_IDID:
                $ret = "Indonesian";
                break; // => get_string('id-id', constants::M_COMPONENT),
            case  constants::M_LANG_ITIT:
                $ret = "Italian";
                break; // => get_string('it-it', constants::M_COMPONENT),
            case  constants::M_LANG_JAJP:
                $ret = "Japanese";
                break; // => get_string('ja-jp', constants::M_COMPONENT),
            case  constants::M_LANG_KOKR:
                $ret = "Korean";
                break; // => get_string('ko-kr', constants::M_COMPONENT),
            case  constants::M_LANG_MINZ:
                $ret = "Maori";
                break; // => get_string('ms-my', constants::M_COMPONENT),
            case  constants::M_LANG_MSMY:
                $ret = "Malaysian";
                break; // => get_string('ms-my', constants::M_COMPONENT),
            case  constants::M_LANG_NLNL:
                $ret = "Dutch";
                break; // => get_string('nl-nl', constants::M_COMPONENT),
            case  constants::M_LANG_PTBR:
                $ret = "Portuguese";
                break; // => get_string('pt-br', constants::M_COMPONENT),
            case  constants::M_LANG_PTPT:
                $ret = "Portuguese";
                break; // => get_string('pt-pt', constants::M_COMPONENT),
            case  constants::M_LANG_RURU:
                $ret = "Russian";
                break; // => get_string('ru-ru', constants::M_COMPONENT),
            case  constants::M_LANG_TAIN:
                $ret = "Tamil";
                break; // => get_string('ta-in', constants::M_COMPONENT),
            case  constants::M_LANG_TEIN:
                $ret = "Telugu";
                break; // => get_string('te-in', constants::M_COMPONENT),
            case  constants::M_LANG_TRTR:
                $ret = "Turkish";
                break; // => get_string('tr-tr', constants::M_COMPONENT),
            case  constants::M_LANG_ZHCN:
                $ret = "Chinese";
                break; // => get_string('zh-cn', constants::M_COMPONENT)
            case  constants::M_LANG_NONO:
                $ret = "Norwegian";
                break; // => get_string('nb-no', constants::M_COMPONENT),
            case  constants::M_LANG_NBNO:
                $ret = "Norwegian";
                break; // => get_string('nb-no', constants::M_COMPONENT),
            case  constants::M_LANG_PLPL:
                $ret = "Polish";
                break; // => get_string('pl-pl', constants::M_COMPONENT),
            case  constants::M_LANG_RORO:
                $ret = "Romanian";
                break; // => get_string('ro-ro', constants::M_COMPONENT),
            case  constants::M_LANG_SVSE:
                $ret = "Swedish";
                break; // => get_string('sv-se', constants::M_COMPONENT),
            case  constants::M_LANG_UKUA:
                $ret = "Ukrainian";
                break; // => get_string('uk-ua', constants::M_COMPONENT),
            case  constants::M_LANG_EUES:
                $ret = "Basque";
                break; // => get_string('eu-es',constants::M_COMPONENT),
            case  constants::M_LANG_FIFI:
                $ret = "Finnish";
                break; // => get_string('fi-fi',constants::M_COMPONENT),
            case  constants::M_LANG_HUHU:
                $ret = "Hungarian";
                break; // => get_string('hu-hu',constants::M_COMPONENT)
            case  constants::M_LANG_VIVN:
                $ret = "Vietnamese";
                break; // => get_string('vi-vn',constants::M_COMPONENT)
            case constants::M_LANG_SOSO:
                $ret = "Somali";
                break;
            case constants::M_LANG_TIER:
                $ret = "Tigrinya";
                break;
            case constants::M_LANG_ZHTW:
                $ret = "Chinese (Traditional)";
                break;
        }
        return $ret;
    }

    public static function get_component($classname = null) {
        if (empty($classname)) {
            $classname = static::class;
        }
        $classparts = explode('\\', $classname);
        return $classparts[0];
    }

    public static function get_sub_component($type = null, $subplugintype = constants::SUBPLUGINTYPES['item']) {
        return rtrim(sprintf("%s_%s", $subplugintype, (string) $type), '_');
    }

    /**
     * Fetch the item types installed on this site.
     *
     * Item types are subplugins, so the installed set is whatever is present in item/ - it is
     * never a list held by the parent plugin. Always use this rather than constants::ITEMTYPES,
     * so that third party item types are included.
     *
     * @param bool $enabledonly Only return item types that are enabled (and configured) on this site.
     * @return string[] Item type names, e.g. ['multichoice', 'page', ...].
     */
    public static function fetch_itemtypes($enabledonly = false) {
        $plugins = \core_plugin_manager::instance()->get_plugins_of_type(constants::SUBPLUGINTYPES['item']);
        $itemtypes = [];
        foreach ($plugins as $plugin) {
            if ($enabledonly && !$plugin->is_enabled()) {
                continue;
            }
            $itemtypes[] = $plugin->name;
        }
        return $itemtypes;
    }

    /**
     * Fetch the display name of an item type.
     *
     * The item type subplugin owns its own name (its 'pluginname' string). The parent plugin's
     * lang file is only consulted as a legacy fallback, for the item types that were named there
     * before item types became fully self describing.
     *
     * @param string $type The item type name, e.g. 'multichoice'.
     * @param string $subplugintype The subplugin type, defaults to the item subplugin type.
     * @return string
     */
    public static function get_subitem_name($type = null, $subplugintype = constants::SUBPLUGINTYPES['item']) {
        $subcomponent = self::get_sub_component($type, $subplugintype);
        if (get_string_manager()->string_exists('pluginname', $subcomponent)) {
            return get_string('pluginname', $subcomponent);
        }
        if (get_string_manager()->string_exists($type, constants::M_COMPONENT)) {
            return get_string($type, constants::M_COMPONENT);
        }
        return (string) $type;
    }
}
