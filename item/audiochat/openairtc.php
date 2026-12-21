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
 * Forwards an OpenAI RTC offer to the OpenAI API.
 *
 * @package mod_minilesson
 * @copyright  2014 Justin Hunt  {@link http://poodll.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or late
 */

require_once(dirname(__FILE__, 5) . '/config.php');
defined('MOODLE_INTERNAL') || die();
use minilessonitem_audiochat\helper;
require_login();
// The lesson's context, so its region can pick OpenAI's Europe or default address, and so a teacher
// can be told why a chat could not start. Optional, because a page loaded before this was added does not send it.
$contextid = optional_param('contextid', 0, PARAM_INT);
helper::openai_forward_offer(helper::region_from_contextid($contextid), helper::can_manage_context($contextid));
