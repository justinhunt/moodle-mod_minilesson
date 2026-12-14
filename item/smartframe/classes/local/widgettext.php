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

namespace minilessonitem_smartframe\local;

/**
 * Cleans text that came from a widget.
 *
 * A widget is code nobody on the site has read, so everything it sends is hostile input: text it asks us to
 * speak, a prompt it asks us to show, the details it wants on a review page. This class is the one place
 * that decides what may cross. It keeps plain text only: no markup, no links, no control or invisible
 * characters. Callers still show the result as text (never as HTML), but they do not rely on this alone.
 *
 * The same rules are written in JavaScript in amd/src/widgethost.js, which stops a bad message early. This
 * PHP version is the one that counts: the server runs it on whatever it reads from storage, because a stored
 * value is whatever a learner's browser posted. Both are tested against tests/fixtures/hostile.json, so keep
 * them the same.
 *
 * A wrong type or shape is refused (null), never repaired. Text is cleaned and cut to length.
 *
 * @package    minilessonitem_smartframe
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class widgettext {
    /** Longest summary of a details message, in characters. */
    const MAX_SUMMARY = 200;

    /** Most rows in a details message. */
    const MAX_ROWS = 20;

    /** Longest label of a details row, in characters. */
    const MAX_LABEL = 80;

    /** Longest value of a details row, in characters. */
    const MAX_VALUE = 200;

    /** Only this many times the length that is kept is looked at, so a huge string costs little. */
    const READ_FACTOR = 10;

    /** The fewest characters looked at, whatever the length that is kept. */
    const READ_MINIMUM = 1000;

    /**
     * Clean one piece of text.
     *
     * In order: anything but a string is refused; every kind of space (tabs, line breaks, no-break and other
     * separators) becomes a plain space; control, format (this takes out text direction overrides and
     * zero-width characters), surrogate, private use and unassigned characters are removed; "<" and ">" are
     * removed. A strict field (anything shown on a page) then also loses links (a word followed by a colon and
     * more text, such as javascript:, data:, mailto: or https://), "www." addresses and bare domain names such as
     * name.com. Text that will be spoken is not strict, because it becomes sound, so it keeps ordinary
     * punctuation and dots. At the end spaces are collapsed and trimmed and the text is cut to $max characters.
     *
     * @param mixed $value what the widget sent
     * @param int $max the most characters to keep
     * @param bool $strict true for text that is shown, false for text that is spoken
     * @return string|null the clean text (possibly empty), or null if $value is not a string
     */
    public static function clean_text($value, int $max, bool $strict = true): ?string {
        if (!is_string($value) || $max < 1 || !mb_check_encoding($value, 'UTF-8')) {
            return null;
        }
        $value = \core_text::substr($value, 0, max($max * self::READ_FACTOR, self::READ_MINIMUM));

        $value = preg_replace('/[\t\n\r\f\v\x{0085}\p{Z}]+/u', ' ', $value);
        $value = preg_replace('/[\p{Cc}\p{Cf}\p{Cs}\p{Co}\p{Cn}]+/u', '', $value);
        $value = str_replace(['<', '>'], '', $value);
        if ($strict) {
            $value = preg_replace('/[a-z][a-z0-9+.\-]*:\S+/iu', ' ', $value);
            $value = preg_replace('/www\.\S*/iu', ' ', $value);
            $value = preg_replace('/\S*[\p{L}\p{N}]\.\p{L}{2,}\S*/u', ' ', $value);
        }
        $value = trim(preg_replace('/ {2,}/', ' ', $value));
        return trim(\core_text::substr($value, 0, $max));
    }

    /**
     * Clean the details a widget sends for the review page: {"summary": "...", "rows": [{"label", "value",
     * "ok"}]}. The result has exactly that shape and nothing else, built field by field, so extra keys (and
     * names such as __proto__) never come along. Every string is strict.
     *
     * Anything out of shape is refused whole: a summary or label that is not text, a row that is not an object,
     * an "ok" that is not true or false, more than MAX_ROWS rows. Nothing is repaired.
     *
     * @param mixed $value what the widget sent (an object or an array, as JSON decodes it)
     * @return array|null ['summary' => string, 'rows' => [['label' => string, 'value' => string, 'ok' => bool|null]]],
     *         or null if it is not valid
     */
    public static function clean_details($value): ?array {
        $details = self::as_map($value);
        if ($details === null) {
            return null;
        }

        $summary = '';
        if (isset($details['summary'])) {
            $summary = self::clean_text($details['summary'], self::MAX_SUMMARY);
            if ($summary === null) {
                return null;
            }
        }

        $rows = [];
        if (isset($details['rows'])) {
            $list = $details['rows'];
            if (!is_array($list) || !array_is_list($list) || count($list) > self::MAX_ROWS) {
                return null;
            }
            foreach ($list as $item) {
                $row = self::as_map($item);
                if ($row === null) {
                    return null;
                }
                $label = self::clean_text($row['label'] ?? null, self::MAX_LABEL);
                $text = isset($row['value']) ? self::clean_text($row['value'], self::MAX_VALUE) : '';
                $ok = $row['ok'] ?? null;
                if ($label === null || $text === null || ($ok !== null && !is_bool($ok))) {
                    return null;
                }
                $rows[] = ['label' => $label, 'value' => $text, 'ok' => $ok];
            }
        }
        return ['summary' => $summary, 'rows' => $rows];
    }

    /**
     * A JSON object, as an array of its fields. JSON decodes an object to an stdClass or, as an associative
     * array, to an array that is not a list (an empty one cannot be told from an empty list, and is fine).
     *
     * @param mixed $value
     * @return array|null null if it is not an object
     */
    protected static function as_map($value): ?array {
        if ($value instanceof \stdClass) {
            return get_object_vars($value);
        }
        if (is_array($value) && ($value === [] || !array_is_list($value))) {
            return $value;
        }
        return null;
    }
}
