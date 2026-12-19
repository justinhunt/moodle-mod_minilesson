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
 * The panel a Smart Frame item opens when its widget asks the lesson to listen to the learner.
 *
 * The widget never gets the microphone. The lesson shows its own speech recorder in a bar under the frame that stays at
 * the bottom of the window while the widget is on screen, the learner presses the recorder's button, and the widget
 * gets back the words that were recognised, as text. The recording is not saved, and the widget does not get it.
 *
 * A widget can ask for the words as they come ({stream: true}): the recording then runs on, and each time the
 * recogniser has finished with something the learner said (a turn, usually after a short pause), those words are sent
 * to the widget as an event, until the recording ends. A game that listens for word after word then needs no stop and
 * start for each word. Only finished turns are sent: while the learner is still speaking the recogniser can change its
 * mind about a word, and a word sent too soon could not be taken back.
 *
 * @module     minilessonitem_smartframe/listenpanel
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['jquery', 'core/log', 'core/str', 'mod_minilesson/ttrecorder', 'minilessonitem_smartframe/widgethost'],
    function($, log, str, ttrecorder, widgethost) {
    "use strict";

    // The prompt is the widget's text, shown outside the sandbox, so it is short and has no links.
    var MAX_PROMPT = 150;
    // What the learner said. A recording is limited to a minute, so this is never reached by speech.
    var MAX_TRANSCRIPT = 2000;
    // Microphone errors that mean the learner (or their browser) said no. The first three are the names of the
    // errors from getUserMedia, the others come from the browser's own speech recognition.
    var DENIED = ['NotAllowedError', 'PermissionDeniedError', 'SecurityError', 'not-allowed', 'service-not-allowed'];
    // Errors from the browser's speech recognition that only mean "nothing heard", not that listening failed.
    var QUIET = ['no-speech', 'aborted'];
    // How long to wait for the microphone before giving up on stopping a recorder that cancelled while it started.
    var RELEASE_TRIES = 50;
    var RELEASE_WAIT_MS = 200;
    // A recording is normally recognised in a second or two after it is stopped. If it is still waiting after this long
    // it never will be, and the recorder is put back to rest so it is not dead for the rest of the page view. The
    // streaming recogniser gives up by itself on a connection that never starts (ttstreamer waits 5 seconds), so this
    // is only a last resort, for whatever else could leave the recorder waiting.
    var STALL_MS = 10000;
    var WATCH_MS = 1000;
    // After words come back the panel stays up this long before it closes. A widget that asks again straight away (a
    // game that keeps listening) then finds it still there, so the panel does not blink out and in, and the page
    // under it does not jump.
    var HOLD_OPEN_MS = 300;

    return {
        /**
         * Make the panel for one item, and the recorder in it.
         *
         * @param {jQuery} $container the item's container
         * @param {Object} itemdata the item's data (uniqueid)
         * @return {Object} {listen(params, signal), destroy()}
         */
        create: function($container, itemdata) {
            var $panel = $container.find('.minilessonitem_smartframe_listenpanel');
            var $prompt = $panel.find('.minilessonitem_smartframe_listenprompt');
            var $status = $panel.find('.minilessonitem_smartframe_listenstatus');
            var $cancel = $panel.find('.minilessonitem_smartframe_listencancel');
            var nospeech = '';
            var recorder = null;
            // The request that is waiting for the learner: {resolve, reject}.
            var pending = null;
            var gone = false;
            // True after a recording was stopped with nobody waiting for it: its words are still to come, and are thrown away.
            var discarding = false;
            var watcher = null;
            var recognizingSince = null;
            var closeTimer = null;

            str.get_string('listennospeech', 'minilessonitem_smartframe').then(function(text) {
                nospeech = text;
                return text;
            }).catch(log.debug);

            // Stop the recorder if it is still going, so the microphone is not left open. If the microphone has not
            // been given yet, wait for it. What the recorder then recognises is thrown away: nothing is waiting for it.
            var release = function() {
                var tries = 0;
                var check = function() {
                    if (!recorder) {
                        return;
                    }
                    if (recorder.audio.isRecording) {
                        discarding = true;
                        recorder.toggleRecording();
                        watch();
                    } else if (recorder.audio.isRecognizing) {
                        discarding = true;
                        watch();
                    } else if (recorder.audio.isWaiting && tries++ < RELEASE_TRIES) {
                        setTimeout(check, RELEASE_WAIT_MS);
                    }
                };
                check();
            };

            // Keep an eye on a recording that is being recognised, for as long as a request is open or one is being thrown away.
            var watch = function() {
                if (watcher) {
                    return;
                }
                watcher = setInterval(function() {
                    if (!recorder.audio.isRecognizing) {
                        recognizingSince = null;
                        if (!pending) {
                            clearInterval(watcher);
                            watcher = null;
                        }
                        return;
                    }
                    if (recognizingSince === null) {
                        recognizingSince = Date.now();
                    } else if (Date.now() - recognizingSince > STALL_MS) {
                        // It is not coming. Let the learner try again if they are waiting.
                        recognizingSince = null;
                        discarding = false;
                        reset();
                        if (pending && pending.stream) {
                            endStream('');
                        } else if (pending) {
                            $status.text(nospeech);
                        }
                    }
                }, WATCH_MS);
            };

            // The recorder does not recover from a microphone error by itself: it stays "waiting", with its button
            // dead. Put it back to rest, so the learner can try again once the microphone is allowed or plugged in.
            var reset = function() {
                recorder.timer.stop();
                recorder.update_audio({isRecording: false, isRecognizing: false, isWaiting: false});
            };

            // Close the panel now.
            var close = function() {
                clearTimeout(closeTimer);
                closeTimer = null;
                $panel.addClass('d-none');
                $prompt.addClass('d-none').text('');
                $status.text('');
            };

            // Answer the waiting request, once, and close the panel. Words that came back keep the panel up for a
            // moment (HOLD_OPEN_MS), in case the widget asks again at once; anything else closes it now.
            var finish = function(ok, value) {
                if (!pending) {
                    return;
                }
                var request = pending;
                pending = null;
                if (ok) {
                    $status.text('');
                    clearTimeout(closeTimer);
                    closeTimer = setTimeout(close, HOLD_OPEN_MS);
                    request.resolve(value);
                } else {
                    close();
                    release();
                    request.reject(value);
                }
            };

            var splitWords = function(text) {
                return String(text).trim().split(/\s+/).filter(Boolean);
            };

            // Stream: pass on the words of one finished turn.
            var deliver = function(request, words) {
                if (words.length) {
                    request.sent += words.length;
                    request.emit({type: 'words', transcript: words.join(' ').slice(0, MAX_TRANSCRIPT)});
                }
            };

            // Stream: the recorder has a finished turn for us (only a recogniser that works as the learner speaks
            // gives them, and only to a recorder that asked, see init() below).
            var onTurn = function(text) {
                if (pending && pending.stream && pending.live) {
                    deliver(pending, splitWords(text));
                }
            };

            // Stream: the recording has ended (the learner stopped it, or its time ran out). Everything said is in the
            // text, and the turns passed on already are its first words: pass on whatever is left, which is all of it
            // for a recogniser that does not work as the learner speaks.
            var endStream = function(text) {
                var request = pending;
                deliver(request, splitWords(text).slice(request.sent));
                finish(true, {ended: true});
            };

            // What the recorder tells us. It tells every kind of item, so only the ones that matter here are used.
            var onMessage = function(message) {
                if (!message) {
                    return;
                }
                // The words of a recording that was cancelled arrive when nobody (or somebody else) is waiting: drop them.
                if (discarding && (message.type === 'speech' || message.type === 'nospeech')) {
                    discarding = false;
                    return;
                }
                if (!pending) {
                    return;
                }
                switch (message.type) {
                    case 'speech':
                        if (pending.stream) {
                            endStream(String(message.capturedspeech));
                        } else {
                            finish(true, {transcript: String(message.capturedspeech).slice(0, MAX_TRANSCRIPT)});
                        }
                        break;
                    case 'nospeech':
                        if (pending.stream) {
                            endStream('');
                        } else {
                            $status.text(nospeech);
                        }
                        break;
                    case 'recording':
                        // The recorder only starts when nothing is being recognised, so what was thrown away is over.
                        discarding = false;
                        $status.text('');
                        if (pending.stream && !pending.live) {
                            pending.live = true;
                            pending.emit({type: 'started'});
                        }
                        break;
                    case 'micerror':
                        if (QUIET.indexOf(message.name) === -1) {
                            reset();
                            finish(false, {code: DENIED.indexOf(message.name) !== -1 ? 'denied' : 'failed'});
                        }
                        break;
                }
            };

            if (itemdata.listenavailable && $panel.length) {
                recorder = ttrecorder.clone();
                recorder.init({uniqueid: itemdata.uniqueid, callback: onMessage, stt_guided: false, turncallback: onTurn});
                $cancel.on('click', function() {
                    finish(false, {code: 'cancelled'});
                });
            }

            return {
                /**
                 * Open the panel and wait for the learner to say something.
                 *
                 * @param {Object} params what the widget sent: {prompt (optional text to show the learner), stream
                 * (optional, true to get the words as they come)}
                 * @param {AbortSignal} signal aborted when the request is cancelled, times out, or the widget goes
                 * @param {Function} [emit] sends the widget an event, for a stream
                 * @return {Promise<Object>} resolves {transcript}, or {ended: true} for a stream; rejects {code}
                 */
                listen: function(params, signal, emit) {
                    if (!recorder || gone) {
                        return Promise.reject({code: 'failed'});
                    }
                    if (params.prompt !== undefined && typeof params.prompt !== 'string') {
                        return Promise.reject({code: 'invalid'});
                    }
                    if (params.stream !== undefined && (typeof params.stream !== 'boolean' || typeof emit !== 'function')) {
                        return Promise.reject({code: 'invalid'});
                    }
                    if (pending) {
                        return Promise.reject({code: 'busy'});
                    }
                    var prompt = params.prompt === undefined ? '' : widgethost.cleanText(params.prompt, MAX_PROMPT, true);

                    return new Promise(function(resolve, reject) {
                        if (signal.aborted) {
                            reject({code: 'cancelled'});
                            return;
                        }
                        // A stream also holds whether the recorder is going, and how many words have been passed on.
                        var mine = {
                            resolve: resolve, reject: reject, stream: params.stream === true, emit: emit,
                            live: false, sent: 0,
                        };
                        pending = mine;
                        // Cancelled, timed out, or the widget is gone: close the panel and stop the recorder.
                        signal.addEventListener('abort', function() {
                            if (pending === mine) {
                                finish(false, {code: 'cancelled'});
                            }
                        });
                        // Asked again while the panel was being held open: keep it, do not close it.
                        clearTimeout(closeTimer);
                        closeTimer = null;
                        // The prompt is the widget's, so it is only ever set as text.
                        $prompt.text(prompt).toggleClass('d-none', prompt === '');
                        $status.text('');
                        $panel.removeClass('d-none');
                        watch();
                        // The panel sticks to the bottom of the window while any of the widget is on screen, so the
                        // page is not scrolled to it: that would scroll the learner away from the widget. Only a
                        // panel that is nowhere on screen (the learner had scrolled away from the whole item) is
                        // brought into view.
                        var box = $panel[0].getBoundingClientRect();
                        var windowheight = window.innerHeight || document.documentElement.clientHeight;
                        if ((box.bottom <= 0 || box.top >= windowheight) && typeof $panel[0].scrollIntoView === 'function') {
                            $panel[0].scrollIntoView({block: 'nearest'});
                        }
                        $panel[0].focus({preventScroll: true});
                    });
                },

                /**
                 * Does this lesson's recogniser give the words while the learner is still speaking? Most do (the
                 * browser's own, and the streaming services). If not, a stream gives all the words at the end.
                 *
                 * @return {boolean}
                 */
                canStream: function() {
                    return !!recorder && (recorder.usebrowserrec === true || recorder.is_streaming === true);
                },

                /**
                 * The item is being left. Close the panel and stop the recorder.
                 */
                destroy: function() {
                    gone = true;
                    finish(false, {code: 'cancelled'});
                    close();
                    release();
                },
            };
        },
    };
});
