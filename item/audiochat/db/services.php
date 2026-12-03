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
 * Web services for Audio Chat
 *
 * @package    minilessonitem_audiochat
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'minilessonitem_audiochat_grade_chat' => [
        'classname' => 'minilessonitem_audiochat\external\grade_chat',
        'methodname' => 'execute',
        'description' => 'Grades a finished audio chat from its transcript',
        'capabilities' => 'mod/minilesson:view',
        'type' => 'write',
        'ajax' => true,
    ],
    'minilessonitem_audiochat_chat_turn' => [
        'classname' => 'minilessonitem_audiochat\\external\\chat_turn',
        'methodname' => 'execute',
        'description' => 'Gets the AI\'s next turn in a text audio chat',
        'capabilities' => 'mod/minilesson:view',
        'type' => 'read',
        'ajax' => true,
    ],
    'minilessonitem_audiochat_punctuate' => [
        'classname' => 'minilessonitem_audiochat\\external\\punctuate',
        'methodname' => 'execute',
        'description' => 'Adds punctuation to what a student said in a text audio chat',
        'capabilities' => 'mod/minilesson:view',
        'type' => 'read',
        'ajax' => true,
    ],
];
