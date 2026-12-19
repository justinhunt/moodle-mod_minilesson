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
 * A widget item in a lesson. The widget never moves the lesson on: the learner uses the next button, and the
 * last valid score the widget sent before that is the one used, as the item's grade policy says.
 *
 * @module     minilessonitem_smartframe/itemtype
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['jquery', 'core/log', 'core/ajax', 'minilessonitem_smartframe/widgethost', 'minilessonitem_smartframe/listenpanel'],
    function($, log, Ajax, widgethost, listenpanel) {
    "use strict";

    // These match itemtype::GRADE_* in PHP.
    var GRADE_RECORD = 1;
    var GRADE_USE = 2;

    // Speaking. The text limit is the server's (external\speak::MAX_TEXT_LENGTH), checked here too so a bad request
    // fails at once. A learner can use at most this many speak requests in one page view.
    var MAX_SPEAK_TEXT = 300;
    var MAX_SPEAK_REQUESTS = 100;
    // Getting the audio, and playing it. A text of 300 characters, spoken slowly, is well within this.
    var SPEAK_TIMEOUT_MS = 120000;
    // The answers the server gives that the widget is told about as they are. Everything else is "failed".
    var SPEAK_STATUS_CODES = {limit: 'limit', invalid: 'invalid'};

    // Listening. A learner can start at most this many recordings for the widget in one page view. A request ends after
    // the longest wait the host allows, which is why a recording is never longer than a minute (itemtype::LISTEN_MAX_SECONDS).
    var MAX_LISTEN_REQUESTS = 100;
    var LISTEN_TIMEOUT_MS = 120000;

    return {

        // For making multiple instances.
        clone: function() {
            return $.extend(true, {}, this);
        },

        init: function(index, itemdata, quizhelper) {
            var self = this;
            self.index = index;
            self.itemdata = itemdata;
            self.quizhelper = quizhelper;
            self.score = null;
            self.details = null;
            self.widget = null;

            var $container = $("#" + itemdata.uniqueid + "_container");
            $container.find(".minilesson_nextbutton").on('click', function(e) {
                e.preventDefault();
                self.next_question();
            });

            // What the widget may ask the lesson to do: the voices the item has, if the widget uses them.
            self.voices = Array.isArray(itemdata.speakvoices) ? itemdata.speakvoices.slice() : [];
            var actions = {};
            if (self.voices.length) {
                actions.speak = {
                    timeout: SPEAK_TIMEOUT_MS,
                    max: MAX_SPEAK_REQUESTS,
                    // A new request stops the one that is playing.
                    replace: true,
                    run: function(params, context) {
                        return self.speak(params, context.signal);
                    },
                };
            }

            // And listen, if the widget uses it and the lesson has a way to recognise speech.
            self.listener = null;
            if (itemdata.listenavailable) {
                self.listener = listenpanel.create($container, itemdata);
                actions.listen = {
                    timeout: LISTEN_TIMEOUT_MS,
                    max: MAX_LISTEN_REQUESTS,
                    run: function(params, context) {
                        return self.listener.listen(params, context.signal, context.emit);
                    },
                };
            }

            var iframe = $container.find("iframe.minilessonitem_smartframe_frame")[0];
            if (iframe && itemdata.widgeturl) {
                self.widget = widgethost.mount(iframe, {
                    url: itemdata.widgeturl,
                    base: itemdata.widgetbase,
                    parentOrigin: itemdata.parentorigin,
                    uiLanguage: itemdata.uilanguage,
                    gradeReporting: itemdata.gradepolicy === GRADE_RECORD || itemdata.gradepolicy === GRADE_USE,
                    resizes: itemdata.widgetresizes,
                    offers: {
                        speak: self.voices,
                        listen: !!self.listener,
                        listenStream: !!self.listener && self.listener.canStream(),
                        details: !!itemdata.detailsavailable,
                    },
                    actions: actions,
                    onGrade: function(score) {
                        log.debug('Widget score ' + score.earned + '/' + score.possible);
                        self.score = score;
                    },
                    // The host has already cleaned these. The latest message wins, and an empty one clears them.
                    onDetails: function(details) {
                        self.details = details.summary !== '' || details.rows.length ? details : null;
                    },
                });
            }
        },

        /**
         * Speak some text for the widget, in one of the item's voices, and say when it has been played.
         *
         * Nothing here comes from the widget unchecked. The text is cleaned, the voice must be one the widget uses,
         * and the server checks all of it again. The widget gets back only {played: true} or an error code.
         *
         * @param {Object} params what the widget sent: {text, voice (A or B, default A), slow (default false)}
         * @param {AbortSignal} signal aborted when the request is cancelled, replaced or timed out, or the widget goes
         * @return {Promise<Object>} resolves {played: true}; rejects {code}
         */
        speak: function(params, signal) {
            var self = this;
            var voice = params.voice === undefined ? 'A' : params.voice;
            var slow = params.slow === undefined ? false : params.slow;
            var text = widgethost.cleanText(params.text, MAX_SPEAK_TEXT, false);
            if (typeof voice !== 'string' || self.voices.indexOf(voice) === -1 || typeof slow !== 'boolean' || !text) {
                return Promise.reject({code: 'invalid'});
            }

            return new Promise(function(resolve, reject) {
                var audio = null;
                var done = false;
                var finish = function(settle, value) {
                    if (done) {
                        return;
                    }
                    done = true;
                    if (audio) {
                        audio.pause();
                        audio.removeAttribute('src');
                        audio = null;
                    }
                    settle(value);
                };
                // Cancelled, replaced, timed out, or the widget is gone: stop at once, even if the audio is still coming.
                signal.addEventListener('abort', function() {
                    finish(reject, {code: 'cancelled'});
                });
                if (signal.aborted) {
                    finish(reject, {code: 'cancelled'});
                    return;
                }

                Ajax.call([{
                    methodname: 'minilessonitem_smartframe_speak',
                    args: {cmid: self.quizhelper.cmid, itemid: self.itemdata.id, voice: voice, text: text, slow: slow},
                }])[0].then(function(response) {
                    if (done) {
                        return null;
                    }
                    var url = response && response.status === 'ok' ? response.url : '';
                    if (typeof url !== 'string' || !/^https?:\/\//i.test(url)) {
                        var code = response && SPEAK_STATUS_CODES.hasOwnProperty(response.status)
                            ? SPEAK_STATUS_CODES[response.status] : 'failed';
                        finish(reject, {code: code});
                        return null;
                    }
                    // The lesson plays it, not the widget, so the sandbox and its content security policy do not apply.
                    audio = new Audio(url);
                    audio.addEventListener('ended', function() {
                        finish(resolve, {played: true});
                    });
                    audio.addEventListener('error', function() {
                        finish(reject, {code: 'failed'});
                    });
                    return audio.play().catch(function(error) {
                        // The browser refused to play without the learner doing something first.
                        finish(reject, {code: error && error.name === 'NotAllowedError' ? 'denied' : 'failed'});
                    });
                }).catch(function(error) {
                    // What the server or the network said is not passed on, only logged.
                    log.debug(error);
                    finish(reject, {code: 'failed'});
                });
            });
        },

        next_question: function() {
            var self = this;
            var stepdata = {
                index: self.index,
                hasgrade: false,
                totalitems: 0,
                correctitems: 0,
                grade: 0,
            };
            var score = self.score;
            if (self.itemdata.gradepolicy === GRADE_USE) {
                var marks = self.itemdata.totalmarks;
                stepdata.hasgrade = true;
                stepdata.totalitems = marks;
                // No score (the learner moved on before finishing) counts as nothing right.
                stepdata.correctitems = score ? Math.round(100 * marks * score.earned / score.possible) / 100 : 0;
                stepdata.grade = score ? Math.round(100 * score.earned / score.possible) : 0;
            }
            if (score && self.itemdata.gradepolicy !== 0) {
                stepdata.widgetscore = {earned: score.earned, possible: score.possible};
            }
            // The details of the result, if the lesson takes them. The server cleans them again when they are posted.
            if (self.details && self.itemdata.detailsavailable) {
                stepdata.widgetdetails = self.details;
            }
            // Stop the widget's speech and forget it before the lesson moves on. A recording in progress is stopped.
            if (self.widget) {
                self.widget.destroy();
                self.widget = null;
            }
            if (self.listener) {
                self.listener.destroy();
            }
            self.quizhelper.do_next(stepdata);
        }
    };
});
