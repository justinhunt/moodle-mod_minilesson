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

use minilessonitem_audiochat\helper;

/**
 * Tests for what the browser is given when the OpenAI (BYOK) Audio Chat sends its offer to OpenAI.
 *
 * Nothing is sent to OpenAI: the status and body OpenAI would give are handed to the code directly.
 *
 * @package    mod_minilesson
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \minilessonitem_audiochat\helper
 */
final class audiochat_openai_test extends \advanced_testcase {
    /** @var string What OpenAI says to a key whose project has no Europe data residency. */
    const EUREFUSAL = '{"error": {"message": "This endpoint is only accessible by projects with geography '
        . 'restrictions enabled.", "type": null, "code": null, "param": null}, "status": 401}';

    /**
     * An answer from OpenAI goes to the browser as it is.
     */
    public function test_answer_is_passed_on(): void {
        $this->resetAfterTest();
        $sdp = "v=0\r\no=- 1 1 IN IP4 0.0.0.0\r\n";
        $this->assertSame([200, 'application/sdp', $sdp], helper::openai_offer_reply(201, $sdp, '', 'useast1', false));
        $this->assertSame([200, 'application/sdp', $sdp], helper::openai_offer_reply(200, $sdp, '', 'frankfurt', true));
    }

    /**
     * An error from OpenAI is never sent on as if it were an answer.
     */
    public function test_error_is_not_passed_on_as_an_answer(): void {
        $this->resetAfterTest();
        [$status, $type, $body] = helper::openai_offer_reply(401, self::EUREFUSAL, '', 'useast1', true);
        $this->assertSame(502, $status);
        $this->assertSame('application/json', $type);
        $reply = json_decode($body);
        $this->assertSame('openai', $reply->error);
        $this->assertSame(401, $reply->status);
        $this->assertNotEmpty($reply->message);

        // A success status with nothing in it is no answer either.
        [$status] = helper::openai_offer_reply(200, '', '', 'useast1', true);
        $this->assertSame(502, $status);
    }

    /**
     * A teacher in a European region is told about the Europe address, and what OpenAI said.
     */
    public function test_teacher_told_about_europe_address(): void {
        $this->resetAfterTest();
        foreach (['dublin', 'frankfurt', 'london', 'capetown'] as $region) {
            foreach ([401, 403] as $status) {
                $message = helper::openai_error_message($status, self::EUREFUSAL, '', $region, true);
                $this->assertStringContainsString('Europe', $message, "$region $status");
                $this->assertStringContainsString('geography restrictions', $message, "$region $status");
            }
        }
    }

    /**
     * Outside Europe the same refusal is not blamed on the Europe address.
     */
    public function test_europe_is_not_blamed_outside_europe(): void {
        $this->resetAfterTest();
        $message = helper::openai_error_message(
            401,
            '{"error": {"message": "Incorrect API key provided."}}',
            '',
            'useast1',
            true
        );
        $this->assertStringNotContainsString('Europe', $message);
        $this->assertStringContainsString('Incorrect API key provided.', $message);
        // Nor is a European lesson's other trouble, such as a busy OpenAI.
        $message = helper::openai_error_message(429, '{"error": {"message": "Rate limit reached."}}', '', 'frankfurt', true);
        $this->assertStringNotContainsString('Europe', $message);
        $this->assertStringContainsString('Rate limit reached.', $message);
    }

    /**
     * A student is told only that the chat is not available, whatever went wrong.
     */
    public function test_student_is_told_only_that_it_is_unavailable(): void {
        $this->resetAfterTest();
        $expected = get_string('audiochatunavailable', 'minilessonitem_audiochat');
        $cases = [
            [401, self::EUREFUSAL, '', 'frankfurt'],
            [500, '{"error": {"message": "Server error."}}', '', 'useast1'],
            [0, '', 'Connection timed out', 'useast1'],
            [helper::OPENAI_NO_KEY, '', '', 'useast1'],
        ];
        foreach ($cases as [$status, $body, $curlerror, $region]) {
            $message = helper::openai_error_message($status, $body, $curlerror, $region, false);
            $this->assertSame($expected, $message, "status $status");
        }
    }

    /**
     * A teacher is told when there is no key, when OpenAI could not be reached, and when OpenAI gave no reason.
     */
    public function test_teacher_told_when_there_is_no_key_or_no_reply(): void {
        $this->resetAfterTest();
        $message = helper::openai_error_message(helper::OPENAI_NO_KEY, '', '', 'useast1', true);
        $this->assertStringContainsString('No OpenAI key', $message);

        $message = helper::openai_error_message(0, '', 'Connection timed out', 'useast1', true);
        $this->assertStringContainsString('Connection timed out', $message);
        $message = helper::openai_error_message(0, '', '', 'useast1', true);
        $this->assertStringContainsString('no reply', $message);

        // A reply that is not JSON, or has no message, is reported by its status.
        $message = helper::openai_error_message(502, '<html>Bad gateway</html>', '', 'useast1', true);
        $this->assertStringContainsString('HTTP 502', $message);
        $this->assertStringNotContainsString('<html>', $message);
    }

    /**
     * A long reason from OpenAI is cut short.
     */
    public function test_long_reason_is_shortened(): void {
        $this->resetAfterTest();
        $body = json_encode(['error' => ['message' => str_repeat('word ', 200)]]);
        $message = helper::openai_error_message(400, $body, '', 'useast1', true);
        $this->assertLessThan(500, \core_text::strlen($message));
    }

    /**
     * The offer is sent to the Europe or the default address, with the key, and the status comes back.
     */
    public function test_offer_is_sent_and_status_comes_back(): void {
        $this->resetAfterTest();
        \curl::mock_response("v=0\r\nanswer");
        [$status, $body, $error] = helper::openai_send_offer("v=0\r\noffer", 'somekey', 'frankfurt');
        $this->assertSame(200, $status);
        $this->assertSame("v=0\r\nanswer", $body);
        $this->assertSame('', $error);
    }

    /**
     * The address follows the region.
     */
    public function test_address_follows_the_region(): void {
        $this->resetAfterTest();
        foreach (['dublin', 'frankfurt', 'london', 'capetown'] as $region) {
            $this->assertSame(helper::OPENAI_BASE_EU, helper::openai_base_url($region), $region);
        }
        foreach (['useast1', 'tokyo', 'sydney', ''] as $region) {
            $this->assertSame(helper::OPENAI_BASE, helper::openai_base_url($region), $region);
        }
    }
}
