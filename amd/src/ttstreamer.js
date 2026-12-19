/* eslint-disable no-bitwise */
define(['jquery', 'core/log'], function ($, log) {
    "use strict"; // jshint ;_;
    /*
    This file is the streamer to assembly ai
     */

    log.debug('TT Streamer initialising');

    return {

        speechtoken: null,
        socket: null,
        audiohelper: null,
        earlyaudio: [],
        finals: [],
        //the turns that have been passed on as finished (see handlefinalresponse), by turn index
        turnsdone: {},
        ready: false,
        //true from init() until cancel(): a recording is in progress, so finish() means something. This is not the same
        //as ready, which is only true once the server has begun its session, a little after the socket opens.
        active: false,
        //set when finish() was called before the session began, see finish(). The recorded audio waits in earlyaudio.
        finishwhenready: false,
        waittimer: null,
        //how long finish() waits for a session that has not begun, in ms, before giving up with what it has.
        beginwait: 5000,
        finaltext: '',
        lang: 'en-US',
        //turn_order restarts at zero on each new socket, so shift incoming turns past the previous
        //session's turns rather than letting them overwrite it.
        turnbase: 0,
        //highest turn_order seen on the current socket generation.
        maxturn: -1,
        //set while finish() waits for the server to flush its last turn, see finish().
        onterminated: null,
        //how long finish() waits for the server's Termination message before giving up, in ms.
        terminatetimeout: 3000,
        //the current socket generation: {epoch, turnbase, maxturn}. Each socket keeps its own, so a socket that is
        //still flushing after a token refresh files its last turn under its own numbering.
        generation: null,
        //bumped by init() and cancel(), so a socket still flushing from an earlier recording cannot write into this one.
        epoch: 0,
        //turn slots left free after a generation, for a turn the old socket starts while it is flushing.
        turngap: 5,

        //the AssemblyAI streaming model. It handles all of streaminglanguages below.
        speechmodel: 'universal-3-6-pro',
        //languages the streaming model supports, as AssemblyAI codes
        streaminglanguages: ['af', 'ar', 'yue', 'ca', 'da', 'nl', 'en', 'et', 'fi', 'fr', 'gl', 'de', 'he', 'hi', 'it',
            'ja', 'ko', 'zh', 'mr', 'no', 'nn', 'fa', 'pt', 'ro', 'ru', 'es', 'sv', 'tr', 'ur', 'vi', 'xh', 'zu'],

        //for making multiple instances
        clone: function () {
            return $.extend(true, {}, this);
        },

        init: function (speechtoken, speechregion, theaudiohelper) {
            this.speechtoken = speechtoken;
            this.audiohelper = theaudiohelper;
            this.lang = theaudiohelper.therecorder.lang;
            this.finals = [];
            this.turnsdone = {};
            this.finaltext = '';
            this.turnbase = 0;
            this.maxturn = -1;
            this.generation = null;
            this.epoch++;
            this.active = true;
            this.finishwhenready = false;
            this.preparesocket();
        },

        /*
        * Turn a lesson language (e.g. "no-NO") into the AssemblyAI code for it (e.g. "no").
        * Returns false when the streaming model does not support the language.
         */
        fetchlanguagecode: function (lang) {
            var code = (lang || '').split('-')[0].toLowerCase();
            // Norwegian Bokmal is "no" to AssemblyAI
            if (code === 'nb') {
                code = 'no';
            }
            return this.streaminglanguages.indexOf(code) > -1 ? code : false;
        },

        /*
        * A socket generation is one AssemblyAI session. A token refresh closes the socket and opens a new
        * one, and the new session restarts turn_order at zero. Push turn numbering past whatever the previous
        * generation used, otherwise the incoming turns overwrite it and everything spoken before the refresh
        * is silently lost.
         */
        rollgeneration: function () {
            var previous = this.generation;
            this.generation = {
                epoch: this.epoch,
                //leave a few free turn slots after the previous generation: it may still be flushing, see updatetoken()
                turnbase: previous ? previous.turnbase + previous.maxturn + 1 + this.turngap : 0,
                maxturn: -1
            };
            //the flat fields mirror the current generation, for anything reading them
            this.turnbase = this.generation.turnbase;
            this.maxturn = -1;
            log.debug('TT Streamer new generation. turnbase=' + this.turnbase);
        },

        preparesocket: function () {
            var that = this;

            this.rollgeneration();

            // establish wss with AssemblyAI Universal Streaming at 16000 sample rate
            var basehost = 'wss://streaming.assemblyai.com';
            switch (this.audiohelper.region) {
                case 'frankfurt':
                case 'london':
                case 'dublin':
                    basehost = 'wss://streaming.eu.assemblyai.com';
                    break;
                default:
                    basehost = 'wss://streaming.assemblyai.com';
            }

            var query = 'sample_rate=16000&encoding=pcm_s16le&speech_model=' + this.speechmodel;
            // Steer the model towards the lesson language. With no code it guesses among the languages it knows.
            var langcode = this.fetchlanguagecode(this.lang);
            if (langcode) {
                query += '&language_codes=' + encodeURIComponent(JSON.stringify([langcode]));
            }
            // Words to listen for. Left empty on purpose: open transcription must transcribe what was said,
            // and key terms would pull it towards the expected text (guided). Ready for guided use later.
            var keyterms = [];
            if (keyterms.length > 0) {
                query += '&keyterms_prompt=' + encodeURIComponent(JSON.stringify(keyterms));
            }
            query += '&token=' + this.speechtoken;
            var url = `${basehost}/v3/ws?${query}`;
            this.ready = false;
            this.socket = new WebSocket(url);
            log.debug('TT Streamer socket prepared');


            // handle incoming messages which contain the transcription
            //These handlers must only act on their own socket and generation. After a token refresh the old socket
            //is still open for a moment, flushing its last turn, while the new one is already in place.
            var thissocket = this.socket;
            var thisgeneration = this.generation;

            this.socket.onmessage = function (message) {
                try {
                    const payload = JSON.parse(message.data);
                    const eventType = payload.type || payload.message_type;
                    log.debug('TT Streamer message type: ' + eventType);
                    switch (eventType) {
                        //case 'session.created':
                        case 'Begin':
                            that.handlesessioncreated();
                            break;

                        case 'Turn':
                            //a socket still flushing from an earlier recording has nothing to add to this one
                            if (thisgeneration.epoch === that.epoch) {
                                that.handlefinalresponse(payload, thisgeneration);
                            }
                            break;
                        case 'Termination':
                            //the server has sent everything it is going to send, see finish()
                            if (that.socket === thissocket && that.onterminated) {
                                that.onterminated();
                            }
                            break;

                        default:
                            break;
                    }
                } catch (error) {
                    log.debug(`\nError handling message: ${error}`);
                    log.debug(`Message data: ${message}`);
                }
            };

            this.socket.onopen = () => {
                log.debug('TT Streamer socket opened');
                //note: we deliberately do NOT clear finals/finaltext here. On a token refresh this fires
                //again mid recording, and clearing would discard everything captured so far. init() resets.
                that.audiohelper.onSocketReady('fromsocketopen');
            };

            //Clearing that.socket from an old socket's close event would silently stop everything after a refresh
            //from being transcribed, hence the checks.
            this.socket.onerror = (event) => {
                log.debug(event);
                if (that.socket === thissocket) {
                    that.doclosesocket();
                    if (that.onterminated) {
                        that.onterminated();
                    }
                    that.resumefinish();
                }
            };

            this.socket.onclose = (event) => {
                log.debug(event);
                if (that.socket === thissocket) {
                    that.socket = null;
                    if (that.onterminated) {
                        that.onterminated();
                    }
                    that.resumefinish();
                }
            };
        },

        /*
        * Move to a new socket with a fresh token. The old socket is asked to Terminate but left open, so the server
        * can still send the turn that was in progress: closing it straight away lost the end of whatever the student
        * was saying at the moment of the refresh. New audio goes to the new socket, buffered until its session begins.
         */
        updatetoken: function (newtoken) {
            var that = this;
            var oldsocket = that.socket;
            that.socket = null;
            if (oldsocket) {
                if (oldsocket.readyState === WebSocket.OPEN) {
                    try {
                        oldsocket.send(JSON.stringify({type: 'Terminate'}));
                    } catch (error) {
                        log.debug('TT Streamer could not Terminate the old socket: ' + error);
                    }
                    //the server closes it after its Termination message, but do not rely on that
                    setTimeout(function () {
                        if (oldsocket.readyState === WebSocket.OPEN || oldsocket.readyState === WebSocket.CONNECTING) {
                            oldsocket.close();
                        }
                    }, that.terminatetimeout);
                } else {
                    try {
                        oldsocket.close();
                    } catch (error) {
                        log.debug('TT Streamer could not close the old socket: ' + error);
                    }
                }
            }
            that.speechtoken = newtoken;
            that.preparesocket();
        },

        audioprocess: function (stereodata) {
            var int16data = this.convertflattoint16(stereodata[0]);

            //this would be an event that occurs after recorder has stopped or before we are ready
            //session opening can be slower than socket opening, so store audio data until session is open
            if (this.ready === undefined || !this.ready) {
                log.debug('TT Streamer storing audio');
                this.earlyaudio.push(int16data);

                //session opened after we collected audio data, send earlyaudio first
            } else if (this.earlyaudio.length > 0) {
                for (var i = 0; i < this.earlyaudio.length; i++) {
                    this.sendaudio(this.earlyaudio[i]);
                }
                //clear earlyaudio and send the audio we just got
                this.earlyaudio = [];
                this.sendaudio(int16data);
            } else {
                //just send the audio we got
                // log.debug('TT Streamer sending current audiodata');
                this.sendaudio(int16data);
            }
        },

        convertflattoint16: function (monoaudiodata) {

            //convert to 16 bit pcm
            var tempbuffer = [];
            for (let i = 0; i < monoaudiodata.length; i++) {
                const sample = Math.max(-1, Math.min(1, monoaudiodata[i]));
                const intSample = sample < 0 ? sample * 0x8000 : sample * 0x7fff;
                tempbuffer.push(intSample & 0xff);
                tempbuffer.push((intSample >> 8) & 0xff);
            }
            return new Uint8Array(tempbuffer);
        },

        sendaudio: function (audiodata) {
            var that = this;
            //Send it off !! (but never after we have told the server we are finished)
            if (that.socket && that.socket.readyState === WebSocket.OPEN && !that.onterminated) {
                that.socket.send(audiodata);
            }
        },

        finish: function () {
            var that = this;

            //no recording in progress: this is a late call after cancel(), or after the result was delivered. Ignore it.
            if (!this.active) {
                return;
            }
            //already finishing
            if (this.onterminated || this.finishwhenready) {
                return;
            }

            //The recording was stopped before the server began its session (a slow connection, or a token refresh that
            //opened a new socket). Giving up here left the recorder waiting for a result for ever. The audio is held in
            //earlyaudio and goes out when the session begins, so wait for that, up to beginwait. resumefinish() carries on
            //when the session begins, or when the socket fails or closes first.
            if (!this.ready && this.socket && [WebSocket.CONNECTING, WebSocket.OPEN].includes(this.socket.readyState)) {
                log.debug('TT Streamer waiting for the session to begin before finishing');
                this.finishwhenready = true;
                this.waittimer = setTimeout(function () {
                    log.debug('TT Streamer gave up waiting for the session to begin');
                    //closing the socket leaves nothing to wait for, so finish() delivers what it has
                    that.doclosesocket();
                    that.resumefinish();
                }, this.beginwait);
                return;
            }
            log.debug('committing universal response');

            //Terminate asks the server to flush the turn in progress, which arrives after it, followed by a Termination
            //message. Closing the socket straight away (as we used to) threw that last turn away, so a student who
            //stopped right after speaking lost their last words. So we wait for Termination, the socket closing, or a
            //timeout, whichever comes first, and only then build the transcript.
            var timer = null;
            var complete = function () {
                if (that.onterminated !== complete) {
                    return;
                }
                that.onterminated = null;
                clearTimeout(timer);
                var finaltranscript = that.buildtranscript();
                log.debug('sending final speech capture event');
                that.audiohelper.onfinalspeechcapture(finaltranscript);
                that.cleanup();
            };
            this.onterminated = complete;

            if (this.socket && this.socket.readyState === WebSocket.OPEN) {
                log.debug('sending Terminate and waiting for the last turn');
                this.socket.send(JSON.stringify({type: 'Terminate'}));
                timer = setTimeout(complete, this.terminatetimeout);
            } else {
                complete();
            }
        },

        /*
        * Carry on with a finish() that was waiting for the session to begin: the session has begun, or the socket
        * failed or closed (or the wait ran out), so there is nothing more to wait for.
         */
        resumefinish: function () {
            if (!this.finishwhenready) {
                return;
            }
            this.finishwhenready = false;
            clearTimeout(this.waittimer);
            this.waittimer = null;
            this.finish();
        },

        cancel: function () {
            //a pending finish() must not deliver a transcript after we have been cancelled
            this.active = false;
            this.finishwhenready = false;
            clearTimeout(this.waittimer);
            this.waittimer = null;
            this.onterminated = null;
            this.epoch++;
            this.ready = false;
            this.earlyaudio = [];
            this.finals = [];
            this.turnsdone = {};
            this.finaltext = '';
            if (this.socket) {
                this.doclosesocket();
            }
        },

        cleanup: function () {
            this.cancel();
        },

        doclosesocket: function () {
              var that = this;
             // Close WebSocket connection if it's open
            if (that.socket && [WebSocket.OPEN, WebSocket.CONNECTING].includes(that.socket.readyState)) {
                try {
                    // Send termination message if possible
                    if (that.socket.readyState === WebSocket.OPEN) {
                        const terminateMessage = { type: "Terminate" };
                        log.debug(
                            `Sending termination message: ${JSON.stringify(terminateMessage)}`
                        );
                        that.socket.send(JSON.stringify(terminateMessage));
                    }
                    that.socket.close();
                } catch (error) {
                    log.error(`Error closing WebSocket: ${error}`);
                }
                that.socket = null;
            }
        },

        handlesessioncreated: function () {
            log.debug('TT Streamer session created');
            this.ready = true;
            if (this.earlyaudio.length > 0) {
                for (var i = 0; i < this.earlyaudio.length; i++) {
                    this.sendaudio(this.earlyaudio[i]);
                }
                this.earlyaudio = [];
            }
            this.audiohelper.onSocketReady('fromsessioncreated');
            //the recording was stopped before the session began, and finish() has been waiting for this
            this.resumefinish();
        },


        handlefinalresponse: function (payload, generation) {
            var that = this;
            var thistranscript = payload.transcript || "";
            generation = generation || that.generation;

            //turn_order is per session, so shift it past any earlier socket generation
            var turnorder = payload.turn_order || 0;
            if (turnorder > generation.maxturn) {
                generation.maxturn = turnorder;
                if (generation === that.generation) {
                    that.maxturn = turnorder;
                }
            }
            var turnindex = generation.turnbase + turnorder;

             //process finals
            that.finals[turnindex] = thistranscript;
            that.finaltext = this.buildtranscript();
            //the interim callback expects the cumulative transcript, not just this turn's text
            that.audiohelper.oninterimspeechcapture(that.finaltext);
            log.debug('TT Streamer final transcript update (turn ' + turnindex + '): ' + thistranscript);

            //The words so far in a turn can still change until the service says the turn is over (a word it had
            //guessed can be corrected), so an item that wants what was said as it is said waits for that, once per turn.
            if (payload.end_of_turn && thistranscript.trim() !== '' && !that.turnsdone[turnindex]) {
                that.turnsdone[turnindex] = true;
                that.audiohelper.onturncapture(thistranscript);
            }
        },




        buildtranscript: function () {
            var combined = '';
            for (var i = 0; i < this.finals.length; i++) {
                var text = this.finals[i];
                if (text) {
                    combined += (combined ? ' ' : '') + text;
                }
            }
            return combined.trim();
        }

    };//end of return value

});