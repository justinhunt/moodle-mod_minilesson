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
use external_single_structure;
use external_value;
use minilessonitem_audiochat\textchat;
use mod_minilesson\constants;

global $CFG;

require_once($CFG->libdir . '/externallib.php');

/**
 * Adds punctuation to what a student said in a text audio chat.
 *
 * A browser's own speech recognition gives words with no punctuation. The words are never changed.
 *
 * @package    minilessonitem_audiochat
 * @copyright  2026 Justin Hunt
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class punctuate extends external_api {
    /**
     * Describes the parameters for the punctuate web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The course module id'),
            'itemid' => new external_value(PARAM_INT, 'The minilesson item id'),
            'text' => new external_value(PARAM_RAW, 'what the student said'),
        ]);
    }

    /**
     * Adds punctuation to what the student said.
     *
     * @param int $cmid
     * @param int $itemid
     * @param string $text
     * @return array
     */
    public static function execute($cmid, $itemid, $text) {
        global $DB;

        $params = self::validate_parameters(
            self::execute_parameters(),
            ['cmid' => $cmid, 'itemid' => $itemid, 'text' => $text]
        );

        $cm = get_coursemodule_from_id(constants::M_MODNAME, $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/minilesson:view', $context);

        $moduleinstance = $DB->get_record(constants::M_TABLE, ['id' => $cm->instance], '*', MUST_EXIST);
        // The item must be an audio chat of this lesson: this is not a punctuation service for any text.
        $DB->get_record(
            constants::M_QTABLE,
            ['id' => $params['itemid'], constants::M_MODNAME => $moduleinstance->id, 'type' => 'audiochat'],
            'id',
            MUST_EXIST
        );

        $spoken = clean_param($params['text'], PARAM_TEXT);
        if (\core_text::strlen($spoken) > textchat::MAX_PUNCTUATE_LENGTH) {
            return ['text' => $spoken];
        }
        return ['text' => textchat::punctuate($spoken, $moduleinstance, $context)];
    }

    /**
     * Describes the return value of the punctuate web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'text' => new external_value(PARAM_RAW, 'the text with punctuation, or as it was sent if that failed'),
        ]);
    }
}
