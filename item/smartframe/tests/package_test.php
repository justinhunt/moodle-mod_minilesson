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

use minilessonitem_smartframe\local\package;
use minilessonitem_smartframe\local\package_exception;

/**
 * Tests for the widget manifest's capabilities and the host protocol gate.
 *
 * @package    minilessonitem_smartframe
 * @category   test
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \minilessonitem_smartframe\local\package
 */
final class package_test extends \advanced_testcase {
    /**
     * A manifest with the fields every widget needs.
     *
     * @param array $capabilities the capabilities block
     * @param array $extra more manifest fields
     * @return array
     */
    protected function manifest(array $capabilities = [], array $extra = []): array {
        return [
            'schemaVersion' => 1,
            'id' => 'test-widget',
            'title' => 'Test widget',
            'defaultUiLanguage' => 'en',
            'uiLanguages' => ['en'],
            'capabilities' => (object) $capabilities,
        ] + $extra;
    }

    /**
     * Read a manifest as the package class does, from a one file HTML widget.
     *
     * @param array $manifest
     * @return \stdClass the manifest as the host keeps it
     * @throws package_exception if the manifest is refused
     */
    protected function read(array $manifest): \stdClass {
        $html = '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<script type="application/json" id="poodll-widget-manifest">' . json_encode($manifest) . '</script>'
            . '</head><body><p>A widget</p></body></html>';
        $path = make_request_directory() . '/widget.html';
        file_put_contents($path, $html);
        return (new package($path, 'widget.html'))->get_manifest();
    }

    /**
     * The error code a manifest is refused with, or an empty string if it is accepted.
     *
     * @param array $manifest
     * @return string
     */
    protected function refusal(array $manifest): string {
        try {
            $this->read($manifest);
        } catch (package_exception $e) {
            return $e->errorcode;
        }
        return '';
    }

    /**
     * Widgets that ask for nothing new are read as before, and the new capabilities are off.
     */
    public function test_existing_capabilities_are_unchanged(): void {
        $this->resetAfterTest();
        $caps = $this->read($this->manifest())->capabilities;
        $this->assertEquals((object) [
            'resize' => false, 'grade' => false, 'speak' => [], 'listen' => false, 'details' => false,
        ], $caps);

        $caps = $this->read($this->manifest(['resize' => true, 'grade' => true], ['minimumHostProtocol' => 1]))->capabilities;
        $this->assertTrue($caps->resize);
        $this->assertTrue($caps->grade);
        $this->assertSame([], $caps->speak);

        // Capabilities turned off explicitly, or voices listed as none, need nothing of the host.
        $caps = $this->read($this->manifest(['speak' => [], 'listen' => false, 'details' => false]))->capabilities;
        $this->assertSame([], $caps->speak);
        $this->assertSame([], $this->read($this->manifest(['speak' => false]))->capabilities->speak);
    }

    /**
     * A widget that uses speak, listen or details has to say it needs a host that has them. Without that, a host
     * that is older would accept it and the widget would not work.
     */
    public function test_new_capabilities_need_the_protocol_that_has_them(): void {
        $this->resetAfterTest();
        $cases = [
            ['speak' => ['A']],
            ['speak' => ['A', 'B']],
            ['listen' => true],
            ['details' => true],
            ['speak' => ['B'], 'listen' => true, 'details' => true],
        ];
        foreach ($cases as $caps) {
            $name = json_encode($caps);
            $this->assertSame('error:manifestneedsprotocol', $this->refusal($this->manifest($caps)), $name);
            $this->assertSame(
                'error:manifestneedsprotocol',
                $this->refusal($this->manifest($caps, ['minimumHostProtocol' => 1])),
                $name . ' with protocol 1'
            );
        }

        // The message says which capabilities and which version.
        try {
            $this->read($this->manifest(['speak' => ['A'], 'details' => true]));
            $this->fail('The manifest should have been refused');
        } catch (package_exception $e) {
            $this->assertStringContainsString('speak, details', $e->getMessage());
            $this->assertStringContainsString('"minimumHostProtocol": ' . package::ACTIONS_PROTOCOL, $e->getMessage());
        }

        // With the protocol declared the widget is accepted if this host speaks it, and otherwise it is refused
        // for needing a newer host.
        $declared = $this->manifest(
            ['speak' => ['B', 'A', 'A'], 'listen' => true, 'details' => true],
            ['minimumHostProtocol' => package::ACTIONS_PROTOCOL]
        );
        if (package::HOST_PROTOCOL >= package::ACTIONS_PROTOCOL) {
            $caps = $this->read($declared)->capabilities;
            $this->assertSame(['A', 'B'], $caps->speak, 'Voices are listed once, in order');
            $this->assertTrue($caps->listen);
            $this->assertTrue($caps->details);
        } else {
            $this->assertSame('error:manifestprotocol', $this->refusal($declared));
        }
    }

    /**
     * Capabilities of the wrong type are refused, whatever the protocol.
     */
    public function test_capabilities_of_the_wrong_type_are_refused(): void {
        $this->resetAfterTest();
        $declared = ['minimumHostProtocol' => package::HOST_PROTOCOL];
        $cases = [
            'speak as text' => ['speak' => 'A'],
            'speak as true' => ['speak' => true],
            'speak with an unknown voice' => ['speak' => ['C']],
            'speak with a lower case voice' => ['speak' => ['a']],
            'speak with a number' => ['speak' => [1]],
            'speak with a nested list' => ['speak' => [['A']]],
            'speak as an object' => ['speak' => (object) ['A' => true]],
            'listen as text' => ['listen' => 'yes'],
            'listen as a number' => ['listen' => 1],
            'details as text' => ['details' => 'true'],
            'details as a list' => ['details' => [true]],
        ];
        foreach ($cases as $name => $caps) {
            $this->assertSame('error:manifestfield', $this->refusal($this->manifest($caps, $declared)), $name);
        }
        // Which field was named.
        try {
            $this->read($this->manifest(['listen' => 'yes'], $declared));
            $this->fail('The manifest should have been refused');
        } catch (package_exception $e) {
            $this->assertStringContainsString('capabilities.listen', $e->getMessage());
        }
    }

    /**
     * Protocol 3 added events (a listen that gives the words as they come), so a widget that needs them can say so,
     * and is accepted by this host.
     */
    public function test_a_widget_can_ask_for_the_protocol_with_events(): void {
        $this->resetAfterTest();
        $this->assertGreaterThanOrEqual(3, package::HOST_PROTOCOL);
        $manifest = $this->read($this->manifest(['listen' => true], ['minimumHostProtocol' => 3]));
        $this->assertSame(3, $manifest->minimumHostProtocol);
        $this->assertTrue($manifest->capabilities->listen);
        // A widget that does not need events is not made to ask for them.
        $this->assertSame('', $this->refusal($this->manifest(['listen' => true], ['minimumHostProtocol' => 2])));
    }

    /**
     * A manifest that asks for a newer protocol than this host speaks is still refused.
     */
    public function test_newer_protocol_is_refused(): void {
        $this->resetAfterTest();
        $newer = package::HOST_PROTOCOL + 1;
        $this->assertSame('error:manifestprotocol', $this->refusal($this->manifest([], ['minimumHostProtocol' => $newer])));
        $this->assertSame('error:manifestprotocol', $this->refusal($this->manifest([], ['minimumHostProtocol' => '1'])));
        $this->assertSame('', $this->refusal($this->manifest([], ['minimumHostProtocol' => package::HOST_PROTOCOL])));
    }
}
