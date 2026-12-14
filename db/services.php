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
 * Services definition.
 *
 * @package mod_minilesson
 * @author  Justin Hunt - poodll.com
 */

defined('MOODLE_INTERNAL') || die();

$functions = [

        'mod_minilesson_report_step_grade' => [
                'classname'   => 'mod_minilesson_external',
                'methodname'  => 'report_step_grade',
                'description' => 'Reports the grade of a step',
                'capabilities' => 'mod/minilesson:view',
                'type'        => 'write',
                'ajax'        => true,
        ],

        'mod_minilesson_check_by_phonetic' => [
                'classname'   => 'mod_minilesson_external',
                'methodname'  => 'check_by_phonetic',
                'description' => 'compares a spoken phrase to a correct phrase by phoneme' ,
                'capabilities' => 'mod/minilesson:view',
                'type'        => 'read',
                'ajax'        => true,
        ],

        'mod_minilesson_compare_passage_to_transcript' => [
            'classname'   => 'mod_minilesson_external',
            'methodname'  => 'compare_passage_to_transcript',
            'description' => 'compares a spoken phrase to a correct phrase' ,
            'capabilities' => 'mod/minilesson:view',
            'type'        => 'read',
            'ajax'        => true,
        ],

        'mod_minilesson_evaluate_transcript' => [
                'classname'   => 'mod_minilesson_external',
                'methodname'  => 'evaluate_transcript',
                'description' => 'evaluate transcript',
                'capabilities' => 'mod/minilesson:view',
                'type'        => 'read',
                'ajax'        => true,
            ],

        'mod_minilesson_submit_mform' => [
                'classname'   => 'mod_minilesson_external',
                'methodname'  => 'submit_mform',
                'description' => 'submits mform.',
                'capabilities' => 'mod/minilesson:managequestions',
                'type'        => 'write',
                'ajax'        => true,
        ],

        'mod_minilesson_delete_item' => [
                'classname'   => 'mod_minilesson_external',
                'methodname'  => 'delete_item',
                'description' => 'delete item.',
                'capabilities' => 'mod/minilesson:managequestions',
                'type'        => 'write',
                'ajax'        => true,
        ],

        'mod_minilesson_move_item' => [
                'classname'   => 'mod_minilesson_external',
                'methodname'  => 'move_item',
                'description' => 'move item.',
                'capabilities' => 'mod/minilesson:managequestions',
                'type'        => 'write',
                'ajax'        => true,
        ],

        'mod_minilesson_duplicate_item' => [
            'classname'   => 'mod_minilesson_external',
            'methodname'  => 'duplicate_item',
            'description' => 'duplicate item.',
            'capabilities' => 'mod/minilesson:managequestions',
            'type'        => 'write',
            'ajax'        => true,
        ],

        'mod_minilesson_create_instance' => [
            'classname'   => 'mod_minilesson_external',
            'methodname'  => 'create_instance',
            'description' => 'create a minilesson instance.',
            'capabilities' => 'mod/minilesson:addinstance',
            'type'        => 'write',
            'ajax'        => true,
        ],

        'mod_minilesson_update_progressbars' => [
            'classname'   => 'mod_minilesson\external\update_progressbars',
            'methodname'  => 'execute',
            'description' => 'get progress bar status',
            'capabilities' => 'mod/minilesson:managetemplate',
            'type'        => 'read',
            'ajax'        => true,
        ],

        'mod_minilesson_refresh_token' => [
                'classname'   => 'mod_minilesson_external',
                'methodname'  => 'refresh_token',
                'description' => 'refreshes the speech recognition token',
                'capabilities' => 'mod/minilesson:view',
                'type'        => 'read',
                'ajax'        => true,
         ],
        'mod_minilesson_lessonbank' => [
                'classname' => 'mod_minilesson_external',
                'methodname'  => 'lessonbank',
                'description' => 'Lesson bank',
                'capabilities' => 'mod/minilesson:manage',
                'type'        => 'read',
                'ajax'        => true,
        ],

        'mod_minilesson_set_user_preference' => [
            'classname'   => 'mod_minilesson_external',
            'methodname'  => 'set_user_preference',
            'description' => 'Sets a minilesson user preference',
            'capabilities' => 'mod/minilesson:view',
            'type'        => 'write',
            'ajax'        => true,
        ],

        'mod_minilesson_fetch_codeeditor_aihelp' => [
            'classname' => 'mod_minilesson_external',
            'methodname' => 'fetch_codeeditor_aihelp',
            'description' => 'Fetches AI help for the code editor',
            'type' => 'read',
            'ajax' => true,
        ],
        // The chat agent's own endpoints. Unlike the aigen functions below, these are ajax
        // callable: they are what the chat panel talks to. They are deliberately not part of
        // the aigenservice web service - a remote MCP client has no business driving somebody's
        // in-page conversation.
        'mod_minilesson_chatagent_start' => [
            'classname' => 'mod_minilesson\external\chatagent_start',
            'methodname' => 'execute',
            'description' => 'Open the current user\'s chat agent conversation about a lesson',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:canuseaigen',
            'ajax' => true,
            'loginrequired' => true,
        ],
        'mod_minilesson_chatagent_send' => [
            'classname' => 'mod_minilesson\external\chatagent_send',
            'methodname' => 'execute',
            'description' => 'Send a message to the chat agent and take the first step of the turn',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:canuseaigen',
            'ajax' => true,
            'loginrequired' => true,
        ],
        'mod_minilesson_chatagent_step' => [
            'classname' => 'mod_minilesson\external\chatagent_step',
            'methodname' => 'execute',
            'description' => 'Run the pending tool and take the next step of the turn',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:canuseaigen',
            'ajax' => true,
            'loginrequired' => true,
        ],
        'mod_minilesson_chatagent_approve' => [
            'classname' => 'mod_minilesson\external\chatagent_approve',
            'methodname' => 'execute',
            'description' => 'Approve or decline the action the chat agent has proposed',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:canuseaigen',
            'ajax' => true,
            'loginrequired' => true,
        ],
        'mod_minilesson_chatagent_reset' => [
            'classname' => 'mod_minilesson\external\chatagent_reset',
            'methodname' => 'execute',
            'description' => 'Discard the chat agent conversation and start a new one',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:canuseaigen',
            'ajax' => true,
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_list_templates' => [
            'classname' => 'mod_minilesson\external\aigen_list_templates',
            'methodname' => 'execute',
            'description' => 'Get a list of aigen templates for creating activities. Several templates usually '
                . 'produce the same item type and differ in how much the caller decides: compare each one\'s '
                . '"control" level and the siblings listed in its "variants", and pick the one whose inputs carry '
                . 'the teaching points already decided rather than leaving them to the AI. Inputs marked '
                . 'required must be sent with a non-empty value',
            'type' => 'read',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_create_empty_lesson' => [
            'classname' => 'mod_minilesson\external\aigen_create_empty_lesson',
            'methodname' => 'execute',
            'description' => 'Creates an empty minilesson ',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:addinstance',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_create_add_items_to_lesson' => [
            'classname' => 'mod_minilesson\external\aigen_create_add_items_to_lesson',
            'methodname' => 'execute',
            'description' => 'Creates and adds items to minilesson, by running an aigen template. Show the user '
                . 'every input you will send, including the ones you chose yourself and the ones you are leaving '
                . 'blank, and get their approval before calling. Rejected if an input the template reports as '
                . 'required is empty',
            'type' => 'write',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_list_itemtypes' => [
            'classname' => 'mod_minilesson\external\aigen_list_itemtypes',
            'methodname' => 'execute',
            'description' => 'Lists available minilesson item types and their descriptions',
            'type' => 'read',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_fetch_item_type_details' => [
            'classname' => 'mod_minilesson\external\aigen_fetch_item_type_details',
            'methodname' => 'execute',
            'description' => 'Returns the import field spec, file area info and an example payload for one item type, '
                . 'so items of that type can be composed directly for mod_minilesson_aigen_import_items_json',
            'type' => 'read',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_list_minilessons' => [
            'classname' => 'mod_minilesson\external\aigen_list_minilessons',
            'methodname' => 'execute',
            'description' => 'Lists minilessons in course',
            'type' => 'read',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_fetch_create_items_status' => [
            'classname' => 'mod_minilesson\external\aigen_fetch_create_items_status',
            'methodname' => 'execute',
            'description' => 'Checks the status of aigen_create_add_items_to_lesson task.',
            'type' => 'read',
            // Ajax callable because the chat agent page follows its own generation jobs rather
            // than making the assistant poll for them. It checks the capability per job itself.
            'ajax' => true,
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_export_items_json' => [
            'classname' => 'mod_minilesson\external\aigen_export_items_json',
            'methodname' => 'execute',
            'description' => 'Exports all items from a minilesson as JSON',
            'type' => 'read',
            'capabilities' => 'mod/minilesson:export',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_import_items_json' => [
            'classname' => 'mod_minilesson\external\aigen_import_items_json',
            'methodname' => 'execute',
            'description' => 'Imports a JSON items payload into a minilesson',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:manage',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_get_items' => [
            'classname' => 'mod_minilesson\external\aigen_get_items',
            'methodname' => 'execute',
            'description' => 'Reads items of an existing minilesson so you can edit them: each item in the import '
                . 'format, plus its itemid, version and position. Ask for only the items and fields you need. Use '
                . 'this, not aigen_export_items_json, before aigen_update_items.',
            'type' => 'read',
            'capabilities' => 'mod/minilesson:export',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_get_course_outline' => [
            'classname' => 'mod_minilesson\external\aigen_get_course_outline',
            'methodname' => 'execute',
            'description' => 'Lists a course\'s sections in order with the activities in each, and for each minilesson '
                . 'its cmid and item count. Use it to find the lesson a teacher means ("the lesson after '
                . 'the Unit 3 quiz").',
            'type' => 'read',
            'capabilities' => 'mod/minilesson:addinstance',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_find_items' => [
            'classname' => 'mod_minilesson\external\aigen_find_items',
            'methodname' => 'execute',
            'description' => 'Searches the items of every minilesson in a course (or of chosen lessons) by item type, '
                . 'exact field values (wherejson) or text. Returns where each match is and the fields that '
                . 'matched. Use it to find every item a change applies to before changing them with '
                . 'aigen_update_items.',
            'type' => 'read',
            'capabilities' => 'mod/minilesson:export',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_insert_items' => [
            'classname' => 'mod_minilesson\external\aigen_insert_items',
            'methodname' => 'execute',
            'description' => 'Adds new items to a minilesson at a chosen place (after_itemid), taking the same items '
                . 'payload as aigen_import_items_json. Use it instead of the import when the new items must '
                . 'not go at the end. Show the user the items first.',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:manage',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_copy_items' => [
            'classname' => 'mod_minilesson\external\aigen_copy_items',
            'methodname' => 'execute',
            'description' => 'Copies items, with their media, from one minilesson (source_cmid) into another or the '
                . 'same one (cmid), at a chosen place. The copying is done on the server: no media passes '
                . 'through you.',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:manage',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_reorder_items' => [
            'classname' => 'mod_minilesson\external\aigen_reorder_items',
            'methodname' => 'execute',
            'description' => 'Puts the items of a minilesson in a new order. Send every item id of the lesson, each '
                . 'once, in the new order.',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:manage',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_delete_items' => [
            'classname' => 'mod_minilesson\external\aigen_delete_items',
            'methodname' => 'execute',
            'description' => 'Deletes items, with their media, from a minilesson. This cannot be undone: run it with '
                . 'dryrun=true and confirm with the user first.',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:manage',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_put_item_files' => [
            'classname' => 'mod_minilesson\external\aigen_put_item_files',
            'methodname' => 'execute',
            'description' => 'Uploads media (base64) into one file area of an existing item, replacing what is there '
                . 'by default: e.g. a new picture in itemmedia. To change the item\'s other fields use '
                . 'aigen_update_items.',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:manage',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_get_item_media' => [
            'classname' => 'mod_minilesson\external\aigen_get_item_media',
            'methodname' => 'execute',
            'description' => 'Returns an item\'s media files. Pictures come scaled down so you can look at them, e.g. '
                . 'the photo of a picture description question before writing its feedback. Audio and video '
                . 'are listed but not returned.',
            'type' => 'read',
            'capabilities' => 'mod/minilesson:export',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_get_lesson_settings' => [
            'classname' => 'mod_minilesson\external\aigen_get_lesson_settings',
            'methodname' => 'execute',
            'description' => 'Reads the settings of a minilesson that aigen_update_lesson_settings can change, with '
                . 'what each takes.',
            'type' => 'read',
            'capabilities' => 'mod/minilesson:export',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_update_lesson_settings' => [
            'classname' => 'mod_minilesson\external\aigen_update_lesson_settings',
            'methodname' => 'execute',
            'description' => 'Changes settings of a minilesson (name, description, visibility, item titles, finish '
                . 'screen ...), from the list aigen_get_lesson_settings gives. Show the user the dry run '
                . 'first.',
            'type' => 'write',
            'capabilities' => 'moodle/course:manageactivities',
            'loginrequired' => true,
        ],
        'mod_minilesson_aigen_update_items' => [
            'classname' => 'mod_minilesson\external\aigen_update_items',
            'methodname' => 'execute',
            'description' => 'Changes fields of existing items of a minilesson. Send only the fields to change, by '
                . 'their import field names; every other field of the item, and its media, stays as it is. Read the '
                . 'items with aigen_get_items first. To change a little of a long text, send edits (find and replace) '
                . 'instead of the whole field. Run it with dryrun=true and show the user the changes before '
                . 'applying them. Do not use aigen_import_items_json to change an existing item: that adds a new one.',
            'type' => 'write',
            'capabilities' => 'mod/minilesson:manage',
            'loginrequired' => true,
        ],
        'mod_minilesson_list_courses' => [
            'classname' => 'mod_minilesson\external\list_courses',
            'methodname' => 'get_users_courses',
            'description' => 'List Courses.',
            'type' => 'read',
            'loginrequired' => true,
        ],
        'mod_minilesson_fetch_youtube_transcript' => [
            'classname' => 'mod_minilesson\external\fetch_transcript',
            'methodname' => 'execute',
            'description' => 'Fetches the subtitles (WebVTT) of a YouTube video',
            'capabilities' => 'mod/minilesson:itemedit',
            'type' => 'read',
            'ajax' => true,
        ],
        'mod_minilesson_convert_transcript' => [
            'classname' => 'mod_minilesson\external\convert_transcript',
            'methodname' => 'execute',
            'description' => 'Converts a transcript copied from YouTube into WebVTT subtitles',
            'capabilities' => 'mod/minilesson:itemedit',
            'type' => 'read',
            'ajax' => true,
        ],
        'mod_minilesson_set_cpage_consent' => [
            'classname' => 'mod_minilesson\external\set_cpage_consent',
            'methodname' => 'execute',
            'description' => 'Saves the current user\'s consent to share their submission on the community page',
            'capabilities' => 'mod/minilesson:view',
            'type' => 'write',
            'ajax' => true,
        ],
        'mod_minilesson_get_cpage_submissions' => [
            'classname' => 'mod_minilesson\external\get_cpage_submissions',
            'methodname' => 'execute',
            'description' => 'Returns the shared submissions for an item\'s community page',
            'capabilities' => 'mod/minilesson:view',
            'type' => 'read',
            'ajax' => true,
        ],
        'mod_minilesson_toggle_cpage_like' => [
            'classname' => 'mod_minilesson\external\toggle_cpage_like',
            'methodname' => 'execute',
            'description' => 'Toggles the current user\'s like on a community page submission',
            'capabilities' => 'mod/minilesson:view',
            'type' => 'write',
            'ajax' => true,
        ],
        'mod_minilesson_translate_message' => [
            'classname' => 'mod_minilesson\external\translate_message',
            'methodname' => 'execute',
            'description' => 'Translates a lesson item message into the student\'s native language',
            'capabilities' => 'mod/minilesson:view',
            'type' => 'read',
            'ajax' => true,
        ],
        'mod_minilesson_fetch_polly_url' => [
            'classname' => 'mod_minilesson\external\fetch_polly_url',
            'methodname' => 'execute',
            'description' => 'Resolves a cached TTS (Polly) audio URL for a piece of text',
            'capabilities' => 'mod/minilesson:view',
            'type' => 'read',
            'ajax' => true,
        ],
];

$services = [
    'AI Generation Service' => [
        'name' => 'AI Generation Service',
        'shortname' => 'aigenservice',
        'functions' => [
            'mod_minilesson_aigen_list_templates',
            'mod_minilesson_aigen_list_itemtypes',
            'mod_minilesson_aigen_fetch_item_type_details',
            'mod_minilesson_aigen_create_empty_lesson',
            'mod_minilesson_aigen_create_add_items_to_lesson',
            'mod_minilesson_aigen_list_minilessons',
            'mod_minilesson_aigen_fetch_create_items_status',
            'mod_minilesson_aigen_export_items_json',
            'mod_minilesson_aigen_import_items_json',
            'mod_minilesson_aigen_get_items',
            'mod_minilesson_aigen_update_items',
            'mod_minilesson_aigen_get_course_outline',
            'mod_minilesson_aigen_find_items',
            'mod_minilesson_aigen_insert_items',
            'mod_minilesson_aigen_copy_items',
            'mod_minilesson_aigen_reorder_items',
            'mod_minilesson_aigen_delete_items',
            'mod_minilesson_aigen_put_item_files',
            'mod_minilesson_aigen_get_item_media',
            'mod_minilesson_aigen_get_lesson_settings',
            'mod_minilesson_aigen_update_lesson_settings',
            'mod_minilesson_list_courses',
        ],
        'enabled' => 1,
        'requiredcapability' => 'mod/minilesson:usemcp',
        'restrictedusers' => 0,
        'downloadfiles' => 1,
        'uploadfiles' => 0,
    ],
];
