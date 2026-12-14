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

namespace minilessonitem_smartframe\external;

use context_module;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use minilessonitem_smartframe\local\package;
use minilessonitem_smartframe\local\widgettext;
use mod_minilesson\constants;
use mod_minilesson\utils;

/**
 * Gets the audio for text that a Smart Frame widget asked the lesson to speak.
 *
 * The widget is code nobody on the site has read, and a learner's browser can call this directly, so nothing
 * about the request is taken on trust. The caller names only which of the item's two voices it wants. The voice
 * and the speed come from the item, the text is cleaned here whatever the browser did to it, the speech service
 * never gets markup, and each learner has an hourly allowance for each item. The audio itself is fetched and
 * cached as for the rest of the plugin (utils::fetch_polly_url), so text that was said before plays at once.
 *
 * @package    minilessonitem_smartframe
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class speak extends external_api {
    /** @var int The most characters of text that are spoken in one request. */
    const MAX_TEXT_LENGTH = 300;
    /** @var int The most requests one learner can make of one item in an hour. */
    const MAX_PER_HOUR = 300;

    /** @var string The audio is ready. */
    const STATUS_OK = 'ok';
    /** @var string The request was not valid: a voice the widget does not use, or no text to speak. */
    const STATUS_INVALID = 'invalid';
    /** @var string The learner has used this item's allowance for the hour. */
    const STATUS_LIMIT = 'limit';
    /** @var string The speech could not be made. */
    const STATUS_FAILED = 'failed';

    /**
     * Describes the parameters for the speak web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The course module id'),
            'itemid' => new external_value(PARAM_INT, 'The Smart Frame item id'),
            'voice' => new external_value(PARAM_ALPHA, 'Which of the item\'s voices to speak with: A or B'),
            'text' => new external_value(PARAM_RAW, 'The text to speak'),
            'slow' => new external_value(PARAM_BOOL, 'Whether to speak slowly', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Get the audio for some text.
     *
     * @param int $cmid the course module id
     * @param int $itemid the item id
     * @param string $voice 'A' or 'B'
     * @param string $text the text to speak
     * @param bool $slow whether to speak slowly
     * @return array {status, url}
     */
    public static function execute($cmid, $itemid, $voice, $text, $slow = false) {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'itemid' => $itemid,
            'voice' => $voice,
            'text' => $text,
            'slow' => $slow,
        ]);

        $cm = get_coursemodule_from_id(constants::M_MODNAME, $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/minilesson:view', $context);

        $moduleinstance = $DB->get_record(constants::M_TABLE, ['id' => $cm->instance], '*', MUST_EXIST);
        $record = $DB->get_record(
            constants::M_QTABLE,
            ['id' => $params['itemid'], constants::M_MODNAME => $moduleinstance->id, 'type' => 'smartframe'],
            '*',
            MUST_EXIST
        );
        /** @var \minilessonitem_smartframe\itemtype $item */
        $item = utils::fetch_item_from_itemrecord($record, $moduleinstance, $context);

        // Only a voice the widget declared, and the item has a voice for.
        if (!in_array($params['voice'], package::VOICES, true) || !in_array($params['voice'], $item->get_speak_voices(), true)) {
            return self::answer(self::STATUS_INVALID);
        }
        $speaktext = widgettext::clean_text($params['text'], self::MAX_TEXT_LENGTH, false);
        if ($speaktext === null || $speaktext === '') {
            return self::answer(self::STATUS_INVALID);
        }

        if (!self::count_request((int) $USER->id, (int) $record->id)) {
            return self::answer(self::STATUS_LIMIT);
        }

        $config = get_config(constants::M_COMPONENT);
        $token = utils::fetch_token($config->apiuser, $config->apisecret);
        if (empty($token)) {
            return self::answer(self::STATUS_FAILED);
        }

        // The voice and the speed are the item's. The caller only chose between its two voices, and slow or not.
        $url = utils::fetch_polly_url(
            $token,
            $moduleinstance->region,
            $speaktext,
            $item->get_speak_option((bool) $params['slow']),
            $item->get_voice_code($params['voice']),
            $moduleinstance->id
        );
        return $url ? self::answer(self::STATUS_OK, $url) : self::answer(self::STATUS_FAILED);
    }

    /**
     * Count a request against a learner's allowance for an item.
     *
     * The count is kept for the current clock hour. It is not exact when requests arrive together, and it is
     * lost if the cache is purged, which is fine for a guard against a loop.
     *
     * @param int $userid the learner
     * @param int $itemid the item
     * @return bool true if the request is allowed, false if the allowance for the hour is used up
     */
    public static function count_request(int $userid, int $itemid): bool {
        $cache = \cache::make('minilessonitem_smartframe', 'speaklimit');
        $key = 'u' . $userid . '_i' . $itemid . '_' . intdiv(time(), HOURSECS);
        $count = (int) $cache->get($key);
        if ($count >= self::MAX_PER_HOUR) {
            return false;
        }
        $cache->set($key, $count + 1);
        return true;
    }

    /**
     * The answer to a request.
     *
     * @param string $status one of the STATUS_ values
     * @param string $url the audio URL, for STATUS_OK
     * @return array
     */
    protected static function answer(string $status, string $url = ''): array {
        return ['status' => $status, 'url' => $url];
    }

    /**
     * Describes the return value of the speak web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_ALPHA, 'ok, invalid, limit or failed'),
            'url' => new external_value(PARAM_RAW, 'The audio URL when the status is ok, otherwise an empty string'),
        ]);
    }
}
