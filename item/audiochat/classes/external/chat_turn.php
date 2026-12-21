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

namespace minilessonitem_audiochat\external;

defined('MOODLE_INTERNAL') || die();

use context_module;
use external_api;
use external_function_parameters;
use external_multiple_structure;
use external_single_structure;
use external_value;
use minilessonitem_audiochat\textchat;
use mod_minilesson\constants;
use mod_minilesson\utils;

global $CFG;

require_once($CFG->libdir . '/externallib.php');

/**
 * Gets the AI's next turn in a text audio chat.
 *
 * The server holds no session for the chat: the browser sends the whole conversation each turn, and
 * the AI's instructions are built here from the item. An empty conversation asks the AI to start it.
 *
 * @package    minilessonitem_audiochat
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chat_turn extends external_api {
    /**
     * Describes the parameters for the chat_turn web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The course module id'),
            'itemid' => new external_value(PARAM_INT, 'The minilesson item id'),
            'items' => new external_multiple_structure(
                new external_single_structure([
                    'role' => new external_value(PARAM_ALPHA, 'user or assistant'),
                    'text' => new external_value(PARAM_RAW, 'what was said'),
                ]),
                'the chat so far, oldest first; empty to start the chat',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Gets the AI's next turn.
     *
     * @param int $cmid
     * @param int $itemid
     * @param array $items
     * @return array
     */
    public static function execute($cmid, $itemid, $items = []) {
        global $DB;

        $params = self::validate_parameters(
            self::execute_parameters(),
            ['cmid' => $cmid, 'itemid' => $itemid, 'items' => $items]
        );

        $cm = get_coursemodule_from_id(constants::M_MODNAME, $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/minilesson:view', $context);

        $moduleinstance = $DB->get_record(constants::M_TABLE, ['id' => $cm->instance], '*', MUST_EXIST);
        $item = $DB->get_record(
            constants::M_QTABLE,
            ['id' => $params['itemid'], constants::M_MODNAME => $moduleinstance->id, 'type' => 'audiochat'],
            '*',
            MUST_EXIST
        );

        $failure = ['success' => false, 'reply' => '', 'showmedia' => '', 'endchat' => false, 'ttstoken' => '', 'ttsregion' => ''];

        if (count($params['items']) > grade_chat::MAX_ITEMS) {
            return $failure;
        }
        $transcript = grade_chat::build_transcript($params['items']);
        if (\core_text::strlen($transcript) > grade_chat::MAX_TRANSCRIPT_LENGTH) {
            return $failure;
        }

        /** @var \minilessonitem_audiochat\itemtype $itemtype */
        $itemtype = utils::fetch_item_from_itemrecord($item, $moduleinstance, $context);
        try {
            $reply = textchat::fetch_reply($itemtype, $moduleinstance, $context, $transcript);
        } catch (\mod_minilesson\local\exception\cloudpoodllquota $e) {
            // Only the opening turn can be refused, so the chat never started. The browser shows the message.
            return $failure + [
                'error' => utils::CP_QUOTA_EXCEEDED,
                'message' => \minilessonitem_audiochat\itemtype::get_quota_message($context),
            ];
        }
        if (!$reply) {
            return $failure;
        }
        // The token for the voice lasts minutes and a chat can last longer, so each turn brings a fresh one.
        $directtts = textchat::fetch_direct_tts($moduleinstance->region);
        return ['success' => true] + $reply + [
            'ttstoken' => $directtts['token'] ?? '',
            'ttsregion' => $directtts['region'] ?? '',
        ];
    }

    /**
     * Describes the return value of the chat_turn web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'whether the AI replied'),
            'reply' => new external_value(PARAM_RAW, 'what the AI says next'),
            'showmedia' => new external_value(PARAM_RAW, 'the file name of a picture to show, or an empty string'),
            'endchat' => new external_value(PARAM_BOOL, 'whether the AI ended the chat'),
            'ttstoken' => new external_value(PARAM_RAW, 'a short lived Azure speech token for the voice, or an empty string'),
            'ttsregion' => new external_value(PARAM_ALPHANUMEXT, 'the Azure region of the token, or an empty string'),
            'error' => new external_value(
                PARAM_ALPHANUMEXT,
                'why the AI did not reply, when known: quota_exceeded if Cloud Poodll will start no more chats for now',
                VALUE_OPTIONAL
            ),
            'message' => new external_value(PARAM_TEXT, 'a message to show the user about the error', VALUE_OPTIONAL),
        ]);
    }
}
