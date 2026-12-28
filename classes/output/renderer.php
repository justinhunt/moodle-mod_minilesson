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

namespace mod_minilesson\output;

use core_collator;
use html_writer;
use mod_minilesson\aigen_contextform;
use mod_minilesson\cbcredentials;
use mod_minilesson\constants;
use mod_minilesson\utils;
use mod_minilesson\starrating;
use mod_minilesson\comprehensiontest;
use moodle_url;
use stdClass;

/**
 * renderer class for mod_minilesson
 *
 * @package    mod_minilesson
 * @copyright  2025 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderer extends \plugin_renderer_base
{
    /**
     * A way through to the chat agent, for the pages a teacher builds a lesson from.
     *
     * Returns nothing at all when the agent is unavailable or the teacher cannot use it, so the
     * calling pages do not each have to ask. When a conversation is waiting on the teacher it
     * says so: without that, somebody who navigated away mid-approval has no way back to it
     * except remembering the tab exists.
     *
     * @param \stdClass $cm
     * @return string
     */
    public function chatagent_entry($cm) {
        global $USER;

        $context = \context_module::instance($cm->id);
        if (!\mod_minilesson\utils::chatagent_available() || !has_capability('mod/minilesson:canuseaigen', $context)) {
            return '';
        }

        $pending = \mod_minilesson\local\chatagent\conversation_store::pending_for($USER->id, $cm->id);
        return $this->render_from_template('mod_minilesson/chatagent_entry', [
            'url' => (new \moodle_url(constants::M_URL . '/chatagent.php', ['id' => $cm->id]))->out(false),
            'pending' => (bool) $pending,
        ]);
    }

    /**
     * The lesson's items, read only, for the pane beside the chat agent.
     *
     * Not the editing table from the item manager: that one carries drag handles, delete
     * buttons and the JavaScript to drive them, none of which belong next to a conversation.
     * What a teacher wants here is to see what the assistant just did, and a way through to
     * the real editor.
     *
     * @param array $items rows from the items table, in order
     * @param \stdClass $cm
     * @return string
     */
    public function chatagent_item_list($items, $cm) {
        $available = \core_plugin_manager::instance()->get_plugins_of_type(
            \mod_minilesson\constants::SUBPLUGINTYPES['item']
        );

        $rows = [];
        foreach (array_values($items) as $index => $item) {
            $plugininfo = $available[$item->type] ?? null;
            $rows[] = [
                'index' => $index + 1,
                'name' => format_string($item->name),
                'typelabel' => $plugininfo ? $plugininfo->displayname : $item->type,
                'icon' => $plugininfo ? $plugininfo->get_logo_url() : null,
                'editurl' => (new \moodle_url('/mod/minilesson/rsquestion/managersquestions.php', [
                    'id' => $cm->id,
                    'itemid' => $item->id,
                    'type' => $item->type,
                    'action' => 'edititem',
                ]))->out(false),
            ];
        }

        return $this->render_from_template('mod_minilesson/chatagent_items', [
            'items' => $rows,
            'hasitems' => !empty($rows),
            'count' => count($rows),
            'additemurl' => (new \moodle_url('/mod/minilesson/rsquestion/managersquestions.php', [
                'id' => $cm->id,
            ]))->out(false),
        ]);
    }

    /**
     * Returns the header for the module
     *
     * @param object $moduleinstance
     * @param object $cm
     * @param string $currenttab current tab that is shown.
     * @param int $itemid of the anything that needs to be displayed.
     * @param string $extrapagetitle String to append to the page title.
     * @return string
     */
    public function header($moduleinstance, $cm, $currenttab = '', $itemid = null, $extrapagetitle = null)
    {
        global $CFG;

        $activityname = format_string($moduleinstance->name, true, $moduleinstance->course);
        if (empty($extrapagetitle)) {
            $title = $this->page->course->shortname . ": " . $activityname;
        } else {
            $title = $this->page->course->shortname . ": " . $activityname . ": " . $extrapagetitle;
        }

        // Build the buttons.
        $context = \context_module::instance($cm->id);

        // Header setup.
        $this->page->set_title($title);
        $this->page->set_heading($this->page->course->fullname);
        $output = $this->output->header();

        // Show (or not) title.
        $output .= $this->fetch_title($moduleinstance, $activityname);

        if (has_capability('mod/minilesson:evaluate', $context)) {
            if (!empty($currenttab)) {
                ob_start();
                include($CFG->dirroot . '/mod/minilesson/tabs.php');
                $output .= ob_get_contents();
                ob_end_clean();
            }
        }

        return $output;
    }


    /**
     * Fetches the title if we are to show it
     * @param object $moduleinstance
     * @param string $title
     * @return string
     */
    public function fetch_title($moduleinstance, $title)
    {
        $displaytext = '';
        // Dont show the heading in an iframe, it will be outside this anyway.
        if (!$moduleinstance->foriframe && $moduleinstance->pagelayout !== 'embedded') {
            $thetitle = $this->output->heading($title, 3, 'main bold');
            $displaytext = \html_writer::div($thetitle, constants::M_CLASS . '_center');
        }
        return $displaytext;
    }

    /**
     * Returns the header for the module
     * @param object $moduleinstance
     * @param object $cm
     * @param string|null $extrapagetitle
     * @return string
     */
    public function simpleheader($moduleinstance, $cm, $extrapagetitle = null)
    {
        global $CFG;

        $activityname = format_string($moduleinstance->name, true, $moduleinstance->course);
        if (empty($extrapagetitle)) {
            $title = $this->page->course->shortname . ": " . $activityname;
        } else {
            $title = $this->page->course->shortname . ": " . $activityname . ": " . $extrapagetitle;
        }

        // Build the buttons.
        $context = \context_module::instance($cm->id);

        // Header setup.
        $this->page->set_title($title);
        $this->page->set_heading($this->page->course->fullname);
        $output = $this->output->header();

        // Show (or not) title.
        $output .= $this->fetch_title($moduleinstance, $activityname);

        return $output;
    }

    /**
     * Return HTML to display limited header
     * @param object $moduleinstance
     * @return string
     */
    public function notabsheader($moduleinstance)
    {
        $output = $this->output->header();
        // Show (or not) title -  we dont need this do we?.
        return $output;
    }
    /**
     * Return a message that something is not right
     * @param string $message
     * @return string
     */
    public function thatsnotright($message)
    {

        $ret = $this->output->heading(get_string('thatsnotright', constants::M_COMPONENT), 3);
        $ret .= \html_writer::div($message, constants::M_CLASS . '_thatsnotright_message');
        return $ret;
    }

    /**
     * back to top button
     * @param int $courseid
     * @return string
     */
    public function backtotopbutton($courseid)
    {
        $button = $this->output->single_button(new \moodle_url(
            '/course/view.php',
            ['id' => $courseid]
        ), get_string('backtotop', constants::M_COMPONENT));

        $ret = \html_writer::div($button, constants::M_CLASS . '_backtotop_cont');
        return $ret;
    }

    /**
     * back to import button
     * @param object $cm
     * @return string
     */
    public function back_to_import_button($cm)
    {
        // Url https:// vbox.poodll.com/moodle/mod/minilesson/import.php?id=2081.
        $button = $this->output->single_button(new \moodle_url(
            constants::M_PATH . '/import.php',
            ['id' => $cm->id]
        ), get_string('backtoimport', constants::M_COMPONENT));

        $ret = \html_writer::div($button, constants::M_CLASS . '_backtoimport_cont');
        return $ret;
    }

    /**
     * back to lesson items button
     * @param object $cm
     * @return string
     */
    public function back_to_items_button($cm)
    {
        $button = $this->output->single_button(new \moodle_url(
            constants::M_PATH . '/rsquestion/rsquestions.php',
            ['id' => $cm->id]
        ), get_string('backtoitems', constants::M_COMPONENT));

        $ret = \html_writer::div($button, constants::M_CLASS . '_backtoitems_cont');
        return $ret;
    }

    /**
     * Table of items which failed to import
     * @param array $errors failure entries with itemnum, type, name and message fields
     * @param string $heading the table heading, if not the default "could not be imported" one
     * @return string
     */
    public function import_failures($errors, $heading = '')
    {
        return $this->render_from_template(
            constants::M_COMPONENT . '/importfailures',
            ['errors' => array_values($errors), 'heading' => $heading]
        );
    }


    /**
     * reattempt button
     * @param object $moduleinstance
     * @return string
     */
    public function reattemptbutton($moduleinstance)
    {

        $button = $this->output->single_button(new \moodle_url(
            constants::M_URL . '/view.php',
            ['n' => $moduleinstance->id, 'retake' => 1]
        ), get_string('reattempt', constants::M_COMPONENT));

        $ret = \html_writer::div($button, constants::M_CLASS . '_afterattempt_cont');
        return $ret;
    }

    /**
     * show where to next
     * @param object $moduleinstance
     * @return string
     */
    public function show_wheretonext($moduleinstance)
    {
        $nextactivity = utils::fetch_next_activity($moduleinstance->activitylink);
        // Show activity link if we are up to it.
        if ($nextactivity->url) {
            $button = $this->output->single_button($nextactivity->url, $nextactivity->label);
            // Else lets show a back to top link.
        } else {
            $button = $this->output->single_button(new \moodle_url(
                constants::M_URL . '/view.php',
                ['n' => $moduleinstance->id]
            ), get_string('backtotop', constants::M_COMPONENT));
        }
        $ret = \html_writer::div($button, constants::M_WHERETONEXT_CONTAINER);
        return $ret;
    }



    /**
     * exceeded attempts message
     * @param object $moduleinstance
     * @return string
     */
    public function exceededattempts($moduleinstance)
    {
        $message = get_string("exceededattempts", constants::M_COMPONENT, $moduleinstance->maxattempts);
        $ret = \html_writer::div($message, constants::M_CLASS . '_afterattempt_cont');
        return $ret;
    }

    /**
     *  Show instructions/welcome
     * @param string $showtext
     * @param string $showtitle
     * @return string
     */
    public function show_welcome($showtext, $showtitle)
    {
        $thetitle = $this->output->heading($showtitle, 3, 'main');
        $displaytext = \html_writer::div($thetitle, constants::M_CLASS . '_center');
        $displaytext .= $this->output->box_start();
        $displaytext .= \html_writer::div($showtext, constants::M_CLASS . '_center');
        $displaytext .= $this->output->box_end();
        $ret = \html_writer::div($displaytext, constants::M_INSTRUCTIONS_CONTAINER, ['id' => constants::M_INSTRUCTIONS_CONTAINER]);
        return $ret;
    }

    /**
     * Show the introduction text is as set in the activity description
     * @param object $minilesson
     * @param object $cm
     * @return string
     */
    public function show_intro($minilesson, $cm)
    {
        $ret = "";
        if (trim(strip_tags($minilesson->intro))) {
            $ret .= $this->output->box_start('mod_introbox');
            $ret .= format_module_intro('minilesson', $minilesson, $cm->id);
            $ret .= $this->output->box_end();
        }
        return $ret;
    }

    /**
     * Show error (but when?)
     * @param object $cm
     * @param bool $showadditemlinks
     * @return string
     */
    public function show_no_items($cm, $showadditemlinks) {
        $context = [];
        $context['showadditemlinks'] = $showadditemlinks;
        $context['additemurl'] = new moodle_url(constants::M_URL . '/rsquestion/rsquestions.php', ['id' => $cm->id]);
        $context['aiitemurl'] = new moodle_url('/mod/minilesson/aigen.php', ['id' => $cm->id]);
        $context['lessonbankitemurl'] = new moodle_url('/mod/minilesson/lessonbank.php', ['id' => $cm->id]);
        $context['showlessonbank'] = !empty(get_config(constants::M_COMPONENT, 'setlessonbank')) &&
            !empty(get_config(constants::M_COMPONENT, 'lessonbankurl'));
        $context['showchatagent'] = $showadditemlinks && \mod_minilesson\utils::chatagent_available()
            && has_capability('mod/minilesson:canuseaigen', \context_module::instance($cm->id));
        $context['chatagenturl'] = new moodle_url(constants::M_URL . '/chatagent.php', ['id' => $cm->id]);
        $context['additemicon'] = $this->output->image_url('add', constants::M_COMPONENT);
        $context['aiitemicon'] = $this->output->image_url('generate', constants::M_COMPONENT);
        $context['lessonbankicon'] = $this->output->image_url('choose', constants::M_COMPONENT);
        $ret = $this->output->render_from_template('mod_minilesson/noitems', $context);
        return $ret;
    }

    /**
     *  Finished View
     * @param comprehensiontest $comptest
     * @param object $latestattempt
     * @param object $cm
     * @param bool $canattempt
     * @param int $embed
     * @param bool $teacherreport
     * @return string
     */
    public function show_finished_results($comptest, $latestattempt, $cm, $canattempt, $embed, $teacherreport = false)
    {
        global $CFG, $DB;
        // Quiz data.
        $quizdata = $comptest->fetch_test_data_for_js($this);

        // Config.
        $config = get_config(constants::M_COMPONENT);
        $course = $DB->get_record('course', ['id' => $latestattempt->courseid]);
        $moduleinstance = $DB->get_record(constants::M_TABLE, ['id' => $cm->instance], '*', MUST_EXIST);
        $context = \context_module::instance($cm->id);

        // Steps data.
        $steps = json_decode($latestattempt->sessiondata)->steps;

        // Prepare results for display.
        if (!is_array($steps)) {
            $steps = utils::remake_steps_as_array($steps);
        }
        // Can the learner go back to single items? Then items without a grade are listed too, so that
        // they can be opened again (e.g. a content page with a video).
        $canretry = !$teacherreport && utils::can_retry_items($moduleinstance, $latestattempt, $canattempt);
        $results = array_filter($steps, function ($step) use ($canretry) {
            return $step->hasgrade || $canretry;
        });
        usort($results, function ($a, $b) {
            return $a->index <=> $b->index;
        });
        $useresults = [];
        foreach ($results as $result) {
            // If the quiz items have been altered since the attempt, and the item does not exist, skip.
            // .. TO DO prevent adding/ removing items after an attempt has been made.
            if (!array_key_exists($result->index, $quizdata)) {
                continue;
            }

            $itemquizdata = $quizdata[$result->index];
            $items = $DB->get_record(constants::M_QTABLE, ['id' => $itemquizdata->id]);
            $result->title = $items->name;

            // The button to do this item again. Not offered if the lesson has changed since the attempt.
            if ($canretry && utils::step_matches_item($result, $itemquizdata)) {
                $retryurl = new \moodle_url(
                    constants::M_URL . '/view.php',
                    ['id' => $cm->id, 'retryitem' => $result->index, 'embed' => $embed]
                );
                $result->retryurl = $retryurl->out(false);
                $retrystring = $result->hasgrade ? 'itemretry_retry' : 'itemretry_open';
                $result->retrylabel = get_string($retrystring, constants::M_COMPONENT);
                $result->retryaria = get_string($retrystring . '_aria', constants::M_COMPONENT, $result->title);
            }

            // Question Text.
            $itemtext = file_rewrite_pluginfile_urls(
                $items->{constants::TEXTQUESTION},
                'pluginfile.php',
                $context->id,
                constants::M_COMPONENT,
                constants::TEXTQUESTION_FILEAREA,
                $items->id
            );
            $result->questext = format_text($itemtext, FORMAT_MOODLE, ['context' => $context]);
            $result->itemtype = $itemquizdata->type;
            $result->resultstemplate = utils::get_sub_component($result->itemtype) . "/{$result->itemtype}results";
            $result->index++;

            // Items without a grade are only listed so that they can be opened again. They have no results.
            if (!$result->hasgrade) {
                $result->ungraded = true;
                $useresults[] = $result;
                continue;
            }

            // Every item stars.
            $stars = starrating::for_template($result->grade);
            $result->yellowstars = $stars['yellowstars'];
            $result->graystars = $stars['graystars'];

            // The results templates show lesson text in the lesson's direction. Attempts made
            // before the direction was stored in the results data get it here.
            if (isset($result->resultsdata) && is_object($result->resultsdata) && !isset($result->resultsdata->contentdir)) {
                $result->resultsdata->contentdir = utils::get_text_direction($moduleinstance->ttslanguage);
                $result->resultsdata->contentlang = $moduleinstance->ttslanguage;
            }

            $iteminstance = utils::fetch_item_from_itemrecord($items, $moduleinstance, $context);
            $iteminstance->prepare_result($result, $itemquizdata);

            $useresults[] = $result;
        }

        // Output results and back to course button.
        $tdata = new \stdClass();

        // Course name at top of page.
        $tdata->coursename = $course->fullname;
        // The direction and language of the lesson text in the results.
        $tdata->contentdir = utils::get_text_direction($moduleinstance->ttslanguage);
        $tdata->contentlang = $moduleinstance->ttslanguage;
        // Lesson stars.
        $stars = starrating::for_template($latestattempt->sessionscore);
        $tdata->yellowstars = $stars['yellowstars'];
        $tdata->graystars = $stars['graystars'];

        $tdata->total = $latestattempt->sessionscore;
        $tdata->courseurl = $CFG->wwwroot . '/course/view.php?id=' .
            $latestattempt->courseid . '#section-' . ($cm->section - 1);

        // Depending on finish screen settings and if its a teacher report.
        if ($teacherreport) {
            $tdata->teacherreport = true;
            $tdata->showfullresults = true;
            $tdata->results = $useresults;
        } else {
            switch ($moduleinstance->finishscreen) {
                case constants::FINISHSCREEN_FULL:
                case constants::FINISHSCREEN_CUSTOM:
                    $tdata->results = $useresults;
                    $tdata->showfullresults = true;
                    break;

                case constants::FINISHSCREEN_SIMPLE:
                default:
                    $tdata->results = [];
                    // The simple screen shows no results, but if items can be retried, list them to retry.
                    $retryitems = array_values(array_filter($useresults, function ($result) {
                        return !empty($result->retryurl);
                    }));
                    if ($retryitems) {
                        $tdata->hasretryitems = true;
                        $tdata->retryitems = $retryitems;
                    }
            }
        }

        // Output reattempt button.
        if ($canattempt && !$teacherreport) {
            $reattempturl = new \moodle_url(
                constants::M_URL . '/view.php',
                ['n' => $latestattempt->moduleid, 'retake' => 1, 'embed' => $embed]
            );
            $tdata->reattempturl = $reattempturl->out();
        }
        // Show back to course button if we are not in a tab or embedded.
        if (
            !$config->enablesetuptab && $embed == 0 && !$teacherreport &&
            $moduleinstance->pagelayout !== 'embedded' &&
            $moduleinstance->pagelayout !== 'popup'
        ) {
            $tdata->backtocourse = true;
        }

        if ($moduleinstance->finishscreen == constants::FINISHSCREEN_CUSTOM && !$teacherreport) {
            // Here we fetch the mustache engine, reset the loader to string loader
            // Render the custom finish screen, and restore the original loader.
            $mustache = $this->get_mustache();
            $oldloader = $mustache->getLoader();
            // Moodle 5.2 upgraded to a namespaced Mustache library. Check the engine we were given rather than using
            // class_exists(), which on older versions makes the autoloader load the old class file twice (a fatal error).
            $loaderclass = $mustache instanceof \Mustache\Engine
                ? \Mustache\Loader\StringLoader::class
                : '\Mustache_Loader_StringLoader';
            $mustache->setLoader(new $loaderclass());
            $tpl = $mustache->loadTemplate($moduleinstance->finishscreencustom);
            $finishedcontents = $tpl->render($tdata);
            $mustache->setLoader($oldloader);
        } else {
            $finishedcontents = $this->render_from_template(constants::M_COMPONENT . '/quizfinished', $tdata);
        }

        // Our own finish screen has a coloured header. Custom screens and the teacher report get a plain box.
        $finishedclass = constants::M_QUIZ_FINISHED;
        if (!$teacherreport && $moduleinstance->finishscreen != constants::FINISHSCREEN_CUSTOM) {
            $finishedclass .= ' ml_finish_page';
        }

        // Put it all in a div and return it.
        $finisheddiv = \html_writer::div(
            $finishedcontents,
            $finishedclass,
            ['id' => constants::M_QUIZ_FINISHED, 'style' => 'display: block']
        );

        return $finisheddiv;
    }

    /**
     * Show quiz container
     * @param comprehensiontest $comptest
     * @param object $moduleinstance
     * @param int $retryindex the position of the one item to show, when retrying it from the finish page, else -1
     * @return string
     */
    public function show_quiz($comptest, $moduleinstance, $retryindex = -1)
    {
        // Quiz data.
        if ($retryindex >= 0) {
            $quizdata = [$comptest->fetch_retry_item_for_js($retryindex, $this)];
        } else {
            $quizdata = $comptest->fetch_test_data_for_js($this);
        }

        $itemshtml = [];
        foreach ($quizdata as $item) {
            $itemshtml[] = $this->render_from_template($item->templatename, $item);
        }

        $finisheddiv = html_writer::div(
            "",
            constants::M_QUIZ_FINISHED,
            ['id' => constants::M_QUIZ_FINISHED]
        );

        $placeholderdiv = html_writer::div(
            '',
            constants::M_QUIZ_PLACEHOLDER . ' ' . constants::M_QUIZ_SKELETONBOX,
            ['id' => constants::M_QUIZ_PLACEHOLDER]
        );

        $quizclass = constants::M_QUIZ_CONTAINER . ' ' . $moduleinstance->csskey . '
            ' . constants::M_COMPONENT . '_' . $moduleinstance->containerwidth;
        if (($moduleinstance->nextbuttonalign ?? '') === constants::M_NEXTBUTTON_CENTER) {
            $quizclass .= ' ' . constants::M_COMPONENT . '_nextbutton_center';
        }
        $quizattributes = ['id' => constants::M_QUIZ_CONTAINER];
        if (!empty($moduleinstance->lessonfont)) {
            $quizattributes['style'] = "font-family: '$moduleinstance->lessonfont', serif;";
        }
        $quizdiv = html_writer::div($finisheddiv . implode('', $itemshtml), $quizclass, $quizattributes);

        $ret = $placeholderdiv . $quizdiv;
        return $ret;
    }

    /**
     * Show quiz container
     * @param comprehensiontest $comptest
     * @param int $qid
     * @return string
     */
    public function show_quiz_preview($comptest, $qid)
    {

        // Quiz data.
        $quizdata = $comptest->fetch_test_data_for_js($this);
        $itemshtml = [];
        foreach ($quizdata as $item) {
            if ($item->id == $qid) {
                $itemshtml[] = $this->render_from_template($item->templatename, $item);
            }
        }

        $quizdiv = html_writer::div(
            implode('', $itemshtml),
            constants::M_QUIZ_CONTAINER,
            ['id' => constants::M_QUIZ_CONTAINER]
        );

        $ret = $quizdiv;
        return $ret;
    }

    /**
     * Show a progress circle overlay while uploading
     * @param object $minilesson
     * @param object $cm
     * @return string
     */
    public function show_progress($minilesson, $cm)
    {
        $hider = html_writer::div('', constants::M_HIDER, ['id' => constants::M_HIDER]);
        $message = html_writer::tag('h4', get_string('processing', constants::M_COMPONENT), []);
        $spinner = html_writer::tag('i', '', ['class' => 'fa fa-spinner fa-5x fa-spin']);
        $progressdiv = html_writer::div(
            $message . $spinner,
            constants::M_PROGRESS_CONTAINER,
            ['id' => constants::M_PROGRESS_CONTAINER]
        );
        $ret = $hider . $progressdiv;
        return $ret;
    }

    /**
     * Show the feedback set in the activity settings
     * @param object $minilesson
     * @param string $showtitle
     * @return string
     */
    public function show_feedback($minilesson, $showtitle)
    {
        $thetitle = $this->output->heading($showtitle, 3, 'main');
        $displaytext = \html_writer::div($thetitle, constants::M_CLASS . '_center');
        $displaytext .= $this->output->box_start();
        $displaytext .= \html_writer::div($minilesson->feedback, constants::M_CLASS . '_center');
        $displaytext .= $this->output->box_end();
        $ret = \html_writer::div($displaytext, constants::M_FEEDBACK_CONTAINER, ['id' => constants::M_FEEDBACK_CONTAINER]);
        return $ret;
    }

    /**
     * Show the feedback set in the activity settings
     * @param object $minilesson
     * @param string $showtitle
     * @return string
     */
    public function show_title_postattempt($minilesson, $showtitle)
    {
        $thetitle = $this->output->heading($showtitle, 3, 'main');
        $displaytext = \html_writer::div($thetitle, constants::M_CLASS . '_center');
        $ret = \html_writer::div(
            $displaytext,
            constants::M_FEEDBACK_CONTAINER . ' ' . constants::M_POSTATTEMPT,
            ['id' => constants::M_FEEDBACK_CONTAINER]
        );
        return $ret;
    }

    /**
     * Show error (but when?)
     * @param object $minilesson
     * @param object $cm
     * @return string
     */
    public function show_error($minilesson, $cm)
    {
        $displaytext = $this->output->box_start();
        $displaytext .= $this->output->heading(get_string('errorheader', constants::M_COMPONENT), 3, 'main');
        $displaytext .= \html_writer::div('error message here', '', []);
        $displaytext .= $this->output->box_end();
        $ret = \html_writer::div($displaytext, constants::M_ERROR_CONTAINER, ['id' => constants::M_ERROR_CONTAINER]);
        return $ret;
    }


    /**
     * Fetches the activity html and sets up the javascript
     * @param comprehensiontest $comptest
     * @param stdClass $cm
     * @param stdClass $moduleinstance
     * @param int $previewquestionid
     * @param bool $canreattempt
     * @param int $embed
     * @param stdClass|null $latestattempt
     * @param int $retryindex the position of the one item to run, when retrying it from the finish page, else -1
     * @return string
     */
    public function fetch_activity_amd(
        $comptest,
        $cm,
        $moduleinstance,
        $previewquestionid = 0,
        $canreattempt = false,
        $embed = 0,
        $latestattempt = null,
        $retryindex = -1
    ) {
        global $CFG, $USER;
        // Any html we want to return to be sent to the page.
        $rethtml = '';

        // Here we set up any info we need to pass into javascript.

        $recopts = [];
        // Recorder html ids.
        $recopts['recorderid'] = constants::M_RECORDERID;
        $recopts['recordingcontainer'] = constants::M_RECORDING_CONTAINER;
        $recopts['recordercontainer'] = constants::M_RECORDER_CONTAINER;

        // Activity html ids.
        $recopts['passagecontainer'] = constants::M_PASSAGE_CONTAINER;
        $recopts['instructionscontainer'] = constants::M_INSTRUCTIONS_CONTAINER;
        $recopts['recordbuttoncontainer'] = constants::M_RECORD_BUTTON_CONTAINER;
        $recopts['startbuttoncontainer'] = constants::M_START_BUTTON_CONTAINER;
        $recopts['hider'] = constants::M_HIDER;
        $recopts['progresscontainer'] = constants::M_PROGRESS_CONTAINER;
        $recopts['feedbackcontainer'] = constants::M_FEEDBACK_CONTAINER;
        $recopts['wheretonextcontainer'] = constants::M_WHERETONEXT_CONTAINER;
        $recopts['quizcontainer'] = constants::M_QUIZ_CONTAINER;
        $recopts['errorcontainer'] = constants::M_ERROR_CONTAINER;

        // First confirm we are authorised before we try to get the token.
        $config = get_config(constants::M_COMPONENT);
        if (empty($config->apiuser) || empty($config->apisecret)) {
            $errormessage = get_string(
                'nocredentials',
                constants::M_COMPONENT,
                $CFG->wwwroot . constants::M_PLUGINSETTINGS
            );
            return $this->show_problembox($errormessage);
        } else {
            // Fetch token.
            $token = utils::fetch_token($config->apiuser, $config->apisecret);

            // Check token authenticated and no errors in it.
            $errormessage = utils::fetch_token_error($token);
            if (!empty($errormessage)) {
                return $this->show_problembox($errormessage);
            }
        }
        $recopts['token'] = $token;
        $recopts['owner'] = hash('md5', $USER->username);
        $recopts['region'] = $moduleinstance->region;
        $recopts['cloudpoodllurl'] = utils::get_cloud_poodll_server();
        $recopts['ttslanguage'] = $moduleinstance->ttslanguage;
        $recopts['stt_guided'] = $moduleinstance->transcriber == constants::TRANSCRIBER_POODLL;

        $recopts['courseurl'] = $CFG->wwwroot . '/course/view.php?id=' .
            $moduleinstance->course . '#section-' . ($cm->section - 1);

        $recopts['useanimatecss'] = $config->animations == constants::M_ANIM_FANCY;

        // To show a post item results panel.
        $recopts['showitemreview'] = $moduleinstance->showitemreview ? true : false;
        // The lowest score for 1 to 5 stars, so the items' own feedback gives the same stars as the results page.
        $recopts['starthresholds'] = starrating::get_thresholds();

        // The activity URL for returning to on finished.
        $activityurl = new \moodle_url(
            constants::M_URL . '/view.php',
            ['n' => $moduleinstance->id]
        );

        // Add embedding url param if we are embedded.
        if ($embed > 0) {
            $activityurl->param('embed', $embed);
        }
        // Set the activity url.
        $recopts['activityurl'] = $activityurl->out();

        // The reattempturl if its ok.
        $recopts['reattempturl'] = "";
        if ($canreattempt) {
            $activityurl->param('retake', '1');
            $recopts['reattempturl'] = $activityurl->out();
        }

        // Show back to course button if we are not in an iframe.
        if (
            $config->enablesetuptab ||
            $moduleinstance->pagelayout == 'embedded' ||
            $moduleinstance->pagelayout == 'popup' ||
            $embed > 0
        ) {
            $recopts['backtocourse'] = '';
        } else {
            $recopts['backtocourse'] = true;
        }

        // Quiz data.
        $quizdata = $comptest->fetch_test_data_for_js($this);
        if ($retryindex >= 0) {
            // Retrying one item from the finish page: it runs on its own, and its result is stored at its
            // position in the lesson (quizhelper puts the index back before reporting it).
            $recopts['quizdata'] = [$comptest->fetch_retry_item_for_js($retryindex, $this)];
            $recopts['retryindex'] = $retryindex;
        } else if ($previewquestionid) {
            foreach ($quizdata as $item) {
                if ($item->id == $previewquestionid) {
                    $item->preview = true;
                    $recopts['quizdata'] = [$item];
                    break;
                }
            }
        } else {
            $recopts['quizdata'] = $quizdata;
        }

        $recopts['stepresults'] = [];
        if ($retryindex < 0 && !empty($moduleinstance->allowcontinueattempts) && is_object($latestattempt)) {
            if (!empty($latestattempt->sessiondata)) {
                $sessiondata = json_decode($latestattempt->sessiondata);
                if (!empty($sessiondata->steps)) {
                    $recopts['stepresults'] = $sessiondata->steps;
                }
            }
            $activityurl = new \moodle_url($recopts['activityurl'], ['attemptid' => $latestattempt->id]);
            $recopts['activityurl'] = $activityurl->out();
        }

        // This inits the M.mod_minilesson thingy, after the page has loaded.
        // we put the opts in html on the page because moodle/AMD doesn't like lots of opts in js
        // convert opts to json.
        $jsonstring = json_encode($recopts, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (($jsonstring) === false) {
            $err = json_last_error();
        }
        $widgetid = constants::M_RECORDERID . '_opts_9999';
        $optshtml = \html_writer::tag('input', '', ['id' => 'amdopts_' . $widgetid, 'type' => 'hidden', 'value' => $jsonstring]);

        // The recorder div.
        $rethtml = $rethtml . $optshtml;

        $opts = ['cmid' => $cm->id, 'widgetid' => $widgetid];
        $this->page->requires->js_call_amd("mod_minilesson/activitycontroller", 'init', [$opts]);

        // These need to be returned and echo'ed to the page.
        return $rethtml;
    }

    /**
     * Return HTML to embed a minilesson
     * @param int $cmid course module id
     * @param string $token api token
     * @return string HTML to embed the minilesson
     */
    public function embed_minilesson($cmid, $token)
    {
        global $DB;
        $cm = get_coursemodule_from_id(constants::M_MODNAME, $cmid, 0, false, MUST_EXIST);
        $moduleinstance = $DB->get_record(constants::M_TABLE, ['id' => $cm->instance], '*', MUST_EXIST);
        $comptest = new comprehensiontest($cm);
        $previewid = 0;
        $embed = 1;
        $canattempt = true;
        $ret = $this->show_quiz($comptest, $moduleinstance);
        $ret .= $this->fetch_activity_amd($comptest, $cm, $moduleinstance, $previewid, $canattempt, $embed);
        return $ret;
    }

    /**
     * Return HTML to display message about problem
     * @param string $msg the message to display
     * @return string HTML to display the message
     */
    public function show_problembox($msg)
    {
        $output = '';
        $output .= $this->output->box_start(constants::M_COMPONENT . '_problembox');
        $output .= $this->notification($msg, 'warning');
        $output .= $this->output->box_end();
        return $output;
    }

    /**
     * Show the in page Cloud Poodll credentials setup panel to administrators, and an explanation
     * of who can fix it to everybody else.
     *
     * @param \moodle_url|string $returnurl where to send the user after they save the credentials
     * @param string $errormessage what is currently wrong with the credentials
     * @return string
     */
    public function show_cbcredentials_setup($returnurl, $errormessage = '')
    {
        if (cbcredentials::can_manage()) {
            return $this->render_from_template(
                constants::M_COMPONENT . '/cbcredentialspanel',
                cbcredentials::export_panel_data($returnurl, $errormessage)
            );
        }
        // Users who cannot fix it get no technical detail, just who to ask.
        return $this->show_problembox(get_string('cbaskadmin', constants::M_COMPONENT));
    }

    /**
     * Show open and close dates
     * @param object $moduleinstance
     * @return string HTML to display the open and close dates
     */
    public function show_open_close_dates($moduleinstance)
    {
        $tdata = [];
        if ($moduleinstance->viewstart > 0) {
            $tdata['opendate'] = $moduleinstance->viewstart;
        }
        if ($moduleinstance->viewend > 0) {
            $tdata['closedate'] = $moduleinstance->viewend;
        }
        $ret = $this->output->render_from_template(constants::M_COMPONENT . '/openclosedates', $tdata);
        return $ret;
    }

    /**
     * AIGen buttons menu
     * @param object $cm course module object
     * @param string $tableuniqueid unique id for the table
     * @param array $filtertags tags to filter by
     * @return string HTML to display the menu
     */
    public function aigen_buttons_menu($cm, $tableuniqueid, $filtertags = [])
    {

        $withlabels = true;
        $tags = aigentemplates::get_alltags($withlabels);

        $renderable = new aigentemplates($cm, $filtertags);

        $templatecontext = [
            'tableuniqueid' => $tableuniqueid,
            'tags' => $tags,
            'aigentemplates' => $renderable->export_for_template($this),
        ];

        $ret = $this->output->render_from_template(constants::M_COMPONENT . '/aigenbuttonsmenu', $templatecontext);

        return $ret;
    }

    /**
     * AIGen complete view
     * @param object $cm course module object
     * @param int $doneitems number of completed items
     * @return string HTML to display the menu
     */
    public function aigen_complete($cm, $doneitems)
    {
        $ret = '';
        $ret .= $this->output->heading(get_string('aigenpage_done', constants::M_COMPONENT, $doneitems), 3, 'main');
        $thebutton = new \single_button(new \moodle_url(
            constants::M_URL . '/view.php',
            ['id' => $cm->id]
        ), get_string('aigenviewresult', constants::M_COMPONENT));
        $ret = $this->render($thebutton);
        return $ret;
    }

    /**
     * Push buttons menu
     * @param object $cm course module object
     * @param int $clonecount number of cloned activities
     * @param int $scope push scope constant
     * @return string HTML to display the menu
     */
    public function push_buttons_menu($cm, $clonecount, $scope)
    {
        $templateitems = [];
        $pushthings = [
            'maxattempts',
            'transcriber',
            'showitemreview',
            'allowcontinueattempts',
            'itemretry',
            'region',
            'containerwidth',
            'nextbuttonalign',
            'csskey',
            'lessonfont',
            'finishscreen',
            'finishscreencustom',
            'nativelang',
        ];

        if ($scope == constants::PUSHMODE_MODULENAME) {
            $pushthings[] = 'pushitems';
        }

        foreach ($pushthings as $pushthing) {
            switch ($pushthing) {
                case 'transcriber':
                    $action = constants::M_PUSH_TRANSCRIBER;
                    break;
                case 'showitemreview':
                    $action = constants::M_PUSH_SHOWITEMREVIEW;
                    break;
                case 'maxattempts':
                    $action = constants::M_PUSH_MAXATTEMPTS;
                    break;
                case 'allowcontinueattempts':
                    $action = constants::M_PUSH_ALLOWCONTINUEATTEMPTS;
                    break;
                case 'region':
                    $action = constants::M_PUSH_REGION;
                    break;
                case 'containerwidth':
                    $action = constants::M_PUSH_CONTAINERWIDTH;
                    break;
                case 'nextbuttonalign':
                    $action = constants::M_PUSH_NEXTBUTTONALIGN;
                    break;
                case 'itemretry':
                    $action = constants::M_PUSH_ITEMRETRY;
                    break;
                case 'nativelang':
                    $action = constants::M_PUSH_NATIVELANG;
                    break;
                case 'csskey':
                    $action = constants::M_PUSH_CSSKEY;
                    break;
                case 'lessonfont':
                    $action = constants::M_PUSH_LESSONFONT;
                    break;
                case 'finishscreen':
                    $action = constants::M_PUSH_FINISHSCREEN;
                    break;
                case 'finishscreencustom':
                    $action = constants::M_PUSH_FINISHSCREENCUSTOM;
                    break;
                case 'pushitems':
                    $action = constants::M_PUSH_ITEMS;
                    break;
            }
            $thepushbutton = new \single_button(new \moodle_url(
                constants::M_URL . '/push.php',
                ['id' => $cm->id, 'action' => $action, 'scope' => $scope]
            ), get_string('push', constants::M_COMPONENT));
            $thepushbutton->add_confirm_action(
                get_string('pushconfirm', constants::M_COMPONENT, ['pushthing' => $pushthing, 'clonecount' => $clonecount])
            );

            $templateitems[] = [
                'title' => get_string($pushthing, constants::M_COMPONENT),
                'description' => get_string($pushthing . '_details', constants::M_COMPONENT),
                'content' => $this->render($thepushbutton),
            ];
        }

        // Generate and return menu.
        $ret = $this->output->render_from_template(constants::M_COMPONENT . '/manybuttonsmenu', ['items' => $templateitems]);
        return $ret;
    }

    /**
     * Takes data from the Cloud Poodll usage report web service and renders it on the page.
     *
     * @param object $usagedata JSON decoded response from local_cpapi_fetch_user_report
     * @return void
     */
    public function display_usage_report($usagedata) {
        $reportdata = [];

        $mysubscriptions = [];

        if ($usagedata->usersubs) {
            foreach ($usagedata->usersubs as $subdata) {
                $subscriptionname = ($subdata->subscriptionname == ' ') ? "na" : strtolower(trim($subdata->subscriptionname));
                $mysubscriptions[] = ['name' => $subscriptionname,
                        'start_date' => date("m-d-Y", $subdata->timemodified),
                        'end_date' => date("m-d-Y", $subdata->expiredate)];
            }
        }

        $reportdata['subscription_check'] = count($mysubscriptions) > 0;
        $reportdata['subscriptions'] = $mysubscriptions;
        $reportdata['pusers'] = [];
        $reportdata['record'] = [];
        $reportdata['recordmin'] = [];
        $reportdata['recordtype'] = [];

        $threesixtyfiverecordtypevideo = 0;
        $oneeightyrecordtypevideo = 0;
        $ninetyrecordtypevideo = 0;
        $thirtyrecordtypevideo = 0;

        $threesixtyfiverecordtypeaudio = 0;
        $oneeightyrecordtypeaudio = 0;
        $ninetyrecordtypeaudio = 0;
        $thirtyrecordtypeaudio = 0;

        $threesixtyfiverecordmin = 0;
        $oneeightyrecordmin = 0;
        $ninetyrecordmin = 0;
        $thirtyrecordmin = 0;

        $threesixtyfiverecord = 0;
        $oneeightyrecord = 0;
        $ninetyrecord = 0;
        $thirtyrecord = 0;

        $threesixtyfivepuser = '';
        $oneeightypuser = '';
        $ninetypuser = '';
        $thirtypuser = '';

        // Monthly totals (12 x 30 day buckets, most recent first).
        $monthusertotals = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        $monthpusers = ['', '', '', '', '', '', '', '', '', '', '', ''];
        $monthminutetotals = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        $monthrecordtotals = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        $monthaudiototals = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        $monthvideototals = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];

        if ($usagedata->usersubs_details) {
            foreach ($usagedata->usersubs_details as $subdatadetails) {
                $timecreated = $subdatadetails->timecreated;

                for ($x = 0; $x < 12; $x++) {
                    $upperdays = -1 * $x * 30 . ' days';
                    $lowerdays = -1 * ($x + 1) * 30 . ' days';
                    if (($timecreated <= strtotime($upperdays)) && ($timecreated > strtotime($lowerdays))) {
                        $monthminutetotals[$x] = $monthminutetotals[$x] + ($subdatadetails->audio_min + $subdatadetails->video_min);
                        $monthaudiototals[$x] = $monthaudiototals[$x] + $subdatadetails->audio_file_count;
                        $monthvideototals[$x] = $monthvideototals[$x] + $subdatadetails->video_file_count;
                        $monthrecordtotals[$x] = $monthrecordtotals[$x] +
                            $subdatadetails->video_file_count + $subdatadetails->audio_file_count;
                        $monthvideototals[$x] = $monthvideototals[$x] + $subdatadetails->video_min;
                        $monthpusers[$x] = $monthpusers[$x] .= $subdatadetails->pusers;
                    }
                }

                if ($timecreated >= strtotime('-365 days')) {
                    $threesixtyfiverecordtypevideo += $subdatadetails->video_file_count;
                    $threesixtyfiverecordtypeaudio += $subdatadetails->audio_file_count;
                    $threesixtyfiverecordmin += ($subdatadetails->audio_min + $subdatadetails->video_min);
                    $threesixtyfiverecord += ($subdatadetails->video_file_count + $subdatadetails->audio_file_count);
                    $threesixtyfivepuser .= $subdatadetails->pusers;
                }

                if ($timecreated >= strtotime('-180 days')) {
                    $oneeightyrecordtypevideo += $subdatadetails->video_file_count;
                    $oneeightyrecordtypeaudio += $subdatadetails->audio_file_count;
                    $oneeightyrecordmin += ($subdatadetails->audio_min + $subdatadetails->video_min);
                    $oneeightyrecord += ($subdatadetails->video_file_count + $subdatadetails->audio_file_count);
                    $oneeightypuser .= $subdatadetails->pusers;
                }

                if ($timecreated >= strtotime('-90 days')) {
                    $ninetyrecordtypevideo += $subdatadetails->video_file_count;
                    $ninetyrecordtypeaudio += $subdatadetails->audio_file_count;
                    $ninetyrecordmin += ($subdatadetails->audio_min + $subdatadetails->video_min);
                    $ninetyrecord += ($subdatadetails->video_file_count + $subdatadetails->audio_file_count);
                    $ninetypuser .= $subdatadetails->pusers;
                }

                if ($timecreated >= strtotime('-30 days')) {
                    $thirtyrecordtypevideo += $subdatadetails->video_file_count;
                    $thirtyrecordtypeaudio += $subdatadetails->audio_file_count;
                    $thirtyrecordmin += ($subdatadetails->audio_min + $subdatadetails->video_min);
                    $thirtyrecord += ($subdatadetails->video_file_count + $subdatadetails->audio_file_count);
                    $thirtypuser .= $subdatadetails->pusers;
                }
            }
        }

        // Calc max month totals.
        $maxmonthpusers = 0;
        $maxmonthminutes = 0;
        $maxmonthaudio = 0;
        $maxmonthvideo = 0;
        $maxmonthrecordings = 0;
        for ($x = 0; $x < 12; $x++) {
            $monthusertotals[$x] = $this->count_pusers($monthpusers[$x]);
            if ($maxmonthpusers < $monthusertotals[$x]) {
                $maxmonthpusers = $monthusertotals[$x];
            }
            if ($maxmonthminutes < $monthminutetotals[$x]) {
                $maxmonthminutes = $monthminutetotals[$x];
            }
            if ($maxmonthaudio < $monthaudiototals[$x]) {
                $maxmonthaudio = $monthaudiototals[$x];
            }
            if ($maxmonthvideo < $monthvideototals[$x]) {
                $maxmonthvideo = $monthvideototals[$x];
            }
            if ($maxmonthrecordings < $monthrecordtotals[$x]) {
                $maxmonthrecordings = $monthrecordtotals[$x];
            }
        }

        // Calculate report summaries.
        $reportdata['pusers'] = [
                ['name' => '30', 'value' => $this->count_pusers($thirtypuser)],
                ['name' => '90', 'value' => $this->count_pusers($ninetypuser)],
                ['name' => '180', 'value' => $this->count_pusers($oneeightypuser)],
                ['name' => '365', 'value' => $this->count_pusers($threesixtyfivepuser)],
                ['name' => 'maxmonth', 'value' => $maxmonthpusers],
        ];

        $reportdata['record'] = [
                ['name' => '30', 'value' => $thirtyrecord],
                ['name' => '90', 'value' => $ninetyrecord],
                ['name' => '180', 'value' => $oneeightyrecord],
                ['name' => '365', 'value' => $threesixtyfiverecord],
                ['name' => 'maxmonth', 'value' => $maxmonthrecordings],
        ];

        $reportdata['recordmin'] = [
                ['name' => '30', 'value' => $thirtyrecordmin],
                ['name' => '90', 'value' => $ninetyrecordmin],
                ['name' => '180', 'value' => $oneeightyrecordmin],
                ['name' => '365', 'value' => $threesixtyfiverecordmin],
                ['name' => 'maxmonth', 'value' => $maxmonthminutes],
        ];

        $reportdata['recordtype'] = [
                ['name' => '30', 'video' => $thirtyrecordtypevideo, 'audio' => $thirtyrecordtypeaudio],
                ['name' => '90', 'video' => $ninetyrecordtypevideo, 'audio' => $ninetyrecordtypeaudio],
                ['name' => '180', 'video' => $oneeightyrecordtypevideo, 'audio' => $oneeightyrecordtypeaudio],
                ['name' => '365', 'video' => $threesixtyfiverecordtypevideo, 'audio' => $threesixtyfiverecordtypeaudio],
                ['name' => 'maxmonth', 'video' => $maxmonthvideo, 'audio' => $maxmonthaudio],
        ];

        // Tally usage per plugin for the pie chart.
        $plugintypes = [];
        if ($usagedata->usersubs_details) {
            foreach ($usagedata->usersubs_details as $subdatadetails) {
                $jsonarr = json_decode($subdatadetails->file_by_app, true);
                foreach ($jsonarr as $key => $val) {
                    $val = $jsonarr[$key]['audio'] + $jsonarr[$key]['video'];
                    if (isset($plugintypes[$key])) {
                        $plugintypes[$key] += $val;
                    } else {
                        $plugintypes[$key] = $val;
                    }
                }
            }
        }

        echo $this->output->render_from_template(constants::M_COMPONENT . '/mysubscriptionreport', $reportdata);

        if ($reportdata['subscription_check'] == true) {
            $pluginseries = new \core\chart_series('Plugin Usage', array_values($plugintypes));
            $pchart = new \core\chart_pie();
            $pchart->add_series($pluginseries);
            $pchart->set_labels(array_keys($plugintypes));
            echo $this->output->heading(get_string('per_plugin', constants::M_COMPONENT), 4);
            echo $this->output->render($pchart);
        }
    }

    /**
     * Count the unique users from a CSV list of users. Used by display_usage_report.
     *
     * @param string $pusers CSV list of user identifiers
     * @return int
     */
    public function count_pusers($pusers) {
        $pusers = trim($pusers);
        return count(array_unique(explode(',', $pusers)));
    }

    /**
     * Render the Manage MCP admin page body.
     *
     * @param array $data template context, see templates/managemcp.mustache
     * @return string
     */
    public function render_managemcp(array $data) {
        return $this->render_from_template(constants::M_COMPONENT . '/managemcp', $data);
    }
}
