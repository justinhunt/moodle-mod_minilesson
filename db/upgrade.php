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
 * This file keeps track of upgrades to the minilesson module
 *
 * Sometimes, changes between versions involve alterations to database
 * structures and other major things that may break installations. The upgrade
 * function in this file will attempt to perform all the necessary actions to
 * upgrade your older installation to the current version. If there's something
 * it cannot do itself, it will tell you what you need to do.  The commands in
 * here will all be database-neutral, using the functions defined in DLL libraries.
 *
 * @package    mod_minilesson
 * @copyright  2015 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use mod_minilesson\constants;
use mod_minilesson\utils;

/**
 * Execute minilesson upgrade from the given old version
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_minilesson_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager(); // loads ddl manager and xmldb classes

    // Add question titles to minilesson table
    if ($oldversion < 2020090700) {
        $activitytable = new xmldb_table(constants::M_TABLE);

        // Define field showqtitles to be added to minilesson\
        $showqtitles = new xmldb_field('showqtitles', XMLDB_TYPE_INTEGER, '2', XMLDB_UNSIGNED, XMLDB_NOTNULL, null, '1');

        // add showqtitles field to minilesson table
        if (!$dbman->field_exists($activitytable, $showqtitles)) {
            $dbman->add_field($activitytable, $showqtitles);
        }
        upgrade_mod_savepoint(true, 2020090700, 'minilesson');
    }

    // Add passagehash to questions table
    if ($oldversion < 2020100200) {
        $qtable = new xmldb_table(constants::M_QTABLE);

        // Define field showqtitles to be added to minilesson\
        $field = new xmldb_field('passagehash', XMLDB_TYPE_CHAR, '255', XMLDB_UNSIGNED, XMLDB_NOTNULL, null);

        // add showqtitles field to minilesson table
        if (!$dbman->field_exists($qtable, $field)) {
            $dbman->add_field($qtable, $field);
        }
        upgrade_mod_savepoint(true, 2020100200, 'minilesson');
    }

    // Add rich text prompt flag to minilesson table
    if ($oldversion < 2020122300) {
        $activitytable = new xmldb_table(constants::M_TABLE);

        // Define field richtextprompt to be added to minilesson
        $richtextprompt = new xmldb_field('richtextprompt', XMLDB_TYPE_INTEGER, '2', XMLDB_UNSIGNED, XMLDB_NOTNULL, null, constants::M_PROMPT_RICHTEXT);

        // add richtextprompt field to minilesson table
        if (!$dbman->field_exists($activitytable, $richtextprompt)) {
            $dbman->add_field($activitytable, $richtextprompt);
        }
        upgrade_mod_savepoint(true, 2020122300, 'minilesson');
    }

    // Add TTS item  to minilesson table
    if ($oldversion < 2021021800) {
        $table = new xmldb_table(constants::M_QTABLE);

        // Define fields itemtts and itemtts voice to be added to minilesson
        $fields = [];
        $fields[] = new xmldb_field('itemttsvoice', XMLDB_TYPE_CHAR, '255', XMLDB_UNSIGNED);
        $fields[] = new xmldb_field('itemtts', XMLDB_TYPE_TEXT, null, null, null, null);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2021021800, 'minilesson');
    }

    // Add TTS option to minilesson table
    if ($oldversion < 2021031500) {
        $table = new xmldb_table(constants::M_QTABLE);

        // Define field itemtts to be added to minilesson
        $itemttsoption = new xmldb_field('itemttsoption', XMLDB_TYPE_INTEGER, '2', XMLDB_UNSIGNED, XMLDB_NOTNULL, null, constants::TTS_NORMAL);

        // add richtextprompt field to minilesson table
        if (!$dbman->field_exists($table, $itemttsoption)) {
            $dbman->add_field($table, $itemttsoption);
        }
        upgrade_mod_savepoint(true, 2021031500, 'minilesson');
    }
    // Add Question TextArea item  to minilesson table
    if ($oldversion < 2021052200) {
        $table = new xmldb_table(constants::M_QTABLE);

        // Define fields itemtts and itemtts voice to be added to minilesson
        // Item text area was added in 2021041500, but it was missed from install.xml ... so we double check it in this version
        $fields = [];
        $fields[] = new xmldb_field('itemtextarea', XMLDB_TYPE_TEXT, null, null, null, null);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // Some passage hashs seem to be empty. This script will search for empty (and wrong) ones and update them
        $instances = $DB->get_records(constants::M_TABLE);
        if ($instances) {
            foreach ($instances as $moduleinstance) {
                \mod_minilesson\local\itemform\helper::update_all_langmodels($moduleinstance);
            }
        }
        upgrade_mod_savepoint(true, 2021052200, 'minilesson');
    }

    // Add foriframe option to minilesson table
    if ($oldversion < 2021053100) {
        $table = new xmldb_table(constants::M_TABLE);

        // Define field itemtts to be added to minilesson
        $field = new xmldb_field('foriframe', XMLDB_TYPE_INTEGER, '2', XMLDB_UNSIGNED, XMLDB_NOTNULL, null, 0);

        // add richtextprompt field to minilesson table
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2021053100, 'minilesson');
    }

    // Add alternatives  to minilesson table
    if ($oldversion < 2021081801) {
        $table = new xmldb_table(constants::M_QTABLE);

        // Define alternatives field to be added to minilesson
        $fields = [];
        $fields[] = new xmldb_field('alternatives', XMLDB_TYPE_TEXT, null, null, null, null);
        $fields[] = new xmldb_field('phonetic', XMLDB_TYPE_TEXT, null, null, null, null);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2021081801, 'minilesson');
    }

    // Update all the phonetic fields in minilesson
    if ($oldversion < 2021082701) {
        // this will add phonetic info for speechy items that have none currently
        $instances = $DB->get_records(constants::M_TABLE);
        if ($instances) {
            foreach ($instances as $moduleinstance) {
                \mod_minilesson\local\itemform\helper::update_all_phonetic($moduleinstance);
            }
        }

        upgrade_mod_savepoint(true, 2021082701, 'minilesson');
    }

    // Add TTS autoplay to minilesson q table
    if ($oldversion < 2022012001) {
        $table = new xmldb_table(constants::M_QTABLE);

        // Define fields itemttsautoplay and layout to be added to minilesson q table
        $fields = [];
        $fields[] = new xmldb_field('itemttsautoplay', XMLDB_TYPE_INTEGER, '2', XMLDB_UNSIGNED, XMLDB_NOTNULL, null, 0);
        $fields[] = new xmldb_field('layout', XMLDB_TYPE_INTEGER, '4', XMLDB_UNSIGNED, XMLDB_NOTNULL, null, constants::LAYOUT_AUTO);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_mod_savepoint(true, 2022012001, 'minilesson');
    }

    // Add YT Video Clip to minilesson question table
    if ($oldversion < 2022020300) {
        $table = new xmldb_table(constants::M_QTABLE);

        // Define YT clip fields to be added to minilesson
        $fields = [];
        $fields[] = new xmldb_field('itemytid', XMLDB_TYPE_TEXT, null, null, null, null);
        $fields[] = new xmldb_field('itemytstart', XMLDB_TYPE_INTEGER, '10', XMLDB_UNSIGNED, XMLDB_NOTNULL, null, 0);
        $fields[] = new xmldb_field('itemytend', XMLDB_TYPE_INTEGER, '10', XMLDB_UNSIGNED, XMLDB_NOTNULL, null, 0);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_mod_savepoint(true, 2022020300, 'minilesson');
    }

    // Add open and close dates to the activity
    if ($oldversion < 2022020800) {
        $table = new xmldb_table(constants::M_TABLE);

        $fields = [];
        $fields[] = new xmldb_field('viewstart', XMLDB_TYPE_INTEGER, 10, XMLDB_NOTNULL, null, 0);
        $fields[] = new xmldb_field('viewend', XMLDB_TYPE_INTEGER, 10, XMLDB_NOTNULL, null, 0);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_mod_savepoint(true, 2022020800, 'minilesson');
    }
    // redo the prompt/response =>
    if ($oldversion < 2022021400) {
        $questions = $DB->get_records(constants::M_QTABLE);
        foreach ($questions as $question) {
            $sentences = explode(PHP_EOL, $question->customtext1);
            $updaterequired = false;
            $newsentences = [];
            foreach ($sentences as $sentence) {
                $sentencebits = explode('|', $sentence);
                if (count($sentencebits) > 1) {
                    $updaterequired = true;
                    $audioprompt = trim($sentencebits[1]);
                    $correctresponse = trim($sentencebits[0]);
                    $textprompt = $correctresponse;
                    $newsentences[] = $audioprompt . '|' . $correctresponse . '|' . $textprompt;
                }
                else {
                    $newsentences[] = $sentence;
                } //end of if count
            } //end of for sentences
            if ($updaterequired) {
                $updatetext = implode(PHP_EOL, $newsentences);
                $DB->update_record(constants::M_QTABLE, ['id' => $question->id, 'customtext1' => $updatetext]);
            }
        }

        upgrade_mod_savepoint(true, 2022021400, 'minilesson');
    }

    // Add TTS Dialog to minilesson question table
    if ($oldversion < 2022032900) {
        $table = new xmldb_table(constants::M_QTABLE);

        // Define field itemttsdialog
        $fields = [];
        $fields[] = new xmldb_field('itemttsdialog', XMLDB_TYPE_TEXT, null, null, null, null);
        $fields[] = new xmldb_field('itemttsdialogopts', XMLDB_TYPE_TEXT, null, null, null, null);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_mod_savepoint(true, 2022032900, 'minilesson');
    }

    // Add lessonkey  to minilesson table
    if ($oldversion < 2022041800) {
        $table = new xmldb_table(constants::M_TABLE);

        // Define fields ,lessonkey,to be added to minilesson
        $fields = [];
        $fields[] = new xmldb_field('lessonkey', XMLDB_TYPE_CHAR, '255', null);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2022041800, 'minilesson');
    }

    // Add containerwidth  to minilesson table
    if ($oldversion < 2022053102) {
        $table = new xmldb_table(constants::M_TABLE);

        // Define fields ,lessonkey,to be added to minilesson
        $fields = [];
        $fields[] = new xmldb_field('containerwidth', XMLDB_TYPE_CHAR, '255', null, true, null, 'compact');
        $fields[] = new xmldb_field('lessonfont', XMLDB_TYPE_CHAR, '255', null, null, null, null);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // add missign default if its missing
        $vfields = [];
        $vfields[] = new xmldb_field('viewstart', XMLDB_TYPE_INTEGER, 10, XMLDB_UNSIGNED, null, null, 0);
        $vfields[] = new xmldb_field('viewend', XMLDB_TYPE_INTEGER, 10, XMLDB_UNSIGNED, null, null, 0);

        // Add fields
        foreach ($vfields as $field) {
            if ($dbman->field_exists($table, $field)) {
                $dbman->change_field_default($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2022053102, 'minilesson');
    }

    // Add iteminstructions to minilesson table
    if ($oldversion < 2023011800) {
        $table = new xmldb_table(constants::M_QTABLE);

        // Define fields ,lessonkey,to be added to minilesson
        $fields = [];
        $fields[] = new xmldb_field('iteminstructions', XMLDB_TYPE_TEXT, null, null, null, null);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_mod_savepoint(true, 2023011800, 'minilesson');
    }

    // Add TTS Passage to minilesson question table
    if ($oldversion < 2023011801) {
        $table = new xmldb_table(constants::M_QTABLE);

        // Define field itemttspassage
        $fields = [];
        $fields[] = new xmldb_field('itemttspassage', XMLDB_TYPE_TEXT, null, null, null, null);
        $fields[] = new xmldb_field('itemttspassageopts', XMLDB_TYPE_TEXT, null, null, null, null);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_mod_savepoint(true, 2023011801, 'minilesson');
    }

    // Added Gap fill questions with time limits
    if ($oldversion < 2023041200) {
        $table = new xmldb_table(constants::M_QTABLE);

        // Define field item timelimit
        $fields = [];
        $fields[] = new xmldb_field('timelimit', XMLDB_TYPE_INTEGER, 10, XMLDB_UNSIGNED, null, null, 0);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2023041200, 'minilesson');
    }

    if ($oldversion < 2023051300) {
        // fields to change the notnull definition for] viewstart and viewend
        $table = new xmldb_table(constants::M_TABLE);
        $fields = [];
        $fields[] = new xmldb_field('viewstart', XMLDB_TYPE_INTEGER, 10, XMLDB_UNSIGNED, XMLDB_NOTNULL, null, 0);
        $fields[] = new xmldb_field('viewend', XMLDB_TYPE_INTEGER, 10, XMLDB_UNSIGNED, XMLDB_NOTNULL, null, 0);
        $DB->set_field(constants::M_TABLE, 'viewstart', 0, ['viewstart' => null]);
        $DB->set_field(constants::M_TABLE, 'viewend', 0, ['viewend' => null]);

        // Alter fields
        foreach ($fields as $field) {
            if ($dbman->field_exists($table, $field)) {
                $dbman->change_field_notnull($table, $field);
            }
        }

        // fix up messed up timelimit, if it had wrong null value or was on activity table
        $table = new xmldb_table(constants::M_QTABLE);

        // Define field item timelimit
        $field = new xmldb_field('timelimit', XMLDB_TYPE_INTEGER, 10, XMLDB_UNSIGNED, XMLDB_NOTNULL, null, 0);
        // if its not there add it, if it is there, change the null decl
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        else {
            $DB->set_field(constants::M_QTABLE, 'timelimit', 0, ['timelimit' => null]);
            $dbman->change_field_notnull($table, $field);
        }

        // remove field from activity table if it was there (mistake)
        $table = new xmldb_table(constants::M_TABLE);
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2023051300, 'minilesson');
    }

    if ($oldversion < 2023092600) {
        // The norwegian language-locale code nb-no is not supported by all STT engines in Poodll, and no-no is. So updating
        $DB->set_field(constants::M_TABLE, 'ttslanguage', constants::M_LANG_NONO, ['ttslanguage' => constants::M_LANG_NBNO]);
        upgrade_mod_savepoint(true, 2023092600, 'minilesson');
    }

    $newversion = 2023111400;
    if ($oldversion < $newversion) {
        // Add auth table.
        $table = new xmldb_table('minilesson_auth');

        // Add fields.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('user_id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('created_at', XMLDB_TYPE_INTEGER, '11', null, XMLDB_NOTNULL, null, null);
        $table->add_field('secret', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);

        // Add keys and index.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('user_id', XMLDB_INDEX_UNIQUE, ['user_id']);

        // Create table if it does not exist.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, $newversion, 'minilesson');
    }

    $newversion = 2024062200;
    if ($oldversion < $newversion) {
        $table = new xmldb_table(constants::M_TABLE);
        // Add finish screen options.
        $fields = [];
        $fields[] = new xmldb_field('finishscreen', XMLDB_TYPE_INTEGER, 10, XMLDB_UNSIGNED, XMLDB_NOTNULL, null, 0);
        $fields[] = new xmldb_field('finishscreencustom', XMLDB_TYPE_TEXT, null, null, null, null);

        // Alter fields.
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, $newversion, 'minilesson');
    }

    // Add csskey to minilesson table
    if ($oldversion < 2024120700) {
        $table = new xmldb_table(constants::M_TABLE);

        // Define fields , csskey,to be added to minilesson.
        $fields = [];
        $fields[] = new xmldb_field('csskey', XMLDB_TYPE_CHAR, '255', null);

        // Add fields
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2024120700, 'minilesson');
    }

    // Add showitemreview field to minilesson table.
    if ($oldversion < 2025010702) {
        $activitytable = new xmldb_table(constants::M_TABLE);
        // Define field showitemreview to be added to minilesson.
        $showitemreview = new xmldb_field('showitemreview', XMLDB_TYPE_INTEGER, '2', XMLDB_UNSIGNED, XMLDB_NOTNULL, null, '1');

        // add showitemreview field to minilesson table
        if (!$dbman->field_exists($activitytable, $showitemreview)) {
            $dbman->add_field($activitytable, $showitemreview);
        }
        upgrade_mod_savepoint(true, 2025010702, 'minilesson');
    }

    // We do not want to change behaviour for existing users, so we set the default to 1.
    if ($oldversion < 2025011701) {
        $DB->set_field(constants::M_TABLE, 'showitemreview', 1, ['showitemreview' => 0]);
        upgrade_mod_savepoint(true, 2025011701, 'minilesson');
    }

    if ($oldversion < 2025020700) {
        // Add itemttsvoice to minilesson question table
        $table = new xmldb_table(constants::M_QTABLE);

        // Define new custom fields
        $fields = [];
        $fields[] = new xmldb_field('customtext6', XMLDB_TYPE_TEXT, null, null, null, null);
        $fields[] = new xmldb_field('customtext6format', XMLDB_TYPE_INTEGER, '2', null, false, null);
        $fields[] = new xmldb_field('customtext7', XMLDB_TYPE_TEXT, null, null, null, null);
        $fields[] = new xmldb_field('customtext7format', XMLDB_TYPE_INTEGER, '2', null, false, null);

        // Add fields.
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // Update AI instructions field.
        if (
        $DB->record_exists(constants::M_QTABLE, ['type' => 'freespeaking']) ||
        $DB->record_exists(constants::M_QTABLE, ['type' => 'freewriting'])
        ) {
            $sql = "UPDATE {" . constants::M_QTABLE . "} SET customtext6 = customtext1, customtext1 = ''";
            $sql .= " WHERE type = 'freewriting' OR type = 'freespeaking'";
            $DB->execute($sql);
        }

        upgrade_mod_savepoint(true, 2025020700, 'minilesson');
    }

    if ($oldversion < 2025062902) {
        // Define table minilesson_templates to be created.
        $table = new xmldb_table('minilesson_templates');

        // Adding fields to table minilesson_templates.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('minilessonid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table minilesson_templates.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fkminilessonid', XMLDB_KEY_FOREIGN, ['minilessonid'], 'minilesson', ['id']);

        // Conditionally launch create table for minilesson_templates.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025062902, 'minilesson');
    }

    if ($oldversion < 2025062903) {
        // Define field description to be added to minilesson_templates.
        $table = new xmldb_table('minilesson_templates');
        $field = new xmldb_field('description', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null, 'name');

        // Conditionally launch add field description.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025062903, 'minilesson');
    }

    if ($oldversion < 2025062904) {
        // Define field config to be added to minilesson_templates.
        $table = new xmldb_table('minilesson_templates');
        $field = new xmldb_field('config', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null, 'description');

        // Conditionally launch add field config.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field template to be added to minilesson_templates.
        $table = new xmldb_table('minilesson_templates');
        $field = new xmldb_field('template', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null, 'config');

        // Conditionally launch add field template.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025062904, 'minilesson');
    }

    if ($oldversion < 2025062905) {
        // Define field timemodified to be added to minilesson_templates.
        $table = new xmldb_table('minilesson_templates');
        $field = new xmldb_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null, 'timecreated');

        // Conditionally launch add field timemodified.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025062905, 'minilesson');
    }

    if ($oldversion < 2025062907) {
        // Define key fkminilessonid (foreign) to be dropped form minilesson_templates.
        $table = new xmldb_table('minilesson_templates');
        $key = new xmldb_key('fkminilessonid', XMLDB_KEY_FOREIGN, ['minilessonid'], 'minilesson', ['id']);

        // Launch drop key fkminilessonid.
        $dbman->drop_key($table, $key);

        // Define field minilessonid to be dropped from minilesson_templates.
        $table = new xmldb_table('minilesson_templates');
        $field = new xmldb_field('minilessonid');

        // Conditionally launch drop field minilessonid.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025062907, 'minilesson');
    }

    if ($oldversion < 2025071300) {
        // Create default templates if they do not exist.
        $templates = \mod_minilesson\aigen::fetch_lesson_templates();
        if (!$templates || empty($templates)) {
            \mod_minilesson\aigen::create_default_templates();
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025071300, 'minilesson');
    }

    if ($oldversion < 2025071301) {
        // Delete existing templates because we are going to change the structure.
        $DB->delete_records('minilesson_templates');

        // Define field uniqueid to be added to minilesson_templates.
        $table = new xmldb_table('minilesson_templates');
        $field = new xmldb_field('uniqueid', XMLDB_TYPE_CHAR, '250', null, null, null, null, 'template');

        // Conditionally launch add field uniqueid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field version to be added to minilesson_templates.
        $table = new xmldb_table('minilesson_templates');
        $field = new xmldb_field('version', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'uniqueid');

        // Conditionally launch add field version.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Changing nullability of field uniqueid on table minilesson_templates to not null.
        $table = new xmldb_table('minilesson_templates');
        $field = new xmldb_field('uniqueid', XMLDB_TYPE_CHAR, '250', null, XMLDB_NOTNULL, null, null, 'template');

        // Launch change of nullability for field uniqueid.
        $dbman->change_field_notnull($table, $field);

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025071301, 'minilesson');
    }

    if ($oldversion < 2025071302) {
        // Define key uniquniqueid (unique) to be added to minilesson_templates.
        $table = new xmldb_table('minilesson_templates');
        $key = new xmldb_key('uniquniqueid', XMLDB_KEY_UNIQUE, ['uniqueid']);

        // Launch add key uniquniqueid.
        $dbman->add_key($table, $key);

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025071302, 'minilesson');
    }

    if ($oldversion < 2025071303) {
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025071303, 'minilesson');
    }

    if ($oldversion < 2025071303.01) {
        // Define table minilesson_template_usages to be created.
        $table = new xmldb_table('minilesson_template_usages');

        // Adding fields to table minilesson_template_usages.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('minilessonid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('templateid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('contextdata', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('progress', XMLDB_TYPE_NUMBER, '3, 2', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        // Adding keys to table minilesson_template_usages.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fkminilessonid', XMLDB_KEY_FOREIGN, ['minilessonid'], 'minilesson', ['id']);
        $table->add_key('fktemplateid', XMLDB_KEY_FOREIGN, ['templateid'], 'minilesson_templates', ['id']);

        // Conditionally launch create table for minilesson_template_usages.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025071303.01, 'minilesson');
    }

    if ($oldversion < 2025071305) {
        global $DB;

        // Fetch unique minilesson ids for all minilesson items that are of type multichoice or multiaudio.
        $sql = "SELECT DISTINCT minilesson FROM {" . constants::M_QTABLE . "} WHERE type IN (:type1, :type2)";
        $params = [
            'type1' => constants::TYPE_MULTICHOICE,
            'type2' => constants::TYPE_MULTIAUDIO,
        ];
        $minilessonids = $DB->get_fieldset_sql($sql, $params);

        // Fetch all minilesson instances that we are interested in
        $minilessoninstances = $DB->get_records_list(constants::M_TABLE, 'id', $minilessonids);
        // $minilessoninstances = $DB->get_records(constants::M_TABLE);

        if ($minilessoninstances) {
            foreach ($minilessoninstances as $moduleinstance) {
                $upgradetypes = [constants::TYPE_MULTICHOICE, constants::TYPE_MULTIAUDIO];
                foreach ($upgradetypes as $upgradetype) {
                    // Fetch all item records for the current minilesson instance.
                    $itemrecords = $DB->get_records(
                        constants::M_QTABLE,
                    ['minilesson' => $moduleinstance->id, 'type' => $upgradetype]
                    );
                    if (!$itemrecords) {
                        continue; // No items to upgrade for this minilesson instance, skip to the next one.
                    }
                    foreach ($itemrecords as $itemdata) {
                        $theitem = utils::fetch_item_from_itemrecord($itemdata, $moduleinstance);
                        if ($theitem) {
                            $theitem->upgrade_item($oldversion);
                        }
                    }
                }
            }
        }

        // Update default templates to the new format.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025071305, 'minilesson');
    }

    if ($oldversion < 2025071305.01) {
        // Define field error to be added to minilesson_template_usages.
        $table = new xmldb_table('minilesson_template_usages');
        $field = new xmldb_field('error', XMLDB_TYPE_TEXT, null, null, null, null, null, 'timemodified');

        // Conditionally launch add field error.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025071305.01, 'minilesson');
    }

    if ($oldversion < 2025073000) {
        // Update default templates
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025073000, 'minilesson');
    }

    if ($oldversion < 2025080102) {
        // Add more customint fields to minilesson question table
        $table = new xmldb_table(constants::M_QTABLE);

        // Define new custom fields
        $fields = [];

        $fields[] = new xmldb_field('customint6', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $fields[] = new xmldb_field('customint7', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $fields[] = new xmldb_field('customint8', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $fields[] = new xmldb_field('customint9', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $fields[] = new xmldb_field('customint10', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $fields[] = new xmldb_field('itemaudiostoryzoom', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');

        // Add fields.
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025080102, 'minilesson');
    }

    if ($oldversion < 2025080104) {
        // Update default templates
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025080104, 'minilesson');
    }

    if ($oldversion < 2025090100.01) {
        $qtypes = constants::ITEMTYPES;
        // remove dictation chat
        $key = array_search('dictationchat', $qtypes);
        if ($key !== false) {
            unset($qtypes[$key]);
        }
        set_config('enableditems', implode(',', $qtypes), 'minilesson');
        upgrade_mod_savepoint(true, 2025090100.01, 'minilesson');
    }

    if ($oldversion < 2025090100.02) {
        $activitytable = new xmldb_table(constants::M_TABLE);
        // Define field completionwhenfinished  to be added to minilesson.
        $completionwhenfinished = new xmldb_field('completionwhenfinished', XMLDB_TYPE_INTEGER, '2', XMLDB_UNSIGNED, XMLDB_NOTNULL, null, '0');

        // add completionwhenfinished field to minilesson table
        if (!$dbman->field_exists($activitytable, $completionwhenfinished)) {
            $dbman->add_field($activitytable, $completionwhenfinished);
        }
        upgrade_mod_savepoint(true, 2025090100.02, 'minilesson');
    }

    if ($oldversion < 2025110301) {
        // Update default templates - add slides template
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025110301, 'minilesson');
    }

    if ($oldversion < 2025110401) {
        // Update default templates - add slides template
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025110401, 'minilesson');
    }

    if ($oldversion < 2025110401.01) {
        // Define table minilesson_template_tags to be created.
        $table = new xmldb_table('minilesson_template_tags');

        // Adding fields to table minilesson_template_tags.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('templateid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('tagname', XMLDB_TYPE_CHAR, '700', null, XMLDB_NOTNULL, null, null);
        $table->add_field('type', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        // Adding keys to table minilesson_template_tags.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fktemplateid', XMLDB_KEY_FOREIGN, ['templateid'], 'minilesson_templates', ['id']);

        // Conditionally launch create table for minilesson_template_tags.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025110401.01, 'minilesson');
    }

    if ($oldversion < 2025110401.04) {
        // Store current template tags.
        $records = $DB->get_records('minilesson_templates');
        foreach ($records as $record) {
            mod_minilesson\template_tag_manager::store_template_tags($record);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025110401.04, 'minilesson');
    }

    if ($oldversion < 2025110402) {
        // Update default templates - add slides template
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025110402, 'minilesson');
    }

    if ($oldversion < 2025111800) {
        // Update default templates - add slides template
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025111800, 'minilesson');
    }

    if ($oldversion < 2025112901) {
        // Update default templates - templates updated
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025112901, 'minilesson');
    }

    if ($oldversion < 2025112901.01) {
        // Define field nativelang to be added to minilesson.
        $table = new xmldb_table('minilesson');
        $field = new xmldb_field('nativelang', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'viewend');

        // Conditionally launch add field nativelang.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2025112901.01, 'minilesson');
    }

    if ($oldversion < 2026011000) {
        // Update default templates - templates updated
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026011000, 'minilesson');
    }

    if ($oldversion < 2026020600) {
        // Add itemnativelangchooser to minilesson question table.
        $table = new xmldb_table(constants::M_QTABLE);
        $field = new xmldb_field('itemnativelangchooser', XMLDB_TYPE_INTEGER, '2', null, false, null, '0');

        // Conditionally launch add field.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026020600, 'minilesson');
    }

    if ($oldversion < 2026020602) {

        // Define field allowcontinueattempts to be added to minilesson.
        $table = new xmldb_table('minilesson');
        $field = new xmldb_field('allowcontinueattempts', XMLDB_TYPE_INTEGER, '1', null, null, null, 1, 'nativelang');

        // Conditionally launch add field allowcontinueattempts.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026020602, 'minilesson');
    }

    // Final return of upgrade result (true, all went good) to Moodle.
    if ($oldversion < 2026022100) {
        $table = new xmldb_table('minilesson_ai_cache');

        // Adding fields to table minilesson_ai_cache.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('hashkey', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('action', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('prompt', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('provider', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('response', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table minilesson_ai_cache.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes.
        $table->add_index('idx_hashkey', XMLDB_INDEX_NOTUNIQUE, ['hashkey']);

        // Create table if it does not exist.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_mod_savepoint(true, 2026022100, 'minilesson');
    }

    if ($oldversion < 2026033003) {
        // Update default templates - templates updated
        \mod_minilesson\aigen::create_default_templates();

        // Add fiction and slides item types to the config enableditems
        $enableditems = get_config(constants::M_MODNAME, 'enableditems');
        if ($enableditems !== false) {
            $items = empty($enableditems) ? [] : explode(',', $enableditems);
            if (!in_array(constants::TYPE_FICTION, $items)) {
                $items[] = constants::TYPE_FICTION;
            }
            if (!in_array(constants::TYPE_SLIDES, $items)) {
                $items[] = constants::TYPE_SLIDES;
            }
            set_config('enableditems', implode(',', $items), constants::M_MODNAME);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026033003, 'minilesson');
    }

    if ($oldversion < 2026040100) {
        // Update default templates - templates updated
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026040100, 'minilesson');
    }

    if ($oldversion < 2026042200) {
        // Update default templates - templates updated
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026042200, 'minilesson');
    }

    if ($oldversion < 2026052200.03) {
        $table = new xmldb_table('minilesson_media_cache');

        // Adding fields to table minilesson_media_cache.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('hashkey', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('url', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('minilesson', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table minilesson_media_cache.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes.
        $table->add_index('idx_hashkey', XMLDB_INDEX_NOTUNIQUE, ['hashkey']);
        $table->add_index('idx_minilesson', XMLDB_INDEX_NOTUNIQUE, ['minilesson']);

        // Create table if it does not exist.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_mod_savepoint(true, 2026052200.03, 'minilesson');
    }

    if ($oldversion < 2026061100) {
        // Add the shadow (video shadowing) item type to the config enableditems.
        $enableditems = get_config(constants::M_MODNAME, 'enableditems');
        if ($enableditems !== false) {
            $items = empty($enableditems) ? [] : explode(',', $enableditems);
            if (!in_array(constants::TYPE_SHADOW, $items)) {
                $items[] = constants::TYPE_SHADOW;
            }
            if (!in_array(constants::TYPE_CARDS, $items)) {
                $items[] = constants::TYPE_CARDS;
            }
            set_config('enableditems', implode(',', $items), constants::M_MODNAME);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026061100, 'minilesson');
    }

    if ($oldversion < 2026061900) {
        // Update default templates - templates updated.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026061900, 'minilesson');
    }

    if ($oldversion < 2026061902) {
        // Add the "agentonly" flag to the templates table. When set, the template is hidden
        // from the human AI generation picker (it is intended for agents or uncommon use).
        $table = new xmldb_table('minilesson_templates');
        $field = new xmldb_field('agentonly', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'version');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Re-seed default templates so any agentonly designations in the template files are applied.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026061902, 'minilesson');
    }

    if ($oldversion < 2026062200) {
        // Register a batch of newly added default AI-generation templates (markup-based
        // upload variants, Scatter/Space Game uploads, Audio Chat, Free Writing/Speaking
        // uploads and the Grammar Lesson templates). Re-seeding is idempotent.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026062200, 'minilesson');
    }

    if ($oldversion < 2026070300) {
        // Community page: sharing consent + like counts, one row per item + user.
        $table = new xmldb_table('minilesson_cpagesubmissions');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('consent', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('likes', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('idx_itemid_userid', XMLDB_INDEX_UNIQUE, ['itemid', 'userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Community page: which user liked which submission.
        $table = new xmldb_table('minilesson_cpagelikes');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('submissionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fksubmissionid', XMLDB_KEY_FOREIGN, ['submissionid'], 'minilesson_cpagesubmissions', ['id']);
        $table->add_index('idx_submission_userid', XMLDB_INDEX_UNIQUE, ['submissionid', 'userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026070300, 'minilesson');
    }

    if ($oldversion < 2026070600) {
        // The free speaking community page setting (customint9) changed from a
        // checkbox (1 = on) to the minimum eligible grade (0 = off). Migrate
        // items enabled under the old scheme to the default threshold.
        $DB->execute(
            "UPDATE {minilesson_rsquestions} SET customint9 = 80 WHERE type = ? AND customint9 = 1",
            [constants::TYPE_FREESPEAKING]
        );

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026070600, 'minilesson');
    }

    if ($oldversion < 2026070700) {
        // Register the new CEFR A2 default AI-generation template and pick up
        // edits to existing default templates. Re-seeding is idempotent.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026070700, 'minilesson');
    }

    if ($oldversion < 2026070900) {
        // Add the wordcards item type to the config enableditems.
        $enableditems = get_config(constants::M_MODNAME, 'enableditems');
        if ($enableditems !== false) {
            $items = empty($enableditems) ? [] : explode(',', $enableditems);
            if (!in_array(constants::TYPE_WORDCARDS, $items)) {
                $items[] = constants::TYPE_WORDCARDS;
            }
            set_config('enableditems', implode(',', $items), constants::M_MODNAME);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026070900, 'minilesson');
    }

    if ($oldversion < 2026071400) {
        // Add the multichoicequiz item type to the config enableditems.
        $enableditems = get_config(constants::M_MODNAME, 'enableditems');
        if ($enableditems !== false) {
            $items = empty($enableditems) ? [] : explode(',', $enableditems);
            if (!in_array(constants::TYPE_MULTICHOICEQUIZ, $items)) {
                $items[] = constants::TYPE_MULTICHOICEQUIZ;
            }
            set_config('enableditems', implode(',', $items), constants::M_MODNAME);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026071400, 'minilesson');
    }

    if ($oldversion < 2026071600) {
        // Add customint11 - customint15 to the minilesson question table.
        $table = new xmldb_table(constants::M_QTABLE);

        $fields = [];
        $fields[] = new xmldb_field('customint11', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $fields[] = new xmldb_field('customint12', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $fields[] = new xmldb_field('customint13', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $fields[] = new xmldb_field('customint14', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $fields[] = new xmldb_field('customint15', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // Register the new AI-generation templates and pick up
        // edits to existing default templates.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026071600, 'minilesson');
    }

    if ($oldversion < 2026072500) {
        // Item types used to be enabled by an allow list ('enableditems') held by the parent
        // plugin, which meant an item type not named in that list - in particular a third party
        // one - was invisible until an admin turned it on, and was switched off again whenever
        // MiniLesson reseeded the list on upgrade. Item types are now enabled unless explicitly
        // disabled, and the flag lives in the item type's own config namespace. Carry the
        // existing choices over by disabling whatever the allow list left out.
        // An unset or empty allow list meant "everything is enabled" under the old scheme, which
        // is what the new scheme gives us for free, so there is only work to do when it has
        // entries.
        $enableditems = get_config(constants::M_MODNAME, 'enableditems');
        if (!empty($enableditems)) {
            $enabled = explode(',', $enableditems);
            foreach (utils::fetch_itemtypes() as $itemtype) {
                if (!in_array($itemtype, $enabled)) {
                    set_config('disabled', 1, utils::get_sub_component($itemtype));
                }
            }
        }
        unset_config('enableditems', constants::M_MODNAME);
        core_plugin_manager::reset_caches();

        // Register the new AI-generation templates and pick up
        // edits to existing default templates.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026072500, 'minilesson');
    }

    if ($oldversion < 2026080101) {
        // An interim build offered an outbound proxy for YouTube subtitle fetching.
        // The approach was dropped, so clear the setting rather than leave it orphaned.
        unset_config('youtubeproxy', constants::M_MODNAME);

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026080101, 'minilesson');
    }

    if ($oldversion < 2026081500) {
        // Many template changes
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026081500, 'minilesson');
    }

    if ($oldversion < 2026082300) {
        // Access to the AI Generation / MCP web service is now gated by the
        // mod/minilesson:usemcp capability instead of the aigenservice external
        // service's allowed-users list. Only nag the admin if this site actually
        // has legacy allowed users who would otherwise silently lose access.
        $serviceid = $DB->get_field('external_services', 'id', ['shortname' => 'aigenservice']);
        if ($serviceid && $DB->record_exists('external_services_users', ['externalserviceid' => $serviceid])) {
            $managemcpurl = new moodle_url(constants::M_URL . '/managemcp.php');
            $managemcplink = html_writer::link($managemcpurl, get_string('managemcp', constants::M_COMPONENT));
            \core\notification::add(
                get_string('managemcp_upgradenotice', constants::M_COMPONENT, $managemcplink),
                \core\notification::WARNING
            );
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026082300, 'minilesson');
    }

    if ($oldversion < 2026082301) {
        // OAuth 2.1 authorization server for MCP clients that only support OAuth
        // (Claude.ai, Gemini Spark). Access tokens it mints are ordinary
        // external_tokens rows, so only new storage for clients/codes/refresh
        // tokens is needed here - the existing token-auth path is unchanged.
        $table = new xmldb_table('minilesson_oauth_clients');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('clientid', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
            $table->add_field('clientsecrethash', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('clientname', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('clienturi', XMLDB_TYPE_CHAR, '1333', null, null, null, null);
            $table->add_field('logouri', XMLDB_TYPE_CHAR, '1333', null, null, null, null);
            $table->add_field('redirecturis', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
            $table->add_field('granttypes', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, 'authorization_code,refresh_token');
            $table->add_field('responsetypes', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, 'code');
            $table->add_field('tokenendpointauthmethod', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, 'none');
            $table->add_field('scope', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('origin', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'dcr');
            $table->add_field('createdby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('lastusedtime', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('idx_clientid', XMLDB_INDEX_UNIQUE, ['clientid']);
            $table->add_index('idx_origin', XMLDB_INDEX_NOTUNIQUE, ['origin']);
            $dbman->create_table($table);
        }

        $table = new xmldb_table('minilesson_oauth_codes');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('codehash', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
            $table->add_field('clientid', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('redirecturi', XMLDB_TYPE_CHAR, '1333', null, XMLDB_NOTNULL, null, null);
            $table->add_field('codechallenge', XMLDB_TYPE_CHAR, '128', null, XMLDB_NOTNULL, null, null);
            $table->add_field('codechallengemethod', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'S256');
            $table->add_field('resource', XMLDB_TYPE_CHAR, '1333', null, null, null, null);
            $table->add_field('scope', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('clientnamesnapshot', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('expires', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('fkuserid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_index('idx_codehash', XMLDB_INDEX_UNIQUE, ['codehash']);
            $table->add_index('idx_expires', XMLDB_INDEX_NOTUNIQUE, ['expires']);
            $dbman->create_table($table);
        }

        $table = new xmldb_table('minilesson_oauth_refresh');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('tokenhash', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
            $table->add_field('clientid', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('externalserviceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('resource', XMLDB_TYPE_CHAR, '1333', null, null, null, null);
            $table->add_field('scope', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('familyid', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
            $table->add_field('revoked', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('expires', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('lastused', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('fkuserid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_index('idx_tokenhash', XMLDB_INDEX_UNIQUE, ['tokenhash']);
            $table->add_index('idx_familyid', XMLDB_INDEX_NOTUNIQUE, ['familyid']);
            $table->add_index('idx_clientid', XMLDB_INDEX_NOTUNIQUE, ['clientid']);
            $dbman->create_table($table);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026082301, 'minilesson');
    }

    if ($oldversion < 2026082801) {
        // The OAuth 2.1 authorization server moved to the shared local_oauthmcp plugin (this
        // is a test-site-only feature so far, no live client data to migrate - see
        // mod_minilesson_mcp_oauth_resources() in lib.php for how this plugin now registers
        // itself with local_oauthmcp instead).
        $tables = ['minilesson_oauth_clients', 'minilesson_oauth_codes', 'minilesson_oauth_refresh'];
        foreach ($tables as $tablename) {
            $table = new xmldb_table($tablename);
            if ($dbman->table_exists($table)) {
                $dbman->drop_table($table);
            }
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026082801, 'minilesson');
    }

    if ($oldversion < 2026083101) {
        // Update default templates - five upload templates had an input enabled that nothing
        // consumed (and scatter_upload's prompt read two inputs it never offered), so the
        // inputs they ask for now match the inputs they use.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026083101, 'minilesson');
    }

    if ($oldversion < 2026090101) {
        // Update default templates - the "Add Pics to Interactive Story" template now points
        // agents at the fiction item type's authoring guide before they write the yarn script
        // it takes as an input.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026090101, 'minilesson');
    }

    if ($oldversion < 2026090103) {
        // Update default templates - "Add Pics to Interactive Story" now tells the agent the
        // picture command format to write into the story, spells out the image prompts JSON it
        // expects, and prepends the chosen image style to each generated image description.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026090103, 'minilesson');
    }

    if ($oldversion < 2026090600) {
        // Define field nativetranslation to be added to minilesson.
        $table = new xmldb_table(constants::M_TABLE);
        $field = new xmldb_field('nativetranslation', XMLDB_TYPE_INTEGER, '2', null, null, null, 1, 'allowcontinueattempts');

        // Conditionally launch add field nativetranslation.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
            // Existing activities keep the translation they already offer (the TTS dialog's
            // translate icon has always been on whenever a native language was set).
            $DB->set_field(constants::M_TABLE, 'nativetranslation', 1, []);
        }

        // Update default templates - the fiction item type's per item "tap to translate" setting
        // is retired in favour of the activity level one, so the templates no longer set it.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026090600, 'minilesson');
    }

    if ($oldversion < 2026090700) {
        // Five more generic text columns on the items table. The multichoice quiz item type needs
        // one per question for its optional answer feedback, and every text column was already spoken for.
        $table = new xmldb_table(constants::M_QTABLE);
        $previous = 'customtext7format';
        for ($colnumber = 8; $colnumber <= 12; $colnumber++) {
            $field = new xmldb_field('customtext' . $colnumber, XMLDB_TYPE_TEXT, null, null, null, null, null, $previous);
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
            $previous = 'customtext' . $colnumber;
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026090700, 'minilesson');
    }

    if ($oldversion < 2026091100) {
        // Tables for the in-Moodle chat agent: one row per teacher-plus-lesson conversation, one
        // per message in it, and one per model call. The conversation is kept server side because
        // the provider's handle on the history and the arguments of a call awaiting approval are
        // both things a browser must not be able to choose. The metric rows are what let the
        // agent's behaviour and cost be read off measurements rather than judged by impression.
        $tables = [
            constants::M_CHATAGENTCONV_TABLE,
            constants::M_CHATAGENTMSG_TABLE,
            constants::M_CHATAGENTMETRIC_TABLE,
        ];
        foreach ($tables as $tablename) {
            $table = new xmldb_table($tablename);
            if (!$dbman->table_exists($table)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $tablename);
            }
        }

        // Update default templates - new imagestyle settings for vocab cards.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026091100, 'minilesson');
    }

    if ($oldversion < 2026091105) {
        // Update default templates - fluency upload-with-markup keeps the teacher's sentences as typed.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026091105, 'minilesson');
    }

    if ($oldversion < 2026091112) {
        // The agent-only "Add Pics to Interactive Story" template is renamed "Interactive Story (agent-written,
        // with pics)", and its description now leads with why an agent would pick it. The template sync keeps an
        // existing record's name and description, so set them here. Only where a default name is in place, so an
        // admin's own rename is kept.
        // The poster image prompt is now an input too: the poster is no longer written by the AI.
        // Its tag is now "Reading" (was "Vocabulary Practice").
        // It also has a Story Type input, so the story shape shows in the agent's plan.
        // The story now goes into the fiction item as written, with no AI step that could lose it.
        $newname = get_string('aigentemplatename:fiction_addpics', constants::M_COMPONENT);
        $newdescription = get_string('aigentemplatedescription:fiction_addpics', constants::M_COMPONENT);
        $defaultnames = [
            'add pics to interactive story',
            'interactive story (supplied yarn + image prompts)',
            \core_text::strtolower($newname),
        ];
        $templates = $DB->get_records('minilesson_templates', ['uniqueid' => '69b032eb8af03']);
        foreach ($templates as $template) {
            if (in_array(\core_text::strtolower(trim($template->name)), $defaultnames)) {
                $template->name = $newname;
                $template->description = $newdescription;
                $DB->update_record('minilesson_templates', $template);
            }
        }
        // Update default templates - the config now makes the poster from the supplied poster image prompt.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026091112, 'minilesson');
    }

    if ($oldversion < 2026091113) {
        // Update default templates - five template items carried a field their item type does not have
        // (typinggapfill promptvoice/promptvoiceopt in the three grammar lessons, wordshuffle confirmchoice in
        // word practice v2, freespeaking enablevkeyboard in the YouTube finale). Import now rejects such items.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026091113, 'minilesson');
    }

    if ($oldversion < 2026091200) {
        // Update default templates - the twelve templates that ask for a native language now declare
        // "defaultfrom": "nativelang" on that input, so an empty one falls back to the lesson's own
        // native language setting instead of failing the run or having to be asked for.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026091200, 'minilesson');
    }

    if ($oldversion < 2026091700) {
        // Update default templates
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026091700, 'minilesson');
    }

    if ($oldversion < 2026101900) {
        // Audio chat feedback prompts now ask for feedback in {feedback language}, which is the native
        // language, or easy target language when the native language is the target language. Rewrite
        // the shipped feedback sentences in the admin prompts and in existing audio chat items. Only
        // these exact sentences change, so any other use of {native language} is left alone.
        $replacements = [
            'in the student native language: {native language}' => 'in {feedback language}',
            "in the student's native language: {native language}" => 'in {feedback language}',
            "in the student\\'s native language: {native language}" => 'in {feedback language}',
            'Your comments should be in {native language}' => 'Your comments should be in {feedback language}',
        ];
        $search = array_keys($replacements);
        $replace = array_values($replacements);

        for ($i = 1; $i <= constants::MAX_AI_PROMPTS; $i++) {
            $name = 'audiochat_feedbackprompt_' . $i;
            $prompt = get_config(constants::M_COMPONENT, $name);
            if (!empty($prompt)) {
                $newprompt = str_replace($search, $replace, $prompt);
                if ($newprompt !== $prompt) {
                    set_config($name, $newprompt, constants::M_COMPONENT);
                }
            }
        }

        // The audio chat feedback instructions are stored in customdata3.
        $select = 'type = :type AND ' . $DB->sql_like('customdata3', ':placeholder');
        $params = ['type' => 'audiochat', 'placeholder' => '%{native language}%'];
        $items = $DB->get_recordset_select('minilesson_rsquestions', $select, $params, '', 'id, customdata3');
        foreach ($items as $item) {
            $newinstructions = str_replace($search, $replace, $item->customdata3);
            if ($newinstructions !== $item->customdata3) {
                $DB->set_field('minilesson_rsquestions', 'customdata3', $newinstructions, ['id' => $item->id]);
            }
        }
        $items->close();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026101900, 'minilesson');
    }

    if ($oldversion < 2026101901) {
        // Audio chat instructions no longer tell the AI the student's native language, which did not help
        // it, and was often the target language. Rewrite that sentence in the admin prompts and in existing
        // audio chat items. Only this exact sentence changes.
        $search = 'The student is a native speaker of {native language}.';
        $replace = 'The student is learning to speak {target language}.';

        for ($i = 1; $i <= constants::MAX_AI_PROMPTS; $i++) {
            $name = 'audiochat_instructionsprompt_' . $i;
            $prompt = get_config(constants::M_COMPONENT, $name);
            if (!empty($prompt) && strpos($prompt, $search) !== false) {
                set_config($name, str_replace($search, $replace, $prompt), constants::M_COMPONENT);
            }
        }

        // The audio chat instructions are stored in customtext6.
        $select = 'type = :type AND ' . $DB->sql_like('customtext6', ':sentence');
        $params = ['type' => 'audiochat', 'sentence' => '%' . $DB->sql_like_escape($search) . '%'];
        $items = $DB->get_recordset_select('minilesson_rsquestions', $select, $params, '', 'id, customtext6');
        foreach ($items as $item) {
            $newinstructions = str_replace($search, $replace, $item->customtext6);
            $DB->set_field('minilesson_rsquestions', 'customtext6', $newinstructions, ['id' => $item->id]);
        }
        $items->close();

        // Update default templates - the templates that asked for a native language now take it from the
        // lesson, and their audio chat and AI grade items no longer name a fixed language.
        \mod_minilesson\aigen::create_default_templates();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026101901, 'minilesson');
    }

    if ($oldversion < 2026101902) {
        // Default template names and descriptions in the DB were only set at install, so the template
        // editor showed old text. Copy them from the lang strings.
        \mod_minilesson\aigen::sync_default_template_texts();

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026101902, 'minilesson');
    }

    if ($oldversion < 2026102601) {
        // Define field nextbuttonalign to be added to minilesson.
        $table = new xmldb_table(constants::M_TABLE);
        $field = new xmldb_field(
            'nextbuttonalign',
            XMLDB_TYPE_CHAR,
            '20',
            null,
            XMLDB_NOTNULL,
            null,
            'default',
            'nativetranslation'
        );

        // Conditionally launch add field nextbuttonalign.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026102601, 'minilesson');
    }

    if ($oldversion < 2026103000) {
        // Define field localtranslations to be added to minilesson_rsquestions: the item's stored translations.
        $table = new xmldb_table(constants::M_QTABLE);
        $field = new xmldb_field('localtranslations', XMLDB_TYPE_TEXT, null, null, null, null, null, 'itemnativelangchooser');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026103000, 'minilesson');
    }

    if ($oldversion < 2026103100) {
        // Drop the activity's localtranslations field: nativetranslation now decides this. The field of the
        // same name on minilesson_rsquestions holds the item's stored translations, and stays.
        $table = new xmldb_table(constants::M_TABLE);
        $field = new xmldb_field('localtranslations');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026103100, 'minilesson');
    }

    if ($oldversion < 2026110800) {
        // Define field running to be added to minilesson_chatagent_conv: the AI assistant's model call that is
        // running in the background, which the page polls until it finishes.
        $table = new xmldb_table(constants::M_CHATAGENTCONV_TABLE);
        $field = new xmldb_field('running', XMLDB_TYPE_TEXT, null, null, null, null, null, 'state');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026110800, 'minilesson');
    }

    if ($oldversion < 2026111800) {
        // The AI Manager's one setting, "Grade student submission", also sent the code editor's AI helper and the
        // lesson bank details to the chosen provider. Each now has its own setting, so carry the old choice over.
        $oldchoice = get_config('mod_minilesson', 'aiaction_grade_student_submission');
        if (!empty($oldchoice) && $oldchoice != -1) {
            foreach (['generate_code', 'lessonbank_details'] as $actiontype) {
                if (get_config('mod_minilesson', 'aiaction_' . $actiontype) === false) {
                    set_config('aiaction_' . $actiontype, $oldchoice, 'mod_minilesson');
                }
            }
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026111800, 'minilesson');
    }

    if ($oldversion < 2026112000) {
        // Define field itemretry to be added to minilesson: learners can go back to single items from the
        // finish page and do them again.
        $table = new xmldb_table(constants::M_TABLE);
        $field = new xmldb_field('itemretry', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'nextbuttonalign');

        // Conditionally launch add field itemretry.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026112000, 'minilesson');
    }

    if ($oldversion < 2026113000) {
        // The reading passage media prompt: the passage, and its options (glossary, height) packed as JSON.
        $table = new xmldb_table(constants::M_QTABLE);
        $fields = [];
        $fields[] = new xmldb_field('itemreadingpassage', XMLDB_TYPE_TEXT, null, null, null, null, null, 'itemttspassageopts');
        $fields[] = new xmldb_field('itemreadingpassageopts', XMLDB_TYPE_TEXT, null, null, null, null, null, 'itemreadingpassage');
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026113000, 'minilesson');
    }

    if ($oldversion < 2026120400) {
        // AI generation jobs that stopped on an unexpected error were left "in progress" for ever.
        // Mark as failed the ones that have not moved for a day and have no task left to run them.
        $live = [];
        $attemptsfield = new xmldb_field('attemptsavailable');
        $hasattempts = $dbman->field_exists(new xmldb_table('task_adhoc'), $attemptsfield);
        $tasks = $DB->get_records('task_adhoc', ['classname' => '\\mod_minilesson\\task\\process_aigen']);
        foreach ($tasks as $task) {
            // A task that has used up its attempts stays in the table, but is never run again.
            if ($hasattempts && $task->attemptsavailable !== null && $task->attemptsavailable <= 0) {
                continue;
            }
            $customdata = json_decode($task->customdata ?? '');
            if (!empty($customdata->usageid)) {
                $live[$customdata->usageid] = true;
            }
        }
        $stalled = $DB->get_records_select(
            constants::M_TEMPL_USAGES_TABLE,
            '(progress IS NULL OR (progress <> 1 AND progress <> -1)) AND COALESCE(timemodified, timecreated) < :cutoff',
            ['cutoff' => time() - DAYSECS],
            '',
            'id, error'
        );
        foreach ($stalled as $usage) {
            if (isset($live[$usage->id])) {
                continue;
            }
            $usage->progress = -1;
            if (empty($usage->error)) {
                $usage->error = get_string('error:aigenstalled', constants::M_COMPONENT);
            }
            $DB->update_record(constants::M_TEMPL_USAGES_TABLE, $usage);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026120400, 'minilesson');
    }

    if ($oldversion < 2026121000) {
        // Uploaded images, video and audio in the media prompt can be shown at the full width of the item.
        $table = new xmldb_table(constants::M_QTABLE);
        $field = new xmldb_field('itemmediafullwidth', XMLDB_TYPE_INTEGER, '2', null, false, null, '0', 'itemreadingpassageopts');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Minilesson savepoint reached.
        upgrade_mod_savepoint(true, 2026121000, 'minilesson');
    }

    return true;
}
