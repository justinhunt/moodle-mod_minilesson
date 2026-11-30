define(['jquery', 'core/log', 'core/notification', 'core/str'], function ($, log, notification, str) {
    "use strict"; // jshint ;_;

    /*
    This file contains functions for media prompts on the mform
     */

    log.debug('MiniLesson mediaprompts: initialising');

    return {

        controls: {},
        strings: {},

        //init the media prompts
        init: function (opts) {
            var that = this;
            this.init_strings();
            this.init_controls();
            this.register_events();

            //init the visibility of the fieldsets
            $.each(opts, function (key, value) {
                log.debug('key: ' + key + ' value: ' + value);
                if (value === 1) {
                    var thefieldset = $('#ml_mediaprompt_panel_' + key);
                    thefieldset.show();
                    //disable the option in the dropdown
                    that.controls.select.find('option[value="' + key + '"]').prop('disabled', true);
                }
            });

            //unselect the media prompts thingy
            that.controls.select.find('option[value="0"]').prop('disabled', true);
            that.controls.select.prop('selectedIndex', 0);
        },

        // Set up strings
        init_strings: function () {
            var that = this;
            str.get_strings([
                { "key": "reallydeletemediaprompt", "component": 'mod_minilesson' },
                { "key": "deletemediaprompt", "component": 'mod_minilesson' },
                { "key": "delete", "component": 'core' },
                { "key": "deletefilesfirst", "component": 'mod_minilesson' },
                { "key": "cleartextfirst", "component": 'mod_minilesson' },
            ]).done(function (s) {
                var i = 0;
                that.strings.reallydeletemediaprompt = s[i++];
                that.strings.deletemediaprompt = s[i++];
                that.strings.delete = s[i++];
                that.strings.deletefilesfirst = s[i++];
                that.strings.cleartextfirst = s[i++];
            });
        },

        //get handles on all the page elements we will refer to
        init_controls: function () {
            //the media prompt select dropdown
            this.controls.select = $('#id_mediaprompts');
            this.controls.selectcontainer = $('#fitem_id_mediaprompts');
        },

        //register events on select and fieldsets etc
        register_events: function () {
            var that = this;
            log.debug("register events");
            //on select change add the fieldset
            this.controls.select.on('change', function () {
                log.debug("changed");
                var mediaprompt = $(this).val();
                var thefieldset = $('#ml_mediaprompt_panel_' + mediaprompt);
                //tinymce breaks if we move it arround the DOM .. so we dont insertAfter for textarea
                if (mediaprompt !== 'addtextarea' && mediaprompt !== 'addreadingpassage') {
                    thefieldset.insertAfter(that.controls.selectcontainer);
                }
                thefieldset.fadeIn(500); //thefieldset.show();

                //disable the option in the dropdown
                that.controls.select.find('option[value="' + mediaprompt + '"]').prop('disabled', true);
                //deselect all options
                that.controls.select.prop('selectedIndex', 0);
            });

            //close the fieldset on button click
            var fieldset_close = $('.ml_mediaprompt_panel button.close');
            fieldset_close.on('click', function () {
                var thefieldset = $(this).closest('fieldset');
                var keyfieldname = thefieldset.data('keyfield');
                //fetch the input of name keyfield nested under thefieldset
                switch (keyfieldname) {
                    case 'itemttsdialog':
                    case 'itemttspassage':
                    case 'itemtts':
                        var keyfield = thefieldset.find("textarea[name='" + keyfieldname + "']");
                        break;
                    case 'itemaudiostory':
                        var keyfield = thefieldset.find("textarea[name='itemaudiofname[text]']");
                        break;
                    default:
                        var keyfield = thefieldset.find("input[name='" + keyfieldname + "']");
                }
                if (keyfieldname === 'itemreadingpassage') {
                    // The passage is an editor, and its glossary goes with it.
                    notification.confirm(
                        that.strings.deletemediaprompt,
                        that.strings.reallydeletemediaprompt + thefieldset.find("legend:first").text() + '?',
                        that.strings.delete,
                        '',
                        function () {
                            that.set_editor_content('itemreadingpassage', '');
                            thefieldset.find("textarea[name='itemreadingpassageglossary']").val('');
                            thefieldset.hide();
                            that.controls.select.find('option[value="addreadingpassage"]').prop('disabled', false);
                        }
                    );
                    return;
                }

                //fetch the legend text
                var legend = thefieldset.find("legend:first").text();

                //function to delete the fieldset .. we may seek confirmation first, or not, depending on if the keyfield has data
                var dodelete = function () {
                    //clear the data
                    if (keyfield) {
                        keyfield.val('');
                        if (keyfield.is(':checkbox')) {
                            keyfield.prop('checked', false);
                        }
                    }
                    //hide the fieldset
                    thefieldset.hide();
                    //re-enable the select option
                    var mediaprompt = thefieldset.data('mediaprompt');
                    that.controls.select.find('option[value="' + mediaprompt + '"]').prop('disabled', false);
                };

                switch (keyfieldname) {
                    case 'itemmedia':
                        //item media is inaccessible, and hard to clear data so we confirm with a specific message
                        notification.confirm(
                            that.strings.deletemediaprompt,
                            that.strings.deletefilesfirst + ' ' + that.strings.reallydeletemediaprompt + legend + '?',
                            that.strings.delete,
                            '',
                            dodelete
                        );
                        break;
                    case 'itemaudiostory':
                        //item media is inaccessible, and hard to clear data so we confirm with a specific message
                        notification.confirm(
                            that.strings.deletemediaprompt,
                            that.strings.deletefilesfirst + ' ' + that.strings.reallydeletemediaprompt + legend + '?',
                            that.strings.delete,
                            '',
                            dodelete
                        );
                        break;
                    case 'itemtextarea':
                        //item text area is hard to check, and hard to clear data so we confirm with a specific message
                        notification.confirm(
                            that.strings.deletemediaprompt,
                            that.strings.cleartextfirst + ' ' + that.strings.reallydeletemediaprompt + legend + '?',
                            that.strings.delete,
                            '',
                            dodelete
                        );
                        break;
                    default:
                        //if we have data confirm deletion, then delete
                        if (keyfield.length > 0 && keyfield.val() != '') {
                            notification.confirm(
                                that.strings.deletemediaprompt,
                                that.strings.reallydeletemediaprompt + legend + '?',
                                that.strings.delete,
                                '',
                                dodelete
                            );
                        } else {
                            dodelete();
                        }
                }

            });

            // Change a text block into a reading passage, keeping its text.
            $('[data-action="ml-converttoreadingpassage"]').on('click', function () {
                var text = that.get_editor_content('itemtextarea');
                var passage = that.get_editor_content('itemreadingpassage');
                var passagefieldset = $('#ml_mediaprompt_panel_addreadingpassage');
                if (!passagefieldset.is(':visible') || $('<div>').html(passage).text().trim() === '') {
                    passage = '';
                }
                that.set_editor_content('itemreadingpassage', passage + text);
                that.set_editor_content('itemtextarea', '');
                $('#ml_mediaprompt_panel_addtextarea').hide();
                that.controls.select.find('option[value="addtextarea"]').prop('disabled', false);
                passagefieldset.show();
                that.controls.select.find('option[value="addreadingpassage"]').prop('disabled', true);
            });
        },

        // The textarea behind one of the form's editors, e.g. 'itemtextarea'.
        get_editor_textarea: function (name) {
            return $("textarea[name='" + name + "_editor[text]']");
        },

        // The TinyMCE editor on a textarea, if that is the editor in use.
        get_tiny_editor: function (textarea) {
            var tiny = window.tinyMCE || window.tinymce;
            if (tiny && textarea.length && textarea.attr('id')) {
                return tiny.get(textarea.attr('id')) || null;
            }
            return null;
        },

        // The HTML in one of the form's editors (TinyMCE, Atto or a plain text area).
        get_editor_content: function (name) {
            var textarea = this.get_editor_textarea(name);
            if (!textarea.length) {
                return '';
            }
            var tinyeditor = this.get_tiny_editor(textarea);
            if (tinyeditor) {
                return tinyeditor.getContent();
            }
            var atto = $(document.getElementById(textarea.attr('id') + 'editable'));
            if (atto.length) {
                return atto.html();
            }
            return textarea.val();
        },

        // Set the HTML in one of the form's editors (TinyMCE, Atto or a plain text area).
        set_editor_content: function (name, html) {
            var textarea = this.get_editor_textarea(name);
            if (!textarea.length) {
                return;
            }
            var tinyeditor = this.get_tiny_editor(textarea);
            if (tinyeditor) {
                tinyeditor.setContent(html);
                tinyeditor.save();
            }
            var atto = $(document.getElementById(textarea.attr('id') + 'editable'));
            if (atto.length) {
                atto.html(html);
            }
            textarea.val(html);
        }

    };//end of return value
});