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
 * audiochat text chat driver: a text chat that is spoken.
 *
 * Implements the same driver interface as chatdriver_openai and chatdriver_gemini, with no live
 * voice session. The student records a turn with the TT recorder (speech recognition), the
 * chat_turn web service returns the AI's reply as text, and the reply is read aloud by a text to
 * speech voice. The server keeps no session: the whole conversation is sent each turn.
 *
 * The AI's "tools" (show a picture, end the chat) come back as fields of the reply, and are passed
 * to the UI as the same onToolCall events the live drivers fire.
 *
 * @module     minilessonitem_audiochat/chatdriver_text
 * @copyright  2026 Justin Hunt
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['jquery', 'core/log', 'core/ajax', 'core/notification', 'core/str',
        'mod_minilesson/ttrecorder', 'minilessonitem_audiochat/gradechat'],
        function ($, log, Ajax, notification, str, ttrecorder, gradechat) {
    "use strict";

    log.debug('MiniLesson AudioChat: text driver loading');

    // Shown in the AI's message while its reply is on the way.
    var PENDING_TEXT = '…';
    // How long the AI's text waits for its voice before it is shown without it.
    var VOICE_WAIT_MS = 5000;
    // How long what the student said waits for its punctuation before it is shown without it.
    var PUNCTUATE_WAIT_MS = 5000;
    // Any of these means the speech recogniser punctuated the text itself.
    var PUNCTUATION = /[.,!?;:¡¿،؛؟。、！？]/;
    // The TTS "ssml" option: the text is spoken as it is, without the one second lead-in pause
    // that the normal option adds.
    var TTS_SSML = 3;
    // A very short silent sound. Playing it inside the start click lets the browser play the
    // AI's voice later, when no click is happening.
    var SILENCE = 'data:audio/wav;base64,UklGRiQAAABXQVZFZm10IBAAAAABAAEARKwAAIhYAQACABAAZGF0YQAAAAA=';

    // One TT recorder per item on the page. A retry makes a new driver, but the recorder's
    // buttons are already wired, so the recorder is kept and pointed at the new driver.
    var recorders = {};

    return {
        // The UI shows the TT recorder instead of its own microphone button.
        ownsRecorder: true,

        // Runtime state.
        itemdata: {},
        cmid: 0,
        audioElement: null,
        recorderElement: null,
        polly: null,
        callbacks: {},

        // Conversation state.
        items: {},
        loadingMessages: null,
        currentUserItemId: null,
        itemCounter: 0,
        callCounter: 0,

        // A new number for each session and each request, so a late reply is dropped.
        sequence: 0,
        active: false,
        speaking: false,
        endedByAI: false,
        // A message from the server about why the last turn failed, or ''.
        failureMessage: '',

        // Grading.
        gradingData: false,

        // Session options. Turns are always sent by hand, with the recorder button.
        autocreateresponse: false,

        clone: function () {
            return $.extend(true, {}, this);
        },

        init: function (options) {
            var self = this;
            self.itemdata = options.itemdata;
            self.cmid = options.cmid;
            self.audioElement = options.audioElement;
            self.recorderElement = options.recorderElement || null;
            self.polly = options.polly || null;
            self.callbacks = options.callbacks || {};
            self.items = {};
            self.loadingMessages = new Set();
            self.gradingData = false;
            self.itemCounter = 0;
            self.currentUserItemId = null;
            self.active = false;
            self.speaking = false;
            self.endedByAI = false;
            self.directTts = null;
            self.directTtsFailed = false;
            self.voiceBlobUrl = null;
            self._setDirectTts(self.itemdata.ttstoken, self.itemdata.ttsregion);
            if (options.autoCreateResponseToggleWrapperElement) {
                options.autoCreateResponseToggleWrapperElement.style.display = 'none';
            }
            self._initRecorder();
            self._setRecorderEnabled(false);
        },

        // ── Callback helpers ──

        _fire: function (name) {
            var cb = this.callbacks[name];
            if (typeof cb === 'function') {
                cb.apply(null, Array.prototype.slice.call(arguments, 1));
            }
        },

        _notifyItems: function () {
            this._fire('onItemsChanged', this.getOrderedItems(), this.loadingMessages);
        },

        // ── Public getters (UI contract) ──

        getItems: function () { return this.items; },

        getOrderedItems: function () {
            return Object.values(this.items).sort(function (a, b) { return a.order - b.order; });
        },

        getGradingData: function () { return this.gradingData; },
        // There is no microphone stream to draw: the TT recorder shows its own waveform.
        getMediaStream: function () { return null; },
        getLoadingMessages: function () { return this.loadingMessages; },

        // ── Tools (UI contract) ──

        /**
         * Show a picture the AI asked for, as its own message in the conversation.
         *
         * @param {object} call the tool call from onToolCall
         * @param {object} media {url, filename}
         */
        addMediaItem: function (call, media) {
            var self = this;
            var id = self._newItem('assistant');
            self.items[id].media = media;
            self._notifyItems();
            self._fire('onScrollRequested');
        },

        /**
         * Nothing to answer: the AI is not waiting on its tools here. The server has already
         * checked the picture name, and the next turn's transcript says what was shown.
         *
         * @param {object} call the tool call from onToolCall
         * @param {object} result
         */
        sendToolResult: function (call, result) {
            if (result && result.error) {
                log.debug('Text chat tool problem: ' + result.error);
            }
        },

        /**
         * Resolve once the AI's reply has been read aloud.
         *
         * @param {number} maxwait give up waiting after this many milliseconds
         * @return {Promise}
         */
        waitForOutputIdle: function (maxwait) {
            var self = this;
            var started = Date.now();
            return new Promise(function (resolve) {
                var check = function () {
                    if (!self.speaking || Date.now() - started > maxwait) {
                        resolve();
                    } else {
                        setTimeout(check, 250);
                    }
                };
                check();
            });
        },

        setAutoCreateResponse: function () {
            // Turns are always sent by hand.
            this.autocreateresponse = false;
        },

        setDataInputBuffer: function () {
            // Not used: there is no live audio buffer.
        },

        setMicActive: function () {
            // Not used: the TT recorder has its own button.
        },

        switchMic: function () {
            // Not used: the TT recorder uses the browser's default microphone.
            return Promise.resolve();
        },

        // ── The recorder ──

        _initRecorder: function () {
            var self = this;
            var uniqueid = self.itemdata.uniqueid;
            if (!recorders[uniqueid]) {
                var entry = {driver: null, ttrec: ttrecorder.clone()};
                recorders[uniqueid] = entry;
                entry.ttrec.init({
                    uniqueid: uniqueid,
                    callback: function (message) {
                        if (entry.driver) {
                            entry.driver._onRecorderMessage(message);
                        }
                    },
                    stt_guided: false
                });
            }
            recorders[uniqueid].driver = self;
            self.ttrec = recorders[uniqueid].ttrec;
        },

        _setRecorderEnabled: function (enabled) {
            if (this.recorderElement) {
                this.recorderElement.classList.toggle('ml_ac_recorder_disabled', !enabled);
            }
        },

        _onRecorderMessage: function (message) {
            var self = this;
            if (!self.active) {
                return;
            }
            switch (message.type) {
                case 'recording':
                    // The student has started to answer, so the AI stops talking.
                    self._stopSpeaking();
                    // Their message shows as "in progress" until they stop. The words are not shown as
                    // they are recognised: that draws the student's eye away from speaking.
                    if (!self.currentUserItemId) {
                        self.currentUserItemId = self._newItem('user');
                    }
                    self.loadingMessages.add(self.currentUserItemId);
                    self._notifyItems();
                    self._fire('onScrollRequested');
                    break;

                case 'speech':
                    self._gotUserSpeech(message.capturedspeech);
                    break;
            }
        },

        /**
         * The student has finished a turn: show what they said and ask the AI for its reply.
         *
         * Speech with no punctuation (a browser's own recognition gives none) is punctuated before it is
         * shown. The AI is asked for its reply at the same time, so the student does not wait longer.
         *
         * @param {string} spoken what the recorder heard
         */
        _gotUserSpeech: function (spoken) {
            var self = this;
            var itemid = self.currentUserItemId || self._newItem('user');
            self.currentUserItemId = null;
            var show = function (text) {
                var item = self.items[itemid];
                if (!item || item.content) {
                    return;
                }
                item.content = text;
                delete item.unpunctuated;
                self.loadingMessages.delete(itemid);
                self._notifyItems();
                self._fire('onScrollRequested');
            };

            if (PUNCTUATION.test(spoken)) {
                show(spoken);
                self._requestTurn();
                return;
            }

            self.items[itemid].unpunctuated = spoken;
            self.loadingMessages.add(itemid);
            self._notifyItems();
            var fallback = setTimeout(function () { show(spoken); }, PUNCTUATE_WAIT_MS);
            Ajax.call([{
                methodname: 'minilessonitem_audiochat_punctuate',
                args: {cmid: self.cmid, itemid: self.itemdata.id, text: spoken}
            }])[0].then(function (result) {
                clearTimeout(fallback);
                show(result && result.text ? result.text : spoken);
                return null;
            }).catch(function (err) {
                log.debug(err);
                clearTimeout(fallback);
                show(spoken);
            });
            self._requestTurn(spoken);
        },

        // ── Session lifecycle ──

        start: async function () {
            var self = this;
            log.debug('Text driver: session starting');
            self._fire('onStateChange', 'connecting');
            self.items = {};
            self.loadingMessages = new Set();
            self.itemCounter = 0;
            self.currentUserItemId = null;
            self.endedByAI = false;
            self.gradingData = false;
            self.active = true;
            self._notifyItems();
            self._unlockAudio();

            // The AI speaks first.
            var sequence = ++self.sequence;
            var result = await self._callTurn([]);
            if (sequence !== self.sequence || !self.active) {
                return;
            }
            if (!result) {
                self.active = false;
                self._fire('onStateChange', 'error');
                self._fire('onError', 'no reply from the AI');
                self._showFailure();
                return;
            }
            self._fire('onStateChange', 'connected');
            self._applyReply(self._newItem('assistant'), result);
        },

        /**
         * Ask for the AI's next turn, showing its message as "responding" until the reply comes.
         *
         * @param {string} [unshown] what the student just said, when their message does not show it yet
         */
        _requestTurn: function (unshown) {
            var self = this;
            var sequence = ++self.sequence;
            var turns = gradechat.transcript(self.getOrderedItems(), false);
            if (unshown) {
                turns.push({role: 'user', text: unshown});
            }
            var pendingid = self._newItem('assistant');
            self.items[pendingid].content = PENDING_TEXT;
            self.loadingMessages.add(pendingid);
            self._setRecorderEnabled(false);
            self._notifyItems();
            self._fire('onScrollRequested');

            self._callTurn(turns).then(function (result) {
                if (sequence !== self.sequence || !self.active) {
                    return null;
                }
                if (!result) {
                    // Take the empty message away and let the student try the turn again.
                    self.loadingMessages.delete(pendingid);
                    delete self.items[pendingid];
                    self._notifyItems();
                    self._setRecorderEnabled(true);
                    self._showFailure();
                    return null;
                }
                self._applyReply(pendingid, result);
                return null;
            }).catch(function (err) {
                log.debug(err);
            });
        },

        /**
         * Call the chat_turn web service. The call is tried twice.
         *
         * @param {Array} turns [{role, text}] the chat so far, or [] to start it
         * @return {Promise} resolves to {reply, showmedia, endchat}, or null if there was no usable reply
         */
        _callTurn: function (turns) {
            var self = this;
            var request = function () {
                return Ajax.call([{
                    methodname: 'minilessonitem_audiochat_chat_turn',
                    args: {cmid: self.cmid, itemid: self.itemdata.id, items: turns}
                }])[0];
            };
            return request().catch(function (err) {
                log.debug('Text chat turn failed, trying again');
                log.debug(err);
                return request();
            }).then(function (result) {
                if (!result || !result.success) {
                    // A message comes with the failure when it has a known cause, such as Cloud Poodll
                    // starting no more chats for now. It is shown in place of the general one.
                    self.failureMessage = (result && result.message) || '';
                    return null;
                }
                self._setDirectTts(result.ttstoken, result.ttsregion);
                return result;
            }).catch(function (err) {
                log.debug('Text chat turn failed');
                log.debug(err);
                return null;
            });
        },

        /**
         * Show the AI's reply, do what it asked for (a picture, ending the chat), and read it aloud.
         *
         * @param {string} itemid the AI's message item
         * @param {object} result {reply, showmedia, endchat}
         */
        _applyReply: function (itemid, result) {
            var self = this;
            var sequence = self.sequence;
            var shown = false;
            self.items[itemid].content = PENDING_TEXT;
            self.loadingMessages.add(itemid);
            self._notifyItems();
            // The text is held back until the voice starts, so the student hears and reads it together.
            var show = function () {
                if (shown || sequence !== self.sequence || !self.items[itemid]) {
                    return;
                }
                shown = true;
                self.loadingMessages.delete(itemid);
                self.items[itemid].content = result.reply || '';
                self._notifyItems();
                self._fire('onScrollRequested');

                if (result.showmedia) {
                    self._fire('onToolCall', {
                        id: 'text_call_' + (++self.callCounter),
                        name: 'show_media',
                        args: {filename: result.showmedia}
                    });
                }
                if (result.endchat) {
                    // The UI stops the session once the goodbye has been read aloud.
                    self._fire('onToolCall', {id: 'text_call_' + (++self.callCounter), name: 'end_chat', args: {}});
                } else {
                    // The student can answer now, which also stops the AI's voice.
                    self._setRecorderEnabled(true);
                }
            };

            // Counted as speaking from here, so an end of chat waits for the goodbye to be heard.
            self.speaking = !!result.reply;
            if (self.speaking) {
                // If the voice is slow or fails, the text is shown anyway.
                setTimeout(show, VOICE_WAIT_MS);
                self._speak(result.reply, show);
            } else {
                show();
            }
        },

        _showFailure: function () {
            var known = this.failureMessage;
            this.failureMessage = '';
            if (known) {
                notification.alert('', known);
                return;
            }
            str.get_string('textchatfailed', 'minilessonitem_audiochat').then(function (message) {
                notification.alert('', message);
                return null;
            }).catch(function (err) {
                log.debug(err);
            });
        },

        // ── The AI's voice ──

        _unlockAudio: function () {
            var audio = this.audioElement;
            if (!audio) {
                return;
            }
            try {
                audio.srcObject = null;
                audio.src = SILENCE;
                var played = audio.play();
                if (played && typeof played.catch === 'function') {
                    played.catch(function (err) { log.debug(err); });
                }
            } catch (e) {
                log.debug(e);
            }
        },

        _speak: function (text, onstart) {
            var self = this;
            var audio = self.audioElement;
            var sequence = self.sequence;
            var done = function () {
                // Also covers a voice that never started.
                onstart();
                if (sequence === self.sequence) {
                    self.speaking = false;
                }
            };
            if (!audio || !self.polly || !self.itemdata.ttsvoice) {
                done();
                return;
            }
            // The text goes inside SSML, so its reserved characters are escaped.
            var ssml = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&apos;');
            self._fetchVoiceUrl(ssml).then(function (url) {
                if (sequence !== self.sequence || !self.speaking) {
                    return null;
                }
                self._releaseVoiceUrl();
                if (url.indexOf('blob:') === 0) {
                    self.voiceBlobUrl = url;
                }
                audio.onplaying = onstart;
                audio.onended = done;
                audio.onerror = done;
                audio.src = url;
                var played = audio.play();
                if (played && typeof played.catch === 'function') {
                    played.catch(function (err) {
                        log.debug(err);
                        done();
                    });
                }
                return null;
            }).catch(function (err) {
                log.debug(err);
                done();
            });
        },

        /**
         * Get the audio of the AI's reply. It comes straight from Azure when we hold a token for it,
         * and from Cloud Poodll otherwise, or when Azure fails.
         *
         * @param {string} ssml the escaped text of the reply
         * @return {Promise} resolves to a URL the audio element can play
         */
        _fetchVoiceUrl: function (ssml) {
            var self = this;
            var viaCloudPoodll = function () {
                return self.polly.fetch_polly_url(ssml, TTS_SSML, self.itemdata.ttsvoice, true);
            };
            if (!self.directTts || !self.itemdata.ttsdirectvoice || typeof fetch !== 'function') {
                return viaCloudPoodll();
            }
            var lang = self.itemdata.ttslanguage || 'en-US';
            var body = '<speak version="1.0" xml:lang="' + lang + '"><voice name="' + self.itemdata.ttsdirectvoice + '">' +
                ssml + '</voice></speak>';
            return fetch('https://' + self.directTts.region + '.tts.speech.microsoft.com/cognitiveservices/v1', {
                method: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + self.directTts.token,
                    'Content-Type': 'application/ssml+xml',
                    'X-Microsoft-OutputFormat': 'audio-24khz-48kbitrate-mono-mp3'
                },
                body: body
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Azure voice failed: ' + response.status);
                }
                return response.blob();
            }).then(function (blob) {
                if (!blob.size) {
                    throw new Error('Azure voice was empty');
                }
                return URL.createObjectURL(blob);
            }).catch(function (err) {
                // Not tried again in this chat: a region without the voice would fail every turn.
                log.debug(err);
                self.directTts = null;
                self.directTtsFailed = true;
                return viaCloudPoodll();
            });
        },

        /**
         * Keep the newest Azure token. Each turn brings one, as a token only lasts minutes.
         *
         * @param {string} token
         * @param {string} region
         */
        _setDirectTts: function (token, region) {
            if (!this.directTtsFailed && token && region) {
                this.directTts = {token: token, region: region};
            }
        },

        _releaseVoiceUrl: function () {
            if (this.voiceBlobUrl) {
                URL.revokeObjectURL(this.voiceBlobUrl);
                this.voiceBlobUrl = null;
            }
        },

        _stopSpeaking: function () {
            var audio = this.audioElement;
            this.speaking = false;
            if (audio) {
                audio.onplaying = null;
                audio.onended = null;
                audio.onerror = null;
                try { audio.pause(); } catch (e) { log.debug(e); }
            }
        },

        _newItem: function (role) {
            var self = this;
            var id = 'text_' + (++self.itemCounter);
            self.items[id] = {
                id: id,
                usertype: role,
                content: '',
                order: self.itemCounter,
                events: [],
                previous_item_id: null
            };
            return id;
        },

        // ── Session stop / grading ──

        stopSession: function () {
            var self = this;
            log.debug('Text driver: session stopping');
            self._teardownConnection();
            self._fire('onStateChange', 'stopped');

            if (self.itemdata.audiochatgradeinstructions && self.itemdata.audiochatgradeinstructions !== '') {
                self.sendGradingRequest();
            }
        },

        /**
         * Grade the finished chat from its transcript, through the shared gradechat module.
         */
        sendGradingRequest: function () {
            var self = this;
            gradechat.grade(
                self.cmid,
                self.itemdata.id,
                gradechat.transcript(self.getOrderedItems(), self.endedByAI)
            ).then(function (data) {
                self.gradingData = data;
                self._fire('onGradingData', self.gradingData);
                self._fire('onGradingWindowClosed');
                return data;
            }).catch(function (err) {
                log.debug(err);
            });
        },

        abort: function () {
            this._teardownConnection();
            this._fire('onStateChange', 'aborted');
        },

        closeDataChannel: function () {
            this._teardownConnection();
        },

        /**
         * End the session's work in progress: drop any reply still on its way, stop the AI's
         * voice, and stop the recorder. What was said so far is kept for grading.
         */
        _teardownConnection: function () {
            var self = this;
            self.active = false;
            self.sequence++;
            self._stopSpeaking();
            self._setRecorderEnabled(false);
            // A turn being recorded is thrown away: its speech arrives after active is false.
            if (self.ttrec && self.ttrec.audio && self.ttrec.audio.isRecording) {
                self.ttrec.toggleRecording();
            }
            // A reply still on its way never got its words, so its message goes.
            self.loadingMessages.forEach(function (id) {
                var item = self.items[id];
                if (item && item.unpunctuated) {
                    // The student did say this. It only lacks its punctuation.
                    item.content = item.unpunctuated;
                    delete item.unpunctuated;
                } else {
                    delete self.items[id];
                }
            });
            self.loadingMessages.clear();
            self.currentUserItemId = null;
            self._notifyItems();
        },

        releaseResources: function () {
            this._teardownConnection();
        },
    };
});
