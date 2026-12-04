define(
    ['jquery', 'core/log', 'mod_minilesson/definitions', 'core/ajax', 'core/notification'],
    function (
        $,
        log,
        def,
        Ajax,
        notification
    ) {
        "use strict"; // jshint ;_;

        /*
        This file is to manage the quiz stage
         */

        log.debug('MiniLesson Quiz helper: initialising');

        return {

            //original spliton_regexp: new RegExp(/([,.!?:;" ])/, 'g'),
            // V2 spliton_regexp new RegExp(/([!"# ¡¿$%&'()。「」、*+,-.\/:;<=>?@[\]^_`{|}~])/, 'g'),
            //v3 we removed the apostrophe because it was not counting words correcting in listen and speak
            spliton_regexp: new RegExp(/([!"# ¡¿$%&()。「」、*+,-.\/:;<=>?@[\]^_`{|}~])/, 'g'),
            //nopunc is diff to split on because it does not match on spaces
            nopunc_regexp: new RegExp(/[!"#¡¿$%&'()。「」、*+,-.\/:;<=>?@[\]^_`{|}~]/, 'g'),
            nonspaces_regexp: new RegExp(/[^ ]/, 'g'),
            autoplaydelay: 800,

            controls: {},
            submitbuttonclass: 'mod_minilesson_quizsubmitbutton',
            stepresults: [],
            loadpromises: [],
            // When retrying one item from the finish page: its position in the lesson. Else -1.
            retryindex: -1,

            init: function (quizcontainer, activitydata, cmid, attemptid, polly) {
                this.quizdata = activitydata.quizdata;
                this.region = activitydata.region;
                this.ttslanguage = activitydata.ttslanguage;
                this.controls.quizcontainer = quizcontainer;
                this.attemptid = attemptid;
                this.courseurl = activitydata.courseurl;
                this.cmid = cmid;
                this.reattempturl = decodeURIComponent(activitydata.reattempturl).replace(/&amp;/g, "&");
                this.activityurl = decodeURIComponent(activitydata.activityurl).replace(/&amp;/g, "&");
                this.backtocourse = activitydata.backtocourse;
                this.stt_guided = activitydata.stt_guided;
                this.wwwroot = activitydata.wwwroot;
                this.useanimatecss = activitydata.useanimatecss;
                this.showitemreview = activitydata.showitemreview;
                this.stepresults = activitydata.stepresults;
                if (typeof activitydata.retryindex === 'number') {
                    this.retryindex = activitydata.retryindex;
                }
                // The lowest score for 1 to 5 stars (site setting), so items rate scores as the results page does.
                if (Array.isArray(activitydata.starthresholds) && activitydata.starthresholds.length === 5) {
                    this.starthresholds = activitydata.starthresholds;
                }

                this.prepare_html();
                this.init_questions(this.quizdata, polly);
                this.register_events();
                this.start_quiz();
            },

            prepare_html: function () {

                // this.controls.quizcontainer.append(submitbutton);
                this.controls.quizfinished = $("#mod_minilesson_quiz_finished");

            },

            init_questions: function (quizdata, polly) {
                var dd = this;
                $.each(quizdata, function (index, item) {
                    dd.loadpromises.push(new Promise(resolve => require(
                        [`${def.get_sub_component(item.type)}/itemtype`],
                        module => {
                            resolve(module.clone().init(index, item, dd, polly));
                        })
                    )
                    );
                });

                // TTS in question headers.
                $("audio.mod_minilesson_itemttsaudio").each(function () {
                    var that = this;
                    // if the URL is set (it should be set) continue.
                    if ($(that).attr('src')) {
                        return;
                    }
                    // If it is not set, fetch it now.
                    polly.fetch_polly_url(
                        $(this).data('text'),
                        $(this).data('ttsoption'),
                        $(this).data('voice')
                    ).then(function (audiourl) {
                        $(that).attr("src", audiourl);
                    });
                });

            },

            register_events: function () {
                $('.' + this.submitbuttonclass).on('click', function () {
                    //do something
                });
            },
            render_quiz_progress: function (current, total) {
                var array = [];
                for (var i = 0; i < total; i++) {
                    array.push(i);
                }

                if (total <= 1) {
                    $(".minilesson_quiz_progress").hide();
                    return;
                }

                if (total < 6) {
                    var slice = array.slice(0, 5);
                    var slicelength = slice.length > 1 ? (slice.length - 1) : slice.length;
                    var itemWidth = 100 / slicelength;
                    var innerclass, innerhtml, html = "";
                    slice.forEach(function (i) {
                        innerclass = i < current ? "minilesson_quiz_progress_completed" : "minilesson_quiz_progress_incompleted";
                        innerhtml = (i !== (slice.length - 1)) ?
                            "<div class='" + innerclass + "' style='width: " + itemWidth + "%; '></div>" : "";
                        if (i === current) {
                            html += "<div class='minilesson_quiz_progress_current'>";
                        }
                        html += "<div class='minilesson_quiz_progress_item " +
                            (i === current ? 'minilesson_quiz_progress_item_current' : '') + " " +
                            (i < current ? 'minilesson_quiz_progress_item_completed' : '') + "'>" +
                            (i < current ? '<i class="fa fa-check"></i>' : i + 1) + "</div>";
                        if (i === current) {
                            html += "</div>";
                        }
                        html += innerhtml;
                    });
                } else {
                    if (current > total - 6) {
                        var slice = array.slice(total - 5, total - 1);
                    } else {
                        var slice = array.slice(current, current + 4);
                    }
                    var slicelength = slice.length > 1 ? (slice.length - 1) : slice.length;
                    var itemWidth = 100 / slicelength;
                    var html = "", innerhtml, innerclass;
                    var lastvalue = slice[slice.length - 1];
                    slice.forEach(function (i) {
                        if (i === current) {
                            html += "<div class='minilesson_quiz_progress_current'>";
                        }
                        html += "<div class='minilesson_quiz_progress_item " +
                            (i === current ? 'minilesson_quiz_progress_item_current' : '') + " " +
                            (i < current ? 'minilesson_quiz_progress_item_completed' : '') + "'>" +
                            (i < current ? '<i class="fa fa-check"></i>' : i + 1) + "</div>";
                        innerclass = (i === lastvalue && i < total - 2) ? "minilesson_quiz_progress_dashedline" :
                            i < current ? "minilesson_quiz_progress_completed" : "minilesson_quiz_progress_incompleted";
                        innerhtml = "<div class='" + innerclass + "' style='width: " + itemWidth + "%; '></div>";
                        if (i === current) {
                            html += "</div>";
                        }
                        html += innerhtml;
                    });
                    //end marker
                    html += "<div class='minilesson_quiz_progress_finalitem'>" + (total) + "</div>";
                }

                html += "";
                $(".minilesson_quiz_progress").html(html);

            },

            /**
             * Switch the lesson's last item's next button between "Next Page" and "Finish".
             * Item types with a results page of their own call this when they show it, because
             * only on the results page does the button finish the lesson. Other items ignore it.
             *
             * @param {number} index The item's index in the lesson
             * @param {boolean} finish True to show "Finish", false to go back to "Next Page"
             */
            set_finish_label: function (index, finish) {
                var item = this.quizdata[index];
                if (!item || !item.finishonresults) {
                    return;
                }
                var $button = $("#" + item.uniqueid + "_container .minilesson_nextbutton");
                $button.find('[data-label="next"]').prop('hidden', finish);
                $button.find('[data-label="finish"]').prop('hidden', !finish);
            },

            do_next: function (stepdata) {
                var dd = this;
                //get current question
                var currentquizdataindex = stepdata.index;
                var currentitem = this.quizdata[currentquizdataindex];
                //in preview mode do no do_next
                if (currentitem.preview === true) {
                    return;
                }

                // Post the grade. The save runs in the background, so keep its promise.
                var saved = dd.report_step_grade(stepdata);

                //show next question or End Screen
                if (dd.quizdata.length > currentquizdataindex + 1) {
                    // we want to hide current question - before show new one
                    var theoldquestion = $("#" + currentitem.uniqueid + "_container");
                    theoldquestion.hide();

                    var nextindex = currentquizdataindex + 1;
                    var nextitem = dd.quizdata[nextindex];
                    //show the question

                    dd.showStep($("#" + nextitem.uniqueid + "_container"), nextindex);
                } else {
                    // Reload to show the finish page, but only once the last step is saved.
                    // Leaving earlier can cancel the save, or load the page before the step is stored.
                    var $nextbuttons = $(".minilesson_nextbutton");
                    $nextbuttons.prop("disabled", true);
                    saved.then(function () {
                        window.location.href = dd.activityurl;
                        return true;
                    }).catch(function (ex) {
                        // Not saved. Stay on the item so the learner can press the button again.
                        $nextbuttons.prop("disabled", false);
                        notification.exception(ex);
                    });

                    return;

                    //no longer do this
                    /*
                  var results = dd.stepresults.filter(function(e){return e.hasgrade;});
                  var correctitems = 0;
                  var totalitems = 0;
                  results.forEach(function(result,i){
                    result.index=i+1;
                    result.title=dd.quizdata[i].title;
                    correctitems += result.correctitems;
                    totalitems += result.totalitems;
                  });
                  var totalpercent = Math.round((correctitems/totalitems)*100);
                  console.log(results,correctitems,totalitems,totalpercent);
                  var finishedparams ={results:results,total:totalpercent, courseurl: this.courseurl};
                  if(this.reattempturl!=''){finishedparams.reattempturl = this.reattempturl;}
                  if(this.backtocourse!=''){finishedparams.backtocourse = true;}
                  templates.render('mod_minilesson/quizfinished',finishedparams).then(
                    function(html,js){
                    dd.controls.quizfinished.html(html);
                    dd.controls.quizfinished.show();
                    templates.runTemplateJS(js);
                    }
                  );
                  */
                }//end of if has more questions

                this.render_quiz_progress(stepdata.index + 1, this.quizdata.length);

                //we want to destroy the old question in the DOM also because iframe/media content might be playing
                theoldquestion.remove();

            },

            report_step_grade: function (stepdata) {
                var dd = this;

                // The step reported is a copy, so the item's own step data is not changed.
                var step = $.extend({}, stepdata);
                // Record which item the step is for, so a retry can tell if the lesson changed since.
                var item = this.quizdata[stepdata.index];
                if (item && !step.lessonitemid) {
                    step.lessonitemid = item.id;
                }
                // A retried item runs on its own, as item 0. Its result belongs at its place in the lesson.
                if (this.retryindex >= 0) {
                    step.index = this.retryindex;
                }

                // Store results locally. A step sent again (after a failed save) replaces the earlier one.
                this.stepresults = this.stepresults.filter(function (e) {
                    return e.index !== step.index;
                });
                this.stepresults.push(step);

                // Push results to the server. Try once more if it fails, as mobile connections drop requests.
                var send = function () {
                    return Ajax.call([{
                        methodname: 'mod_minilesson_report_step_grade',
                        args: {
                            cmid: dd.cmid,
                            step: JSON.stringify(step),
                        },
                    }])[0];
                };
                return new Promise(function (resolve, reject) {
                    var done = function (ret) {
                        if (ret) {
                            resolve(ret);
                        } else {
                            reject(new Error('report_step_grade: the step was not saved'));
                        }
                    };
                    send().then(done).catch(function () {
                        log.debug("report_step_grade failed, trying again");
                        send().then(done).catch(reject);
                    });
                });

            },

            showStep: function ($container, index = 0) {
                $container.show();
                $container.on('showElement', () => {
                    $container.find('[data-region="activity-wrapper"]').show();
                    $container.find('[data-region="splashscreen"]').hide();
                    //autoplay audio if we need to
                    var ttsquestionplayer = $("#" + this.quizdata[index].uniqueid + "_container audio.mod_minilesson_itemttsaudio");
                    if (ttsquestionplayer.data('autoplay') == "1") {
                        var that = this;
                        setTimeout(function () {
                            ttsquestionplayer[0].play();
                        }, that.autoplaydelay);
                    }
                });
                this.render_quiz_progress(index, this.quizdata.length);
                const $splashscreen = $container.find('[data-region="splashscreen"]');
                if ($splashscreen.length > 0) {
                    $splashscreen.show();
                    $splashscreen.on('click', '[data-action="startmodule"]', () => $container.trigger("showElement"));
                    return;
                }
                Promise.allSettled(this.loadpromises).then(() => $container.trigger("showElement"));
            },

            start_quiz: function () {
                var resumeindex = this.stepresults.length;
                const quizlength = this.quizdata.length;

                // If an item had been removed shortening the lesson, we start from the beginning
                if (resumeindex >= quizlength) {
                    resumeindex = 0;
                }

                const $container = $("#" + this.quizdata[resumeindex].uniqueid + "_container");
                this.showStep($container, resumeindex);

            },

            //this function is overridden by the calling class
            onSubmit: function () {
                alert('quiz submitted. Override this');
            },

            mobile_user: function () {

                if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
                    return true;
                } else {
                    return false;
                }
            },

            chrome_user: function () {
                if (/Chrome/i.test(navigator.userAgent)) {
                    return true;
                } else {
                    return false;
                }
            },

            //this will always be true these days
            use_ttrecorder: function () {
                return true;
            },
            is_stt_guided: function () {
                return this.stt_guided;
            },

            //count words
            count_words: function (transcript) {
                return transcript.trim().split(/\s+/).filter(function (word) {
                    return word.length > 0;
                }).length;
            },

            //text comparison functions follow===============

            // The lowest score for 1, 2, 3, 4 and 5 stars. Replaced by the site setting in init().
            starthresholds: [1, 19, 39, 59, 79],

            /**
             * The number of stars (0-5) for a score, from the site's star rating setting.
             * The results page uses the same setting (\mod_minilesson\starrating::count()).
             *
             * @param {number} score The score, 0-100
             * @returns {number} 0 to 5
             */
            starCount: function (score) {
                score = Number(score);
                if (isNaN(score)) {
                    score = 0;
                }
                var stars = 0;
                this.starthresholds.forEach(function (minimum, index) {
                    if (score >= minimum) {
                        stars = index + 1;
                    }
                });
                return stars;
            },

            /**
             * The number of stars (0-5) for a score that is checked against a pass mark, such as one
             * spoken sentence. Reaching the pass mark gives 5 stars. Scores below it are shared out
             * evenly over 0 to 4 stars.
             *
             * @param {number} score The score, 0-100
             * @param {number} passmark The pass mark, 1-100
             * @returns {number} 0 to 5
             */
            passStarCount: function (score, passmark) {
                score = Number(score);
                passmark = Number(passmark);
                if (isNaN(score) || score <= 0) {
                    return 0;
                }
                if (isNaN(passmark) || passmark <= 0 || score >= passmark) {
                    return 5;
                }
                return Math.min(4, Math.floor((score / passmark) * 5));
            },

            similarity: function (s1, s2) {
                //we remove spaces because JP transcript and passage might be different. And who cares about spaces anyway?
                s1 = s1.replace(/\s+/g, '');
                s2 = s2.replace(/\s+/g, '');

                var longer = s1;
                var shorter = s2;
                if (s1.length < s2.length) {
                    longer = s2;
                    shorter = s1;
                }
                var longerLength = longer.length;
                if (longerLength === 0) {
                    return 100;
                }
                return 100 * ((longerLength - this.editDistance(longer, shorter)) / parseFloat(longerLength));
            },
            editDistance: function (s1, s2) {
                s1 = s1.toLowerCase();
                s2 = s2.toLowerCase();

                var costs = [];
                for (var i = 0; i <= s1.length; i++) {
                    var lastValue = i;
                    for (var j = 0; j <= s2.length; j++) {
                        if (i === 0) {
                            costs[j] = j;
                        } else {
                            if (j > 0) {
                                var newValue = costs[j - 1];
                                if (s1.charAt(i - 1) !== s2.charAt(j - 1)) {
                                    newValue = Math.min(
                                        Math.min(newValue, lastValue),
                                        costs[j]
                                    ) + 1;
                                }
                                costs[j - 1] = lastValue;
                                lastValue = newValue;
                            }
                        }
                    }
                    if (i > 0) {
                        costs[s2.length] = lastValue;
                    }
                }
                return costs[s2.length];
            },

            cleanText: function (text) {
                var lowertext = text.toLowerCase();
                var punctuationless = lowertext.replace(this.nopunc_regexp, "");
                var ret = punctuationless.replace(/\s+/g, " ").trim();
                return ret;
            },

            //this will return the promise, the result of which is an integer 100 being perfect match, 0 being no match
            checkByPhonetic: function (passage, transcript, passagephonetic, language) {
                return Ajax.call([{
                    methodname: 'mod_minilesson_check_by_phonetic',
                    args: {
                        'spoken': transcript,
                        'correct': passage,
                        'language': language,
                        'phonetic': passagephonetic,
                        'region': this.region,
                        'cmid': this.cmid
                    },
                    async: false
                }])[0];

            },

            comparePassageToTranscript: function (passage, transcript, passagephonetic, language, alternatives = "") {
                return Ajax.call([{
                    methodname: 'mod_minilesson_compare_passage_to_transcript',
                    args: {
                        passage: passage,
                        transcript: transcript,
                        alternatives: alternatives,
                        phonetic: passagephonetic,
                        language: language,
                        region: this.region,
                        cmid: this.cmid
                    },
                    async: false
                }])[0];
            },

            //this will return the promise, the result of which is an object containing marks, corrections and feedback
            evaluateTranscript: function (transcript, itemid) {
                return Ajax.call([{
                    methodname: 'mod_minilesson_evaluate_transcript',
                    args: {
                        'transcript': transcript,
                        'itemid': itemid,
                        'cmid': this.cmid
                    },
                    async: false
                }])[0];
            },

        }; //end of return value
    }
);
