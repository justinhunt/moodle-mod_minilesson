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
 * Handles the import of items from CSV.
 *
 * @package   mod_minilesson
 * @copyright 2023 Justin Hunt <justin@poodll.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_minilesson;

/**
 * Class for importing items into a minilesson
 *
 * @copyright 2023 Justin Hunt <justin@poodll.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import {

    private $itemsfromjson = false;
    private $cir;
    private $isjson = false;
    private $filesfromjson = false;
    private $moduleinstance;
    private $modulecontext;
    private $course;
    private $cm;
    private $currentheader;
    private $keycolumns;
    private $allvoices;
    private $preprocesserrors = [];

    /** @var array Field names in the current item that its item type does not have. */
    private $unknownfields = [];

    /** @var array|null The CSV rows, read once from the CSV reader so they can be gone over more than once. */
    private $csvrows = null;

    /** @var bool Import items that fail their item type's content checks, and report them as warnings. */
    private $skipcontentchecks = false;

    /** @var bool Check the items only, without saving any of them. */
    private $dryrun = false;

    /** @var array Warning entries (see line_error()) for the current item: content check failures, when
     * content checks are skipped, and the item type's import_warnings(). */
    private $linewarnings = [];


    /**
     * process constructor.
     *
     * @param \csv_import_reader $cir
     * @param string|null $progresstrackerclass
     * @throws \coding_exception
     */
    public function __construct($moduleinstance, $modulecontext, $course, $cm) {
        $this->moduleinstance = $moduleinstance;
        $this->modulecontext = $modulecontext;
        $this->course = $course;
        $this->allvoices = [];
        $this->cm = $cm;
        $this->currentheader = [];
        $this->keycolumns = local\itemtype\item::get_keycolumns();

        // Keep timestamp consistent.
        $today = time();
        $today = make_timestamp(date('Y', $today), date('m', $today), date('d', $today), 0, 0, 0);
    }

    public function set_reader($reader, $isjson = false) {
        if ($isjson) {
            $this->isjson = true;
            $this->itemsfromjson = $reader->items;
            // A payload that carries no media has no files key at all - the common case when
            // items are composed rather than exported - so fall back to the "no files" default
            // the property is declared with instead of warning on every import.
            $this->filesfromjson = $reader->files ?? false;
        } else {
            $this->cir = $reader;
        }
    }

    /**
     * Generate images for the "fileprompts" of a JSON import payload and merge them into its files.
     *
     * The prompts mirror the files structure: {"<filesid>": {"<filearea>": {"<filename>": "<prompt>"}}}.
     * A generated image is stored under the same filesid, filearea and filename in the payload's
     * "files", exactly as if the caller had supplied it as base64. A file the caller already supplied
     * is left alone. Audio file areas are refused: only images are generated here.
     *
     * @param \stdClass $importdata the decoded payload; its files property is updated
     * @return array of {filesid, filearea, filename, message} entries for prompts that produced no image
     */
    public function generate_images_from_prompts($importdata) {
        $failures = [];
        if (empty($importdata->fileprompts)) {
            return $failures;
        }
        // Force objects so numeric filesids stay keys and the reader can use them as properties.
        $prompts = json_decode(json_encode($importdata->fileprompts), true);
        $files = json_decode(json_encode($importdata->files ?? new \stdClass(), JSON_FORCE_OBJECT), true);
        if (!is_array($prompts)) {
            return $failures;
        }
        if (!is_array($files)) {
            $files = [];
        }

        $template = [];
        $promptlist = [];
        $targets = [];
        foreach ($prompts as $filesid => $fileareas) {
            foreach ((is_array($fileareas) ? $fileareas : []) as $filearea => $fileprompts) {
                foreach ((is_array($fileprompts) ? $fileprompts : []) as $filename => $prompt) {
                    $fail = function ($message) use (&$failures, $filesid, $filearea, $filename) {
                        $failures[] = [
                            'filesid' => (string)$filesid,
                            'filearea' => (string)$filearea,
                            'filename' => (string)$filename,
                            'message' => $message,
                        ];
                    };
                    $cleanname = clean_param((string)$filename, PARAM_FILE);
                    if (
                        substr($filearea, -6) === '_audio' || $filearea === constants::AUDIOSTORY
                        || $filearea !== clean_param($filearea, PARAM_ALPHANUMEXT)
                    ) {
                        $fail(get_string('error:imagepromptarea', constants::M_COMPONENT));
                    } else if ($cleanname === '' || $cleanname !== $filename || !is_string($prompt) || trim($prompt) === '') {
                        $fail(get_string('error:imagepromptinvalid', constants::M_COMPONENT));
                    } else if (!empty($files[$filesid][$filearea][$filename])) {
                        continue;
                    } else if (count($promptlist) >= constants::MAX_IMPORT_IMAGE_PROMPTS) {
                        $fail(get_string('error:imagepromptlimit', constants::M_COMPONENT, constants::MAX_IMPORT_IMAGE_PROMPTS));
                    } else {
                        $key = count($promptlist);
                        $template[$key] = '';
                        $promptlist[] = trim($prompt);
                        $targets[$key] = [$filesid, $filearea, $filename];
                    }
                }
            }
        }

        if (!empty($promptlist)) {
            $aimanager = new aimanager(
                $this->modulecontext->id,
                $this->moduleinstance->region,
                $this->moduleinstance->ttslanguage
            );
            $context = !empty($importdata->imagecontext) && is_string($importdata->imagecontext)
                ? $importdata->imagecontext : false;
            $images = $aimanager->generate_images($template, $promptlist, $context, false);
            foreach ($targets as $key => [$filesid, $filearea, $filename]) {
                if (!empty($images[$key])) {
                    $files[$filesid][$filearea][$filename] = $images[$key];
                } else {
                    $failures[] = [
                        'filesid' => (string)$filesid,
                        'filearea' => (string)$filearea,
                        'filename' => (string)$filename,
                        'message' => get_string('error:imagegenfailed', constants::M_COMPONENT),
                    ];
                }
            }
        }

        $importdata->files = json_decode(json_encode($files, JSON_FORCE_OBJECT));
        return $failures;
    }

    /**
     * Run the import and return a summary of the results.
     *
     * @return \stdClass with total, imported and failed counts, plus an errors array
     *         of {itemnum, type, name, message} objects (one per failed item)
     */
    public function import_process() {
        $results = new \stdClass();
        $results->total = 0;
        $results->imported = 0;
        $results->failed = 0;
        $results->errors = [];
        $results->warnings = [];

        foreach ($this->fetch_items() as $item) {
            $this->process_and_tally($item, $results);
        }
        return $results;
    }

    /**
     * Import items that fail their item type's content checks, instead of refusing them.
     *
     * The content checks (each item type's validate_import()) are strict so that the AI that
     * composes lessons is told what to fix and tries again. A person importing a file someone else
     * made cannot fix it before importing, but can fix the item on the item form afterwards, which
     * accepts the same content anyway. Items that pass with this set are listed in the results as
     * warnings, as are the item type's import_warnings(), which never refuse an item. Faults the item
     * could not be saved or shown with are still refused.
     *
     * @param bool $skip
     */
    public function set_skip_content_checks($skip) {
        $this->skipcontentchecks = $skip;
    }

    /**
     * Check every item without importing any, and list those that fail only their content checks.
     *
     * @param bool $contentonly list only the items that fail their content checks. When false, list every item
     *        that would be refused, for whatever reason.
     * @return array failure entries (see line_error()) for the items that fail their content checks
     */
    public function find_content_problems($contentonly = true) {
        $problems = [];
        $itemnum = 0;
        $this->dryrun = true;
        try {
            foreach ($this->fetch_items() as $item) {
                $itemnum++;
                $this->unknownfields = [];
                $outcome = $this->import_process_line($item);
                if ($outcome !== true && (!$contentonly || !empty($outcome->contentcheck))) {
                    $outcome->itemnum = $itemnum;
                    $problems[] = $outcome;
                }
            }
        } finally {
            $this->dryrun = false;
        }
        return $problems;
    }

    /**
     * The items to import, as JSON items or CSV rows.
     *
     * The CSV reader can only be read once, so its rows are kept for a dry run followed by the import.
     *
     * @return array
     */
    private function fetch_items() {
        if ($this->isjson) {
            return $this->itemsfromjson;
        }
        if ($this->csvrows === null) {
            $this->csvrows = [];
            $this->cir->init();
            $this->currentheader = $this->cir->get_columns();
            while ($row = $this->cir->next()) {
                $this->csvrows[] = $row;
            }
            $this->cir->close();
            $this->cir->cleanup(true);
        }
        return $this->csvrows;
    }

    /**
     * Keep the items to import in the user's draft area, so a later request can import them.
     *
     * The items are kept as read (and translated), so the import that follows a warning does not
     * need the file uploaded again or translated again. Draft files are removed by cron after a few days.
     *
     * @return int the draft item id to pass to load_from_draft()
     */
    public function save_to_draft() {
        global $CFG, $USER;
        require_once($CFG->libdir . '/filelib.php');

        $payload = new \stdClass();
        $payload->isjson = $this->isjson;
        if ($this->isjson) {
            $payload->items = $this->itemsfromjson;
            $payload->files = $this->filesfromjson;
        } else {
            $payload->rows = $this->fetch_items();
            $payload->header = $this->currentheader;
        }

        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'minilessonimport.json',
        ], json_encode($payload));
        return $draftitemid;
    }

    /**
     * Load items kept by save_to_draft(), and delete the draft so they are imported only once.
     *
     * @param int $draftitemid
     * @return bool false if the draft is gone (eg cleaned up by cron, or already imported)
     */
    public function load_from_draft($draftitemid) {
        global $USER;

        $fs = get_file_storage();
        $usercontextid = \context_user::instance($USER->id)->id;
        $file = $fs->get_file($usercontextid, 'user', 'draft', $draftitemid, '/', 'minilessonimport.json');
        if (!$file) {
            return false;
        }
        $payload = json_decode($file->get_content());
        $fs->delete_area_files($usercontextid, 'user', 'draft', $draftitemid);
        if (!$payload) {
            return false;
        }

        if ($payload->isjson) {
            $this->set_reader($payload, true);
        } else {
            $this->isjson = false;
            $this->csvrows = $payload->rows;
            $this->currentheader = $payload->header;
        }
        return true;
    }

    /**
     * Import a single item and add the outcome to the results summary.
     *
     * @param object|array $itemdata one JSON item object or one CSV line
     * @param \stdClass $results the running summary to update
     */
    private function process_and_tally($itemdata, $results) {
        $results->total++;
        $this->unknownfields = [];
        $this->linewarnings = [];
        $outcome = $this->import_process_line($itemdata);
        if ($outcome === true) {
            $results->imported++;
            foreach ($this->linewarnings as $warning) {
                $warning->itemnum = $results->total;
                $results->warnings[] = $warning;
            }
        } else {
            $outcome->itemnum = $results->total;
            $results->failed++;
            $results->errors[] = $outcome;
        }
    }

    /**
     * Reject a JSON item carrying a field name this item type does not have.
     *
     * The mapping below only ever reads the names the item type declares, so a name it does not
     * declare is passed over in silence - the item imports, apparently cleanly, with whatever
     * that field held missing from it. The CSV path has always reported this; the JSON path did
     * not, which is how a reading passage sent as "passage" instead of "textarea" could vanish
     * without anybody being told.
     *
     * The item is rejected rather than merely flagged. The content of these payloads is written
     * by an AI, and often imported while nobody is watching closely, so anything short of a
     * refusal is a slower way of losing the field in silence: a warning nobody reads leaves a
     * lesson quietly missing its reading passage. A rejection names the field, suggests the one
     * that was probably meant, and the caller resubmits - which is a correction loop the callers
     * are already told to run.
     *
     * @param object $itemdata the item as the caller sent it
     * @param array $keycolumns the item type's declared columns
     * @return void
     */
    private function check_for_unknown_fields($itemdata, $keycolumns) {
        $known = [];
        foreach ($keycolumns as $coldef) {
            $known[$coldef['jsonname']] = true;
            // A column may accept an older name too; those are not unknown, just historical.
            if (!empty($coldef['jsonalias'])) {
                $known[$coldef['jsonalias']] = true;
            }
        }
        // Structural, and belongs to the payload rather than to any one item type.
        $known['filesid'] = true;
        // Stored translations of the item's native language text, added by an export (see export_item_as_jsonobj()).
        $known['localtranslations'] = true;

        foreach (array_keys((array) $itemdata) as $field) {
            if (isset($known[$field])) {
                continue;
            }
            $this->unknownfields[] = get_string('error:unknownfield', constants::M_COMPONENT, (object) [
                'field' => s($field),
                'type' => s($itemdata->type ?? ''),
                'suggestion' => $this->closest_field($field, array_keys($known)),
            ]);
        }
    }

    /**
     * The declared field name closest to one the caller invented, if any is close enough.
     *
     * A near miss is the common case - "question" for "text", "passage" for "textarea" - and
     * naming the right field turns the warning into something the caller can act on directly
     * rather than a prompt to go and read the spec again.
     *
     * @param string $field the unrecognised name
     * @param array $known the declared names
     * @return string a phrase naming the likely field, or an empty string
     */
    private function closest_field($field, $known) {
        $best = '';
        $bestdistance = PHP_INT_MAX;
        foreach ($known as $candidate) {
            $distance = levenshtein(strtolower($field), strtolower($candidate));
            if ($distance < $bestdistance) {
                $bestdistance = $distance;
                $best = $candidate;
            }
        }
        // Only offer a name that is genuinely near, or the suggestion is noise.
        if ($best === '' || $bestdistance > max(2, floor(strlen($field) / 2))) {
            return '';
        }
        return get_string('error:unknownfieldsuggestion', constants::M_COMPONENT, s($best));
    }

    /**
     * Build a failure entry for the import results summary.
     *
     * @param string $itemtype
     * @param string $itemname
     * @param string $message
     * @return \stdClass
     */
    private function line_error($itemtype, $itemname, $message) {
        $error = new \stdClass();
        $error->type = $itemtype;
        $error->name = $itemname;
        $error->message = $message;
        return $error;
    }

    /**
     * Map a DB column name (eg customtext1) used in a validation error to the
     * import field name (eg sentences) that the user would recognise.
     *
     * @param string $itemtypeclass the itemtype classname
     * @param string $col the DB column name from the validation error
     * @return string
     */
    private function get_col_label($itemtypeclass, $col) {
        if (empty($col)) {
            return '';
        }
        foreach ($itemtypeclass::get_keycolumns() as $coldef) {
            if ($coldef['dbname'] === $col) {
                return $coldef['jsonname'];
            }
        }
        return $col;
    }

    public function map_json_to_csv($itemdata) {
        $itemtypeclass = local\itemtype\item::get_itemtype_class($itemdata->type);
        $keycolumns = $itemtypeclass::get_keycolumns();
        $this->check_for_unknown_fields($itemdata, $keycolumns);
        $line = [];
        foreach ($keycolumns as $colname => $coldef) {
            // A keycolumn may declare a legacy alias (jsonalias) for its import name, so that
            // data exported before the jsonname was introduced still imports correctly.
            if (
                !isset($itemdata->{$coldef['jsonname']})
                && isset($coldef['jsonalias'])
                && isset($itemdata->{$coldef['jsonalias']})
            ) {
                $itemdata->{$coldef['jsonname']} = $itemdata->{$coldef['jsonalias']};
            }
            if (isset($itemdata->{$coldef['jsonname']})) {
                if ($coldef['type'] == 'stringarray') {
                    if (!is_array($itemdata->{$coldef['jsonname']})) {
                        // Perhaps its an object? It should not really be ..
                        if (is_object($itemdata->{$coldef['jsonname']})) {
                            $itemdata->{$coldef['jsonname']} = (array)$itemdata->{$coldef['jsonname']};
                            $line[] = join(PHP_EOL, $itemdata->{$coldef['jsonname']});
                        } else {
                            // If generation failed for some reason, fall back (so we dont lose it all).
                            // First lets see if its array-like string (eg "line1,line2,line3") because it happens.
                            // But only if it is not already line separated, and has no pipe delimited structure,
                            // because the fields of such a line (eg wordshuffle distractors) may contain commas.
                            $fallback = (string) $itemdata->{$coldef['jsonname']};
                            $haslines = preg_match('/\R/', $fallback);
                            $haspipes = strpos($fallback, '|') !== false;
                            if (!$haslines && !$haspipes && substr_count($fallback, ',') > 2) {
                                $line[] = str_replace(',', PHP_EOL, $fallback);
                            } else {
                                // Its already line separated or structured, or its hopeless.
                                // Either way pass it through as is and hope the teacher can fix it up.
                                $line[] = $fallback;
                            }
                        }
                    } else {
                        // This is the normal case. Just join the array into lines. That is how we store stringarrays in CSV.
                        $line[] = join(PHP_EOL, $itemdata->{$coldef['jsonname']});
                    }
                } else {
                    $line[] = $itemdata->{$coldef['jsonname']};
                }
            } else {
                if ($coldef['type'] == 'stringarray') {
                    $line[] = join(PHP_EOL, $coldef['default']);
                } else {
                    $line[] = $coldef['default'];
                }
            }
        }
        return $line;
    }

    /**
     * Turn one JSON item object or CSV line into a DB ready item record, without checking or saving it.
     *
     * This is the part of saving an item that an import of a new item and an update of an existing one
     * share: the field names are mapped to DB columns, values are converted (voices, layouts, booleans),
     * fields left out get their defaults, the payload's files are attached, and the TTS dialog and
     * passage options are packed.
     *
     * @param object|array $itemdata one JSON item object or one CSV line
     * @return array [\stdClass|null the record, \stdClass|null a failure entry (see line_error())]
     */
    public function prepare_record($itemdata) {
        $this->unknownfields = [];
        if ($this->isjson) {
            $itemtype = $itemdata->type ?? '';
            $itemname = $itemdata->name ?? '';
        } else {
            $itemtype = $itemdata[0];
            $itemname = '';
        }
        $itemtypeclass = local\itemtype\item::get_itemtype_class($itemtype);

        // if the item type is invalid, we can't continue, just exit
        if (!$itemtypeclass) {
            return [null, $this->line_error($itemtype, $itemname, get_string('error:invaliditemtype', constants::M_COMPONENT))];
        }

        if ($this->isjson) {
            $line = $this->map_json_to_csv($itemdata);
            if (!empty($this->unknownfields)) {
                return [null, $this->line_error($itemtype, $itemname, implode(' ', $this->unknownfields))];
            }
        } else {
            $line = $itemdata;
        }

        // here we get the item specific keycolumns (it's the same columns, but with item specific col info for validation and data preprocessing)
        // eg multiaudio needs customtext5 to be voice and customint4 to be voice options
        $keycolumns = $itemtypeclass::get_keycolumns();

        // set up the voices array, it only needs to be done once, and probably should be done elsewhere
        // but here works too
        if (count($this->allvoices) == 0) {
            foreach (constants::ALL_VOICES as $lang => $langvoices) {
                foreach ($langvoices as $voicecode => $voicename) {
                    $this->allvoices[strtolower($voicename)] = $voicecode;
                }
            }
        }

        // Pre-Process Import Data, and turn into DB Ready data.
        $this->preprocesserrors = [];
        $newrecord = $this->preprocess_import_data($line, $keycolumns);
        if (!empty($this->preprocesserrors)) {
            return [null, $this->line_error($itemtype, $itemname, implode('; ', $this->preprocesserrors))];
        }

        // set the defaults
        foreach ($keycolumns as $colname => $coldef) {
            if ($coldef['dbname'] && !isset($newrecord[$coldef['dbname']])) {
                $newrecord[$coldef['dbname']] = $coldef['default'];
            }
        }
        // turn array into object
        $newrecord = (object) $newrecord;

        // Local translations from an export. update_insert_item() stores them on the new item, and the save
        // then drops any whose text the item no longer has.
        if ($this->isjson && isset($itemdata->localtranslations)) {
            $newrecord->localtranslations = local\localtranslations::sanitise($itemdata->localtranslations);
        }

        // do files
        // if the item has a filesid attribute and that filesid holds data in filesfromjson array
        if (isset($itemdata->filesid) && isset($this->filesfromjson->{$itemdata->filesid})) {
            // files are stored as filename->base64data in the filesfromjson[filesid][filearea] array
            // each item has a filesid, so we can match them up with the file location in filesfromjson
            // json_encode can not be trusted to maintain arrays or objects, so force them to be arrays here
            $filesdata = $this->filesfromjson->{$itemdata->filesid};
            if (!is_array($filesdata)) {
                $filesdata = (array) $filesdata;
            }
            foreach ($filesdata as $filearea => $thefiles) {
                if (!is_array($thefiles)) {
                    $thefiles = (array) $thefiles;
                }
                $newrecord->{$filearea} = $thefiles;
            }
        }

        // fix up json fields which need to be packed into json
        // tts dialog opts
        if (!empty($newrecord->{constants::TTSDIALOG})) {
            $newrecord->{constants::TTSDIALOGOPTS} = utils::pack_ttsdialogopts($newrecord);
        }
        // tts passage opts
        if (!empty($newrecord->{constants::TTSPASSAGE})) {
            $newrecord->{constants::TTSPASSAGEOPTS} = utils::pack_ttspassageopts($newrecord);
        }
        // Reading passage opts.
        if (utils::super_trim((string) ($newrecord->{constants::READINGPASSAGE} ?? '')) !== '') {
            $newrecord->{constants::READINGPASSAGEOPTS} = utils::pack_readingpassageopts($newrecord);
        }

        return [$newrecord, null];
    }

    /**
     * Run the item type's content checks (its validate_import()) on a DB ready item record.
     *
     * @param \stdClass $newrecord the record, from prepare_record()
     * @return \stdClass|null a failure entry (see line_error()) naming the field by its import name, or null
     */
    public function check_record($newrecord) {
        $error = $this->perform_import_validation($newrecord, $this->cm);
        if (!$error) {
            return null;
        }
        $itemtypeclass = local\itemtype\item::get_itemtype_class($newrecord->type);
        $message = $error->message;
        $collabel = $this->get_col_label($itemtypeclass, $error->col);
        if ($collabel !== '') {
            $message = $collabel . ': ' . $message;
        }
        return $this->line_error($newrecord->type, $newrecord->name, $message);
    }

    /**
     * Process one line of CSV or JSON
     *
     * @param object|array $itemdata one JSON item object or one CSV line
     * @return true|\stdClass true on success, or a failure entry (see line_error())
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function import_process_line($itemdata) {
        [$newrecord, $failure] = $this->prepare_record($itemdata);
        if ($failure) {
            return $failure;
        }
        $itemtype = $newrecord->type;
        $itemtypeclass = local\itemtype\item::get_itemtype_class($itemtype);

        // call the itemtype specific import validation function
        $failure = $this->check_record($newrecord);
        if ($failure) {
            if (!$this->skipcontentchecks) {
                $failure->contentcheck = true;
                return $failure;
            }
            $this->linewarnings[] = $failure;
        }

        if ($this->dryrun) {
            return true;
        }

        // Things worth fixing that do not stop the item working never refuse it.
        $warnings = $itemtypeclass::import_warnings($newrecord, $this->cm);
        if (!empty($warnings)) {
            $this->linewarnings[] = $this->line_error($itemtype, $newrecord->name, implode(' ', $warnings));
        }

        // get itemorder
        $newrecord->itemorder = local\itemform\helper::get_new_itemorder($this->cm);

        // create a rsquestionkey
        $newrecord->rsquestionkey = local\itemtype\item::create_itemkey();
        $theitem = utils::fetch_item_from_itemrecord($newrecord, $this->moduleinstance);
        // remove bad accents and things that mess up transcription (kind of like clear but permanent)
        $theitem->deaccent();

        // xreate passage hash
        $olditem = false;
        $theitem->update_create_langmodel($olditem);

        // lets update the phonetics
        $theitem->update_create_phonetic($olditem);

        // finally do the update
        $result = $theitem->update_insert_item();
        if ($result && !empty($result->error)) {
            return $this->line_error($itemtype, $newrecord->name, $result->message);
        }

        return true;
    }

    public function perform_import_validation($newrecord, $cm) {
        global $DB;
        $itemtype = $newrecord->type;
        $itemtypeclass = local\itemtype\item::get_itemtype_class($itemtype);
        if ($itemtypeclass) {
            $error = $itemtypeclass::validate_import($newrecord, $cm);
            if ($error) {
                return $error;
            }
        }
        return false;
    }

    /**
     * Resolve a human-readable voice name (eg "Alloy (en)") to its DB voicecode.
     *
     * Voice names are only guaranteed unique within a single language's list in
     * constants::ALL_VOICES - eg "Alloy (en)" is shared by en-GB, en-AU, en-NZ etc, each
     * with their own voicecode. $this->allvoices is a single flat map built across every
     * language, so a name shared by several languages resolves to whichever language was
     * inserted last. To avoid that, look in the current lesson's own language first, and
     * only fall back to the flat cross-language map if that language has no match.
     *
     * @param string $name
     * @return string|null the voicecode, or null if no match was found anywhere
     */
    private function resolve_voice_code($name) {
        $name = strtolower($name);
        $langcode = $this->moduleinstance->ttslanguage;

        if (array_key_exists($langcode, constants::ALL_VOICES)) {
            foreach (constants::ALL_VOICES[$langcode] as $voicecode => $voicename) {
                if (strtolower($voicename) === $name || strtolower($voicename) === $name . '_g') {
                    return $voicecode;
                }
            }
        }

        if (array_key_exists($name, $this->allvoices)) {
            return $this->allvoices[$name];
        } else if (in_array($name . '_g', $this->allvoices)) {
            return $this->allvoices[$name . '_g'];
        }

        // A voice code is taken as it is, so a caller who has the code need not look up its display name.
        foreach ($this->allvoices as $voicecode) {
            if (strtolower($voicecode) === $name) {
                return $voicecode;
            }
        }

        return null;
    }

    /**
     * The display name of a stored voice code, which is what an import takes for a voice (see resolve_voice_code()).
     *
     * The same code can be listed under several languages with a different name in each, so the lesson's own
     * language is looked in first, as the import does.
     *
     * @param string|null $voicecode the stored voice code
     * @return string the voice's display name, or "auto" if there is no such voice
     */
    private function voice_name_for_code($voicecode) {
        $voicecode = (string) $voicecode;
        if ($voicecode === '') {
            return 'auto';
        }
        $langcode = $this->moduleinstance->ttslanguage;
        if (isset(constants::ALL_VOICES[$langcode][$voicecode])) {
            return constants::ALL_VOICES[$langcode][$voicecode];
        }
        foreach (constants::ALL_VOICES as $langvoices) {
            if (isset($langvoices[$voicecode])) {
                return $langvoices[$voicecode];
            }
        }
        return 'auto';
    }

    public function preprocess_import_data($line, $keycolumns) {

        // return value init
        $newrecord = [];

        foreach ($line as $keynum => $value) {
            // CSV files have the field name in the top line of the file = current header
            // but JSON files its in the json per item (which we stripped away to make CSV like data duh ..)
            // so we need to get the field name from the keycolumns array
            if (isset($this->currentheader[$keynum])) {
                // CSV data
                $colname = $this->currentheader[$keynum];
            } else {
                // JSON data
                $currentheader = array_keys($keycolumns);
                $colname = $currentheader[$keynum];
            }

            if (!isset($keycolumns[$colname])) {
                // This should not happen, but a CSV file with a bad header row could cause it.
                $this->preprocesserrors[] = get_string('error:unknowncolumn', constants::M_COMPONENT, s($colname));
                continue;
            }
            $coldef = $keycolumns[$colname];

            switch ($coldef['type']) {
                case 'int':
                    $value = intval($value);
                    break;
                case 'string':
                case 'stringarray':
                    $value = strval($value);
                    break;

                case 'voice':
                    if (empty($value) || $value == 'auto') {
                        // this will return the name, not the key
                        $value = utils::fetch_auto_voice($this->moduleinstance->ttslanguage);
                        // here we go from name to key
                        $value = $this->resolve_voice_code($value);
                    } else {
                        $resolvedcode = $this->resolve_voice_code($value);
                        $langcode = $this->moduleinstance->ttslanguage;
                        if ($resolvedcode !== null && utils::voice_fits_language($resolvedcode, $langcode)) {
                            $value = $resolvedcode;
                        } else {
                            // An unknown voice, or one for another language (the items came from a lesson in another
                            // language), so use the auto voice for the lesson language.
                            $value = $this->resolve_voice_code(utils::fetch_auto_voice($this->moduleinstance->ttslanguage));
                        }
                    }
                    break;

                case 'voiceopts':
                    switch ($value) {
                        case 'slow':
                            $value = constants::TTS_SLOW;
                            break;
                        case 'veryslow':
                            $value = constants::TTS_VERYSLOW;
                            break;
                        case 'SSML':
                            $value = constants::TTS_SSML;
                            break;
                        default:
                            $value = constants::TTS_NORMAL;
                            break;
                    }
                    break;

                case 'layout':
                    switch ($value) {
                        case 'horizontal':
                            $value = constants::LAYOUT_HORIZONTAL;
                            break;
                        case 'vertical':
                            $value = constants::LAYOUT_VERTICAL;
                            break;
                        case 'magazine':
                            $value = constants::LAYOUT_MAGAZINE;
                            break;
                        default:
                            $value = constants::LAYOUT_AUTO;
                            break;
                    }
                    break;

                case 'boolean':
                    switch (strtolower($value)) {
                        case 'true':
                        case 'yes':
                        case '1':
                            $value = 1;
                            break;
                        case 'false':
                        case 'no':
                        case '0':
                            $value = 0;
                            break;
                        default:
                            $value = 1;
                    }
                    break;
                case 'file':
                    // we don't do anything with this here, but we need to set it to something
                    $value = '';

                case 'anonymousfile':
                    // we don't do anything with this here, but we need to set it to something
                    $value = '';
            }

            $newrecord[$coldef['dbname']] = $value;
        }
        return $newrecord;
    }

    public function call_translate($itemsjson, $fromlang, $tolang) {
        // The items' local translations are taken out before the AI sees the items, and put back after:
        // translating them would spoil them, and they would add a lot to the request.
        // What they hold in the language being translated into is handed to the AI as a glossary instead,
        // so the translated text matches them and the items keep their other translations (see rekey()).
        $items = json_decode($itemsjson);
        $stored = [];
        $glossary = [];
        if (is_array($items)) {
            $glossary = local\localtranslations::get_glossary($items, $tolang);
            foreach ($items as $i => $item) {
                if (is_object($item) && isset($item->localtranslations)) {
                    $stored[$i] = $item->localtranslations;
                    unset($item->localtranslations);
                }
            }
            if ($stored) {
                $itemsjson = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }

        $aigen = new aigen($this->cm);
        $prompt = "Translate any instances of language: $fromlang , into language: $tolang in the JSON string that follows." . PHP_EOL;
        if ($glossary) {
            $prompt .= "Where the text that follows has one of these pieces, use the translation given for it, exactly: "
                . json_encode($glossary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        }
        $prompt .= "Return results in the format: {translatedjson: thetranslatedjson}" . PHP_EOL;
        // Markdown generation throws off the AI and it adds line breaks, but these break JSON..
        $prompt .= 'CRITICAL: The output must be valid, minified JSON. Do NOT render Markdown formatting. All newlines inside strings MUST be escaped as \n. Do not use physical line breaks. ' . PHP_EOL;
        $prompt .= $itemsjson;

        $ret = $aigen->generate_data($prompt);
        if ($ret->success) {
            // The JSON should have been decoded into items in the transferall process.
            // And no need to decode again ... but markdown and JSON seem to throw it off
            // So we check and attampt to decode if needed.

            // If its not an object, try to decode it.
            if (!is_object($ret->payload->translatedjson) && !is_array($ret->payload->translatedjson)) {
                if (utils::is_json($ret->payload->translatedjson)) {
                    $ret->payload->translatedjson = json_decode($ret->payload->translatedjson);
                }
            }

            $translated = $ret->payload->translatedjson;
            // Put the local translations back, by position, if the AI returned every item.
            if ($stored && is_array($translated) && count($translated) === count($items)) {
                foreach ($stored as $i => $translations) {
                    if (isset($translated[$i]) && is_object($translated[$i])) {
                        $translated[$i]->localtranslations = $translations;
                    }
                }
            }
            return $translated;
        } else {
            return false;
        }
    }

    public function translate_and_export_items($fromlang, $tolang) {
        $jsonformat = false;
        $exportobj = $this->export_items($jsonformat);
        $itemsjson = json_encode($exportobj->items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $translateditems = $this->call_translate($itemsjson, $fromlang, $tolang);

        // AI sometimes returns from AI here as json and sometimes it arrives already decoded as array.
        // So we make sure its an array as best we can
        if ($translateditems && !is_array($translateditems) && utils::is_json($translateditems)) {
            $translateditems = json_decode($translateditems);
        }

        if ($translateditems && is_array($translateditems)) {
            $exportobj->items = $translateditems;
            return json_encode($exportobj, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            return false;
        }
    }

    public function export_items($jsonformat = true) {
        global $DB;
        $allitems = $DB->get_records(constants::M_QTABLE, ['minilesson' => $this->moduleinstance->id], 'itemorder ASC');
        $exportobj = $this->build_export_obj($allitems);

        // Depending on export format return JSON or an object. (Translate prefers an object).
        if ($jsonformat) {
            return json_encode($exportobj, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            return $exportobj;
        }
    }

    /**
     * Export a single item of this lesson, in the same format as export_items(), so it can be imported.
     *
     * @param int $itemid The id of the item in the minilesson_rsquestions table.
     * @param bool $jsonformat Return JSON if true, or the export object if false.
     * @return string|\stdClass
     */
    public function export_single_item($itemid, $jsonformat = true) {
        global $DB;
        // The item must belong to this lesson, so an item id from another lesson can not be exported here.
        $item = $DB->get_record(
            constants::M_QTABLE,
            ['id' => $itemid, 'minilesson' => $this->moduleinstance->id],
            '*',
            MUST_EXIST
        );
        $exportobj = $this->build_export_obj([$item]);

        if ($jsonformat) {
            return json_encode($exportobj, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            return $exportobj;
        }
    }

    /**
     * Build the export object (items and their files) for a set of item records.
     *
     * @param array $itemrecords Records from the minilesson_rsquestions table, in the order to export them.
     * @return \stdClass
     */
    protected function build_export_obj($itemrecords) {
        $exportobj = new \stdClass();
        $exportobj->items = [];
        $exportobj->files = [];
        if ($itemrecords && count($itemrecords) > 0) {
            $i = 0;
            foreach ($itemrecords as $theitem) {
                $i++;
                $itemobj = $this->export_item_as_jsonobj($theitem);
                if ($itemobj) {
                    // Do a files check .. if so move them to the final files obj at end of json file and set an id in the item.
                    if (count($itemobj->files) > 0) {
                        $itemobj->filesid = $i;
                        // add the files to the export obj
                        $exportobj->files[$i] = $itemobj->files;
                    }
                    unset($itemobj->files);
                    // Add the item to the items array.
                    $exportobj->items[] = $itemobj;
                }
            }
        }
        return $exportobj;
    }

    public function export_item_as_jsonobj($itemrecord) {
        // get item type
        $itemtypeclass = local\itemtype\item::get_itemtype_class($itemrecord->type);
        if (!$itemtypeclass) {
            return false;
        }

        // files info
        $thefiles = [];

        // get item column details
        $keycolumns = $itemtypeclass::get_keycolumns();

        // set up all voices if its not set up
        if (count($this->allvoices) == 0) {
            foreach (constants::ALL_VOICES as $lang => $langvoices) {
                foreach ($langvoices as $voicecode => $voicename) {
                    $this->allvoices[strtolower($voicename)] = $voicecode;
                }
            }
        }

        // Set fields where we pack data into json in DB
        // tts dialog opts
        if (!empty($itemrecord->{constants::TTSDIALOG})) {
            $itemrecord = utils::unpack_ttsdialogopts($itemrecord);
        }
        $itemrecord->{constants::TTSDIALOGOPTS} = null;

        // tts passage opts
        if (!empty($itemrecord->{constants::TTSPASSAGE})) {
            $itemrecord = utils::unpack_ttspassageopts($itemrecord);
        }
        $itemrecord->{constants::TTSPASSAGEOPTS} = null;

        // Reading passage opts. Always unpacked, so that an item with no passage has the defaults.
        $itemrecord = utils::unpack_readingpassageopts($itemrecord);

        // make an empty item object
        $itemobj = new \stdClass();

        // Loop through columnns making a nice value for our json object.
        foreach ($keycolumns as $keycolumn) {
            // Start each column empty, so a value from the previous column can never carry over.
            $jsonvalue = null;
            $fieldvalue = property_exists($itemrecord, $keycolumn['dbname']) ? $itemrecord->{$keycolumn['dbname']} : null;
            // Skip any optional fields whose value is the default
            // Anonymous files are not in the DB record, so we need to process them a little later, to see if they are present
            // For some reason integers and nulls are strings in $fieldvalue, so we  == though it should be ===
            if ($keycolumn['optional'] == true && $keycolumn['default'] == $fieldvalue && $keycolumn['type'] !== 'anonymousfile') {
                // Skip.
                continue;
            }
            // An optional list with no lines is at its default too, though "" does not equal [] above.
            if (
                $keycolumn['optional'] == true && $keycolumn['type'] === 'stringarray' && empty($keycolumn['default'])
                && utils::super_trim((string) $fieldvalue) === ''
            ) {
                continue;
            }
            // The item TTS settings mean nothing without item TTS text. Every saved item has a voice
            // (an import picks one at random), so without this every export would carry one.
            if (
                in_array($keycolumn['dbname'], [constants::TTSQUESTIONVOICE, constants::TTSQUESTIONOPTION,
                    constants::TTSAUTOPLAY], true)
                && utils::super_trim((string) ($itemrecord->{constants::TTSQUESTION} ?? '')) === ''
            ) {
                continue;
            }

            // Turn db values into human values.
            switch ($keycolumn['type']) {
                case 'int':
                case 'string':
                    $jsonvalue = $fieldvalue;
                    break;

                case 'stringarray':
                    $lines = explode(PHP_EOL, $fieldvalue);
                    $jsonvalue = $lines;
                    break;

                case 'voice':
                    $jsonvalue = $this->voice_name_for_code($fieldvalue);
                    break;

                case 'voiceopts':
                    switch ($fieldvalue) {
                        case constants::TTS_SLOW:
                            $jsonvalue = 'slow';
                            break;
                        case constants::TTS_VERYSLOW:
                            $jsonvalue = 'veryslow';
                            break;
                        case constants::TTS_SSML:
                            $jsonvalue = 'SSML';
                            break;
                        case constants::TTS_NORMAL:
                        default:
                            $jsonvalue = 'normal';
                            break;
                    }
                    break;

                case 'layout':
                    switch ($fieldvalue) {
                        case constants::LAYOUT_HORIZONTAL:
                            $jsonvalue = 'horizontal';
                            break;
                        case constants::LAYOUT_VERTICAL:
                            $jsonvalue = 'vertical';
                            break;
                        case constants::LAYOUT_MAGAZINE:
                            $jsonvalue = 'magazine';
                            break;
                        case constants::LAYOUT_AUTO:
                        default:
                            $jsonvalue = 'auto';
                            break;
                    }
                    break;

                case 'boolean':
                    switch ($fieldvalue) {
                        case true:
                            $jsonvalue = 'yes';
                            break;
                        default:
                            $jsonvalue = 'no';
                    }
                    break;

                case 'file':
                    $fs = get_file_storage();
                    $filearea = $keycolumn['type'];
                    $files = $fs->get_area_files(
                        $this->modulecontext->id,
                        constants::M_COMPONENT,
                        $filearea,
                        $itemrecord->id
                    );

                    foreach ($files as $file) {
                        $filename = $file->get_filename();
                        if ($filename == '.') {
                            continue;
                        }
                        if ($filename == $fieldvalue) {
                            if (!isset($thefiles[$filearea])) {
                                $thefiles[$filearea] = [];
                            }
                            $thefiles[$filearea][$filename] = base64_encode($file->get_content());
                            $jsonvalue = $filename;
                            break;
                        }
                    }
                    break;
                case 'anonymousfile':
                    $fs = get_file_storage();
                    $filearea = $keycolumn['jsonname'];
                    $files = $fs->get_area_files(
                        $this->modulecontext->id,
                        constants::M_COMPONENT,
                        $filearea,
                        $itemrecord->id
                    );

                    foreach ($files as $file) {
                        $filename = $file->get_filename();
                        if ($filename == '.') {
                            continue;
                        }
                        if (!isset($thefiles[$filearea])) {
                            $thefiles[$filearea] = [];
                        }
                        $thefiles[$filearea][$filename] = base64_encode($file->get_content());
                    }
            }//end of switch keycolumn type
            // if the column has a DB field (file cols may not) we update it
            if ($keycolumn['dbname']) {
                $itemobj->{$keycolumn['jsonname']} = $jsonvalue;
            }
        }//end of loop through key cols

        // The item's local translations go along with it, so that a copy on another site need not make them again.
        $translations = local\localtranslations::export_data($itemrecord->localtranslations ?? null);
        if ($translations) {
            $itemobj->localtranslations = $translations;
        }

        // Include the files
        $itemobj->files = $thefiles;

        // The item type may export some of it in its own way.
        $itemobj = $itemtypeclass::export_item_adjust($itemobj, $itemrecord);

        return $itemobj;
    }//end of export item function
}
