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

namespace minilessonitem_smartframe;

use minilessonitem_smartframe\local\widgettext;

/**
 * Tests for the cleaner of text that comes from a widget.
 *
 * The hostile inputs and the expected outputs are in tests/fixtures/hostile.json, which the JavaScript twin of
 * the cleaner (amd/src/widgethost.js) is tested against too, so the two cannot drift apart.
 *
 * @package    minilessonitem_smartframe
 * @category   test
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \minilessonitem_smartframe\local\widgettext
 */
final class widgettext_test extends \advanced_testcase {
    /**
     * Load the shared hostile inputs.
     *
     * @return \stdClass strings, cuts and notstrings, each a list of cases
     */
    protected function fixture(): \stdClass {
        $fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/hostile.json'));
        $this->assertNotNull($fixture, 'The hostile fixture should be valid JSON');
        return $fixture;
    }

    /**
     * What must hold for any text that comes out of the cleaner.
     *
     * @param string $clean the cleaned text
     * @param bool $strict whether it was cleaned as shown text
     * @param string $name the case, for the failure message
     */
    protected function assert_safe(string $clean, bool $strict, string $name): void {
        $this->assertDoesNotMatchRegularExpression('/[<>]/', $clean, $name);
        $this->assertDoesNotMatchRegularExpression('/[\p{Cc}\p{Cf}\p{Cs}\p{Co}\p{Cn}]/u', $clean, $name);
        $this->assertSame(trim($clean), $clean, $name);
        $this->assertStringNotContainsString('  ', $clean, $name);
        if ($strict) {
            foreach (['://', 'javascript:', 'www.'] as $bad) {
                $this->assertStringNotContainsStringIgnoringCase($bad, $clean, $name . ': ' . $bad);
            }
        }
    }

    /**
     * Each hostile string comes out as expected, as shown text and as spoken text, and is safe.
     */
    public function test_hostile_strings(): void {
        $fixture = $this->fixture();
        foreach ($fixture->strings as $case) {
            $strict = widgettext::clean_text($case->value, $fixture->max, true);
            $speak = widgettext::clean_text($case->value, $fixture->max, false);
            $this->assertSame($case->strict, $strict, $case->name . ' (strict)');
            $this->assertSame($case->speak, $speak, $case->name . ' (speak)');
            $this->assert_safe($strict, true, $case->name . ' (strict)');
            $this->assert_safe($speak, false, $case->name . ' (speak)');
        }
    }

    /**
     * Text is cut to length after cleaning, on a character boundary.
     */
    public function test_cuts(): void {
        foreach ($this->fixture()->cuts as $case) {
            $this->assertSame($case->strict, widgettext::clean_text($case->value, $case->max, true), $case->name);
            $this->assertSame($case->speak, widgettext::clean_text($case->value, $case->max, false), $case->name);
        }
    }

    /**
     * Anything that is not a string is refused, in either mode, and so is a maximum of nothing.
     */
    public function test_not_strings_are_refused(): void {
        foreach ($this->fixture()->notstrings as $case) {
            $this->assertNull(widgettext::clean_text($case->value, 100, true), $case->name);
            $this->assertNull(widgettext::clean_text($case->value, 100, false), $case->name);
            // As the array PHP makes of it when JSON is decoded that way.
            $assoc = json_decode(json_encode($case->value), true);
            $this->assertNull(widgettext::clean_text($assoc, 100, true), $case->name . ' (decoded as an array)');
        }
        $this->assertNull(widgettext::clean_text("bad \xC3\x28 utf-8", 100), 'Invalid UTF-8 is refused');
        $this->assertNull(widgettext::clean_text('text', 0), 'A maximum of nothing keeps nothing');
    }

    /**
     * A huge string costs little, and comes out at the length asked for.
     */
    public function test_huge_strings(): void {
        $started = microtime(true);
        $this->assertSame(str_repeat('A', 150), widgettext::clean_text(str_repeat('A', 100000), 150));
        $spaced = widgettext::clean_text(str_repeat('a b ', 25000), 150);
        // The cut falls on a space, which is then trimmed.
        $this->assertContains(\core_text::strlen($spaced), [149, 150]);
        $this->assert_safe($spaced, true, 'spaced');
        // A long run with no spaces, which the domain and link rules have to scan.
        $this->assertSame(str_repeat('x', 40), widgettext::clean_text(str_repeat('x', 100000), 40));
        $this->assertLessThan(5, microtime(true) - $started, 'Cleaning huge strings should be quick');
    }

    /**
     * Details of the expected shape are kept, with every string cleaned and everything else dropped.
     */
    public function test_clean_details(): void {
        $details = json_decode(json_encode([
            'summary' => "7 of 10 words <b>https://evil.example</b>\n",
            'unexpected' => 'dropped',
            'rows' => [
                ['label' => 'kia ora', 'value' => "said 'kiora'", 'ok' => false, 'extra' => ['x']],
                ['label' => 'tēnā koe', 'ok' => true],
                ['label' => "no\u{202e}value"],
                ['label' => 'null ok', 'value' => 'v', 'ok' => null],
            ],
        ]));
        $this->assertSame([
            'summary' => '7 of 10 words',
            'rows' => [
                ['label' => 'kia ora', 'value' => "said 'kiora'", 'ok' => false],
                ['label' => 'tēnā koe', 'value' => '', 'ok' => true],
                ['label' => 'novalue', 'value' => '', 'ok' => null],
                ['label' => 'null ok', 'value' => 'v', 'ok' => null],
            ],
        ], widgettext::clean_details($details));

        // The same as an array, which is how a stored step may arrive.
        $this->assertSame(
            widgettext::clean_details($details),
            widgettext::clean_details(json_decode(json_encode($details), true))
        );

        // Nothing at all is valid, and gives an empty shape.
        $empty = ['summary' => '', 'rows' => []];
        $this->assertSame($empty, widgettext::clean_details(new \stdClass()));
        $this->assertSame($empty, widgettext::clean_details([]));
        $this->assertSame($empty, widgettext::clean_details((object) ['summary' => null, 'rows' => null]));
    }

    /**
     * Hostile text in every string of the details is cleaned as shown text.
     */
    public function test_details_strings_are_strict(): void {
        $fixture = $this->fixture();
        foreach ($fixture->strings as $case) {
            $clean = widgettext::clean_details((object) [
                'summary' => $case->value,
                'rows' => [(object) ['label' => $case->value, 'value' => $case->value]],
            ]);
            $this->assertNotNull($clean, $case->name);
            $this->assert_safe($clean['summary'], true, $case->name . ' summary');
            $this->assert_safe($clean['rows'][0]['label'], true, $case->name . ' label');
            $this->assert_safe($clean['rows'][0]['value'], true, $case->name . ' value');
        }
        // And each is cut to its own length.
        $long = str_repeat('a ', 400);
        $clean = widgettext::clean_details(['summary' => $long, 'rows' => [['label' => $long, 'value' => $long]]]);
        $this->assertLessThanOrEqual(widgettext::MAX_SUMMARY, \core_text::strlen($clean['summary']));
        $this->assertLessThanOrEqual(widgettext::MAX_LABEL, \core_text::strlen($clean['rows'][0]['label']));
        $this->assertLessThanOrEqual(widgettext::MAX_VALUE, \core_text::strlen($clean['rows'][0]['value']));
    }

    /**
     * Details that are out of shape are refused whole, and names such as __proto__ do not come along.
     */
    public function test_details_out_of_shape_are_refused(): void {
        $row = ['label' => 'a', 'value' => 'b'];
        $refused = [
            'a string' => 'details',
            'a number' => 5,
            'true' => true,
            'null' => null,
            'a list' => ['summary'],
            'a summary that is a number' => ['summary' => 5],
            'a summary that is a list' => ['summary' => ['x']],
            'rows that are an object' => ['rows' => ['a' => $row]],
            'rows that are a string' => ['rows' => 'x'],
            'too many rows' => ['rows' => array_fill(0, widgettext::MAX_ROWS + 1, $row)],
            'a row that is a string' => ['rows' => ['text']],
            'a row that is a list' => ['rows' => [['a', 'b']]],
            'a row with no label' => ['rows' => [['value' => 'b']]],
            'a label that is a number' => ['rows' => [['label' => 5]]],
            'a value that is a list' => ['rows' => [['label' => 'a', 'value' => ['x']]]],
            'an ok that is text' => ['rows' => [['label' => 'a', 'ok' => 'yes']]],
            'an ok that is a number' => ['rows' => [['label' => 'a', 'ok' => 1]]],
        ];
        foreach ($refused as $name => $value) {
            $this->assertNull(widgettext::clean_details($value), $name);
            $this->assertNull(widgettext::clean_details(json_decode(json_encode($value))), $name . ' (as objects)');
        }
        // The most rows allowed are kept.
        $kept = widgettext::clean_details(['rows' => array_fill(0, widgettext::MAX_ROWS, $row)]);
        $this->assertCount(widgettext::MAX_ROWS, $kept['rows']);

        // Odd names are never copied: the result has only the fixed keys.
        $hostile = json_decode('{"__proto__": {"polluted": 1}, "constructor": "x", "summary": "ok",'
            . ' "rows": [{"__proto__": 1, "label": "a", "toString": "x"}]}');
        $clean = widgettext::clean_details($hostile);
        $this->assertSame(['summary', 'rows'], array_keys($clean));
        $this->assertSame(['label', 'value', 'ok'], array_keys($clean['rows'][0]));
    }
}
