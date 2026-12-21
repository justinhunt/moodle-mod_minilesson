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
 * Tests for the Gemini Live token that Cloud Poodll makes for Audio Chat, and what happens when the Cloud
 * Poodll server does not accept the AI's instructions.
 *
 * Cloud Poodll's replies are mocked, so no request leaves the test. Moodle's mock replies are used last first.
 *
 * @package    mod_minilesson
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_minilesson\utils::fetch_cloudpoodll_audiochat_token
 * @covers     \mod_minilesson\utils::is_cp_quota_exceeded
 */
final class audiochat_token_test extends \advanced_testcase {
    /** @var string Cache key the code uses to remember that a server refused the instructions. */
    const UNSUPPORTEDKEY = 'audiochatinstructions_unsupported';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        \cache_helper::purge_all();
        set_config('apiuser', 'someuser', constants::M_COMPONENT);
        set_config('apisecret', 'somesecret', constants::M_COMPONENT);
        set_config('awsregion', 'frankfurt', constants::M_COMPONENT);
        // A login token that is already cached, so the tests need not mock the login.
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $cache->set('recentpoodlltoken', (object) ['token' => 'logintoken', 'validuntil' => 0]);
        $cache->set('recentpoodlluser', 'someuser');
        $this->clear_mock_responses();
    }

    #[\Override]
    protected function tearDown(): void {
        $this->clear_mock_responses();
        parent::tearDown();
    }

    /**
     * The mock replies that are left over.
     *
     * @return int
     */
    private function mock_responses_left(): int {
        $property = new \ReflectionProperty(\curl::class, 'mockresponses');
        return count($property->getValue());
    }

    /**
     * Throw away any mock replies that are left over.
     */
    private function clear_mock_responses(): void {
        $property = new \ReflectionProperty(\curl::class, 'mockresponses');
        $property->setValue(null, []);
    }

    /**
     * A reply from Cloud Poodll that carries a token.
     *
     * @param bool $instructions whether the cloud server says the instructions are in the token
     * @return string
     */
    private function token_reply(bool $instructions): string {
        return json_encode([
            'returnCode' => 0,
            'returnMessage' => json_encode([
                'ephemeralToken' => 'tok',
                'model' => 'gemini-4-live',
                'instructions' => $instructions,
            ]),
        ]);
    }

    /**
     * What a Cloud Poodll server that does not know a parameter says.
     *
     * @return string
     */
    private function rejection_reply(): string {
        return json_encode([
            'exception' => 'invalid_parameter_exception',
            'errorcode' => 'invalidparameter',
            'message' => 'Invalid parameter value detected',
        ]);
    }

    /**
     * Ask for a token with instructions.
     *
     * @param string $instructions
     * @return string|false
     */
    private function fetch(string $instructions = 'You are a fruit seller.') {
        return utils::fetch_cloudpoodll_audiochat_token(
            1,
            'Aoede',
            true,
            '',
            3500,
            'hybrid',
            'gemini-4-live',
            'fi-FI',
            'end_chat',
            $instructions
        );
    }

    /**
     * A server that takes the instructions is asked once, and its token is returned as it is.
     */
    public function test_server_accepts_instructions(): void {
        \curl::mock_response($this->token_reply(true));
        $token = json_decode($this->fetch());
        $this->assertTrue($token->instructions);
        $this->assertSame(0, $this->mock_responses_left());
        $this->assertEmpty(\cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token')
            ->get(self::UNSUPPORTEDKEY));
    }

    /**
     * A server that rejects the unknown parameter is asked again without it, and remembered.
     */
    public function test_server_rejects_instructions(): void {
        \curl::mock_response($this->token_reply(false));
        \curl::mock_response($this->rejection_reply());
        $token = json_decode($this->fetch());
        $this->assertSame('tok', $token->ephemeralToken);
        $this->assertFalse($token->instructions);
        $this->assertSame(0, $this->mock_responses_left());
        $this->assertNotEmpty(\cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token')
            ->get(self::UNSUPPORTEDKEY));
    }

    /**
     * Once a server has refused them, the next request does not send the instructions at all.
     */
    public function test_refusal_is_remembered(): void {
        \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token')
            ->set(self::UNSUPPORTEDKEY, time());
        \curl::mock_response($this->token_reply(false));
        \curl::mock_response($this->token_reply(false));
        $this->assertNotFalse($this->fetch());
        // One request made, so one reply is left.
        $this->assertSame(1, $this->mock_responses_left());
    }

    /**
     * The refusal is forgotten after a while, so a server that has been updated is used.
     */
    public function test_refusal_is_forgotten(): void {
        \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token')
            ->set(self::UNSUPPORTEDKEY, time() - utils::INSTRUCTIONS_RETRY_SECONDS - 1);
        \curl::mock_response($this->token_reply(true));
        $token = json_decode($this->fetch());
        $this->assertTrue($token->instructions);
        $this->assertSame(0, $this->mock_responses_left());
    }

    /**
     * When the call fails with and without the instructions, the failure is not blamed on them.
     */
    public function test_failure_without_instructions_is_not_remembered(): void {
        \curl::mock_response($this->rejection_reply());
        \curl::mock_response($this->rejection_reply());
        $this->assertFalse($this->fetch());
        $this->assertSame(0, $this->mock_responses_left());
        $this->assertEmpty(\cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token')
            ->get(self::UNSUPPORTEDKEY));
    }

    /**
     * What Cloud Poodll says when the account may start no more chats for now.
     *
     * @return string
     */
    private function quota_reply(): string {
        return json_encode(['returnCode' => 1, 'returnMessage' => utils::CP_QUOTA_EXCEEDED]);
    }

    /**
     * A quota refusal is thrown at once: not retried without the instructions, and not blamed on them.
     */
    public function test_quota_refusal_is_not_retried(): void {
        \curl::mock_response($this->token_reply(false));
        \curl::mock_response($this->quota_reply());
        try {
            $this->fetch();
            $this->fail('A quota refusal should throw.');
        } catch (local\exception\cloudpoodllquota $e) {
            $this->assertSame('cloudpoodllquota', $e->errorcode);
        }
        // One request made, so one reply is left.
        $this->assertSame(1, $this->mock_responses_left());
        $this->assertEmpty(\cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token')
            ->get(self::UNSUPPORTEDKEY));
    }

    /**
     * Only a failure that says quota_exceeded counts as a quota refusal.
     */
    public function test_is_cp_quota_exceeded(): void {
        $this->assertTrue(utils::is_cp_quota_exceeded(json_decode($this->quota_reply())));
        $this->assertFalse(utils::is_cp_quota_exceeded(
            (object) ['returnCode' => 0, 'returnMessage' => utils::CP_QUOTA_EXCEEDED]
        ));
        $this->assertFalse(utils::is_cp_quota_exceeded((object) ['returnCode' => 1, 'returnMessage' => 'failed']));
        $this->assertFalse(utils::is_cp_quota_exceeded(null));
        $this->assertFalse(utils::is_cp_quota_exceeded(false));
    }

    /**
     * With no instructions there is one request, and a failure is not retried.
     */
    public function test_no_instructions_means_one_request(): void {
        \curl::mock_response($this->token_reply(false));
        \curl::mock_response($this->rejection_reply());
        $this->assertFalse($this->fetch(''));
        $this->assertSame(1, $this->mock_responses_left());
    }
}
