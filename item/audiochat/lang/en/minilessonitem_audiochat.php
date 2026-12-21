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
 * English language pack for Audio chat
 *
 * @package    minilessonitem_audiochat
 * @category   string
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additem'] = 'Audio Chat';
$string['aiactions_instructions'] = 'The AI can end the chat, and show pictures, when your AI instructions tell it to. For example: "When the student has paid for the apple, show apple.png, say goodbye and end the chat."';
$string['aiactions_unsupported'] = 'The Gemini Live model chosen in the admin settings (Extended Thinking) does not support these actions yet, so the AI will not end the chat or show pictures.';
$string['aiactionsheading'] = 'AI actions';
$string['aicanend'] = 'AI can end the chat';
$string['aicanend_desc'] = 'Let the AI end the chat when it is over';
$string['aicanend_help'] = 'If checked, the AI can end the chat itself, as if the student had pressed the end button. Say in the AI instructions when the chat should end. The AI says goodbye first. The student can still end the chat with the end button at any time.';
$string['aichat_endedbyai'] = 'The AI ended the chat.';
$string['aipictures'] = 'Pictures the AI can show';
$string['aipictures_help'] = 'Pictures the AI can show the student during the chat. The AI cannot see the pictures and knows them only by their file names, so give each one a name that says what it shows, like redapple.png or blackkitten.jpg. Say in the AI instructions when to show each picture.';
$string['aipictureshown'] = 'Picture: {$a}';
$string['audiochat_silenceduration'] = 'Pause before the AI replies';
$string['audiochat_silenceduration_details'] = 'How long the student must stop speaking, in milliseconds, before the AI treats their turn as finished and replies. Raise it to give learners more room to pause and think mid sentence. Lower it for a quicker, more conversational back and forth. The default is 3500 (3.5 seconds). Values outside the range 500 to 30000 fall back to the default. This applies only after the student has spoken, and only when Auto Send is on for the item.';
$string['cantchat_ningxia'] = 'Chat is NOT available. To use this item type you must have a valid {$a} key set in the MiniLesson activity admin settings. Chat is also not available in China (Ningxia region)';
$string['gemini'] = 'Gemini';
$string['cloudpoodll'] = 'Cloud Poodll';
$string['geminilivemodel'] = 'Gemini Live model';
$string['geminilivemodel_details'] = 'The Gemini Live model used when the provider is Gemini or Cloud Poodll audio chat. It is not used by OpenAI or Cloud Poodll hybrid chat. Gemini 4 Live is the newest model and the default. Gemini 3.8 Live is the model before it. Gemini 3.1 preview is the oldest and you should move off it.';
$string['gradingfailed'] = 'The AI could not grade this chat, so it scored 0. The transcript has been saved.';
$string['item_desc'] = 'The Audio Chat item sets up an audio conversation with an AI partner. It can be used for discussing a topic, or asking questions about a picture. The prompts to the AI bot are free text and editable.';
$string['openai'] = 'OpenAI';
$string['pluginname'] = 'Audio chat';
$string['privacy:metadata'] = 'The Audio chat plugin doesn\'t store any personal data.';
$string['provider'] = 'Provider';
$string['provider_details'] = 'Select an AI provider for the Audio Chat item. Cloud Poodll chat works out of the box, though not in Ningxia region. OpenAI and Gemini need an API key in the minilesson admin BYOK settings.';
$string['cloudpoodllhybridchat'] = 'Cloud Poodll (hybrid audio)';
$string['cloudpoodllaudiochat'] = 'Cloud Poodll (native audio)';
$string['openai_byok'] = 'OpenAI (BYOK)';
$string['gemini_byok'] = 'Gemini (BYOK)';
$string['textchatfailed'] = 'The AI did not reply. Please try again.';
$string['audiochatquota'] = 'This speaking chat is not available right now. Please tell your teacher.';
$string['audiochatquota_teacher'] = 'This chat could not start. Your Cloud Poodll account has used all of its audio chat sessions for now. More become available as older sessions pass out of the counting period. The Cloud Poodll (hybrid audio) provider has a separate allowance.';
$string['audiochatunavailable'] = 'This speaking chat is not available right now. Please tell your teacher.';
$string['openaierror'] = 'This chat could not start. OpenAI did not accept it: {$a}';
$string['openaieuerror'] = 'This chat could not start. This lesson is in a European region, so its chat goes to OpenAI\'s Europe address. OpenAI accepts that address only from a key that belongs to a project with Europe data residency. Use a key from such a project, or put the lesson in a region outside Europe. OpenAI said: {$a}';
$string['openainokey'] = 'This chat could not start. No OpenAI key has been entered in the MiniLesson settings.';
$string['openainoreply'] = 'no reply';
$string['unknown'] = 'Unknown';
