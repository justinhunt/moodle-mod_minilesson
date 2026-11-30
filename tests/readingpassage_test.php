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

namespace mod_minilesson;

/**
 * Tests for the reading passage media prompt's glossary and options.
 *
 * @package    mod_minilesson
 * @category   test
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_minilesson\utils
 */
final class readingpassage_test extends \basic_testcase {
    /**
     * Glossary lines are read as term, definition and other forms.
     */
    public function test_parse_glossary(): void {
        $entries = utils::parse_readingpassage_glossary(implode("\n", [
            'harbour | a sheltered area of water',
            'set off|to start a journey| sets off, setting off , set off',
            'no definition',
            '|no term',
            'Harbour|a second definition',
            'pipe|this | that|',
        ]));
        $this->assertSame([
            ['term' => 'harbour', 'definition' => 'a sheltered area of water', 'forms' => []],
            ['term' => 'set off', 'definition' => 'to start a journey', 'forms' => ['sets off', 'setting off']],
            ['term' => 'pipe', 'definition' => 'this | that', 'forms' => []],
        ], $entries);

        // An array of lines, as an import gives, reads the same.
        $this->assertSame(
            [['term' => 'a', 'definition' => 'b', 'forms' => ['c']]],
            utils::parse_readingpassage_glossary(['a|b|c'])
        );
    }

    /**
     * The options survive being packed and unpacked, the other forms included.
     */
    public function test_pack_and_unpack(): void {
        $data = new \stdClass();
        $data->{constants::READINGPASSAGEGLOSSARY} = "set off|to start a journey|sets off\npipe|this | that|";
        $data->{constants::READINGPASSAGEHEIGHT} = 40;
        $data->{constants::READINGPASSAGEPARANUMBERS} = 1;
        $data->{constants::READINGPASSAGEMARKALL} = 0;

        $record = new \stdClass();
        $record->{constants::READINGPASSAGEOPTS} = utils::pack_readingpassageopts($data);
        $record = utils::unpack_readingpassageopts($record);

        $this->assertSame(
            'set off|to start a journey|sets off' . PHP_EOL . 'pipe|this | that|',
            $record->{constants::READINGPASSAGEGLOSSARY}
        );
        // A height below the minimum is raised to it.
        $this->assertSame(constants::READINGPASSAGE_MINHEIGHT, $record->{constants::READINGPASSAGEHEIGHT});
        $this->assertSame(1, $record->{constants::READINGPASSAGEPARANUMBERS});
        $this->assertSame(0, $record->{constants::READINGPASSAGEMARKALL});
    }

    /**
     * With nothing stored, every option has its default; 0 is "fit the passage", not the default height.
     */
    public function test_defaults(): void {
        $record = utils::unpack_readingpassageopts(new \stdClass());
        $this->assertNull($record->{constants::READINGPASSAGEGLOSSARY});
        $this->assertSame(constants::READINGPASSAGE_DEFAULTHEIGHT, $record->{constants::READINGPASSAGEHEIGHT});
        $this->assertSame(0, $record->{constants::READINGPASSAGEPARANUMBERS});
        $this->assertSame(1, $record->{constants::READINGPASSAGEMARKALL});

        $packed = json_decode(utils::pack_readingpassageopts(new \stdClass()));
        $this->assertSame(constants::READINGPASSAGE_DEFAULTHEIGHT, $packed->height);
        $this->assertSame(1, $packed->markall);

        $auto = json_decode(utils::pack_readingpassageopts((object) [constants::READINGPASSAGEHEIGHT => 0]));
        $this->assertSame(0, $auto->height);
    }

    /**
     * A plain text passage becomes paragraphs; HTML is left alone.
     */
    public function test_passage_html(): void {
        $this->assertSame(
            '<p>One.<br />' . "\n" . 'Two.</p><p>Three.</p>',
            utils::readingpassage_html("One.\nTwo.\n\nThree.")
        );
        $this->assertSame('<p>One.</p>', utils::readingpassage_html('<p>One.</p>'));
    }
}
