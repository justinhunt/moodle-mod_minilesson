<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings for Mini Lesson
 *
 * You can have a rather longer description of the file as well,
 * if you like, and it can span multiple lines.
 *
 * @package    mod_minilesson
 * @copyright  2015 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['continuepreviousattempt'] = 'Continue Previous Attempt?';
$string['allowcontinueattempts'] = 'Can continue previous attempt';
$string['allowcontinueattempts_details'] = 'If enabled, students can resume a previous incomplete attempt from where they left off.';
$string['allowcontinueattempts_help'] = 'If enabled, students can resume a previous incomplete attempt from where they left off.';
$string['itemretry'] = 'Can retry single items';
$string['itemretry_details'] = 'The default for new activities. If enabled, students can go back to an item from the finish page and do it again. The new result replaces the old one in the grade. Items without a grade, such as content pages, are listed too, so students can open them again.';
$string['itemretry_help'] = 'If enabled, students can go back to an item from the finish page and do it again. The new result replaces the old one in the grade. Items without a grade, such as content pages, are listed too, so students can open them again. Students can only do this while they could still make a new attempt.';
$string['itemretry_retry'] = 'Retry';
$string['itemretry_retry_aria'] = 'Retry {$a}';
$string['itemretry_open'] = 'Open';
$string['itemretry_open_aria'] = 'Open {$a}';
$string['itemretry_itemschanged'] = 'This item can not be retried because the lesson has changed since your attempt.';
$string['attemptreusequestion'] = 'If you start again, your previous attempt will be deleted.';
$string['startagain'] = 'Start again';
$string['modulename'] = 'Poodll MiniLesson';
$string['modulenameplural'] = 'Poodll MiniLessons';
$string['modulename_help'] = 'Poodll MiniLesson combines several language learning activities into a simple, self-guided online lesson.
A MiniLesson activity is comprised of a sequence of lesson items. Item types include:

* Multichoice


* Listen and Speak


* Typing / Speaking / Listening GapFill


* Passage GapFill


* Audio Chat


* Free Speaking / Free Writing';


$string['minilessonname'] = 'Poodll MiniLesson';
$string['minilessonname_help'] = 'MiniLesson Name';
$string['minilesson'] = 'Poodll MiniLesson';
$string['activitylink'] = 'Link to next activity';
$string['activitylink_help'] = 'To provide a link after the attempt to another activity in the course, select the activity from the dropdown list.';
$string['activitylinkname'] = 'Continue to next activity: {$a}';
$string['pluginadministration'] = 'Mini Lesson Administration';
$string['pluginname'] = 'Poodll MiniLesson';
$string['promptsettings'] = 'Prompt Settings';
// $string['someadminsetting'] = 'Some Admin Setting';
// $string['someadminsetting_details'] = 'More info about Some Admin Setting';
// $string['someinstancesetting'] = 'Some Instance Setting';
// $string['someinstancesetting_details'] = 'More infor about Some Instance Setting';
// $string['minilessonsettings'] = 'MiniLesson settings';
$string['minilesson:addinstance'] = 'Add a new Mini Lesson';
$string['minilesson:view'] = 'View MiniLesson';
$string['minilesson:view'] = 'Preview MiniLesson';
$string['minilesson:itemview'] = 'View lesson items';
$string['minilesson:itemedit'] = 'Edit lesson ittems';
$string['minilesson:tts'] = 'Can use Text To Speech(tts)';
$string['minilesson:managequestions'] = 'Can manage lesson items';
$string['minilesson:export'] = 'Can export lesson items';
$string['minilesson:canmanageattempts'] = 'Can manage MiniLesson attempts';
$string['minilesson:manage'] = 'Can manage MiniLesson instances';
$string['minilesson:canpreview'] = 'Can preview MiniLesson activities';
$string['minilesson:evaluate'] = 'Can evaluate student MiniLesson attempts';
$string['minilesson:submit'] = 'Can submit MiniLesson attempts';
$string['minilesson:push'] = 'Push settings from one instance to others';
$string['minilesson:canuseaigen'] = 'Can use AI Generation feature';
$string['minilesson:usemcp'] = 'Can use the MCP / AI generation web service';
$string['managemcp'] = 'Manage MCP';
$string['mcpuserrolename'] = 'MiniLesson MCP User';
$string['mcpuserroledesc'] = 'Automatically created by mod_minilesson: grants permission to use the MiniLesson AI-generation / MCP web service.';
$string['managemcp_intro'] = 'MiniLesson MCP lets AI assistants and agents (such as Claude, or a custom GPT) create and manage MiniLesson activities on this site directly, using the Model Context Protocol. A user must be explicitly permitted to use it before an AI client can act on their behalf. It is also possible for agents to use the MiniLesson Ai Generate APIs directly. The requirements for access are the same as for MCP.';
$string['managemcp_endpointurlheading'] = 'MCP Endpoint URL';
$string['managemcp_endpointurlbody'] = 'Provide this URL when configuring your AI agent or MCP client (such as Claude Desktop, Claude.ai, ChatGPT connectors, or Gemini):';
$string['managemcp_copied'] = 'Copied to clipboard';
$string['managemcp_enableheading'] = 'Enabling MCP for a user';
$string['managemcp_enablebody'] = 'To allow someone to use MCP, assign them a role that carries the mod/minilesson:usemcp capability at system context. By default that\'s the "{$a}" role created below. Once assigned, an AI client that supports OAuth (e.g. Claude.ai, Gemini) can connect by walking them through login and consent automatically; clients that only take a static token can use one generated on the user\'s behalf.';
$string['managemcp_oauthrequirements'] = 'OAuth server requirements: OAuth delivers its access token to the AI agent after communicating with the Moodle server. The user will need to have been granted mod/minilesson:usemcp capability. And you will need the local_oauthmcp plugin installed.';
$string['managemcp_helplink'] = 'Full setup instructions';
$string['managemcp_oauthclientslink'] = 'If your AI client doesn\'t support automatic registration, create a manual OAuth client here';
$string['managemcp_oauthpluginmissing'] = 'OAuth-based connections (needed for Claude.ai, ChatGPT, and Gemini\'s web connector UIs) require the local_oauthmcp plugin, which is not currently installed on this site. Clients that accept a static token (e.g. Claude Desktop, Claude Code) are unaffected.';
$string['managemcp_createroleheading'] = 'Create the MiniLesson MCP User role';
$string['managemcp_createrolebody'] = 'Clicking the button below creates a role called "{$a->rolename}", assignable at system context only, carrying just the "{$a->capability}" capability. The role can then be assigned to a user at: Site administration → Users → Permissions → Assign system roles.';
$string['managemcp_createrolebtn'] = 'Create the {$a} role';
$string['managemcp_createroleconfirm'] = 'Create the "{$a}" role?';
$string['managemcp_rolealreadyexists'] = 'Disabled: the "{$a}" role already exists.';
$string['managemcp_migrateheading'] = 'Migrate legacy allowed users';
$string['managemcp_migratebody'] = 'Previously access to MCP/AI-Generate APIs was granted by adding individual users to the AI Generation Service\'s allowed-users list. That list is no longer used. This button assigns the MCP role to everyone still on that old list, at system context, so they keep their access. It does not remove anyone from the old list, and is safe to run more than once.';
$string['managemcp_migratebtn'] = 'Migrate legacy allowed users ({$a})';
$string['managemcp_migrateconfirm'] = 'Assign the MCP role to {$a} legacy allowed user(s)?';
$string['managemcp_migratedisabled_norole'] = 'Disabled: create the MCP role above first.';
$string['managemcp_migratedisabled_nousers'] = 'Disabled: there are no users on the old allowed-users list to migrate.';
$string['managemcp_rolecreated'] = 'Created the "{$a}" role.';
$string['managemcp_migratedone'] = 'Done: assigned the "{$a->rolename}" role to {$a->migrated} user(s) ({$a->skipped} already had it).';
$string['managemcp_usersheading'] = 'Users with MCP access';
$string['managemcp_nousers'] = 'No user currently holds the mod/minilesson:usemcp capability.';
$string['managemcp_hastoken'] = 'Has a token';
$string['managemcp_tokenexpiry'] = 'Token expires';
$string['managemcp_neverexpires'] = 'Never';
$string['managemcp_upgradenotice'] = 'This site has users on the old AI Generation Service allowed-users list. Access is now controlled by the "mod/minilesson:usemcp" capability instead - visit {$a} to migrate them, or they will lose access.';


$string['id'] = 'ID';
$string['name'] = 'Name';
$string['subplugintype_minilessonitem'] = 'Minilesson item';
$string['subplugintype_minilessonitem_plural'] = 'Minilesson items';
$string['timecreated'] = 'Time Created';
$string['basicheading'] = 'Basic Report';
$string['attemptsheading'] = 'Attempts Report';
$string['incompleteattemptsheading'] = 'Incomplete Attempts Report';
$string['gradereport'] = 'Grade Report';
$string['gradereport_explanation'] = 'A list of grades';
$string['gradereportheading'] = 'Grade Report';
// $string['attemptsbyuserheading']='User Attempts Report';
$string['gradingheading'] = 'Grades for each user latest attempts.';
$string['gradingbyuserheading'] = 'Grades for all attempts by: {$a}';
$string['totalattempts'] = 'Attempts';
$string['overview'] = 'Overview';
$string['overview_help'] = 'Overview Help';
$string['view'] = 'View';
$string['preview'] = 'Preview';
$string['viewreports'] = 'View Reports';
$string['reports'] = 'Reports';
$string['viewgrading'] = 'View Grades';
$string['grading'] = 'Grades';
$string['showingattempt'] = 'Showing attempt for: {$a}';
$string['showingmachinegradedattempt'] = 'Machine evaluated attempt for: {$a}';
$string['basicreport'] = 'Basic Report';
$string['basicreport_explanation'] = 'A Basic Report';

$string['returntoreports'] = 'Return to Reports';
$string['returntogradinghome'] = 'Return to Grades Top';
$string['exportexcel'] = 'Export to CSV';

$string['deletealluserdata'] = 'Delete all user data';
$string['maxattempts'] = 'Max. Attempts';
$string['maxattempts_details'] = 'Maximum number of attempts allowed in this activity.';
$string['unlimited'] = 'unlimited';
$string['gradeoptions'] = 'Grade Options';
$string['gradenone'] = 'No grade';
$string['gradelowest'] = 'lowest scoring attempt';
$string['gradehighest'] = 'highest scoring attempt';
$string['gradelatest'] = 'score of latest attempt';
$string['gradeaverage'] = 'average score of all attempts';
// $string['defaultsettings'] ='Default Settings';
$string['exceededattempts'] = 'You have completed the maximum {$a} attempts.';
// $string['minilessontask'] ='Mini Lesson Task';
$string['welcomelabel'] = 'Default Welcome';
$string['welcomelabel_details'] = 'The default text to show in the welcome field when creating a new Mini Lesson activity.';
// $string['feedbacklabel'] ='Default Feedback';
// $string['feedbacklabel_details'] ='The default text to show in the feedback field when creating a new Mini Lesson activity.';
$string['welcomelabel'] = 'Welcome Message';
// $string['feedbacklabel'] = 'Feedback Message';
$string['alternatives'] = 'Alternatives';
$string['alternatives_descr'] = 'Specify matching options for specific passage words. 1 word set per line. e.g their|there|they\'re See <a href="https://support.poodll.com/support/solutions/articles/19000096937-tuning-your-read-aloud-activity">docs</a> for more details.';
// $string['defaultwelcome'] = 'To begin the activity first test your microphone. When we can hear sound from your microphone a start button will appear. After you press the start button, a reading passage will appear. Read the passage aloud as clearly as you can.';
// $string['defaultfeedback'] = 'Thanks for reading. Please be patient until your attempt has been evaluated.';
$string['timelimit'] = 'Time Limit';
// $string['gotnosound'] = 'We could not hear you. Please check the permissions and settings for microphone and try again.';
// $string['done'] = 'Done';
$string['processing'] = 'Processing';
// $string['feedbackheader'] = 'Finished';
// $string['beginreading'] = 'Begin Reading';
$string['errorheader'] = 'Error';
// $string['uploadconverterror'] = 'An error occured while posting your file to the server. Your submission has NOT been received. Please refresh the page and try again.';
$string['attemptsreport'] = 'Attempts Report';
$string['attemptsreport_explanation'] = 'A list of attempts';
$string['incompleteattemptsreport'] = 'Incomplete Attempts Report';
$string['incompleteattemptsreport_explanation'] = 'A list of incomplete attempts';
// $string['submitted'] = 'submitted';
$string['id'] = 'ID';
$string['username'] = 'User';
// $string['audiofile'] = 'Audio';
$string['timecreated'] = 'Time Created';
$string['nodataavailable'] = 'No Data Available Yet';
$string['saveandnext'] = 'Save .... and next';
// $string['notgradedyet'] = 'Your submission has been received, but has not been graded yet';
// $string['enabletts'] = 'Enable TTS(experimental)';
// $string['enabletts_details'] = 'TTS is currently not implemented';
// we hijacked this setting for both TTS STT .... bad ... but they are always the same aren't they?
$string['ttslanguage'] = 'Target/Voice Language';
$string['deleteattemptconfirm'] = "Are you sure that you want to delete this attempt?";
$string['deletenow'] = '';
$string['itemsperpage'] = 'Items per page';
$string['itemsperpage_details'] = 'This sets the number of rows to be shown on reports or lists of attempts.';
$string['mistakes'] = 'Mistakes';
$string['grade'] = 'Grade';
$string['grade_p'] = 'Grade(%)';
$string['quiz_p'] = 'Quiz(%)';
$string['quizanswers'] = 'Answers';

$string['apiuser'] = 'Poodll API User ';
$string['apiuser_details'] = 'The Poodll account username that authorises Poodll on this site.';
$string['apisecret'] = 'Poodll API Secret ';
$string['apisecret_details'] = 'The Poodll API secret. See <a href= "https://support.poodll.com/support/solutions/articles/19000083076-cloud-poodll-api-secret">here</a> for more details';
$string['azureapikey'] = 'Azure API Key';
$string['azureapikey_details'] = 'The Azure API key. This will use your Azure account for speech services with Minilesson. It is optional This is primarily for use by our users in Mainland China (Ningxia region). See <a href= "https://learn.microsoft.com/en-us/azure/cognitive-services/speech-service/overview">here</a> for more details.';
$string['azureapiregion'] = 'Azure Region';
$string['azureapiregion_details'] = 'The Azure region for which the Azure API key was generated.';

$string['otherapikeys'] = 'Other API Keys (BYOK)';


$string['useast1'] = 'US East';
$string['tokyo'] = 'Tokyo, Japan';
$string['sydney'] = 'Sydney, Australia';
$string['dublin'] = 'Dublin, Ireland';
$string['ottawa'] = 'Ottawa, Canada';
$string['frankfurt'] = 'Frankfurt, Germany';
$string['london'] = 'London, U.K';
$string['saopaulo'] = 'Sao Paulo, Brazil';
$string['singapore'] = 'Singapore';
$string['mumbai'] = 'Mumbai, India';
$string['capetown'] = 'Capetown, South Africa';
$string['bahrain'] = 'Bahrain';
$string['ningxia'] = 'Ningxia, China';

// $string['forever'] = 'Never expire';

$string['en-us'] = 'English (US)';
$string['es-us'] = 'Spanish (US)';
$string['en-au'] = 'English (Aus.)';
$string['en-nz'] = 'English (NZ)';
$string['en-za'] = 'English (S.Africa)';
$string['en-gb'] = 'English (GB)';
$string['fr-ca'] = 'French (Can.)';
$string['fr-fr'] = 'French (FR)';
$string['it-it'] = 'Italian (IT)';
$string['pt-br'] = 'Portuguese (BR)';
$string['en-in'] = 'English (IN)';
$string['es-es'] = 'Spanish (ES)';
$string['fr-fr'] = 'French (FR)';
$string['fil-ph'] = 'Filipino';
$string['de-de'] = 'German (DE)';
$string['de-ch'] = 'German (CH)';
$string['de-at'] = 'German (AT)';
$string['da-dk'] = 'Danish (DK)';
$string['hi-in'] = 'Hindi';
$string['ko-kr'] = 'Korean';
$string['ar-ae'] = 'Arabic (Gulf)';
$string['ar-sa'] = 'Arabic (Modern Standard)';
$string['zh-cn'] = 'Chinese (Mandarin-Mainland)';
$string['nl-nl'] = 'Dutch (NL)';
$string['nl-be'] = 'Dutch (BE)';
$string['en-ie'] = 'English (Ireland)';
$string['en-wl'] = 'English (Wales)';
$string['en-ab'] = 'English (Scotland)';
$string['fa-ir'] = 'Persian';
$string['he-il'] = 'Hebrew';
$string['id-id'] = 'Indonesian';
$string['ja-jp'] = 'Japanese';
$string['ms-my'] = 'Malay';
$string['pt-pt'] = 'Portuguese (PT)';
$string['ru-ru'] = 'Russian';
$string['ta-in'] = 'Tamil';
$string['te-in'] = 'Telugu';
$string['tr-tr'] = 'Turkish';

$string['uk-ua'] = 'Ukrainian';
$string['eu-es'] = 'Basque';
$string['fi-fi'] = 'Finnish';
$string['hu-hu'] = 'Hungarian';

$string['sv-se'] = 'Swedish';
$string['no-no'] = 'Norwegian';
$string['nb-no'] = 'Norwegian (Bokmål)';
$string['nn-no'] = 'Norwegian (Nynorsk)';
$string['pl-pl'] = 'Polish';
$string['ro-ro'] = 'Romanian';
$string['mi-nz'] = 'Maori';

$string['bg-bg'] = 'Bulgarian'; // Bulgarian
$string['cs-cz'] = 'Czech'; // Czech
$string['el-gr'] = 'Greek'; // Greek
$string['hr-hr'] = 'Croatian'; // Croatian
$string['hu-hu'] = 'Hungarian'; // Hungarian
$string['lt-lt'] = 'Lithuanian'; // Lithuanian
$string['lv-lv'] = 'Latvian'; // Latvian
$string['sk-sk'] = 'Slovak'; // Slovak
$string['sl-si'] = 'Slovenian'; // Slovenian
$string['is-is'] = 'Icelandic'; // Icelandic
$string['mk-mk'] = 'Macedonian'; // Macedonian
$string['no-no'] = 'Norwegian'; // Norwegian
$string['sr-rs'] = 'Serbian'; // Serbian
$string['vi-vn'] = 'Vietnamese'; // Vietnamese
$string['so-so'] = 'Somali'; // Somali
$string['ti-er'] = 'Tigrinya';
$string['zh-tw'] = 'Chinese (Traditional)';
$string['ps-af'] = 'Pashto'; // Afghan Pashto

$string['awsregion'] = 'AWS Region';
$string['region'] = 'AWS Region';
$string['region_details'] = 'The AWS Region sets where data is stored and processed.';
// $string['expiredays']='Days to keep file';


// $string['machinegrading']='Machine Evaluations';
// $string['viewmachinegrading']='Machine Evaluation';
$string['review'] = 'Review';
$string['regrade'] = 'Regrade';


// $string['humanevaluatedmessage']='Your latest attempt has been graded by your teacher and results are displayed below.';
// $string['machineevaluatedmessage']='Your latest attempt has been graded <i>automatically</i> and results are displayed below.';

// $string['dospotcheck']="Spot Check";
// $string['spotcheckbutton']="Quick Grade";
// $string['gradingbutton']="Manual Grade";
// $string['transcriptcheckbutton']="Transcript Check";
// $string['doclear']="Clear all markers";

// $string['gradethisattempt']="Grade this attempt";
$string['rawgrade_p'] = 'Grade(%)';
$string['adjustedgrade_p'] = 'Adj. Grade(%)';

// $string['evaluationview']="Evaluation display";
// $string['evaluationview_details']="What to show students after they have attempted and received an evaluation";
// $string['humanpostattempt']="Evaluation display (human)";
// $string['humanpostattempt_details']="What to show students after they have attempted and received a human evaluation";
// $string['machinepostattempt']="Evaluation display (machine)";
// $string['machinepostattempt_details']="What to show students after they have attempted and received a machine evaluation";
// $string['postattempt_none']="Show the passage. Don't show evaluation or errors.";
// $string['postattempt_eval']="Show the passage, and evaluation(scores)";
// $string['postattempt_evalerrors']="Show the passage, evaluation(scores) and errors";
$string['attemptsperpage'] = "Attempts to show per page: ";
$string['backtotop'] = "Back to Course Page";
// $string['transcript']="Transcript";
// $string['quickgrade']="Quick Grade";
// $string['ok']="OK";
// $string['ng']="Not OK";
// $string['notok']="Not OK";
// $string['machinegrademethod']="Human/Machine Grading";
// $string['machinegrademethod_help']="Use machine evaluations or human evaluations as grades in grade book.";
// $string['machinegradenone']="Never use machine eval. for grade";
// $string['machinegrademachine']="Use human or machine eval. for grade";

// $string['noattemptsregrade']='No attempts to regrade';
// $string['machineregraded']='Successfully regraded {$a->done} attempts. Skipped {$a->skipped} attempts.';
// $string['machinegradespushed']='Successfully pushed grades to gradebook';

$string['notimelimit'] = 'No time limit';
$string['xsecs'] = '{$a} seconds';
$string['onemin'] = '1 minute';
$string['xmins'] = '{$a} minutes';
$string['oneminxsecs'] = '1 minutes {$a} seconds';
$string['xminsecs'] = '{$a->minutes} minutes {$a->seconds} seconds';

$string['postattemptheader'] = 'Post attempt options';
$string['recordingaiheader'] = 'Recording and AI options';

$string['displaysubs'] = '{$a->subscriptionname} : expires {$a->expiredate}';
$string['noapiuser'] = "No API user entered. MiniLesson will not work correctly.";
$string['noapisecret'] = "No API secret entered. MiniLesson will not work correctly.";
$string['cloudpoodllquota'] = 'Your Cloud Poodll account has reached its usage limit for now.';
$string['credentialsinvalid'] = "The API user and secret entered could not be used to get access. Please check them.";
$string['appauthorised'] = "Poodll MiniLesson is authorised for this site.";
$string['appnotauthorised'] = "Poodll MiniLesson is NOT authorised for this site.";
$string['refreshtoken'] = "Refresh license information";
$string['notokenincache'] = "Refresh to see license information. Contact Poodll support if there is a problem.";
// these errors are displayed on activity page
$string['nocredentials'] = 'API user and secret not entered. Please enter them on <a href="{$a}">the settings page.</a> You can get them from <a href="https://poodll.com/member">Poodll.com.</a>';
$string['novalidcredentials'] = 'API user and secret were rejected and could not gain access. Please check them on <a href="{$a}">the settings page.</a> You can get them from <a href="https://poodll.com/member">Poodll.com.</a>';
$string['nosubscriptions'] = "There is no current subscription for this site/plugin.";

$string['privacy:metadata:attemptid'] = 'The unique identifier of a users MiniLesson attempt.';
$string['privacy:metadata:minilessonid'] = 'The unique identifier of a MiniLesson activity instance.';
$string['privacy:metadata:userid'] = 'The user id for the MiniLesson attempt';
$string['privacy:metadata:sessionscore'] = 'The session score for the attempt';
$string['privacy:metadata:sessiontime'] = 'The session time(recording time) for the attempt';
$string['privacy:metadata:sessiondata'] = 'The session data for the attempt';
$string['privacy:metadata:sessionend'] = 'The sessionend for the attempt';
$string['privacy:metadata:timemodified'] = 'The last time attempt was modified for the attempt';
$string['privacy:metadata:attempttable'] = 'Stores the scores and other user data associated with a MiniLesson attempt.';
$string['privacy:metadata:transcriptpurpose'] = 'The recording short transcripts.';
$string['privacy:metadata:fulltranscriptpurpose'] = 'The full transcripts of recordings.';
$string['privacy:metadata:cloudpoodllcom:userid'] = 'The MiniLesson plugin includes the moodle userid in the urls of recordings and transcripts';
$string['privacy:metadata:cloudpoodllcom'] = 'The MiniLesson plugin stores recordings in AWS S3 buckets via cloud.poodll.com.';
$string['privacy:metadata'] = 'The Poodll MiniLesson plugin does store personal data.';
$string['privacy:metadata:moduleid'] = 'The unique identifier of a MiniLesson activity instance.';
$string['privacy:metadata:errorcount'] = 'The error count of a users MiniLesson attempt.';

// rsquestions
$string['rsquestions'] = 'Lesson Items';
$string['managersquestions'] = 'Manage Lesson Items';
$string['correctanswer'] = 'Correct answer';
$string['incorrectanswer'] = 'Incorrect answer';
$string['whatdonow'] = 'Add lesson items to activity:';
$string['addnewitem'] = 'Add new item';
$string['addingitem'] = 'Adding a new {$a} item';
$string['editingitem'] = 'Editing a {$a} item';
$string['createaitem'] = 'Create a lesson item';
$string['item'] = 'Item';
$string['newitem'] = 'Item: {$a}';
$string['itemtitle'] = 'Item Title';
$string['itemcontents'] = 'Item Text/Question';
$string['answer'] = 'Answer';
$string['saveitem'] = 'Save item';
$string['audioitemfile'] = 'item Audio(MP3)';
$string['itemname'] = 'Item Name';
$string['itemorder'] = 'Item Order';
$string['correct'] = 'Correct';
$string['itemtype'] = 'Item Type';
$string['itemtypes'] = 'Item Types';
$string['actions'] = 'Actions';
$string['edititem'] = 'Edit item';
$string['previewitem'] = 'Preview item';
$string['duplicateitem'] = 'Duplicate item';
$string['deleteitem'] = 'Delete item';
$string['confirmitemdelete'] = 'Are you sure you want to <i>DELETE</i> item? : {$a}';
$string['confirmitemdeletetitle'] = 'Really Delete item?';
$string['confirmattemptdeletetitle'] = 'Really Delete Attempt?';
$string['confirmattemptdelete'] = 'Are you sure you want to <i>DELETE</i> this attempt?';
$string['confirmattemptdeletealltitle'] = 'Really Delete ALL Attempts?';
$string['confirmattemptdeleteall'] = 'Are you sure you want to <i>DELETE ALL</i> attempts?';
$string['noitems'] = 'This MiniLesson contains no lesson items';
// $string['itemdetails'] = 'item Details: {$a}';
// $string['itemsummary'] = 'item Summary: {$a}';
// $string['viewreport'] = 'view report';
// $string['translate'] = 'Translate';
// $string['iscorrectlabel'] = 'Correct/Incorrect';
// $string['correcttranslationtitle'] = 'Correct Translation';
$string['edit'] = 'Edit';
// $string['gotoactivity'] = 'Start Activity';
// $string['tryactivityagain'] = 'Try Again';
// $string['shuffleanswers'] = 'Shuffle Answers';
// $string['shufflequestions'] = 'Shuffle Questions';
$string['minilesson:itemview'] = 'View items';
$string['minilesson:itemedit'] = 'Edit items';
// $string['fbquestionname'] = 'Item';
$string['avgcorrect'] = 'Av. Correct';
$string['avgtotaltime'] = 'Av. Duration';
// $string['quiz'] = 'Quiz';


// MSV stuff
// $string['error']="Error";
// $string['notes']="Notes";


$string['wordshuffle_wordbank_label'] = 'Word bank';
$string['wordshuffle_drop_slot_label'] = 'Drop slot {$a}';
$string['wordshuffle_a11y_returned_to_bank'] = 'Returned "{$a}" to word bank';
$string['wordshuffle_a11y_placed_in_slot'] = 'Placed "{$a}" in drop slot';

$string['multichoice'] = 'Multi Choice';
$string['multichoicequiz'] = 'Multichoice Quiz';
$string['multiaudio'] = 'MC Audio';
$string['dictation'] = 'Dictation';
$string['dictationchat'] = 'Dictation Chat';
$string['speechcards'] = 'Speech Cards';
$string['listenrepeat'] = 'Listen and Speak';
$string['page'] = 'Content Page';
$string['smartframe'] = 'Smart Frame';
$string['shortanswer'] = 'Short Answer';
$string['lgapfill'] = 'Listening Gapfill';
$string['sgapfill'] = 'Speaking Gapfill';
$string['tgapfill'] = 'Typing Gapfill';
$string['pgapfill'] = 'Passage Gapfill';
$string['spacegame'] = 'Space Game';
$string['freewriting'] = 'Free Writing';
$string['freespeaking'] = 'Free Speaking';
$string['fluency'] = 'Fluency';
$string['fluencyresults'] = 'Fluency Results';
$string['passagereading'] = 'Passage Reading';
$string['conversation'] = 'Conversation';
$string['audiochat'] = 'Audio Chat';
$string['scatter'] = 'Scatter';
$string['wordshuffle'] = 'WordShuffle';
$string['slides'] = 'Slides';
$string['fiction'] = 'Fiction';
$string['shadow'] = 'Video Shadowing';
$string['cards'] = 'Cards';
$string['wordcards'] = 'Word Cards';
$string['error:invalidyoutubeurl'] = 'The YouTube URL or video ID is not valid.';
$string['error:noyoutubetranscript'] = 'No subtitles are available for this YouTube video.';
$string['error:youtubefetchfailed'] = 'Could not fetch data from YouTube. Please try again later.';
$string['error:youtubeblocked'] = 'YouTube would not serve subtitles to this server. This usually means it is refusing automated requests from the server\'s IP address rather than anything being wrong with the video. You can still add subtitles by copying them into the subtitle box by hand. (YouTube said: {$a})';
$string['error:youtubeagerestricted'] = 'This YouTube video is age restricted, so its subtitles cannot be fetched.';
$string['error:youtubeunplayable'] = 'YouTube will not play this video, so its subtitles cannot be fetched. ({$a})';
$string['error:notranscripttimestamps'] = 'No timestamps were found in the pasted text. On YouTube, open the transcript panel, switch timestamps on from its menu, then copy the whole transcript.';

$string['transcriber'] = 'Transcriber';
$string['transcriber_details'] = 'The transcription engine to use';
$string['transcriber_auto'] = 'Open STT (Strict)';
$string['transcriber_poodll'] = 'Guided STT (Poodll)';


$string['pagelayout'] = 'Page layout';

$string['thatsnotright'] = 'Something is Wrong';
// $string['invalidattempt'] = 'Invalid attempt';
// $string['notyourattempt'] = 'I think that is not your reading attempt.';
// $string['notfinished'] = 'This reading is not finished';

// $string['title'] = 'Title';
// $string['level'] = 'Level';
// $string['errors'] = 'Errors';
// $string['studentname'] = 'Student';
// $string['goback'] = 'Go Back';
// $string['teacher'] = 'Teacher';
// $string['close'] = 'Close';

// $string['submitrawaudio'] = 'Submit uncompressed audio';
// $string['submitrawaudio_details'] = 'Submitting uncompressed audio may increase transcription accuracy, but at the expense of upload speed and reliability.';

// dictation chat
$string['dc_results'] = 'Results';
$string['listenandtype'] = 'Listen and Type';
$string['listen'] = 'Listen';
$string['check'] = 'Check';
$string['skip'] = 'Skip';
$string['skip-fluency'] = 'Continue';
$string['start'] = 'Start';
// $string['next'] = 'Next';
$string['nextlessonitem'] = 'Next Page';
$string['finishlesson'] = 'Finish';
$string['loading'] = 'Loading...';
$string['dictation_instructions1'] = 'Listen and type each sentence that you hear.';
$string['sc_instructions1'] = 'Read the phrase on each card aloud.';
$string['dc_instructions1'] = 'Listen and type the sentences you hear.';
// $string['dc_instructions2'] = 'Click \'Start\' to begin!';
// dictation
$string['d_question'] = 'Item';
// listen and repeat
$string['listenandrepeat'] = 'Listen and Speak';
$string['lr_instructions1'] = 'Listen and respond to the sentences you hear.';
// $string['lr_instructions2'] = 'Click \'Start\' to begin!';
$string['spacegame_instructions1'] = 'Shoot the aliens by selecting the correct answer.';
$string['freespeaking_instructions1'] = 'Use the microphone to record your answer to the question.';
$string['passagereading_instructions1'] = 'Use the microphone to record yourself reading the passage.';
$string['freewriting_instructions1'] = 'Type your answer to the question in the text area below.';
$string['enablevkeyboard'] = 'Enable Virtual Keyboard';
$string['fluency_instructions1'] = 'Read the sentences aloud. Click the microphone icon to start recording.';
$string['conversation_instructions1'] = 'replace these instructions.';
$string['audiochat_instructions1'] = 'Practice speaking with your AI partner about the topic.';
$string['wordshuffle_instructions1'] = 'Put the words in the correct order to form a sentence.';
$string['scatter_instructions1'] = 'Match the word pairs';
$string['slides_instructions1'] = 'Click > or < to go forward or backward through the slides.';
$string['fiction_instructions1'] = 'Follow the instructions and make good choices. Good luck.';

$string['choosevoice'] = "Choose the prompt speaker's voice";
$string['choosemultiaudiovoice'] = "Choose the answer reader's voice";
$string['showoptionsastext'] = 'Show answers as text';
$string['showtextprompt'] = 'Show text prompt';
$string['textprompt_words'] = 'Show full text';
$string['textprompt_dots'] = 'Show dots instead of letters';
$string['listenorread'] = "Display options as";
$string['listenorread_read'] = 'plain text';
$string['listenorread_listen'] = 'audio players + dots';
$string['listenorread_listenandread'] = 'audio players + plain text';
$string['listenorread_image'] = 'images + plain text';

// $string['gradenow']= 'Grade Now';

$string['itemtype'] = 'Item Type';
$string['action'] = 'Action';
$string['order'] = 'Order';
$string['deleteitem'] = 'Delete Item';
$string['deleteitem_message'] = 'Really delete item:&nbsp;';
$string['deletebuttonlabel'] = 'DELETE';

$string['noitems'] = 'There are no lesson items yet in this activity';
$string['letsadditems'] = 'Lets add some lesson items!';
$string['additems'] = 'Add Items';
$string['showqtitles'] = 'Show item titles in lesson';
$string['previewitem'] = 'Preview Item';
$string['showitemscores'] = 'See All Results';
// $string['ttshorturl'] = 'SmartFrame URL:';
$string['reattempt'] = 'Try Again';
$string['attemptresultsheading'] = '{$a->username}: Attempt({$a->attemptid}): Score: {$a->sessionscore}% : - {$a->date} ';
$string['result'] = 'Result';
$string['qnumber'] = 'No.';
$string['title'] = 'Title';
$string['type'] = 'Type';
$string['sentences'] = 'Sentences';
$string['correctresponses'] = 'Correct responses';
$string['enterresponses'] = 'Enter a list of correct responses, and an optional list of partially correct responses, in the text areas below. Each should be on a new line.';
$string['sentenceprompts'] = 'Sentences (prompts)';
// $string['entersentences'] ='Enter a list of sentences in the text area below. Place each sentence on a new line.';
$string['phraseresponses'] = 'Enter a list of items in the text area below. Each item should be a on a new line. The format is:<br> audio prompt | correct response (optional)| text prompt (optional) <br>e.g How are you?|I am fine.';
$string['fluencyresponses'] = 'Enter a list of phrases/sentences in the text area below. Each item should be a on a new line. Optionally add a translation or hint to be shown to student for each sentence, using the format: sentence | <i>hint</i> <br>e.g Hello|<i>Hola</i>';
$string['itemmedia'] = 'Image, audio or video to show';
$string['mediafullwidth'] = 'Full width';
$string['mediafullwidth_desc'] = 'Show the image, audio or video at the full width of the item. Normally it is at most 400 pixels wide. Use this for a chart, map or table with small text.';
$string['itemttsquestion'] = 'TTS prompt text';
$string['itemttsquestionvoice'] = 'TTS prompt speaker';
$string['itemiframe'] = 'iFrame embed code';
$string['itemtextarea'] = 'Text Block';
$string['prompt-separate'] = 'Text and media separate (recommended)';
$string['prompt-richtext'] = 'Rich Text';
$string['prompttype'] = 'Text and Media';
$string['prompttype_help'] = 'Use plain text and separate selectors for adding media files, or a rich text editor';

// repeatable
// $string['sentence'] ='Sentence';
// $string['sentence_help'] ='Sentence_help';
// $string['sentenceno'] ='Sentence No.';
// $string['sentence_add_fields'] ='Add another sentence';

// reattempt
$string['reattempt'] = 'Try Again';
$string['reattempttitle'] = 'Really Try Again?';
$string['reattemptbody'] = 'If you continue your previous attempt will be replaced with this one. OK?';

// media toggles
$string['addmedia'] = 'Image / audio or video';
$string['addmedia_instructions'] = 'Choose the media type you want to show in the lesson item.';
$string['addiframe'] = 'iFrame / custom HTML';
$string['addiframe_instructions'] = 'Paste the embed code for the iframe you want to show in the lesson item.';
$string['addttsaudio'] = 'TTS Audio';
$string['addttsaudio_instructions'] = 'Enter the text you want to be spoken by the TTS engine.';
$string['addtextarea'] = 'Text Block';
$string['addtextarea_instructions'] = 'Enter the text you want to show in the lesson item.';
$string['addyoutubeclip'] = 'YouTube Clip';
$string['addyoutubeclip_instructions'] = 'Enter the Youtube/Vimeo video ID and start and end times for the clip you want to show in the lesson item.';
$string['addttsdialog'] = "TTS Dialog";
$string['addttsdialog_instructions'] = "Add TTS Dialog";
$string['addttspassage'] = "TTS Passage";
$string['ttspassageinstructions'] = "Choose the speaker voice and speed, and enter the passage to be read.";
$string['addttspassage_instructions'] = "Choose the speaker voice and speed, and enter the passage to be read.";
$string['addaudiostory'] = 'Audio Story';
$string['addaudiostory_instructions'] = 'To create an audio story, add an audio file, image files with numerical names (eg 1.png,2.jpg) and an optional subtitle track (.vtt file). Set image entry times (format HH:MM:SS) in the text area. If no audio file is present, and a TTS Audio media prompt has been set, the audio story will use that.';
$string['nativelangchooser'] = 'Native Language Chooser';
$string['nativelangchooser_instructions'] = 'Allow users to choose their native language from a dropdown list.';
$string['choosenativelanguage'] = 'Choose Native Language';
$string['audiostorytimes'] = 'Image Entry Times';
$string['audiostoryfiles'] = 'Audio Story Files';

// Community page.
$string['enablecommunitypage'] = 'Enable community page';
$string['enablecommunitypage_details'] = 'Allow item types that support it (e.g. Free Speaking) to show a community page, where students can hear submissions that other students scored well on and consented to share.';
$string['cpage_enable'] = 'Community page';
$string['cpage_enable_details'] = 'Show a community page after the results page, where students can hear submissions that other students consented to share. Only submissions that scored at or above the selected grade are shown.';
$string['cpage_disabled'] = 'Disabled';
$string['cpage_threshold_option'] = 'Enabled: submissions scoring {$a}% or more are shown';
$string['cpage_enablelikes'] = 'Allow likes on community page';
$string['cpage_enablelikes_details'] = 'Show a like button under each shared submission, and allow sorting by like count.';
$string['cpage_title'] = 'Community page';
$string['cpage_intro'] = 'Listen to submissions shared by other students.';
$string['cpage_nosubmissions'] = 'There are currently no shared submissions to view.';
$string['cpage_sharethis'] = 'Share this';
$string['cpage_sharethis_details'] = 'I consent to my submission, including my voice recording, being shared with other students on the community page.';
$string['cpage_consentsaved'] = 'Your sharing preference was saved.';
$string['cpage_yoursubmission'] = 'Your submission';
$string['cpage_like'] = 'Like';
$string['cpage_more'] = 'more...';
$string['cpage_sortby'] = 'Sort by';
$string['cpage_sortdate'] = 'Newest';
$string['cpage_sortlikes'] = 'Most liked';
$string['privacy:metadata:cpagesubmissionstable'] = 'Stores whether a user consented to sharing their submission on the community page, and its like count.';
$string['privacy:metadata:cpagesubmissions:itemid'] = 'The lesson item the consent applies to';
$string['privacy:metadata:cpagesubmissions:userid'] = 'The user who gave or withheld consent';
$string['privacy:metadata:cpagesubmissions:consent'] = 'Whether the user consented to sharing their submission';
$string['privacy:metadata:cpagesubmissions:likes'] = 'The number of likes the shared submission received';
$string['privacy:metadata:cpagelikestable'] = 'Stores which community page submissions a user liked.';
$string['privacy:metadata:cpagelikes:submissionid'] = 'The shared submission that was liked';
$string['privacy:metadata:cpagelikes:userid'] = 'The user who liked the submission';
$string['privacy:metadata:cpagelikes:timecreated'] = 'When the like was given';

// showtextprompt
$string['enablesetuptab'] = "Enable setup tab";
$string['enablesetuptab_details'] = "Don't check this. It will show a tab containing the activity instance settings to admins. This is for a special use case and minilesson pages will show without headers,footers or blocks.";
$string['setup'] = "Setup";

// TTS options
$string['ttsnormal'] = 'Normal';
$string['ttsslow'] = 'Slow';
$string['ttsveryslow'] = 'Very Slow';
$string['ttsssml'] = 'SSML';
$string['tts_notts'] = 'No TTS';
$string['choosevoiceoption'] = 'TTS prompt options';
$string['autoplay'] = 'Autoplay';
$string['customaudio'] = 'Custom Audio';

$string['reportsmenutoptext'] = "Review grade and attempts details using the report buttons below.";

$string['mediaprompts'] = "Media Prompts";
$string['ignorepunctuation'] = 'Ignore Punctuation';

$string['chooselayout'] = 'Choose layout';
$string['layoutauto'] = 'Auto';
$string['layoutvertical'] = 'Vertical';
$string['layouthorizontal'] = 'Horizontal';
$string['layoutmagazine'] = 'Magazine';

$string['freetrial'] = "Get a Poodll free trial";
$string['freetrial_desc'] = "Poodll MiniLesson is a premium Moodle plugin. A free trial can be set up in a couple of minutes without leaving your Moodle site. For details on pricing visit <a href='https://poodll.com/pricing'>Poodll.com</a>. ";
// $string['memberdashboard'] = "Member Dashboard";
// $string['memberdashboard_desc'] = "";
$string['fillcredentials'] = "Set API user and secret with existing credentials";

// In app free trial and credentials setup (see cbcredentials.php / fetchcbpage.php).
$string['cbsetupheading'] = "Set up your Poodll API credentials";
$string['cbsetupintro'] = "Poodll MiniLesson cannot run until the Poodll API user and secret have been set for this site. They are site wide settings, so you only need to do this once.";
$string['cbsetupfound'] = "Another Poodll plugin on this site already has credentials. You can copy them across with the button below, then save them.";
$string['cbsetupnotfound'] = "No Poodll credentials were found anywhere on this site. If you do not have them yet you can take a free trial, and your API user and secret will be emailed to you.";
$string['cbsavecredentials'] = "Save credentials";
$string['cbgotosettings'] = "Go to the MiniLesson settings page";
$string['cbcredentialssaved'] = "Your Poodll API credentials were saved and accepted.";
$string['cbnocredentialsset'] = "MiniLesson cannot run yet because the Poodll API user and secret have not been set for this site.";
$string['cbaskadmin'] = "Please ask your site administrator to set up the Poodll API credentials for this site.";
$string['nocredentialsentered'] = "No API user and secret were entered.";
$string['cbgetfreetrial'] = "Get free trial";
$string['cbtrialstep1'] = "Click the \"Get free trial\" button below and fill in the Poodll checkout form. There is nothing to pay and no credit card is required.";
$string['cbtrialstep2'] = "Check your email. Your Poodll API user and secret will arrive there a moment after you register.";
$string['cbtrialstep3'] = "Return to the tab you came from, paste the API user and secret into the form there, and save.";
$string['cbtrialsiteurl'] = "Your subscription will be registered for the site URL:";
$string['cbtrialsiteurl_desc'] = "If that is not the address your users visit this Moodle site on, register the correct URL in the members dashboard at member.poodll.com after signing up.";
$string['cbaftercheckout'] = "Almost done: check your email";
$string['cbaftercheckout_desc'] = "Your Poodll API user and secret are on their way by email. When they arrive, return to the tab you came from, paste them into the credentials form and save.";
$string['cbtrialfailed'] = "The Poodll signup form could not be loaded. Please check your internet connection and try again, or sign up at member.poodll.com instead.";


$string['viewstart'] = "Activity open";
$string['viewend'] = "Activity close";
$string['viewstart_help'] = "If set, prevents a student from entering the activity before the start date/time.";
$string['viewend_help'] = "If set, prevents a student from entering the activity after the closing date/time.";
$string['activitydate:submissionsdue'] = 'Due:';
$string['activitydate:submissionsopen'] = 'Opens:';
$string['activitydate:submissionsopened'] = 'Opened:';
$string['activityisnotopenyet'] = "This activity is not open yet.";
$string['activityisclosed'] = "This activity is closed.";
$string['open'] = "Open: ";
$string['until'] = "Until: ";
$string['activityopenscloses'] = "Activity open/close dates";

$string['ytclipdetails'] = "Youtube Clip";
$string['itemytid'] = "Youtube Video ID";
$string['itemytstart'] = "Start Secs";
$string['itemytend'] = "End Secs";
$string['itemscomplete'] = "Items Complete";

$string['ttsdialog'] = "TTS Dialog";
$string['ttsdialogvoicea'] = "Voice A";
$string['ttsdialogvoiceb'] = "Voice B";
$string['ttsdialogvoicec'] = "Voice C";
$string['ttsdialogvisible'] = "Dialog Visible";
$string['ttsdialogvisible_desc'] = "Uncheck if the students should not see the dialog text.";

$string['ttspassage'] = "TTS Passage";
$string['ttspassagespeed'] = "Speed";
$string['ttspassagevoice'] = "Voice";


$string['totalscore'] = 'Total Score:';
$string['lessonfinished'] = 'Lesson finished';
$string['score'] = 'Score';
$string['questiontext'] = 'Question';
$string['ttsdialoginstructions'] = "Choose the speaker voices for roles A,B and C and enter the dialog. Begin each dialog line with the speaker role + ')'. e.g A) Hello. Sound effect lines begin with >> e.g >>seagulls";
$string['speakera'] = "Speaker A";
$string['speakerb'] = "Speaker B";
$string['speakerc'] = "Speaker C";
$string['ttsdialoglabela'] = "Speaker A label";
$string['ttsdialoglabelb'] = "Speaker B label";
$string['ttsdialoglabelc'] = "Speaker C label";

$string['courseattempts'] = 'Course Attempts';
$string['courseattemptsreport'] = 'Course Attempts Report';
$string['courseattemptsheading'] = 'Course Attempts Report';
$string['courseattemptsreport_explanation'] = 'All minilesson attempts in the course';
$string['studentid'] = "St. No.";
$string['studentname'] = "Student Name";
$string['activityname'] = "Lesson Name.";
$string['itemcount'] = "No. of items";
$string['correctcount'] = "No. of correct items";
$string['details'] = 'Details';
$string['aigentemplate_itemtypes'] = 'Item types';
$string['aigentemplate_tags'] = 'Tags';
$string['lessonkey'] = "Lesson Key";
$string['lessonkey_details'] =
    'The lesson key is just a tag that will be exported to csv with some reports to make post processing those reports in a spreadsheet easier. It is fine to leave it empty.';
$string['lessonkey_help'] =
    'The lesson key is just a tag that will be exported to csv with some reports to make post processing those reports in a spreadsheet easier.';
$string['csskey'] = "CSS Key";
$string['csskey_details'] =
    'The CSS key is just a custom CSS class that will be appended to the question container, so designers can customize the look and feel easily(?). It is fine to leave it empty.';
$string['csskey_help'] =
    'The CSS key is just a custom CSS class that will be appended to the question container, so designers can customize the look and feel easily(?).';
$string['reportstable'] = "Reports Style";
$string['reportstable_details'] = "Ajax tables are faster to use and can sort data. Paged tables load faster but are harder to navigate with.";
$string['reporttableajax'] = "Ajax Tables";
$string['reporttablepaged'] = "Paged Tables";
$string['anim_fancy'] = "Fancy animation";
$string['anim_plain'] = "Plain animation";
$string['animations'] = "Animations";
$string['animations_details'] = "Transitions between item subtypes are animated. If fancy animation causes trouble, choose plain.";
$string['confirmchoice_formlabel'] = "Must attempt (no skip)";
$string['continue'] = "Continue <i class='fa fa-arrow-right'></i>";
$string['confirmchoice'] = "Check";
$string['containerwidth_details'] = "Sets the max-width of the minilesson activity container in view mode.";
$string['containerwidth_help'] = "Sets the max-width of the minilesson activity container in view mode.";
$string['containerwidth'] = "Container width";
$string['contwidth-compact'] = "Compact";
$string['contwidth-wide'] = "Wide";
$string['contwidth-full'] = "Full";
$string['nextbuttonalign'] = 'Next button position';
$string['nextbuttonalign_details'] = 'Where the button that moves to the next page sits under each item. Default puts it on the right (on the left on right to left sites). Center puts it in the middle, so it is not mistaken for a next button that the theme shows in the page footer.';
$string['nextbuttonalign_help'] = 'Where the button that moves to the next page sits under each item. Default puts it on the right (on the left on right to left sites). Center puts it in the middle, so it is not mistaken for a next button that the theme shows in the page footer.';
$string['nextbuttonalign-default'] = 'Default';
$string['nextbuttonalign-center'] = 'Center';
$string['lessonfont'] = "Custom font";
$string['lessonfont_details'] = "A font name that will override site default for this minilesson when displayed. Must be exact in spelling and case. eg Andika or Comic Sans MS";
$string['lessonfont_help'] = "A font name that will override site default for this minilesson when displayed. Must be exact in spelling and case. eg Andika or Comic Sans MS";
$string['advanced'] = "Advanced";
$string['multiaudio_instructions1'] = 'Choose the correct answer. Use the mic to read it aloud.';
$string['multichoice_instructions1'] = 'Choose the correct answer.';
$string['shortanswer_instructions1'] = 'Answer the question by using the mic.';
$string['smartframe_instructions1'] = 'The page content will load below.';

$string['lg_results'] = 'Results';
$string['sg_results'] = 'Results';
$string['listeninggapfill'] = 'Listening GapFill';
$string['speakinggapfill'] = 'Speaking GapFill';
$string['typinggapfill'] = 'Typing GapFill';
$string['comprehensionquiz'] = 'Comprehension Quiz';
$string['h5p'] = 'H5P';
$string['lg_instructions1'] = 'Listen and fill in the gaps';
$string['sg_instructions1'] = 'Use the microphone and say the full sentence including the missing words';
$string['tg_instructions1'] = 'Fill in the missing words or letters';
$string['pg_instructions1'] = 'Fill in each of the missing words.';
$string['compquiz_results'] = 'Results';
$string['h5p_results'] = 'Results';
$string['compquiz_instructions1'] = 'Comprehension Quiz instructions';
$string['h5p_instructions1'] = 'Complete the task below.';
$string['iteminstructions'] = 'Item Instructions';
$string['modaleditform'] = 'Item Edit Form';
$string['modaleditform_details'] = 'Adding or editing items in the Minilesson can be done via a modal(popup) form or on a new page';
$string['modaleditform_newpage'] = 'New page';
$string['modaleditform_modalform'] = 'Modal form (popup)';
$string['timelimit'] = 'Time limit';
$string['gapfillitemsdesc'] = 'Enter the list of items in the text area below. Each item should be on a new line. The letter gaps should be enclosed in square brackets: [ ].The format is:<br>Text prompt | hint<br>.e.g  This is my d[og]| a common pet';
$string['gapfill_shuffleorder'] = 'Shuffle sentence order';
$string['gapfill_shuffleorder_desc'] = 'If checked, the order in which the sentences are presented to the student is randomized. Each sentence keeps its matching image and audio.';
$string['listeninggapfillitemsdesc'] = 'Enter the list of items in the text area below. Each item should be on a new line. The letter gaps should be enclosed in square brackets: [ ]. The format is:<br>Text prompt | hint<br>.e.g  This is my d[og].| A common pet.';
$string['readsentences'] = 'Read Sentences (TTS)';
$string['readsentences_desc'] = 'If checked each sentence will be read aloud. It will be a form of dictation';
$string['allowretry'] = 'Allow retry';
$string['allowretry_desc'] = 'If checked allows students to submit new attempts, if their previous response was not correct.';
$string['audiochatretry_desc'] = 'If checked students can re-start the chat session again immediately after they finish.';
$string['audiochat_topic_instructions'] = 'Set the topic field that will be used in the AI prompt here. This field is for use by AI but it will also be displayed to the user as the discussion topic if the Item text/question field is empty.';
$string['audiochat_role_instructions'] = 'Set the role that the AI chat bot will take in the conversation. e.g a kind teacher.';
$string['eventminilessonstepsubmitted'] = 'Minilesson step submitted';
$string['eventminilessonattemptsubmitted'] = 'Minilesson attempt submitted';
$string['import'] = 'Import';
$string['importing'] = 'Importing';
$string['importcompleted'] = 'Import completed. The {$a} imported item(s) are shown below.';
$string['importpartial'] = 'Imported {$a->imported} of {$a->total} items.';
$string['importnoitems'] = 'No items were found in the import file.';
$string['importfailures'] = 'Items that could not be imported';
$string['importcontentproblems'] = '{$a} item(s) in this file did not pass the content checks shown below. You can still import them, and then fix them on the item form. Until you fix them, they may not work as expected.';
$string['importcontentproblemsheading'] = 'Items that did not pass the content checks';
$string['importanyway'] = 'Import anyway';
$string['importcompletedwithwarnings'] = 'Import completed. {$a->imported} item(s) were imported. {$a->warned} of them have problems you should check and fix on the item form.';
$string['importwarningsheading'] = 'Imported items with problems to check';
$string['importexpired'] = 'This import can no longer be continued. Upload the file again.';
$string['importitemnumber'] = 'Item';
$string['importproblem'] = 'Problem';
$string['backtoimport'] = 'Return to Import Top';
$string['backtoitems'] = 'Return to Lesson Items';
$string['importinstructions'] = 'You can import Minilesson items using form below. The import file should be a CSV or JSON file. Refer to the <a href="https://support.poodll.com/en/support/solutions/articles/19000153051-importing-items-into-minilesson" target="_blank">import documentation</a> for the data and data format to include for each item type. There is an sample import file below. Or use the export button further down the page to export the items in this activity to a JSON file.';
$string['cannotsavecsv'] = 'Cannot save csv file';
$string['csvdelimiter'] = 'Delimiter';
$string['examplecsv'] = 'Example csv/text file';
$string['examplecsv_help'] = 'To use the example csv file, download it then open it with a text or spreadsheet editor. Leave the first line unchanged, then edit the following lines (records) and add your Minilesson item data, adding more lines as necessary. Save the file as CSV then upload it.';
$string['examplejson'] = 'Example json file';
$string['examplejson_help'] = 'To use the example json file, download it then open it with a text or spreadsheet editor. Edit and re-use items in the items array where they match the item type you need, and remove items you don\'t need. Save the file as JSON then upload.';
$string['importdotranslate'] = 'Translate items during import';
$string['importdotranslate_help'] = 'When enabled, JSON items are translated from the selected source language to the chosen target language before being imported.';
$string['importfromlang'] = 'Translate from language';
$string['importtolang'] = 'Translate to language';

$string['error:emptyfield'] = 'CANNOT BE EMPTY';
$string['error:unknowncolumn'] = 'Unknown column: {$a}';
$string['error:correctanswer'] = 'INVALID ANSWER';
$string['error:correctanswerrange'] = 'The correct answer must be a number between 1 and {$a} (the number of answer options)';
$string['error:toomanyanswers'] = 'Too many answer options. The maximum is {$a}';
$string['error:invalidoptionvalue'] = 'Value "{$a->value}" is not one of the allowed values: {$a->allowed}';
$string['error:pagenocontent'] = 'A page item needs some content: text, textarea, readingpassage, tts, ttsdialog, ttspassage, ytid, iframe, nativelangchooser or an uploaded media file';
$string['error:nogaps'] = 'No gaps found. Enclose the gap letters in square brackets, e.g. "This is my d[og]"';
$string['error:needspipepair'] = 'Each line needs a pipe-separated pair, e.g. "Term|Definition"';
$string['error:invalidyarn'] = 'The yarn script must start with a "title: Start" node, and every node needs "---" after its header and "===" after its body';
$string['error:yarnproblems'] = 'The yarn script has problems that must be fixed: {$a}';
$string['error:aigenstalled'] = 'The job stopped before it finished. Please run the template again.';
$string['error:aigenunexpected'] = 'The items could not be generated because of an unexpected error: {$a}';
$string['error:aigenitemsrejected'] = '{$a->failed} of {$a->total} items were rejected and not added to the lesson. {$a->messages}';
$string['error:noh5ppackage'] = 'An H5P package file (.h5p) is required in the customfile1 file area';
$string['error:invaliditemtype'] = 'Invalid item type';
$string['error:invalidjson'] = 'INVALID JSON';
$string['error:noitemsinjson'] = 'NO ITEMS IN JSON';
$string['error:imagepromptarea'] = 'Images can only be generated for image file areas, not audio ones.';
$string['error:imagepromptinvalid'] = 'An image prompt needs a plain file name and a non-empty text prompt.';
$string['error:imagepromptlimit'] = 'Too many image prompts in one import: the limit is {$a}. Send the rest in another import.';
$string['error:imagegenfailed'] = 'The image could not be generated. Supply it as base64 or resubmit the prompt.';
$string['error:csvloaderror'] = 'CSV LOAD ERROR';


$string['bulkdelete'] = 'Delete selected';
$string['bulkdeletequestion'] = 'Are you sure you want to delete the selected question?';

$string['speechtester_recordinstructions'] = 'Record audio here to be used in testing. You can optionally choose to upload audio by pressing the upload audio button.';
$string['modelaudio_playerinstructions'] = 'The current audio can be played using the player below.';
$string['speechtester_recordtitle'] = 'Record Audio';
$string['speechtester_playertitle'] = 'Play Audio';
$string["savestaudio"] = 'Record Audio';
$string["uploadstaudio"] = 'Upload Audio';
$string["sttstaudio"] = 'STT Audio';
$string["speechtester"] = 'SpeechTester';
$string["exportinstructions"] = 'Export items  in this MiniLesson activity to a JSON file. This can be used to backup or transfer items to another MiniLesson activity. Or you can edit the exported items and re-import them as new items.';
$string["exportitems"] = 'Export Items';
$string['exportitem'] = 'Export item';
$string["importformat"] = "Import Format";
$string["exportheading"] = 'Export Items as JSON';
$string["exportandtranslateinstructions"] = 'Translate and export items in this MiniLesson activity to a JSON file. This can be used to translate the text of language A in the lesson to language B, in order that the items can be imported into a new MiniLesson activity with a different language profile. It was designed so that different versions of the same lesson could be created for learners with different native languages. First select the language to translate from (the page will reload). Then select the language to translate to (the page will reload). A translate button will appear, press that and the activity will be translated and exported.';
$string["exportandtranslateitems"] = 'Translate and Export Items';
$string["exportandtranslateheading"] = 'Translate and Export Items as JSON';
$string["fromlang"] = 'From Language';
$string["tolang"] = 'To Language';
$string["importheading"] = "Import JSON or CSV Items";
$string["allowmicaccess"] = "Please allow access to your microphone.";
$string["nomicdetected"] = "No microphone detected.";
$string["speechnotrecognized"] = "We could not recognize your speech.";
$string["nominilessons"] = "No MiniLessons";

$string["reallydeletemediaprompt"] = "Really delete media: ";
$string["deletemediaprompt"] = "Delete media?";
$string["choosemediaprompt"] = "Choose media type ..";
$string["deletefilesfirst"] = "Delete any files you added manually. They will not be deleted automatically.";
$string["cleartextfirst"] = "Clear any content you added manually. It will not be deleted automatically.";

$string["itemsettingsheadings"] = "Item Settings";

$string["finishscreen"] = "Finish Screen";
$string["finishscreen_details"] = "When you finish the activity, you can see a simple screen, a full screen or a custom screen. The custom screen is a page you can design yourself.";
$string["finishscreen_help"] = "When you finish the activity, you can see a simple screen, a full screen or a custom screen. The custom screen is a page you can design yourself.";
$string["finishscreen_simple"] = "Simple";
$string["finishscreen_full"] = "Full";
$string["finishscreen_custom"] = "Custom";
$string["finishscreencustom"] = "Custom finish screen";
$string["finishscreencustom_help"] = "The custom screen is an advanced feature, that allows you to build a custom finish screen using mustache notation and variables. Some of the variables are: {total} {courseurl} {coursename} {yellowstars} {graystars} {reattempturl} and an array of {results} each with {title}, {grade}, {yellowstars} and {graystars} variables.";
$string['finishscreencustom_details'] = "If the activity finish screen options are set to 'custom' this will be the default mustache template that generates the finish screen. It can be overridden at the activity level.";
$string['freewritingdesc'] = 'Set target word count and grading and feedback guidelines for the AI evaluation. Students should type their answer to the topic, and they will receive an AI powered grade and feedback.';
$string['freespeakingdesc'] = 'Set target word count and grading and feedback guidelines for the AI evaluation. Students should record themselves speaking on the topic, and they will receive an AI powered grade and feedback.';
$string['conversationdesc'] = '[conversation desc. here]';
$string['audiochatdesc'] = 'Set a discussion topic or question and instructions and a role for the AI';
$string['fluencydesc'] = '[fluency desc. here]';
$string['spacegamedesc'] = '[space game desc. here]';
$string['passagereadingdesc'] = 'Enter a passage to read in the text area below. The student should read the passage aloud.';
$string['passagegapfilldesc'] = 'Enter a passage of text in the text area below. The word gaps should be enclosed in square brackets: [ ]. A short passage might look like this:  This is my [dog] and my [cat].';
$string['passagetoread'] = 'Passage to read';
$string['passagewithgaps'] = 'Passage with gaps';
// Spacegame.
$string['achievedhighscoreof'] = 'Achieved a high score of {$a}';
$string['emptyquiz'] = 'There are no multiple choice questions in the selected category.';
$string['endofgame'] = 'Your score was: {$a}. Press space or click to restart.';
$string['fullscreen'] = 'Fullscreen';
$string['howtoplay'] = 'How to play';
$string['howtoplay_help'] = 'You can move the ship by using the arrow keys, or by dragging it with the mouse.
Press the spacebar or click the mouse button to shoot, or tap with two fingers anywhere on the game.
Clear as many questions as possible by shooting the correct answer.  Good Luck!';
$string['notyetplayed'] = 'Not yet played';
$string['playedxtimeswithhighscore'] = 'Played {$a->times} times. The last game ended with a high score of {$a->score}';
$string['playerscores'] = 'Player scores';
$string['points'] = 'Points';
$string['removescores'] = 'Remove all user scores';
$string['score'] = 'Score';
$string['scoreheader'] = 'Score';
$string['scoreslink'] = 'View all attempts';
$string['scoreslink_help'] = 'View all player attempts and scores';
$string['shootthepairs'] = 'Shoot the Pairs';
$string['spacegameclickclick'] = 'Click the button to start the game';
$string['spacetostart'] = 'Press space or click to start';
$string['sound'] = 'Sound';
$string['done'] = 'Done';
$string['starttest'] = 'Begin';
$string['tryagain'] = 'Try Again';
$string['lives'] = 'Lives: ';
$string['includematching'] = 'Include Shoot-the-Pairs';
$string['includematching_desc'] = 'Include \'Shoot the Pairs\' matching game in the Space Game';
$string['aliencount_mc'] = 'Alien Count (Multiple Choice)';
$string['aliencount_match'] = 'Alien Pair Count (Shoot the Pairs)';
$string['spacegameitems'] = 'Spacegame Items';
$string['enterspacegameitems'] = 'Enter the list of items in the text area below. Each item should be on a new line. The format is:<br>Question | Answer<br>e.g What is the capital of France?|Paris';
$string['showdetailedresults'] = 'Show detailed results';
$string['hidestartpage'] = 'Hide start page';
$string['hidestartpage_desc'] = 'If checked the activity item begins as soon as it has loaded.';
$string['aigrade_modelanswer'] = 'Model answer';
$string['relevancetype'] = 'Relevance type';
$string['relevancetype_desc'] = 'AI can penalize answers of low relevance. Choose the type of relevance to use.';
$string['relevancetype_help'] = 'AI can penalize answers of low relevance. Choose the type of relevance to use. If you choose relevance to the question, the AI will check if the answer is on topic. If you choose relevance to a model answer, the AI will check if the answer is similar in content to the model answer you provide.';
$string['aigrade_instructions'] = 'Grading Instructions for AI';
$string['aigrade_instructions_desc'] = 'The instructions tell AI how to generate a "score" between 0 and the total marks for this item. They are a template that will be merged with the AI topic, AI data 1, AI data 2 to create the instructions. You can use the following variables in the instructions: {topic}, {ai data1}, {ai data2}. The resulting AI grade will be multiplied by the total words spoken over the target word count, so that answers that are too brief are penalized. Set target word count to 0 if that is not desireable.';
$string['aigrade_instructions_help'] = 'The instructions tell AI how to generate a "score" between 0 and the total marks for this item. They are a template that will be merged with the AI topic, AI data 1, AI data 2 to create the instructions. You can use the following variables in the instructions: {topic}, {ai data1}, {ai data2}. The resulting AI grade will be multiplied by the total words spoken over the target word count, so that answers that are too brief are penalized. Set target word count to 0 if that is not desireable.';
$string['aigrade_feedback'] = 'Feedback Instructions for AI';
$string['aigrade_feedback_desc'] = 'The feedback instructions tell AI how to give feedback to the student on their response. They are a template that will be merged with the AI topic, AI data 1, AI data 2 and feedback language to create the instructions. You can use the following variables in the instructions: {topic}, {ai data1}, {ai data2}, {feedback language}. If the feedback language is the target language, AI is asked to use "easy [target-language]".';
$string['aigrade_feedback_help'] = 'The feedback instructions tell AI how to give feedback to the student on their response. They are a template that will be merged with the AI topic, AI data 1, AI data 2 and feedback language to create the instructions. You can use the following variables in the instructions: {topic}, {ai data1}, {ai data2}, {feedback language}. If the feedback language is the target language, AI is asked to use "easy [target language]".';
$string['aigrade_feedback_language'] = 'AI Feedback Language';
$string['aigrade_feedback_language_help'] = 'Sets the language that feedback will be returned in. Default native and target languages refers to those set in this Minilesson\'s settings. The choice here may be overridden if the user has set their own native language preference.';
$string['aigrade_instructions_preset'] = 'Select a preset from the list to load ready made instructions into the text area below. You can modify the instructions as you wish.';
$string['targetwordcount_title'] = 'Target Word Count';
$string['totalmarks'] = 'Total Marks';
$string['relevancetype_none'] = 'Relevance not considered';
$string['relevancetype_question'] = 'Relevance to the Question (Item Text)';
$string['relevancetype_modelanswer'] = 'Relevance to a Model Answer';
$string['numberonly'] = 'Numbers only';
$string['targetwordcount'] = 'Target Word Count: {$a}';
$string['currentwordcount'] = 'Word Count';
$string['totalmarks_instructions'] = 'The total marks this item contributes to the MiniLesson activity score.';
$string['reallyreattempt'] = 'Your previous attempt will be overwritten. Are you sure you want to try again?';
$string['pr_totalmarks_instructions'] = 'The total marks this passage reading contributes to the MiniLesson activity score. Leave as 0 and total marks will equal the passage word count. A score will be calculated from the percentage read correctly otherwise.';
$string['alternates'] = 'Alternates';
$string['pr_alternates_instructions'] = 'Alternates allows the activity author to specify acceptable mistranscriptions for specific passage words. 1 word set per line. e.g their|there|they\'re See <a href="https://support.poodll.com/support/solutions/articles/19000096937-tuning-your-read-aloud-activity">docs</a> for more details.';
$string['rp_result_read'] = "Words Read";
$string['rp_result_correct'] = "Correct";
$string['rp_result_incorrect'] = "Incorrect";
$string['rp_result_unreached'] = "Not Read";
$string['rp_result_accuracy'] = "Accuracy";
$string['rp_result_score'] = "Score";
$string['showcorrections'] = "Show inline corrections";
$string['hidecorrections'] = "Hide inline corrections";
$string['showitemreview'] = "Show Item Review";
$string['showitemreview_help'] = "Immediately after the student has attempted the item, show them the correct answer and any feedback, if the item supports it.";
$string['showitemreview_details'] = "Immediately after the student has attempted the item, show them the correct answer and any feedback, if the item supports it.";
$string['enablepushtab'] = "Enable Push Tab";
$string['enablepushtab_details'] = "The push tab allows someone with the Minilesson push capability (by default .. managers) to push settings from this activity to other activities on the site.";
$string['push'] = 'Push';
$string['pushpage'] = 'Push Page';
$string['pushpage_explanation'] = 'Use the buttons on this page to push a setting from THIS MiniLesson instance to other MiniLesson activities. Be careful. There is no going back.';
$string['pushpage_clonecount'] = 'Pushing settings from this activity will affect <b>{$a}</b> other activities.';
$string['pushpage_noclones'] = 'There are no other activities in the affected scope. So there is nothing to push settings to.<br><br>';
$string['pushpage_done'] = 'Settings pushed to {$a} MiniLesson activities';
$string['pushpage_scopemodule'] = 'MiniLesson activities (sitewide) with this activity name: <b>{$a}</b>';
$string['pushpage_scopecourse'] = 'MiniLesson activities in this course: <b>{$a}</b>';
$string['pushpage_scopesite'] = 'All MiniLesson activities in the site';
$string['pushpage_scopenone'] = 'NO MiniLesson activities';
$string['pushpage_noactivities'] = 'No MiniLesson activities match the criteria';
$string['pushpage_noitems'] = 'There MiniLesson activities items in this activity';
$string['pushitems'] = 'Lesson Items';
$string['pushitems_details'] = 'The items in this MiniLesson will be pushed to matching MiniLessons. It will only push to MiniLessons in which every item\'s type, order and name match the items in this MiniLesson. It is intended to overwrite only existing items. It will overwrite text, images and audio in the items, but not the item type or order. It will not add new items to the target MiniLessons.';
$string['pushconfirm'] = 'You are about to push the setting: <b>{$a->pushthing}</b> to {$a->clonecount} other activities. Are you sure?';
$string['scopeselector'] = 'Scope: ';
$string['writehere'] = 'Write here ..';
$string['submit'] = 'Submit';
$string['feedback'] = 'Feedback';
$string['totalwords'] = 'Total Words';
$string['sentences'] = 'Sentences';
$string['uniquewords'] = 'Unique Words';
$string['ideacount'] = 'Concepts';
$string['relevance'] = 'Relevance';
$string['original'] = 'Original';
$string['corrected'] = 'Corrected';
$string['answerdetails'] = 'Answer Details';
$string['seeanswerdetails'] = 'see details';
$string['notsubmit'] = 'Not Submitted';
$string['notsubmitted'] = 'You have not submitted your answer. Submit now?';
$string['submitnow'] = 'Submit';
$string['enablenativelanguage'] = 'Learner\'s chosen native language overrides the activity\'s';
$string['enablenativelanguage_details'] = 'When a learner has chosen their own native language (with the native language chooser in a lesson, or in Poodll WordCards), it is used instead of the activity\'s native language: for the translate button, for local translations, for the fiction item, and for AI feedback that is given in the native language (free writing, free speaking and audio chat). When off, every learner gets the activity\'s native language. The activity must also have "Enable native language features" on.';
$string['nopasting'] = "Disable copy/paste";
$string['nopasting_desc'] = "Disable copy/paste into the text area. This is to prevent students from pasting in answers from elsewhere.";
$string['attemptfor'] = 'Attempt: {$a}';
$string['alternatestreaming'] = 'Enable alternate streaming';
$string['alternatestreaming_details'] = 'Streams recorded audio for open transcription. Slightly slower than the default browser transcription. On by default in mobile app on iOS.';
$string['cloudpoodllserver'] = 'Cloud Poodll Server';
$string['cloudpoodllserver_details'] = 'The server to use for Cloud Poodll. Only change this if Poodll has provided a different one.';
$string['language'] = 'Language';
$string['voice'] = 'Voice';
$string['passagegapfill'] = 'Passage GapFill';
$string['hint'] = 'Hint';
$string['hints'] = 'Hints';
$string['hintrtl'] = 'Hint RTL';
$string['hintrtl_desc'] = 'If checked, the hint will be displayed in right-to-left format.';
$string['scatterdefrtl'] = 'Definition RTL';
$string['scatterdefrtl_desc'] = 'If checked, the definition will be displayed in right-to-left format.';
$string['gethints'] = 'Get Hints';
$string['sentenceimage'] = 'Sentence Images';
$string['sentenceimage_help'] = '(optional) Upload image files to be displayed with the sentence prompt. The image file name should match the sentence prompt number, eg. 1.png or 2.jpg';
$string['sentenceaudio'] = 'Sentence Audios';
$string['sentenceaudio_help'] = '(optional) Upload audio files to match the sentence prompt. The audio file name should match the sentence prompt number, eg. 1.mp3 or 2.mp3';
$string['correctthreshold_desc'] = 'The accuracy percentage required to pass the item.';
$string['correctthreshold'] = 'Correct Threshold (%)';
$string['anotherhint'] = 'Another hint';
$string['finish'] = 'Finish';
$string['penalizehints'] = 'Penalize for hints';
$string['penalizehints_desc'] = 'If checked, the student will be penalized for using hints.';
$string['h5pforminstructions'] = 'Select an H5P activity from the content bank and set the number of points this activity should contribute to the MiniLesson. Open the content bank (link below) and choose -add- to create an H5P activity if you need to.';
$string['aigen'] = 'AI Generate';
$string['aigenpage'] = 'AI Generate';
$string['aigenpage_done'] = 'AI Generation Done: {$a} items created and added to the activity.';
$string['aigenpage_explanation'] = 'Select a lesson template and then set the template options. The AI will use the current activity settings and the information you provide to generate the lesson items. The lesson items will be added to the current activity. In most cases the target language of the current MiniLesson will be used as the language for the generated items.';
$string['aigenpage_notemplates'] = 'There are no AI Generate templates for your selected items (yet).';
$string['aigenconfirm'] = 'You are about to use template: <b>{$a->title}</b> to generate {$a->templatecount} items. Are you sure?';
$string['contextmapping:enabled'] = 'Enabled';
$string['contextmapping:title'] = 'Title';
$string['contextmapping:title_desc'] = 'Input Title';
$string['contextmapping:description'] = 'Explanation';
$string['contextmapping:description_desc'] = 'Input Explanation';
$string['contextmapping:type'] = 'Field type';
$string['contextmapping:options'] = 'Field options';
$string['contextmapping:options_desc'] = 'Input Field Options';
$string['aigenmodaltitle'] = 'Enter data for AI Generate';
$string['aigennativelangeasy'] = 'Definitions and translations will be in easy {$a}.';
$string['aigennativelangnotset'] = 'Not set';
$string['generatingitemdata'] = 'Generating item: {$a}';
$string['generatingtextdata'] = 'Making text data for: {$a}';
$string['generatingimagedata'] = 'Making image data for: {$a}';
$string['aigenpageimporting'] = 'Importing AI generated items';
$string['aigenpagecomplete'] = 'AI generation complete';
$string['aigenviewresult'] = 'View AI Generated Items';
$string['aigeninputdefaults:nativelang'] = 'Leave this empty unless the user has named a language: it then falls back to the native language set on the lesson. Generation fails only if the lesson does not set one either.';
$string['aigenmissingrequiredinputs'] = 'Template "{$a->template}" requires a non-empty value for every input it declares, but these were empty: {$a->missing}. There is no default to fall back on, so an empty value here generates content with a hole in it. Do not guess these values or send them empty: ask the user what they should be, or pick a template that does not need them, then try again.';
$string['col:templateid'] = 'ID';
$string['col:name'] = 'Name';
$string['col:timemodified'] = 'Updated at';
$string['col:action'] = 'Action';
$string['action:addtemplate'] = '+ Add template';
$string['action:edittemplate'] = 'Edit';
$string['action:deletetemplate'] = 'Delete';
$string['action:duplicatetemplate'] = 'Duplicate';
$string['action:downloadtemplate'] = 'Download';
$string['templatedeleteconfirmation'] = 'Are you sure want to delete template?';
$string['templateduplicateconfirmation'] = 'Are you sure you want to duplicate this template?';
$string['minilesson:managetemplate'] = 'Manage template';
$string['templatedeleted'] = 'Template deleted successfully';
$string['templateduplicated'] = 'Template duplicated successfully';
$string['uniqueid'] = 'Uniqueid';
$string['version'] = 'Version';
$string['sametemplatefound'] = "Template key used in template with name '{\$a->templatename}'";
$string['uploadtemplate'] = 'Upload template';
$string['error:atleast2jsonfiles'] = 'At least two json files needed';
$string['error:templatefilenotuploaded'] = "Template file with name name '*_template.json' not uploaded";
$string['error:templatefilejsonparsingfailed'] = "Template file with name '{\$a}' can not be readed";
$string['error:configfilenotuploaded'] = "Config file with name name '*_template.json' not uploaded";
$string['error:configfilejsonparsingfailed'] = "Config file with name '{\$a}' can not be readed";
$string['error:configfile:uniqueidmissing'] = 'Template uniqueid not defined in config file';
$string['error:configfile:lessontitlemissing'] = 'Template name not defined config file';
$string['error:configfile:lessondescriptionmissing'] = 'Template description not defined in config file';
$string['action:uploadtemplate'] = 'Upload';
$string['aigentemplatename:passagereading'] = 'Reading and Speaking (generate story)';
$string['aigentemplatename:ayoutubelesson'] = 'YouTube Lesson';
$string['aigentemplatename:youtubefinalelesson'] = 'YouTube Finale (listen and speak)';
$string['aigentemplatename:wordpractice'] = 'Word Practice v1';
$string['aigentemplatename:wordpractice2'] = 'Word Practice v2';
$string['aigentemplatename:wordpractice_v4'] = 'Word Practice v4';
$string['aigentemplatename:audiostory'] = 'Listen to the Story (generate story)';
$string['aigentemplatename:set_of_slides'] = 'Set of Slides';
$string['aigentemplatename:set_of_slides_nopics'] = 'Set of Slides (no images)';
$string['aigentemplatename:reading_aic_passagegen'] = 'Reading + AI Chat (Generated passage)';
$string['aigentemplatename:reading_aic_passageupload'] = 'Reading + AI Chat (Uploaded passage)';
$string['aigentemplatename:keywords_to_ws_sc'] = 'Keywords to Word Shuffle and Scatter';
$string['aigentemplatename:keywords_to_ws_sc_sg'] = 'Word Practice v3';
$string['aigentemplatename:keywordstogapfillsfluency'] = 'Keywords to GapFills / Fluency';
$string['aigentemplatename:dialog_multichoice'] = 'Listen to 4 conversations';
$string['aigentemplatename:image_slides'] = 'Image Slides (5)';
$string['aigentemplatename:choose_best_reply'] = 'Choose the correct reply.';
$string['aigentemplatename:fiction_withpics'] = 'Interactive Story (with pics)';
$string['aigentemplatename:fiction_nopics'] = 'Interactive Story (no pics)';
$string['aigentemplatename:narrativefiction_withpics'] = 'Narrative Story (with pics)';
$string['aigentemplatename:fiction_addpics'] = 'Interactive Story (agent-written, with pics)';
$string['aigentemplatename:vocabcards'] = 'Vocab Cards';
$string['aigentemplatedescription:passagereading'] = 'Enter a list of keywords and a topic, AI will prepare a passage of text and some reading and speaking activities based on it.';
$string['aigentemplatedescription:ayoutubelesson'] = 'Enter a YouTube video id (or URL) and summaries. Poodll will generate a short lesson with multi-choice and speaking activities';
$string['aigentemplatedescription:youtubefinalelesson'] = 'This is a lesson based on a YouTube video story. A related but simplified story is prepared and comprehension, and speaking actvities are built on the story. Finally the student sees the original video that they have been studying';
$string['aigentemplatedescription:wordpractice'] = 'Enter a list of words (5) and a topic and in an image style, Poodll will make a activity with vocab cards, listening and typing gapfills, a space game a free writing activity';
$string['aigentemplatedescription:wordpractice2'] = 'Given a list of words and example sentences, this template will generate a set of practice activities with images and native language hints. You can use up to 9 words. Translations use the native language set in the MiniLesson settings.';
$string['aigentemplatedescription:wordpractice_v4'] = 'Enter 4 - 10 keywords or phrases, and an image style. Translations use the native language set in the MiniLesson settings. They will be used to generate:
i)  a set of vocab cards with translations and example sentences
ii) scatter activity (matching keyword/phrase with translation)
iii)  a wordcards item - listen and choose mode
iv)  a wordcards item - listen and type mode
v)  a wordcards item - choose the word mode
vi)  a wordcards item - type the word mode';
$string['aigentemplatedescription:audiostory'] = 'Enter a topic, the learners language level and a type of story. AI will prepare an audio story with listening and speaking activities.';
$string['aigentemplatedescription:set_of_slides'] = 'This template will create a tutorial slides that are based on a description of what you want to teach.';
$string['aigentemplatedescription:set_of_slides_nopics'] = 'Enter a description of the tutorial that you would like AI to generate, and it will generate a set of slides for you to use.';
$string['aigentemplatedescription:keywordstogapfillsfluency'] = 'Enter a list of words (maximum 30), the learners language level, an image style, and Poodll will make a short activity for students to practice those words. The activity will have an intro page, a listening gapfill, a typing gapfll and speaking gapfill items.';
$string['aigentemplatedescription:reading_aic_passagegen'] = 'This will take a topic and learner level and generate a reading passage that will be used in a passage reading and then an audio chat session that is based on the reading passage.';
$string['aigentemplatedescription:reading_aic_passageupload'] = 'Paste in a reading passage, and 4 short answer questions. These will be used in a passage reading exercise and then an audio chat session that is based on the reading passage.';
$string['aigentemplatedescription:keywords_to_ws_sc'] = 'Enter 4 - 10 keywords. The keywords will be used to generate a word shuffle and scatter activity. The keywords will also be used to generate a picture of each keyword on a blackboard.';
$string['aigentemplatedescription:keywords_to_ws_sc_sg'] = 'Enter 4 - 10 keywords, the language level and an image style. The keywords will be used to generate a set of vocab cards, word shuffle, scatter activity, and space game items. Translations use the native language set in the MiniLesson settings.';
$string['aigentemplatedescription:dialog_multichoice'] = 'Enter 4 dialogs. They will form 4 multi choice questions where the choice of answer is an image representing the currently playing Dialog. The dialogs are in TTS Dialog format. e.g A) I like toast. [new line]  B) Me too.';
$string['aigentemplatedescription:image_slides'] = 'Enter 5 image descriptions and an image style to get 5 image slides';
$string['aigentemplatedescription:choose_best_reply'] = 'Student hears 10 short conversations and must choose the best next reply from the 3 options offered. Each question has a picture. It is based on the Eiken Level 3 English test listening section. You need to enter the  location and situation (usually a problem) for each conversation. eg "two friends at the beach and one has lost their wallet"';
$string['aigentemplatedescription:fiction_withpics'] = 'An interactive story with pics';
$string['aigentemplatedescription:fiction_nopics'] = 'An interactive story with no pics, apart from an introduction screen';
$string['aigentemplatedescription:narrativefiction_withpics'] = 'An interactive fiction item with fewer choices, more story, and pictures.';
$string['aigentemplatedescription:fiction_addpics'] = 'Use this when the teacher gives an idea or premise for a story: you write the story yourself in Yarn, following the fiction authoring guide, which gives a better story than the generated story templates. The teacher does not need to have a script. You choose the story type, and supply the complete story with picture placeholders, one image prompt per placeholder, an image prompt for the poster, and an image style. The story is used exactly as you wrote it. The template generates the pictures and the poster, and builds 2 items: a content page with the poster, and a fiction item with a picture for every placeholder.';
$string['aigentemplatedescription:vocabcards'] = 'A set of vocabulary cards. Enter the list of comma separated words/phrases, and the image style. Cards with the word/phrase, translation, example sentence and a picture will be created. Translations use the native language set in the MiniLesson settings.';
$string['aigentemplatename:youtubefinale_freewrite'] = 'YouTube Finale (listen and free write)';
$string['aigentemplatedescription:youtubefinale_freewrite'] = 'This is a lesson based on a YouTube video story. A related but simplified story is prepared and comprehension, and a writing activity are built on the story.';
$string['aigentemplatename:youtubefinale_freespeak'] = 'YouTube Finale (listen and free speak)';
$string['aigentemplatedescription:youtubefinale_freespeak'] = 'This is a lesson based on a YouTube video story. A related but simplified story is prepared and comprehension, and a speaking activity are built on the story.';
$string['aigentemplatename:passagegapfill_generate'] = 'Passage Gapfill (generate passage)';
$string['aigentemplatedescription:passagegapfill_generate'] = 'Enter a list of keywords, the language level and a topic, AI will generate a passage and a number of "gaps" for students to complete.';
$string['aigentemplatename:fluency_upload'] = 'Fluency (upload sentences)';
$string['aigentemplatedescription:fluency_upload'] = 'Create a Fluency item by supplying  up to 10 sentences which students will practice saying aloud. A picture in the specified image style will be generated to go with each sentence in the item.';
$string['aigentemplatename:passagereading_generate'] = 'Passage Reading (generate passage)';
$string['aigentemplatedescription:passagereading_generate'] = 'Enter a list of keywords, the language level and a topic, AI will generate a reading passage for a read aloud activity.';
$string['aigentemplatename:freespeaking'] = 'Free Speaking';
$string['aigentemplatedescription:freespeaking'] = 'A Free Speaking activity about the topic that you choose. AI will generate the discuussion question and an associated image to accompany it.';
$string['aigentemplatename:wordshuffle_generate'] = 'Word Shuffle (generate sentences)';
$string['aigentemplatedescription:wordshuffle_generate'] = 'Create a Word Shuffle activity by entering 4 - 10 keywords and the user\'s language level. The keywords will also be used to generate sentences, and a picture in the specified image style to go with each sentence, and a translation of each sentence. Translations use the native language set in the MiniLesson settings.';
$string['aigentemplatename:wordshuffle_keywords_generate'] = 'Choose the correct word (generate sentences)';
$string['aigentemplatedescription:wordshuffle_keywords_generate'] = 'Create a choose-the-correct-word activity using a Word Shuffle item. Enter 4 - 10 keywords. The keywords will be used to generate sentences each with a gap and 4 possible word choices. A native language sentence translation and a picture in the specified image style will be generated for each sentence. Translations use the native language set in the MiniLesson settings.';
$string['aigentemplatename:scatter'] = 'Scatter';
$string['aigentemplatedescription:scatter'] = 'Enter 4 - 10 keywords/phrases. The keywords/phrases will be used to generate a scatter activity with matching cards translated into the native language set in the MiniLesson settings.';
$string['aigentemplatename:spacegame'] = 'Space Game';
$string['aigentemplatedescription:spacegame'] = 'Enter 4 - 10 keywords/phrases. The keywords/phrases will be used to generate a space game activity with definitions in the native language set in the MiniLesson settings.';
$string['aigentemplatename:multichoice_image'] = 'Multi choice (image choices)';
$string['aigentemplatedescription:multichoice_image'] = 'An image multi choice question that is created to test comprehension of a passage of text. You need to supply the text passage, user\'s language level, a brief description of the scene/context and an image style';
$string['aigentemplatename:freewriting'] = 'Free Writing';
$string['aigentemplatedescription:freewriting'] = 'A Free Writing activity about the specified topic. AI will generate the question and a picture to accompany it.';
$string['aigentemplatename:listeninggapfill_generate'] = 'Listening GapFill (generate sentences)';
$string['aigentemplatedescription:listeninggapfill_generate'] = 'Creates a Listening GapFill activity from a list of keywords (maximum 30).  A picture in the specified image style will be created to accompany each sentence.';
$string['aigentemplatename:speakinggapfill_generate'] = 'Speaking GapFill (generate sentences)';
$string['aigentemplatedescription:speakinggapfill_generate'] = 'Creates a Speaking GapFill activity from a list of keywords (maximum 30).  A picture in the specified image style will be created to accompany each sentence.';
$string['aigentemplatename:typinggapfill_generate'] = 'Typing GapFill (generate sentences)';
$string['aigentemplatedescription:typinggapfill_generate'] = 'Creates a Typing GapFill activity from a list of keywords (maximum 30). A picture in the specified image style will be created to accompany each sentence.';
$string['aigentemplatename:gapfill_set'] = 'GapFill Set';
$string['aigentemplatedescription:gapfill_set'] = 'Creates a full set of Listening, Speaking and Typing GapFills from a list of words (maximum 30).';
$string['aigentemplatename:audiostory_generate'] = 'Audio Story (generate story)';
$string['aigentemplatedescription:audiostory_generate'] = 'Enter a topic, the learners language level and a type of story. AI will prepare a story and images which is like a short narrated slide show using text to speech to narrate the story.';
$string['aigentemplatename:shadow'] = 'Shadow';
$string['aigentemplatedescription:shadow'] = 'Enter a YouTube URL or ID and it will be turned into an interactive shadowing exercise.';
$string['aigentemplatename:listenandspeak_generate'] = 'Listen and Speak (generate sentences)';
$string['aigentemplatedescription:listenandspeak_generate'] = 'Enter a topic and language level. A Listen and Speak item with 5 sentences will be created. A picture  in the specified image style will be created to accompany each sentence.';
$string['aigentemplatename:dictation_generate'] = 'Dictation (generate sentences)';
$string['aigentemplatedescription:dictation_generate'] = 'Enter a topic and language level. A Dictation item with 5 sentences will be created.';
$string['aigentemplatename:dictationchat_generate'] = 'Dictation Chat (generate sentences)';
$string['aigentemplatedescription:dictationchat_generate'] = 'Enter a topic and language level. A Dictation Chat item with 5 sentences will be created.';
$string['aigentemplatename:shortanswer'] = 'Short Answer';
$string['aigentemplatedescription:shortanswer'] = 'Enter a topic and language level. A short answer question will be created';
$string['aigentemplatename:passagegapfill_upload'] = 'Passage Gapfill (upload passage)';
$string['aigentemplatedescription:passagegapfill_upload'] = 'Enter a text passage, AI will create add number of "gaps" in the passage for students to complete.';
$string['aigentemplatename:passagegapfill_upload_keywords'] = 'Passage Gapfill (upload passage and keywords)';
$string['aigentemplatedescription:passagegapfill_upload_keywords'] = 'Enter a text passage, and a list of keywords,  AI will create add number of "gaps" in the passage for students to complete.';
$string['aigentemplatename:passagereading_upload'] = 'Passage Reading (upload passage)';
$string['aigentemplatedescription:passagereading_upload'] = 'Upload a passage of text, AI will prepare a passage reading activity from it.';
$string['aigentemplatename:wordshuffle_upload'] = 'Word Shuffle (upload sentences)';
$string['aigentemplatedescription:wordshuffle_upload'] = 'Create a Word Shuffle activity by supplying  4 - 10 sentences. A picture in the specified image style will be generated to go with each sentence in the shuffle activity.';
$string['aigentemplatename:listenandspeak_upload'] = 'Listen and Speak (upload sentences)';
$string['aigentemplatedescription:listenandspeak_upload'] = 'Create a Listen and Speak activity by supplying  up to 5 sentences, and an image style. A picture will be generated to go with each sentence in the activity.';
$string['aigentemplatename:dictation_upload'] = 'Dictation (upload sentences)';
$string['aigentemplatedescription:dictation_upload'] = 'Create a Dictation item by supplying  up to 5 sentences.';
$string['aigentemplatename:dictationchat_upload'] = 'Dictation Chat (upload sentences)';
$string['aigentemplatedescription:dictationchat_upload'] = 'Create a Dictation Chat item by supplying  up to 5 sentences. A picture will be generated to go with each sentence in the item.';
$string['aigentemplatename:audiostory_upload'] = 'Audio Story (upload story)';
$string['aigentemplatedescription:audiostory_upload'] = 'Enter a passage of text as the story. AI will prepare a short narrated slide show with images in the specified image style using text to speech to narrate the story.';
$string['aigentemplatename:fluency_generate'] = 'Fluency (generate sentences)';
$string['aigentemplatedescription:fluency_generate'] = 'Create a Fluency item of up to 10 sentences by supplying keywords and the user\'s language level. Students will practice saying the sentences aloud. A picture in the specified image style will be generated to go with each sentence in the item.';
$string['aigentemplatename:typinggapfill_upload'] = 'Typing GapFill (upload sentences)';
$string['aigentemplatedescription:typinggapfill_upload'] = 'Creates a Typing GapFill by supplying up to 30 sentences. A picture in the specified image style will be generated to go with each sentence in the item.';
$string['aigentemplatename:speakinggapfill_upload'] = 'Speaking GapFill (upload sentences)';
$string['aigentemplatedescription:speakinggapfill_upload'] = 'Creates a Speaking GapFill  by supplying up to 30 sentences. A picturein the specified image style will be generated to go with each sentence in the item.';
$string['aigentemplatename:listeninggapfill_upload'] = 'Listening GapFill (upload sentences)';
$string['aigentemplatedescription:listeninggapfill_upload'] = 'Creates a Listening GapFill  by supplying up to 30 sentences. A picture in the  specfied image style will be generated to go with each sentence in the item.';
$string['aigentemplatename:reading_speaking_upload'] = 'Reading and Speaking (upload story and keywords)';
$string['aigentemplatedescription:reading_speaking_upload'] = 'Supply a short text story, and some keywords from the story. AI will prepare a simple text to speech narration, and some reading and speaking activities based on the story. Images will be generated in the specified image style.';
$string['aigentemplatename:listentothestory_upload'] = 'Listen to the Story (upload story)';
$string['aigentemplatedescription:listentothestory_upload'] = 'Upload a short story and the learners language level. AI will prepare an narrated audio story with images, and some listening and speaking activities.';
$string['aigentemplatename:wordshuffle_upload_markup'] = 'Word Shuffle (upload with markup)';
$string['aigentemplatedescription:wordshuffle_upload_markup'] = 'Create a Word Shuffle item by supplying:
 i)  4 - 10 sentences already marked up with shuffle words, hints and distractors.
ii) The same sentences with no mark up, hints or distractors.
iii) An image style
 A picture in the specified image style will be generated to go with each sentence in the Word Shuffle item.';
$string['aigentemplatename:listeninggapfill_upload_markup'] = 'Listening GapFill (upload sentences with markup)';
$string['aigentemplatedescription:listeninggapfill_upload_markup'] = 'Create a Listening GapFill item by supplying:
 i)  1 - 30 sentences already marked up with gap words and hints (optional).
ii) The same sentences with no mark up or hints.
iii) An image style
 A picture in the specified image style will be generated to go with each sentence in the  Listening GapFill item.';
$string['aigentemplatename:speakinggapfill_upload_markup'] = 'Speaking GapFill (upload sentences with markup)';
$string['aigentemplatedescription:speakinggapfill_upload_markup'] = 'Create a Speaking GapFill item by supplying:
 i)  1 - 30 sentences already marked up with gap words and hints (optional).
ii) The same sentences with no mark up or hints.
iii) An image style
 A picture in the specified image style will be generated to go with each sentence in the Speaking GapFill item.';
$string['aigentemplatename:typinggapfill_upload_markup'] = 'Typing GapFill (upload sentences with markup)';
$string['aigentemplatedescription:typinggapfill_upload_markup'] = 'Create a Typing GapFill item by supplying:
 i)  1 - 30 sentences already marked up with gap words and hints (optional).
ii) The same sentences with no mark up or hints.
iii) An image style
 A picture will be generated in the specified image style to go with each sentence in the Typing GapFill item.';
$string['aigentemplatename:listenandspeak_upload_markup'] = 'Listen and Speak (upload sentences with markup)';
$string['aigentemplatedescription:listenandspeak_upload_markup'] = 'Create a Listen and Speak activity by supplying  up to 5 formatted sentences. Optionally  in the formatted sentences also supply  "correct response"s and "display sentence"s, for where the audio prompt to the user differs to what they see or are expected to say in response. A picture in the specifieed image style will be generated to go with  each sentence from the "clean" unformatted sentence.';
$string['aigentemplatename:spacegame_upload'] = 'Space Game (upload)';
$string['aigentemplatedescription:spacegame_upload'] = 'Enter up to ten matching pairs that will be used to make a Space Game item where students will match the pair by shooting the correct alien.';
$string['aigentemplatename:scatter_upload'] = 'Scatter (upload)';
$string['aigentemplatedescription:scatter_upload'] = 'Enter up to ten matching pairs that will be used to make a Scatter item where students will match the pairs by tapping the correct cards.';
$string['aigentemplatename:vocabcards_upload_markup'] = 'Vocab Cards (upload with markup)';
$string['aigentemplatedescription:vocabcards_upload_markup'] = 'A set of vocabulary cards. Each card can have up to 4 lines of text: usually keyword | keyword-translation | keyword-examplesentence|keyword-examplesentence-translation
An image will be generated for each card based on the keyword and the image style specified';
$string['aigentemplatename:fluency_upload_markup'] = 'Fluency (upload sentences with markup)';
$string['aigentemplatedescription:fluency_upload_markup'] = 'Create a Fluency item by supplying  up to 10 formatted sentences which students will practice saying aloud. A picture will be generated to go with each sentence in the item from the specified image style and unformatted sentences.';
$string['aigentemplatename:freewriting_upload'] = 'Free Writing (Upload question)';
$string['aigentemplatedescription:freewriting_upload'] = 'Enter a question or topic about which students will write. A freewriting item and an accompanying image will be generated.';
$string['aigentemplatename:freespeaking_upload'] = 'Free Speaking (upload question)';
$string['aigentemplatedescription:freespeaking_upload'] = 'Enter a question or topic about which students will speak. A free speaking activity and an accompanying image will be generated.';
$string['aigentemplatename:audiochat_generate'] = 'Audio Chat (Generate question)';
$string['aigentemplatedescription:audiochat_generate'] = 'Enter a topic and the user\'s language level, AI will generate a discussion question suitable for the learner to chat about.';
$string['aigentemplatename:audiochat_upload'] = 'Audio Chat (Upload discussion question)';
$string['aigentemplatedescription:audiochat_upload'] = 'Enter a discussion question that will be used in an Audio Chat for the user and AI to talk about';
$string['aigentemplatename:grammar_slides'] = 'Grammar Explanation Slides';
$string['aigentemplatedescription:grammar_slides'] = 'This template will create a set of slides to teach the specified grammar point. The target language of the MiniLesson will be used for examples, and the native language set in the MiniLesson settings will be used to do the explaining.';
$string['aigentemplatename:grammar_choosewords_v1'] = 'Grammar Lesson (slides+choose words V1)';
$string['aigentemplatedescription:grammar_choosewords_v1'] = 'Provide the grammar point, up to 6 keywords/keyphrases. The native language set in the MiniLesson settings is used for explanations. A  lesson with a slides tutorial, choose-the-word item and type-the-word item will be created. Use this template for grammar points where the correct choice of word/phrase is important. (e.g \'by\' or \'until\'). For this template the choose-the-word choices should be the same for each sentence. ';
$string['aigentemplatename:grammar_shufflewords'] = 'Grammar Lesson (slides+shuffle words)';
$string['aigentemplatedescription:grammar_shufflewords'] = 'Provide the grammar point and keywords, and a lesson with a slides tutorial and shuffle-the-words item and type-the-word item will be created. Use this template for grammar points where word order in the sentence is important. It is also a generally useful template because it can be used with most sets of sentences. The native language set in the MiniLesson settings is used for explanations.';
$string['aigentemplatename:grammar_choosewords_v2'] = 'Grammar Lesson (slides+choose words V2)';
$string['aigentemplatedescription:grammar_choosewords_v2'] = 'Provide the grammar point and language level. The native language set in the MiniLesson settings is used for explanations. A  lesson with a slides tutorial, choose-the-word item and type-the-word item will be created (6 sentences each). Use this template for grammar points where phrase-composition/word-form is important (e.g  comparatives  "more X" vs "Xer"). For this template choose-the-word choices should be different for each sentence. ';
$string['aigentemplatename:cefr_a2'] = 'CEFR A2 Template';
$string['aigentemplatedescription:cefr_a2'] = 'Enter 4 - 10 keywords, a passage of text that uses those keywords, some questions and topic for an audio chat, and an image style. Those inputs will be used to generate a set of vocab cards, word shuffle, listen and speak , audio chat and free speaking. Translations use the native language set in the MiniLesson settings.';
$string['generationnotice'] = '<p>NB: After pressing save changes, please be patient. It may take a minute or two to complete</p>';
$string['processaigentask'] = 'Process AI template generation task';
$string['oauthresourcedescription'] = 'this site\'s MiniLesson AI generation tools - creating and managing MiniLessons on your behalf';
$string['successful'] = 'Successful';
$string['col:progress'] = 'Progress';
$string['col:timecreated'] = 'Scheduled On';
$string['col:usageid'] = '#';
$string['processpending'] = 'Process pending';
$string['processinprogress'] = 'In progress';
$string['multichoiceanswers'] = "Answers";
$string['multichoiceanswerimages'] = "Answer Images";
$string['multichoiceansweraudios'] = "Answer Audios";
$string['mcanswerresponses'] = 'Enter the answer options in the text area below. Each item should be a on a new line. Minimum of 2 options. Maximum of 4 options.';
$string['mcimageresponses'] = '(optional) Upload image files to be displayed with the answer option. The image file name should match the answer number, eg. 1.png or 2.jpg. Make sure to also choose to show images in the display options for this question.';
$string['mcaudioresponses'] = '(optional) Upload audio files to match the answer option. The audio file will be used instead of TTS audio. The audio file name should match the answer number, eg. 1.mp3 or 2.mp3.  Make sure to also choose to use audio in the display options for this question.';
$string['multiaudioaudioresponses'] = '(optional) Upload audio files to match the answer option. The audio file will be used instead of TTS audio. The audio file name should match the answer number, eg. 1.mp3 or 2.mp3.';
$string['audiochat_instructions'] = 'Instructions for AI';
$string['audiochat_instructions_instructions'] = 'The instructions are a template that combines with the AI role, AI voice, topic, AI custom data 1, AI custom data 2, student submission (on free writing or free speaking) and student native language to create the instructions passed to AI. You can use the following variables in the instructions: {ai role}, {ai voice}, {target language}, {native language}, {feedback language}, {ai data1}, {ai data2}, {student submission} and {topic}. {feedback language} is the native language, or easy target language if the native language is the target language. The default instructions are usually fine. But you can change them if you have a different use case.';
$string['audiochat_role'] = 'AI Role';
$string['audiochat_voice'] = 'AI Voice';
$string['audiochat_role_default'] = 'A helpful language teacher';
$string['audiochat_topic'] = 'The Chat Topic';
$string['audiochat_topic_default'] = 'What did you do today?';
$string['audiochat_native_language'] = 'Student native language';
$string['wordshuffledesc'] = 'Enter the list of items in the text area below. Each item should be on a new line. Surround words that should be shuffled with square brackets: [ ]. Add a hint/translation (optional) after the sentence by first placing a pipe character: |. Add distractor words (optional) after the hint by placing another pipe character. The format is:<br>Sentence with [word1] and [word2] to shuffle.| a hint | distractor1 distractor2 <br>e.g The [cat] sat on the [mat].| NB subject comes first | fat yat';
$string['wordshuffle_results'] = 'WordShuffle Results.';
$string['wordshuffle_shuffleorder'] = 'Shuffle sentence order';
$string['wordshuffle_shuffleorder_desc'] = 'If checked, the order in which the sentence sets are presented to the student is randomized. Each sentence keeps its matching image and audio.';
$string['scatteritems'] = 'Scatter Items.';
$string['enterscatteritems'] = 'Enter the list of items in the text area below. Each item should be on a new line. The format is:<br>Term | Definition<br>e.g Egg|White oval thing';
$string['openaikey'] = 'OpenAI Key';
$string['openaikey_details'] = 'The OpenAI key is used for AudioChat. It is not required or used currently for other item types. Audio chats in activities set to the Dublin, Frankfurt, London or Cape Town region use OpenAI\'s Europe endpoint (eu.api.openai.com). That endpoint only accepts keys from an OpenAI project created with Europe as its data residency region, so sites in those regions should use a key from such a project.';
$string['textgenerationfailed'] = 'Text generation failed when processing {$a->itemindex} {$a->itemtype} ';
$string['failed'] = 'Failed';
$string['audiostoryzoomandpan'] = 'Zoom and Pan';
$string['zoomandpannone'] = 'none';
$string['zoomandpanlite'] = 'slow';
$string['zoomandpanmedium'] = 'medium';
$string['zoomandpanmore'] = 'faster';
$string['audiochatsessionactive'] = 'Chat is Active !!';
$string['audiochatsessionconnecting'] = 'Starting. It may take 15s to connect.';
$string['audiochatsessionstart'] = "Start";
$string['audiochatsessionend'] = "End the chat";
$string['audiochatsessiontryagain'] = "Try Again";
$string['audiochatsessionfinished'] = "Finished";
$string['audiochatcancelconnecting'] = "Cancel";
$string['gradebywordcount'] = "This activity was graded based on the number of words spoken in the transcript.";
$string['audiochat_gradeexplanation'] = 'Grade Explanation';
$string['audiochat_conversation'] = 'Conversation';
$string['audiochat_gradeinstructions'] = 'Feedback/Scoring Instructions for AI';
$string['audiochat_gradeinstructions_instructions'] = 'The score/feedback instructions should tell how to build feedback, and a "score" from 0 - 100. They are a template that will be merged with the AI role, AI voice, topic, AI custom data 1, AI custom data 2,student submission, and student native language to create the instructions. You can use the following variables in the instructions: {ai role}, {ai voice}, {target language}, {native language}, {feedback language}, {ai data1}, {ai data2}, {student submission} and {topic}. Use {feedback language} to set the language of the feedback. It is the native language, or easy target language if the native language is the target language.';
$string['audiochat_aidata1'] = 'Custom AI Data 1';
$string['audiochat_aidata2'] = 'Custom AI Data 2';
$string['audiochat_autosend'] = 'Auto Send';
$string['audiochat_autosend_desc'] = 'If checked, turn-detection is automatic. The AI will automatically send the student audio when it detects that they have stopped speaking. For young or slower speakers that might be frustrating. If unchecked, audio is submitted when the microphone stop button is pressed.';
$string['clicktosend'] = 'click to send';
$string['cantchat'] = 'Chat is NOT available. To use this item type you must have a valid {$a} key set in the MiniLesson activity admin settings.';

$string['confirm_desc'] = 'You have not finished this step. Are you sure want to go to the next step?';

$string['ai_topic'] = 'Topic';
$string['ai_data1'] = 'AI Data1';
$string['ai_data2'] = 'AI Data2';
$string['ai_topic_help'] = 'Topic is an optional field {topic} that can be merged with the grading or feedback instructions to provide context for the AI.';
$string['ai_data1_help'] = 'AI Data2 is an optional field {ai data1} that can be merged with the grading or feedback instructions to provide context for the AI.';
$string['ai_data2_help'] = 'Topic is an optional field {ai data2} that can be merged with the grading or feedback instructions to provide context for the AI.';

$string['instructionprompt'] = 'Instruction ';

$string['freewriting:gradingprompt1'] = 'Default';
$string['freewriting:gradingprompt2'] = 'Short Answer - requires the correct answer (ai data1)';
$string['freewriting:gradingprompt3'] = 'Describe the picture - requires a picture description (ai data1)';
$string['freewriting:gradingprompt4'] = 'Re-tell the story - requires a story summary (ai data1)';
$string['freewriting:gradingprompt_dec1'] = 'Deduct 1 point for each grammar, spelling or punctuation error.';
$string['freewriting:gradingprompt_dec2'] = 'The correct answer is "{ai data1}" Give 0 marks for an incorrect answer.
Give 2 marks for a full sentence that has the correct meaning, Give 1 mark for a broken sentence that has the correct meaning.';
$string['freewriting:gradingprompt_dec3'] = 'The student is describing a picture. The picture depicts the following scene: [{topic}]
Give 2 points for each grammatically correct sentence that the student uses to describe part of the picture. Give 1 point if the sentence is almost correct.';
$string['freewriting:gradingprompt_dec4'] = 'The student is re-telling a story. The story is: [{topic}]
Give 2 points for each grammatically correct sentence that the student uses in their submission. Give 1 point if the sentence is almost correct.';
$string['freewriting:feedbackprompt1'] = 'Default';
$string['freewriting:feedbackprompt2'] = 'Describe the picture - requires a picture description (ai data1)';
$string['freewriting:feedbackprompt3'] = 'Re-tell the story - requires a story summary (ai data1)';
$string['freewriting:feedbackprompt_dec1'] = 'Explain each mistake simply.';
$string['freewriting:feedbackprompt_dec2'] = 'Explain major grammar mistakes simply. Suggest any elements of the scene that the student did not describe.';
$string['freewriting:feedbackprompt_dec3'] = 'Explain major grammar mistakes simply. Suggest any elements of the story that the student did not include.';

$string['freespeaking:gradingprompt1'] = 'Default';
$string['freespeaking:gradingprompt2'] = 'Short Answer - requires the correct answer (ai data1) ';
$string['freespeaking:gradingprompt3'] = 'Describe the picture - requires a picture description (topic) ';
$string['freespeaking:gradingprompt4'] = 'Re-tell the story - requires a story summary (topic)';
$string['freespeaking:gradingprompt_dec1'] = 'Deduct 1 point for each grammar error.';
$string['freespeaking:gradingprompt_dec2'] = 'The correct answer is "{ai data1}" Give 0 marks for an incorrect answer.
Give 2 marks for a full sentence that has the correct meaning, Give 1 mark for a sentence with mistakes that has the correct meaning';
$string['freespeaking:gradingprompt_dec3'] = 'The student is describing a picture. The picture depicts the following scene: [{topic}]
Give 2 points for each grammatically correct sentence that the student uses to describe part of the picture. Give 1 point if the sentence is almost correct.';
$string['freespeaking:gradingprompt_dec4'] = 'The student is re-telling a story. The story they are re-telling is: [{topic}]
Give 2 points for each grammatically correct sentence that the student uses in their submission. Give 1 point if the sentence is almost correct.';
$string['freespeaking:feedbackprompt1'] = 'Default';
$string['freespeaking:feedbackprompt2'] = 'Describe the picture- requires a picture description (topic) ';
$string['freespeaking:feedbackprompt3'] = 'Re-tell the story - requires a story summary (topic)';
$string['freespeaking:feedbackprompt_dec1'] = 'Explain each grammar mistake simply. Do not comment on spelling or punctuation.';
$string['freespeaking:feedbackprompt_dec2'] = 'Explain non minor grammar mistakes simply. Do not comment on spelling or punctuation. Suggest any elements of the scene that the student did not describe.';
$string['freespeaking:feedbackprompt_dec3'] = 'Explain non minor grammar mistakes simply. Do not comment on spelling or punctuation. Suggest any elements of the story that the student did not describe.';
$string['instructionsprompt_header'] = 'Instructions Prompt Header';
$string['instructionsprompt'] = 'Instructions Prompt';
$string['gradingprompt_header'] = 'Grading Prompt Header';
$string['gradingprompt'] = 'Grading Prompt';
$string['feedbackprompt_header'] = 'Feedback Prompt Header';
$string['feedbackprompt'] = 'Feedback Prompt';
$string['defaulttargetlanguage'] = "Default target language";
$string['defaultnativelanguage'] = "Default native language";

$string['audiochat:instructionsprompt1'] = 'Open discussion - requires a topic';
$string['audiochat:instructionsprompt2'] = 'Discussing a picture - requires a picture description (topic) and questions (ai data1)';
$string['audiochat:instructionsprompt3'] = 'Discussing a passage - requires a passage (topic) and questions (ai data1)';
$string['audiochat:instructionsprompt_dec1'] = "You are {ai role}. Your name is {ai voice}. You are teaching {target language}. The student is learning to speak {target language}. Today the discussion topic is: {topic}. Please discuss it with your student. Speak simply and slowly. Your responses should be brief. Your aim is to give the student opportunity to speak. Explain words and concepts in the student's native language if they do not understand.";
$string['audiochat:instructionsprompt_dec2'] = 'You are {ai role}. Your name is {ai voice}. You are teaching {target language}. The student is learning to speak {target language}. The student is looking at a picture the depicts the following scene: "{topic}"

Your task is to ask the student the following questions, one at a time: {ai data1}

Speak simply and slowly. Your responses should be brief. Do not comment on the content of their response or if it was correct. But help them if they did not understand your question. When the student has answered all the questions, thank them and tell them to "press the end button."';
$string['audiochat:instructionsprompt_dec3'] = 'You are {ai role}. Your name is {ai voice}. You are teaching {target language}. The student is learning to speak {target language}. The student has just read the following passage: "{topic}"

You task is to ask the student the following questions, one at a time: {ai data1}

Speak simply and slowly. Your responses should be brief. Do not comment on the content of their response or if it was correct. But help them if they did not understand your question. When the student has answered all the questions, thank them and tell them to "press the end button."';
$string['audiochat:feedbackprompt1'] = 'Open Discussion';
$string['audiochat:feedbackprompt2'] = 'Discussion with questions - requires points and questions (ai data1)';
$string['audiochat:feedbackprompt_dec1'] = "For the score consider the following criteria: relevance to topic: '{topic}', fluency, and vocabulary usage. For feedback it should be simple, and in {feedback language}.";
$string['audiochat:feedbackprompt_dec2'] = "Give 25 points for each correct answer to a question that was answered by the student. Give 0 points for incorrect answers. Give the student feedback on their use of language, and on their answers. Give feedback in {feedback language}. These are the questions: {ai data1}";

$string['hidecorrection'] = 'Hide corrections';
$string['showgrade'] = "Show Grade";
$string['starrating'] = "Star Rating - default";
$string['starratings'] = 'Star ratings';
$string['starthresholds'] = 'Stars for each score';
$string['starthresholds_details'] = 'Set the lowest score (%) that gives each number of stars. A score below the 1 star score gets no stars. These stars are shown on the results page and in the feedback of items that show stars. Fluency and speech cards are not affected: they give 5 stars when the student reaches the pass mark of the item.';
$string['starthresholds_errnumber'] = 'Each score must be a whole number from 0 to 100.';
$string['starthresholds_errorder'] = 'Each score must be higher than the score for one star fewer.';
$string['starthresholds_minfor'] = 'Lowest score for {$a} out of 5 stars';
$string['starthresholds_minscore'] = 'Lowest score';
$string['starthresholds_numstars'] = '{$a} out of 5 stars';
$string['starthresholds_range'] = '{$a->from}% to {$a->to}%';
$string['starthresholds_rangeone'] = '{$a->from}%';
$string['starthresholds_rangesheading'] = 'With these settings, students get:';
$string['starthresholds_stars'] = 'Stars';
$string['percentagescore'] = "Percentage Score";
$string['detailedresults'] = 'Detailed Results - default';
$string['basicresult'] = 'Basic Results';
$string['showresult'] = 'Show Result';
$string['aigradingandfeedback'] = 'AI Grading and Feedback';
$string['resultsdisplay'] = 'Results Display';

$string['manageminilessonitem'] = 'Manage Lesson Items';
$string['successfullyupdated'] = 'Successfully updated';
$string['manageminilessonitems_explanation'] = 'Here you can set the visibility of items in the "Add new item" dialog. Toggling hide and show here will not affect the items that have already been created.';

$string['completionwhenfinished'] = 'The student has finished the activity.';
$string['completionwhenfinisheddesc'] = 'Complete all the activity steps.';
$string['completiondetail:finished'] = 'Finish all steps in the activity';
$string['completiondetail:mingrade'] = 'Receive a grade of {$a}% or higher';
$string['mingrade_help'] = 'The minimum grade required to "complete" this activity.';
$string['mingrade'] = 'Minimum Grade';

$string['reorder'] = 'Reorder';
$string['chooseitem'] = 'Choose item';


$string['noitemyet'] = 'There are no items in this MiniLesson. Press the \'Add new item\' button and choose an item type to get started.';
$string['addingcontent'] = "Click on ‘Add new item’ to start adding content";
$string['hidewarning'] = "Hide fair results";
$string['hidewarning_details'] = "Only show correct (green) and incorrect (red). ie Don't show almost correct (orange)";
$string['responsetype'] = 'Response Type';
$string['audiorecorder'] = 'Audio Recorder';
$string['textinput'] = 'Text Input';
$string['partiallycorrectresponses'] = 'Partially Correct Answers';
$string['partiallycorrectmarks'] = 'Partially Correct Marks';

$string['lessonbank'] = 'Lesson Bank';
$string['keyword'] = 'Keyword';
$string['keywordcolon'] = 'Keyword:';
$string['descriptioncolon'] = 'Description:';
$string['itemscolon'] = 'Items:';
$string['showadvanced'] = 'Show Advanced';
$string['level'] = 'Level';
$string['items'] = 'Items';
$string['lessonitemcreate'] = 'Lesson Item Created Successfully';
$string['error:functionnotfound'] = 'Function not found';
$string['lessonbank:desc'] = 'You can import ready made items from the lesson bank into your MiniLesson activity. Search using the form below and use the "import" button in the search item result to import the lesson items.';
$string['enablelessonbank'] = 'Enable Lesson Bank';
$string['enablelessonbank_details'] = 'Enable Lesson Bank';
$string['lessonbankurl'] = 'Lesson Bank URL';
$string['lessonbankurl_details'] = 'Lesson Bank URL';
$string['notconfigured'] = 'Lesson Bank URL not configured';
$string['lessonbank:badresponse'] = 'The lesson bank did not return a usable response.';
$string['lessonbank:loadmoreerror'] = 'Could not load more lessons from the lesson bank: {$a}';

$string['hideitemscores'] = 'Hide All Results';
$string['shuffleanswer'] = 'Shuffle answers';
$string['enterslidesmarkdown'] = 'Enter Slides Markdown. Markdown is a sort of shorthand syntax for creating HTML. See the <a href="https://poodll.freshdesk.com/a/solutions/articles/19000169462" target="_blank">Slides Markdown Guide</a> for details.';
$string['slidesmarkdown'] = 'Slides Markdown';
$string['slides:attachments'] = 'Attachments';
$string['slides:theme'] = 'Theme';
$string['slides:fontsize'] = 'Fontsize';
$string['slides:fontsmallest'] = 'Smallest  ';
$string['slides:fontsmaller'] = 'Smaller';
$string['slides:fontsmall'] = 'Small';
$string['slides:fontstandard'] = 'Standard';
$string['slides:fontlarge'] = 'Large';
$string['slides:fontlarger'] = 'Larger';
$string['slides:fontlargest'] = 'Largest';
$string['slides:preview'] = 'Preview';
$string['slides:previewmodaltitle'] = 'Preview';
$string['fiction:preview'] = 'Preview';
$string['fiction:previewmodaltitle'] = 'Preview';
$string['fiction:attachments'] = 'Attachments';
$string['shownonoptions'] = 'Show Non-Options';
$string['shownonoptions_desc'] = 'If \'yes\' options in the story that are not available (yet) to the user will be shown as disabled buttons. If \'no\' they will be hidden completely.';
$string['flowthroughmessages'] = 'Flowthrough';
$string['flowthroughmessages_desc'] = 'If \'yes\' sequential messages from the story will come through without the user pressing \'continue\', until it is the user\'s turn to choose an option.';
$string['enterfictionyarn'] = 'Enter the story in Yarn format. Yarn format is a sort of shorthand syntax for creating interactive stories. See the <a href="https://docs.yarnspinner.dev/beginners-guide" target="_blank">Yarn Guide</a> for details. Also see the <a href="https://support.poodll.com/en/support/solutions/articles/19000171644-item-type-fiction" target="_blank">Poodll documentation.</a>';
$string['fictionyarn'] = 'Fiction Yarn';
$string['templatetags'] = 'Template tags';
$string['templateagentonly'] = 'Agent only (hidden)';
$string['templateagentonly_help'] = 'If set to Yes, this template is hidden from the AI generation page that users see. It remains available to agents and to anyone using it directly. Use this for templates that are intended for automated/agent use or that would not commonly be needed.';

$string['hideanswertext'] = 'Hide Answer Text';
$string['hideanswertext_detail'] = 'When using images or audio as answers, check this option to hide the answer text from the
student. The answer text will be used when displaying results';
$string['hideanswer_abcd'] = 'Show A,B,C,D in place of text';
$string['hidequestiontext'] = 'Hide Question Text';
$string['hidequestion_no'] = 'No - show the question';
$string['hidequestion_yes'] = 'Yes - hide the question';

$string['answerlayout'] = "Answer Layout";
$string['twocolumn'] = "2 Column";
$string['correctfeedback'] = "Correct Feedback";
$string['correctfeedbackinstructions'] = "Feedback to be shown that explains the correct answer. (optional)";

$string['audiochat_student_submission'] = 'Student Submission';

$string['translatetoimport'] = 'Translate to import';
$string['nativelang'] = 'Learner\'s Native Language';
$string['nativelang_details'] = 'The learner\'s first language. AI uses it for feedback, and for definitions and translations when it generates items.';
$string['nativelang_help'] = 'The learner\'s first language. AI uses it for feedback, and for definitions and translations when it generates items. If it is not set, or is the same as the target language, AI uses easy target language instead.';
$string['nativetranslation'] = 'Enable native language features';
$string['translatetext'] = 'Translate this text';
$string['translating'] = 'Translating ...';
$string['nativetranslation_details'] = 'Turns on three things in an activity: a button that translates text into the learner\'s native language (in TTS dialogs, multichoice and multichoice quiz feedback, and as tap-to-translate in the fiction item), pre-translated hints and definitions, and using the native language a learner chose instead of the activity\'s. The last two also need their own settings on this page to be on. This is the default for new activities. Each activity has its own setting.';
$string['nativetranslation_help'] = 'Turns on three things in this activity: a button that translates text into the learner\'s native language, pre-translated hints and definitions, and using the native language a learner chose instead of the activity\'s. Each works only where the site\'s native language settings allow it. When off, every learner gets the activity\'s native language and none of these are offered.';
$string['nativelangsupport'] = 'Native language support';
$string['nativelangreadonly_desc'] = 'Set on the <a href="{$a}">general settings page</a>. New activities start with this native language, and authors are expected to write hints and translations in it.';
$string['enablelocaltranslations'] = 'Pre-translated hints and definitions';
$string['enablelocaltranslations_details'] = 'Hints, card translations, matching words and definitions written in a native language are translated in the background when an item is saved, into the languages chosen below. Learners then see them in their native language straight away, without asking. Text in the language being taught is not translated. Not all items support translation. The activity must also have "Enable native language features" on.';
$string['localtranslationlangs'] = 'Local translation languages';
$string['localtranslationlangs_details'] = 'Translations are made in these languages. Each language costs an AI request for every item that has native language text, so choose only the languages your learners use.';
$string['localtranslations'] = 'Pre-translated hints and definitions';
$string['localtranslations_intro'] = 'This item\'s native language text, as it is shown to learners who chose another native language.';
$string['localtranslations_kept'] = 'Kept as written, because it is in the language being taught:';
$string['localtranslations_made'] = '{$a->made} of {$a->total} made';
$string['localtranslations_translation'] = 'Translation';
$string['localtranslations_missing'] = 'Some translations are not made yet (shown as a dash). They are made in the background after the item is saved, or when a learner who needs them views the item.';
$string['localtranslations_nolangs'] = 'No languages are chosen for local translations. Choose them on the Native language support settings page.';
$string['localtranslations_norows'] = 'Translations are made in the background when the item is saved.';
$string['localtranslations_notmade'] = 'Not made yet';
$string['localtranslations_source'] = 'Text as written';
$string['regeneratelocaltranslations'] = 'Make the translations again';
$string['regeneratelocaltranslations_details'] = 'Delete this item\'s translations and make them all again when the item is saved.';
$string['task_generate_local_translations'] = 'Make local translations for a lesson item';
$string['audioavatar'] = 'Audio Avatar';
$string['audiochat_student_submission_instructions'] = 'If applicable set a Free Writing or Free Speaking item from earlier in the lesson. The transcript of the students submission can be passed into the AI prompt as context variable {student submission}. ';
$string['aicontextheading'] = 'AI Context Data';
$string['aicontext_instructions'] = 'The fields that follow are optional. They can be used to provide additional context (information in the prompt) to the AI when generating the lesson items. The fields can be referenced in the AI prompt using variables like: {ai data1}, {ai data2}.';

$string['perpage'] = 'Perpage';
$string['foundlessons'] = 'Found {$a} lessons';
$string['targetlang'] = 'Target Lang';
$string['nolessonitemfound'] = 'No item found';

$string['presentationmode'] = 'Presentation Mode';
$string['presentationmode_plain'] = 'Plain';
$string['presentationmode_mobile_chat'] = 'Mobile Chat';
$string['presentationmode_storymode'] = 'Story Mode';
$string['presentationmode_immersivedark'] = 'Immersive Dark';
$string['presentationmode_immersivebright'] = 'Immersive Bright';
$string['presentationmode_immersivepaper'] = 'Immersive Paper';

$string['fiction_start'] = 'Start';
$string['fiction_restart'] = 'Restart';
$string['fiction_mute'] = 'Mute sounds';
$string['fiction_unmute'] = 'Unmute sounds';
$string['fiction_translate'] = 'Show translation';
$string['fiction_history'] = 'Show history';
$string['fiction_history_close'] = 'Close history';
$string['fiction_readaloud'] = 'Read aloud button';
$string['fiction_readaloud_details'] = 'If checked, each message in the story will have a button underneath it which reads it aloud.';
$string['fiction_readaloudaria'] = 'Read this text aloud';

$string['fiction:syntaxcheckbutton'] = 'Syntax Check';
$string['fiction:taptranslatearia'] = 'Translate this text';
$string['yarnsyntaxok'] = 'Yarn Syntax Ok';
$string['yarnsyntaxnotok'] = 'Yarn Syntax Not Ok';
$string['yarnsyntaxwarnings'] = 'The story will work, but check these:';

$string['aimanager'] = 'AI Manager';
$string['aimanager_desc'] = 'The AI Manager allows you to select which AI provider to use for various purposes in MiniLesson.';
$string['grade_student_submission'] = 'Grade student submission';
$string['grade_student_submission_desc'] = 'Where MiniLesson sends student work for AI grading, correction, relevance, idea count and CEFR level: Cloud Poodll (the default) or a Moodle AI provider that can generate text. If a provider is chosen and it fails, the request fails. It is not sent to Cloud Poodll.';
$string['generate_code'] = 'Generate code';
$string['generate_code_desc'] = 'Where HTML, Yarn or other code is generated using the AI helper tool above the code editor in the MiniLesson item\'s instance form. e.g in the Fiction item.';
$string['lessonbank_details'] = 'Lesson bank details';
$string['lessonbank_details_desc'] = 'Where the lesson bank fields (such as level and topic) of an AI generated lesson are filled in. This setting is only shown on a lesson bank site.';
$string['aiprovider_unavailable'] = 'The Moodle AI provider chosen in the MiniLesson AI Manager settings is not available. It may be disabled, deleted, or not set up for text generation.';
$string['aiprovider_badreply'] = 'The Moodle AI provider did not reply in the expected format.';
$string['cloudpoodll'] = 'Cloud Poodll';
$string['choosenativelanguageinstructions'] = 'Set your native language here. It may be used to provide feedback and help in the activity.';
$string['downloadtranslationmodel'] = 'Download Translation Model';
$string['downloadtranslationmodel_desc'] = 'This item uses translation features. Would you like to download the translation model? (This is a one-time download)';
$string['download'] = 'Download';
$string['downloadingtranslator'] = 'Downloading translator: {$a}%';
$string['fiction:translating'] = 'Translating ...';
$string['ttsdialog:translating'] = 'Translating ...';
$string['ttsdialog:back'] = 'Previous line';
$string['ttsdialog:forward'] = 'Next line';
$string['ttsdialog:playpause'] = 'Play / pause';
$string['ttsdialog:stop'] = 'Stop';
$string['ttsdialog:translate'] = 'Translate this line';
$string['ttsdialog:playline'] = 'Play this line';
$string['ttsdialog:speed'] = 'Toggle playback speed';
$string['customlayout'] = 'Custom Layout';
$string['customkeys'] = 'Custom Virtual Keys';
$string['customkeys_help'] = 'Add space separated list of keys for the virtual keyboard. E.g. "à â æ ç"';
$string['compact'] = 'Compact';
$string['confirmactionmessage'] = '<p>Your previous attempt will be deleted. OK?</p>';
$string['attemptquestioncountmessage'] = 'You have completed {$a->completed} out of {$a->totallessonitem} steps.';
$string['fullscreen_toggle'] = 'Fullscreen Toggle';
$string['hidedetailedresults'] = 'Hide detailed results';
$string['defaultitemlayout'] = 'Default item layout';

$string['addlessonitem_desc'] = 'Manually add lesson items to build your lesson';
$string['chooselessonitem_desc'] = 'Choose a ready made lesson from the Lesson Bank';
$string['generatelessonitem_desc'] = 'Generate a lesson or lesson items using AI';
$string['generate'] = 'Generate';

$string['audiochatstudent'] = 'Student';
$string['audiochataipartner'] = 'AI Partner';
$string['targetwordcount_instructions'] = 'If target word count is greater than 0 then students will be penalized to the extent that their
total word count is less than the target word count';

$string['geminiapikey_details'] = 'The Gemini key is used for AudioChat, and by the AI Assistant when its AI provider is set to this site\'s own Gemini API key. Other item types do not use it.';
$string['geminiapikey'] = 'Gemini API Key';
$string['aihelper_modal_title'] = 'AI Helper';
$string['aihelper_modal_instruction'] = 'Create or edit content in the editor by asking the AI helper.';
$string['aihelper_prompt_label'] = 'How can I help?';
$string['aihelper_prompt_placeholder'] = 'e.g. Create a 5-slide presentation about the water cycle...';
$string['aihelper_placeholder_slides'] = 'e.g. Create a 5-slide presentation about the water cycle...';
$string['aihelper_placeholder_fiction'] = 'e.g. Create a 15 node story about a dolphin raised by sharks, who learns to accept she is different.';
$string['aihelper_response_label'] = 'AI Response';
$string['aihelper_generating'] = 'Generating content...';
$string['aihelper_generate_btn'] = 'Generate';
$string['aihelper_apply_btn'] = 'Apply to Editor';

$string['completed'] = 'Completed';
$string['progress'] = 'Progress';
$string['notfound'] = 'Not found';
$string['jobnotfound'] = 'The job with that id could not be found';
$string['notaccess'] = 'You have no permission to see status';

// Account dashboard.
$string['accountdashboard'] = 'Account Dashboard';
$string['audio'] = 'Audio';
$string['end'] = 'Expiration';
$string['failedfetchsubreport'] = 'Failed to fetch subscription report';
$string['maxmonth'] = 'Highest Month';
$string['ninety_days'] = '90 Days';
$string['no_subscriptions'] = 'No subscriptions.';
$string['oneeighty_days'] = '180 Days';
$string['per_plugin'] = 'Per Plugin (Last Yr)';
$string['per_recording_type'] = 'Per recording type';
$string['poodll_users'] = 'Poodll Users';
$string['recording_min'] = 'Recording minutes';
$string['recordings'] = 'Recordings';
$string['start'] = 'Start';
$string['subscription'] = 'Subscription';
$string['thirty_days'] = '30 Days';
$string['threehundredsixtyfive_days'] = '365 Days';
$string['video'] = 'Video';

// Chat agent.
$string['chatagent'] = 'Assistant';
$string['chatagent_tabhelp'] = 'Build this lesson by chatting with an AI assistant';
$string['chatagent_context'] = 'You are working on one lesson only: the MiniLesson "{$a->lesson}" '
    . '(cmid {$a->cmid}) in the course "{$a->course}" (courseid {$a->courseid}). It currently has '
    . '{$a->itemcount} items. Pass cmid {$a->cmid} to every tool that writes, and do not call '
    . 'aigen_list_minilessons or list_courses to find this lesson - you already have it. You may read '
    . 'another lesson if the teacher asks you to reuse one as a model, but every change goes to '
    . 'cmid {$a->cmid}: writes aimed anywhere else are rejected.';
$string['chatagent_declined'] = 'The teacher declined this action. Do not repeat it. Ask what they would '
    . 'like to change, or offer an alternative.';
$string['chatagent_error_auth'] = 'The AI assistant could not sign in to the AI service. Check the Gemini '
    . 'API key in the MiniLesson settings.';
$string['chatagent_error_connection'] = 'The AI assistant could not reach the AI service. Check the '
    . 'server\'s internet connection and any proxy settings, then try again.';
$string['chatagent_error_nokey'] = 'The AI assistant is not set up: no Gemini API key has been entered in '
    . 'the MiniLesson settings.';
$string['chatagent_error_nopending'] = 'There is nothing waiting to be approved. The conversation may have '
    . 'moved on since this was shown.';
$string['chatagent_error_quota'] = 'The AI service quota has run out. Try again later, or raise the quota '
    . 'in Google AI Studio.';
$string['chatagent_error_stuck'] = 'The assistant used too many steps without finishing. Nothing was lost '
    . '- try asking again, more specifically.';
$string['chatagent_error_timeout'] = 'The AI took too long to write its reply, so it was stopped. This can happen with a very long reply, such as a whole widget. Trying again will probably stop the same way. Ask for something shorter or simpler instead.';
$string['chatagent_error_toolong'] = 'The AI\'s reply was too long to finish, so it was cut off. Ask for something shorter or simpler.';
$string['chatagent_error_transport'] = 'The AI service sent a reply that could not be read. Try again.';
$string['chatagent_error_unknown'] = 'The AI service could not complete that request. Try again.';
$string['chatagent_error_cp_auth'] = 'The AI assistant could not sign in to Cloud Poodll. Check the Poodll '
    . 'API user and secret in the MiniLesson settings.';
$string['chatagent_error_cp_busy'] = 'The AI service is busy. Wait a minute or two and try again.';
$string['chatagent_error_cp_connection'] = 'The AI assistant could not reach Cloud Poodll. Check the '
    . 'server\'s internet connection and any proxy settings, then try again.';
$string['chatagent_error_cp_licence'] = 'This site\'s Poodll subscription does not cover the AI assistant. '
    . 'Check that the subscription is current, that it includes MiniLesson, and that this site\'s address is '
    . 'registered with Poodll.';
$string['chatagent_error_cp_nocredentials'] = 'The AI assistant is not set up: no Poodll API user and '
    . 'secret have been entered in the MiniLesson settings.';
$string['chatagent_error_cp_notsupported'] = 'Cloud Poodll does not offer the AI assistant yet. Try again '
    . 'later, or switch the Assistant to the site\'s own Gemini API key in the meantime.';
$string['chatagent_error_cp_quota'] = 'Today\'s AI assistant allowance for this site\'s Poodll account has '
    . 'been used up. It resets at midnight UTC.';
$string['chatagent_replay_preamble'] = 'This conversation continues an earlier session that the AI service '
    . 'no longer holds. Here is what was said, oldest first. Continue from where it left off, and do '
    . 'not repeat work that is already done.';
$string['chatagent_task_cleanup'] = 'Clean up old assistant conversations';
$string['privacy:path:chatagent'] = 'Assistant conversations';
$string['privacy:metadata:chatagentconvtable'] = 'Assistant conversations a teacher has had about a lesson.';
$string['privacy:metadata:chatagentconv:userid'] = 'The teacher who had the conversation.';
$string['privacy:metadata:chatagentconv:cmid'] = 'The lesson the conversation was about.';
$string['privacy:metadata:chatagentconv:interactionid'] = 'The AI provider\'s reference for the conversation history it holds.';
$string['privacy:metadata:chatagentconv:pendingargs'] = 'The details of an action the assistant proposed and is waiting to have approved.';
$string['privacy:metadata:chatagentconv:timemodified'] = 'When the conversation was last active.';
$string['privacy:metadata:chatagentmsgtable'] = 'The messages making up an assistant conversation.';
$string['privacy:metadata:chatagentmsg:role'] = 'Whether the message came from the teacher, the assistant, or a tool the assistant used.';
$string['privacy:metadata:chatagentmsg:content'] = 'The text of the message.';
$string['privacy:metadata:chatagentmsg:attachments'] = 'A record of any files the teacher attached to the message.';
$string['privacy:metadata:chatagentmsg:timecreated'] = 'When the message was sent.';
$string['privacy:metadata:gemini'] = 'To answer, the assistant sends the conversation to the Gemini API, using the API key the site has configured. The conversation is held in that Google project according to its own retention settings.';
$string['privacy:metadata:gemini:prompts'] = 'What the teacher typed, and the assistant\'s replies.';
$string['privacy:metadata:gemini:attachments'] = 'Any documents or images the teacher attached.';
$string['privacy:metadata:cloudpoodllcom:chatagentprompts'] = 'Under the Cloud Poodll provider, the assistant conversation: what the teacher typed and the assistant\'s replies. Cloud Poodll passes it to the Gemini API in Poodll\'s own Google project, where it is held according to that project\'s retention settings.';
$string['privacy:metadata:cloudpoodllcom:chatagentattachments'] = 'Under the Cloud Poodll provider, any documents or images the teacher attached to the assistant conversation.';
$string['chatagent_error_attachmenttoobig'] = 'The file "{$a->name}" is {$a->size} MB, and the assistant accepts attachments up to {$a->max} MB. Try a shorter extract, just the pages you need, or split it across two messages. (Exported lessons in .json format have no size limit here.)';
$string['chatagent_error_emptymessage'] = 'Type a message, or attach a file, before sending.';
$string['chatagent_error_noconversation'] = 'That conversation could not be opened. Reload the page and try again.';
$string['chatagent_error_toomanyturns'] = 'You have reached the limit of {$a} assistant messages an hour. Try again shortly.';
$string['chatagent_error_unavailable'] = 'The assistant is not available on this site.';
$string['chatagent_settings'] = 'AI Assistant';
$string['chatagent_settings_details'] = 'The AI Assistant lets teachers build a lesson by describing it in a chat panel, attaching a PDF or an image if they have one. It reaches the AI through Cloud Poodll, using the site\'s Poodll API user and secret and the site\'s Poodll subscription, or through the site\'s own Gemini API key (set on the "Other API keys" page), in which case Google bills the site directly. Until the chosen provider has its credentials, the agent stays hidden however these settings are left.';
$string['chatagentenabled'] = 'Enable the AI Assistant';
$string['chatagentenabled_details'] = 'Show the Assistant tab to teachers who can use AI generation. Has no effect until the chosen provider has its credentials: a Poodll API user and secret for Cloud Poodll, or a Gemini API key for the site\'s own key.';
$string['chatagentprovider'] = 'AI provider';
$string['chatagentprovider_details'] = 'Where the AI Assistant sends its requests. Cloud Poodll needs nothing beyond the site\'s Poodll credentials, and each Poodll account has a daily allowance shared by all its sites. With the site\'s own Gemini API key, Google bills the site and the key\'s own quota applies. Either way the server must be able to reach the provider over the internet, through the site\'s proxy settings if it has them.';
$string['chatagentprovider_cloudpoodll'] = 'Cloud Poodll (uses the site\'s Poodll subscription)';
$string['chatagentprovider_ownkey'] = 'This site\'s own Gemini API key';
$string['chatagentmodel'] = 'Model';
$string['chatagentmodel_details'] = 'The Gemini model to use with the site\'s own key. Free text, so you can move to a newer model without waiting for a plugin update. Cloud Poodll chooses its own model.';
$string['chatagentmaxtoolcalls'] = 'Actions per message';
$string['chatagentmaxtoolcalls_details'] = 'How many things the assistant may do in answering one message before it is stopped. Reaching this limit usually means it is going round in circles.';
$string['chatagentmaxturns'] = 'Messages per hour';
$string['chatagentmaxturns_details'] = 'How many messages one teacher may send in an hour, across all their conversations.';
$string['chatagentmaxattachmentmb'] = 'Largest attachment (MB)';
$string['chatagentmaxattachmentmb_details'] = 'The biggest PDF or image a teacher may attach to a message. This is a cost control, not a technical limit: the AI service itself accepts far larger files (up to 50 MB for a PDF), so raise this if your teachers work from real lesson documents - the trade is the tokens they cost, not whether they work. Exported lessons (.json) are not affected, because their embedded media is stripped out before anything is sent.';
$string['chatagentretaindays'] = 'Keep conversations for (days)';
$string['chatagentretaindays_details'] = 'Conversations untouched for this long are deleted, along with anything attached to them. They are working notes, not part of the lesson.';
$string['chatagent_additems'] = 'Add an item';
$string['chatagent_approvalprompt'] = 'The assistant would like to make a change to your lesson.';
$string['chatagent_approvaldetails'] = 'Show exactly what it will send';
$string['chatagent_approve'] = 'Go ahead';
$string['chatagent_decline'] = 'Not yet';
$string['chatagent_conversation'] = 'Conversation with the assistant';
$string['chatagent_cronwarning'] = 'Scheduled tasks do not appear to be running on this site. The assistant can still write items directly, but anything it generates in the background will stay queued and never finish.';
$string['chatagent_generating'] = 'Generating items in the background. This can take a few minutes.';
$string['chatagent_inputlabel'] = 'Message to the assistant';
$string['chatagent_introheading'] = 'Build this lesson by describing it';
$string['chatagent_introbody'] = 'Tell the assistant what you want and it will plan the items, show you the plan, and add them once you agree. You can attach a PDF, an image, or an exported minilesson (JSON) to work from.';
$string['chatagent_example1'] = 'Add three multiple choice questions about ordering coffee, for beginners.';
$string['chatagent_example2'] = 'Turn the attached worksheet into items, keeping the questions as they are.';
$string['chatagent_example3'] = 'Use one of the vocabulary templates to make cards from these words: menu, waiter, bill.';
$string['chatagent_itemcount'] = '{$a} items in this lesson';
$string['chatagent_jobfinished'] = 'The background generation finished with status: {$a}.';
$string['chatagent_noitemsyet'] = 'This lesson has no items yet.';
$string['chatagent_placeholder'] = 'Describe what you would like to add...';
$string['chatagent_send'] = 'Send';
$string['chatagent_startover'] = 'Start over';
$string['chatagent_startoverconfirm'] = 'This deletes the conversation and anything you attached to it. The items already added to the lesson are not affected.';
$string['chatagent_stillworking'] = 'Still working. A long reply, such as a whole widget, can take a minute or two.';
$string['chatagent_thinking'] = 'Thinking...';
$string['chatagent_working'] = 'Working...';
$string['chatagent_files'] = 'Files for this conversation';
$string['chatagent_fileshelp'] = 'Add a PDF, an image, or an exported lesson (.json) for the assistant to work from. Removing a file here takes it out of the conversation from your next message on.';
$string['error:unknownfield'] = 'Field "{$a->field}" is not a field of the {$a->type} item type. Its content would have been lost, so the item was rejected.{$a->suggestion}';
$string['error:unknownfieldsuggestion'] = ' Did you mean "{$a}"?';
$string['chatagent_entry_desc'] = 'Describe the lesson you want and build it by chatting with an assistant.';
$string['chatagent_openassistant'] = 'Build with the assistant';
$string['chatagent_waitingonyou'] = 'waiting for you';
$string['event:chatagent_action_performed'] = 'AI Assistant action performed';
$string['privacy:metadata:chatagentmetrictable'] = 'Measurements of how the assistant behaved, one row per request it made to the AI service.';
$string['privacy:metadata:chatagentmetric:conversationid'] = 'The conversation the request belonged to.';
$string['privacy:metadata:chatagentmetric:toolname'] = 'The action the assistant took, if any.';
$string['privacy:metadata:chatagentmetric:timecreated'] = 'When the request was made.';
$string['chatagent_refreshitems'] = 'Refresh the item list';
$string['chatagent_attachedfile'] = 'The teacher attached a file named "{$a}". Its contents follow.';
$string['chatagent_attachedjson'] = 'The teacher attached a JSON file named "{$a}". Its contents follow, with any embedded media stripped out. If it is an exported MiniLesson, treat it as the shape to reuse: keep each item\'s type, layout and options, and rewrite only the wording for the new topic.';
$string['chatagent_attachedjsonempty'] = 'The teacher attached a JSON file named "{$a}", but it could not be read.';
$string['chatagent_attachedjsontrimmed'] = 'The teacher attached a JSON file named "{$a->name}". It was too large to include in full even with its media stripped out, so only the first {$a->max} MB of it follows. Say so, and ask the teacher to send a smaller export.';
$string['chatagent_interrupted'] = 'The last reply was interrupted before it finished, at: {$a}';
$string['chatagent_continue'] = 'Pick up where it left off';
$string['eventitemupdated'] = 'Minilesson item updated through the web service';
$string['edit:notfound'] = 'This lesson has no item with id {$a}.';
$string['edit:conflict'] = 'The item has been changed since you read it, so it was not updated. Read it again and check your changes still apply.';
$string['edit:typechange'] = 'The type of an item cannot be changed. Add a new item of the type you want instead.';
$string['edit:nofiles'] = 'Field "{$a}" holds media files, which this tool cannot change. Leave it out of the changes.';
$string['edit:badupdates'] = 'updatesjson must be a JSON array of updates, each like {"itemid": 123, "changes": {"name": "New name"}}.';
$string['edit:badupdate'] = 'Each update needs an "itemid", and a "changes" object holding the fields to change, or an "edits" list, or both.';
$string['edit:savefailed'] = 'The item could not be saved. {$a}';
$string['edit:badedits'] = '"edits" must be a list of changes to make inside a text, each like {"field": "name", "old_text": "text to find", "new_text": "text to put there"}.';
$string['edit:badedit'] = 'Edit {$a}: each edit needs a "field" name, an "old_text" that is not empty and a "new_text" (it may be empty, to delete the old text).';
$string['edit:edittoomany'] = 'An item can have at most {$a} edits in one update. Send fewer, or change the whole field in "changes".';
$string['edit:editunknownfield'] = 'Edit {$a->number}: this item has no field "{$a->field}".';
$string['edit:editnotext'] = 'Edit {$a->number}: field "{$a->field}" is not a text field, or has no text in this item. Send its whole new value in "changes".';
$string['edit:editnotfound'] = 'Edit {$a->number}: the text to replace was not found in field "{$a->field}". Nothing was changed. Copy "old_text" exactly from a fresh read with aigen_get_items.';
$string['edit:editmany'] = 'Edit {$a->number}: the text to replace was found {$a->count} times in field "{$a->field}". Nothing was changed. Add more of the text around it in "old_text" so it matches once, or set "replace_all" to true.';
$string['edit:editboth'] = 'Field "{$a}" is in both "changes" and "edits". Use one of them for a field.';
$string['eventitemcreated'] = 'Minilesson item added through the web service';
$string['eventitemdeleted'] = 'Minilesson item deleted through the web service';
$string['eventitemsreordered'] = 'Minilesson items reordered through the web service';
$string['edit:attemptswarning'] = 'Learners have made attempts at this lesson (attempts: {$a}). Attempt results are stored by the item\'s place in the lesson, so results of earlier attempts may now show against the wrong items.';
$string['edit:badorder'] = 'The new order must list every item of the lesson, each once, and no others.';
$string['edit:badafter'] = 'This lesson has no item with id {$a} to place the items after. Use 0 for the start or -1 for the end.';
$string['edit:badfilearea'] = 'Files cannot be put in "{$a->filearea}" for a {$a->type} item. Its file areas are: {$a->allowed}.';
$string['edit:nofilesgiven'] = 'No files were given. Send a JSON object of file name to base64 content.';
$string['edit:badfilename'] = '"{$a}" is not a usable file name.';
$string['edit:filetoobig'] = 'The file "{$a->filename}" is larger than the most this site allows ({$a->max}).';
$string['edit:badwhere'] = 'wherejson must be a JSON object of field name to value, like {"listenorread": "1"}.';
$string['edit:nowheretosearch'] = 'Give a courseid or some cmids to search.';
$string['edit:unknownsetting'] = '"{$a->setting}" is not a setting that can be changed here. These can: {$a->allowed}.';
$string['edit:badsetting'] = 'That value is not allowed for "{$a->setting}". It takes: {$a->allowed}.';
$string['edit:badsettings'] = 'settingsjson must be a JSON object of setting name to value, like {"showqtitles": "0"}.';


// Reading passage media prompt.
$string['addreadingpassage'] = 'Reading Passage';
$string['addreadingpassage_instructions'] = 'A reading text in a box that scrolls, so that the questions stay in view. Students can make the box taller or shorter. Words in the glossary are underlined, and show their definition when tapped.';
$string['readingpassage'] = 'Passage';
$string['readingpassageglossary'] = 'Glossary';
$string['readingpassageglossary_help'] = 'One entry per line, in the format: word | definition<br>e.g. harbour | a sheltered area of water where ships can stay<br><br>The word is found in the passage by its exact spelling, ignoring upper and lower case, and only as a whole word: "harbour" does not mark "harbours". An entry can be more than one word, e.g. "set off".<br><br>To mark other forms of the word as well, list them after a second pipe, separated by commas:<br>set off | to start a journey | sets off, setting off';
$string['readingpassageglossary_placeholder'] = 'word | definition';
$string['readingpassageheight'] = 'Initial height (px)';
$string['readingpassageheight_help'] = 'The height of the passage box when the item opens, in pixels. A longer passage scrolls inside the box. A shorter passage is not padded. Enter 0 to fit the whole passage, with no scrolling inside the box.';
$string['readingpassageparanumbers'] = 'Paragraph numbers';
$string['readingpassageparanumbers_desc'] = 'Show a number beside each paragraph';
$string['readingpassagemarkall'] = 'Mark all occurrences';
$string['readingpassagemarkall_desc'] = 'Underline a glossary word every time it appears, not only the first time';
$string['converttoreadingpassage'] = 'Change to a Reading Passage';
$string['readingpassage:label'] = 'Reading passage';
$string['readingpassage:glossaryhint'] = 'Tap an underlined word to see what it means.';
$string['readingpassage:resize'] = 'Change the height of the passage';
$string['readingpassage:expand'] = 'Show the whole passage';
$string['readingpassage:definition'] = 'Glossary';
$string['readingpassage:close'] = 'Close';
