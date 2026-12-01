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
 * English language pack for Conversation
 *
 * @package    minilessonitem_conversation
 * @category   string
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additem'] = 'Conversation';
$string['check_auto'] = 'Auto check (speech recognition)';
$string['check_self'] = 'Self check (record only)';
$string['checking'] = 'Checking…';
$string['checkmode'] = 'Checking';
$string['checkmode_help'] = 'Auto check: speech recognition must match each line before the conversation moves on. Self check: each line is only recorded and always accepted. The student can play it back and redo it. Both are graded the same way: on how many of the student\'s lines they finished, not on the speech recognition result.';
$string['choosepart'] = 'Which part do you want to play?';
$string['complete'] = 'Conversation complete';
$string['conversation'] = 'Conversation';
$string['defaultinstructions'] = 'Say your lines when they appear. Listen to your partner.';
$string['dialog'] = 'Conversation';
$string['dialog_help'] = 'Write one turn per line. Start each line with A) or B) to show who says it, for example:

A) Hi! What can I get for you today?
B) Could I have a large latte, please?';
$string['error:badoption'] = 'The value {$a->value} is not allowed. Use one of: {$a->allowed}.';
$string['error:dialogprefix'] = 'Start each line with A) or B). This item has only two parts and no sound effects, so this line cannot be used: {$a}';
$string['error:dialogspeakers'] = 'The conversation needs lines for both A) and B).';
$string['great'] = 'Well done!';
$string['hearit'] = 'Hear it';
$string['item_desc'] = 'The student speaks one part of a set conversation, and a computer voice speaks the other part.';
$string['labela'] = 'Name for A';
$string['labela_help'] = 'Optional names for the two parts, for example "Waiter" and "Customer". They show in the chat and on the start screen. If you leave them empty, A and B are used.';
$string['labelb'] = 'Name for B';
$string['listen'] = 'Listen to your partner…';
$string['look_dotted'] = 'Grey text in a dashed box';
$string['look_grey'] = 'Grey text only';
$string['movedon'] = 'Moved on';
$string['moveon'] = 'Move on';
$string['myrecording'] = 'My recording';
$string['playall'] = 'Play the whole conversation';
$string['playingback'] = 'Playing {$a->num} of {$a->total}';
$string['pluginname'] = 'Conversation';
$string['privacy:metadata'] = 'The Conversation plugin does not store any personal data. Recordings stay in the browser.';
$string['prompt_full'] = 'Whole line';
$string['prompt_hidden'] = 'Hidden';
$string['prompt_initials'] = 'First letters only';
$string['prompthelp'] = 'Prompt';
$string['prompthelp_help'] = 'How much of the student\'s next line to show. With "First letters only" or "Hidden" the student must remember the line. The full words show once the line is said.';
$string['promptlook'] = 'Prompt look';
$string['recorded'] = 'Recorded';
$string['recording'] = 'Recording… press the microphone to stop.';
$string['recordingreplaced'] = 'Recording replaced.';
$string['redo'] = 'Redo';
$string['redohere'] = 'Press the microphone to record this line again.';
$string['redowait'] = 'Wait for your partner to finish, then press Redo.';
$string['replay'] = 'Replay';
$string['role_a'] = 'A';
$string['role_b'] = 'B';
$string['role_choose'] = 'The student chooses';
$string['saidfirsttry'] = 'Said first try';
$string['saidintries'] = 'Said in {$a} tries';
$string['scene'] = 'Scene picture';
$string['scene_help'] = 'An optional picture shown behind the chat, to set the scene: a cafe, a classroom, an office. Only one picture is used. If there are two, the first one added is used.';
$string['startagain'] = 'Start again';
$string['startconversation'] = 'Start';
$string['stopplayback'] = 'Stop';
$string['studentrole'] = 'Student plays';
$string['studentrole_help'] = 'The part the student speaks. A computer voice speaks the other part.';
$string['summaryauto'] = '{$a->correct} of {$a->total} lines said correctly';
$string['summaryself'] = '{$a} lines recorded. You can redo any line.';
$string['tryagain'] = 'Almost. Say the line again.';
$string['voicea'] = 'Voice for A';
$string['voiceb'] = 'Voice for B';
$string['warning:samevoice'] = 'Both parts use the same voice ({$a}). Choose two different voices so that the speakers are easy to tell apart.';
$string['youare'] = 'You are {$a}';
$string['yourline'] = 'Your line';
$string['yourturn'] = 'Your turn. Press the microphone and say your line.';
