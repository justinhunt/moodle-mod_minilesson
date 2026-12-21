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

/**
 * Class helper
 *
 * @package    minilessonitem_audiochat
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class helper {

    /** @var string OpenAI's default API address. */
    const OPENAI_BASE = 'https://api.openai.com/v1';

    /** @var string OpenAI's Europe address. It only accepts keys from a project with Europe data residency. */
    const OPENAI_BASE_EU = 'https://eu.api.openai.com/v1';

    /** @var array Poodll regions whose audio chats go to OPENAI_BASE_EU. */
    const OPENAI_EU_REGIONS = ['dublin', 'frankfurt', 'london', 'capetown'];

    /**
     * The OpenAI API address for an activity in this Poodll region.
     *
     * @param string $region The activity's Poodll region, such as frankfurt.
     * @return string
     */
    public static function openai_base_url($region) {
        if (in_array($region, self::OPENAI_EU_REGIONS, true)) {
            return self::OPENAI_BASE_EU;
        }
        return self::OPENAI_BASE;
    }

    /**
     * The Poodll region of the lesson a context belongs to.
     *
     * @param int $contextid A MiniLesson activity's context id.
     * @return string The region, or '' if the context is not a MiniLesson activity.
     */
    public static function region_from_contextid($contextid) {
        global $DB;
        if (!$contextid) {
            return '';
        }
        $context = \context::instance_by_id($contextid, IGNORE_MISSING);
        if (!$context || $context->contextlevel != CONTEXT_MODULE) {
            return '';
        }
        $cm = get_coursemodule_from_id(constants::M_MODNAME, $context->instanceid);
        if (!$cm) {
            return '';
        }
        return (string)$DB->get_field(constants::M_TABLE, 'region', ['id' => $cm->instance]);
    }

    /** @var int Stands in for the HTTP status when no OpenAI key has been set, so there was nothing to send. */
    const OPENAI_NO_KEY = -1;

    /**
     * Whether the user may manage the activity a context belongs to, and so be told why a chat could not start.
     *
     * @param int $contextid A MiniLesson activity's context id.
     * @return bool
     */
    public static function can_manage_context($contextid) {
        if (!$contextid) {
            return false;
        }
        $context = \context::instance_by_id($contextid, IGNORE_MISSING);
        return $context && has_capability('mod/minilesson:manage', $context);
    }

    /**
     * Sends a WebRTC offer to OpenAI.
     *
     * @param string $offer The browser's SDP offer.
     * @param string $apikey The OpenAI key.
     * @param string $region The activity's Poodll region, which picks OpenAI's address.
     * @return array [int HTTP status, 0 if OpenAI did not reply, string reply body, string curl error]
     */
    public static function openai_send_offer($offer, $apikey, $region) {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $model = "gpt-realtime-mini";
        $serverurl = self::openai_base_url($region) . "/realtime/calls";

        $curl = new \curl();
        $curl->setHeader('Authorization: Bearer ' . $apikey);
        $result = $curl->post($serverurl, [
            'sdp' => $offer,
            'session' => json_encode([
                'type' => 'realtime',
                'model' => $model,
            ]),
        ]);
        $info = $curl->get_info();
        return [
            (int) ($info['http_code'] ?? 0),
            is_string($result) ? $result : '',
            (string) $curl->error,
        ];
    }

    /**
     * What to tell the user when OpenAI did not accept the offer.
     *
     * Teachers are told why and what to do. Students are told only that the chat is not available.
     *
     * @param int $status OpenAI's HTTP status, 0 if it did not reply, or OPENAI_NO_KEY.
     * @param string $body OpenAI's reply body.
     * @param string $curlerror The curl error, if OpenAI did not reply.
     * @param string $region The activity's Poodll region.
     * @param bool $isteacher Whether the user manages the activity.
     * @return string
     */
    public static function openai_error_message($status, $body, $curlerror, $region, $isteacher) {
        $component = 'minilessonitem_audiochat';
        if (!$isteacher) {
            return get_string('audiochatunavailable', $component);
        }
        if ($status == self::OPENAI_NO_KEY) {
            return get_string('openainokey', $component);
        }
        if ($status == 0) {
            $detail = $curlerror !== '' ? $curlerror : get_string('openainoreply', $component);
            return get_string('openaierror', $component, $detail);
        }
        // What OpenAI says about it, when it says.
        $detail = '';
        $decoded = json_decode($body);
        if (isset($decoded->error->message) && is_string($decoded->error->message)) {
            $detail = shorten_text($decoded->error->message, 300);
        }
        // OpenAI's Europe address refuses a key unless its project has Europe data residency.
        if (self::openai_base_url($region) === self::OPENAI_BASE_EU && in_array($status, [401, 403], true)) {
            return get_string('openaieuerror', $component, $detail !== '' ? $detail : 'HTTP ' . $status);
        }
        return get_string('openaierror', $component, $detail !== '' ? $detail : 'HTTP ' . $status);
    }

    /**
     * Works out what the browser is given for OpenAI's reply to an offer.
     *
     * A reply that is not an answer is never passed on as one: the browser would try to use OpenAI's error
     * as the connection and fail with a message about an SDP it can not parse. It gets an error status and
     * a message to show instead.
     *
     * @param int $status OpenAI's HTTP status, 0 if it did not reply, or OPENAI_NO_KEY.
     * @param string $body OpenAI's reply body.
     * @param string $curlerror The curl error, if OpenAI did not reply.
     * @param string $region The activity's Poodll region.
     * @param bool $isteacher Whether the user manages the activity.
     * @return array [int HTTP status, string content type, string body]
     */
    public static function openai_offer_reply($status, $body, $curlerror, $region, $isteacher) {
        if ($status >= 200 && $status < 300 && $body !== '') {
            return [200, 'application/sdp', $body];
        }
        return [
            502,
            'application/json',
            json_encode([
                'error' => 'openai',
                'status' => $status,
                'message' => self::openai_error_message($status, $body, $curlerror, $region, $isteacher),
            ]),
        ];
    }

    /**
     * Forwards an OpenAI RTC offer to the OpenAI API, and sends back OpenAI's answer.
     *
     * This is called from openairtc.php, which the OpenAI RTC client side code in audiochat calls, so that
     * the OpenAI key is never exposed to the browser. It expects an SDP offer in the request body and
     * returns an SDP answer, or an error status with a message to show.
     *
     * @param string $region The activity's Poodll region, which picks OpenAI's address.
     * @param bool $isteacher Whether the user manages the activity, and so is told why a chat could not start.
     */
    public static function openai_forward_offer($region = '', $isteacher = false) {
        // Get the secret from config.
        $apikey = get_config(constants::M_COMPONENT, 'openaikey');
        if (empty($apikey)) {
            [$status, $body, $curlerror] = [self::OPENAI_NO_KEY, '', ''];
        } else {
            $offer = file_get_contents("php://input");
            [$status, $body, $curlerror] = self::openai_send_offer($offer, $apikey, $region);
        }
        [$httpstatus, $contenttype, $reply] = self::openai_offer_reply($status, $body, $curlerror, $region, $isteacher);
        http_response_code($httpstatus);
        header("Content-Type: " . $contenttype);
        echo $reply;
        die;
    }

}
