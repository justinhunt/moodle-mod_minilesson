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
 * The reading passage media prompt: a passage in a box that scrolls and that the student can make
 * taller or shorter, with glossary words that show their definition in a popup when tapped.
 *
 * The markup is templates/readingpassage.mustache.
 *
 * @module     mod_minilesson/readingpassage
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    "use strict";

    /** @var {number} How far an arrow key moves the bottom edge of the box, in pixels. */
    var KEYSTEP = 20;

    /** @var {number} The most of the window's height the box can be dragged to. */
    var MAXVIEWPORT = 0.9;

    /** @var {number} Two taps on the bar within this many milliseconds are a double tap. */
    var DOUBLETAP = 350;

    /** @var {string} Text inside these elements is never marked as a glossary word. */
    var SKIPSELECTOR = 'a, button, script, style, textarea, select, .ml_rp_gloss';

    /**
     * Escape a string for use in a regular expression.
     *
     * @param {string} text
     * @returns {string}
     */
    var escape = function(text) {
        return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    };

    /**
     * Unicode NFC, where the browser can do it, so a letter typed as one character matches the same
     * letter typed as a base letter and an accent.
     *
     * @param {string} text
     * @returns {string}
     */
    var nfc = function(text) {
        return text.normalize ? text.normalize('NFC') : text;
    };

    /**
     * Make a function that lower-cases text by the rules of the passage's language (Turkish has a dotted
     * and a dotless i, for one).
     *
     * @param {string} lang the language of the passage, e.g. tr-TR
     * @returns {function}
     */
    var makelower = function(lang) {
        try {
            'I'.toLocaleLowerCase(lang || undefined);
        } catch (e) {
            lang = undefined;
        }
        return function(text) {
            return text.toLocaleLowerCase(lang || undefined);
        };
    };

    /**
     * The pattern for one term: any run of spaces matches any other, and a straight apostrophe matches
     * a curly one, since authors and passages often differ in both.
     *
     * @param {string} term the term, already lower case
     * @returns {string}
     */
    var termpattern = function(term) {
        return term.trim().split(/\s+/).map(function(part) {
            return escape(part).replace(/['’]/g, "['’]");
        }).join('\\s+');
    };

    /**
     * Wrap every glossary word in the passage's text in a button.
     *
     * A word is found by its exact spelling, ignoring case. In a language with spaces it must stand alone
     * ("car" is not found in "card"); the letter before it is matched in group 1, as not every browser
     * has lookbehind. Longer terms are tried first, so a phrase wins over a word inside it.
     *
     * @param {HTMLElement} root the passage
     * @param {Array} glossary entries {term, definition, forms, dir}
     * @param {object} options nospaces, markall, lang
     * @returns {number} how many words were marked
     */
    var markwords = function(root, glossary, options) {
        var lower = makelower(options.lang);
        var keyof = function(text) {
            return lower(nfc(text)).trim().replace(/\s+/g, ' ').replace(/’/g, "'");
        };

        // Every spelling that shows an entry: its term and its other forms. The first entry to list a
        // spelling keeps it.
        var bykey = {};
        var spellings = [];
        glossary.forEach(function(entry, index) {
            [entry.term].concat(entry.forms || []).forEach(function(spelling) {
                var key = keyof(String(spelling || ''));
                if (key !== '' && bykey[key] === undefined) {
                    bykey[key] = index;
                    spellings.push(key);
                }
            });
        });
        if (spellings.length === 0) {
            return 0;
        }
        spellings.sort(function(a, b) {
            return b.length - a.length;
        });
        var alternatives = '(' + spellings.map(termpattern).join('|') + ')';
        var regex;
        try {
            regex = options.nospaces
                ? new RegExp('()' + alternatives, 'giu')
                : new RegExp('(^|[^\\p{L}\\p{N}\\p{M}])' + alternatives + '(?![\\p{L}\\p{N}\\p{M}])', 'giu');
        } catch (e) {
            // A browser too old for Unicode property escapes: the passage is shown without the glossary.
            return 0;
        }

        // Collect the text nodes first: wrapping words changes the tree being walked.
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
        var nodes = [];
        while (walker.nextNode()) {
            var parent = walker.currentNode.parentNode;
            if (parent && parent.closest && !parent.closest(SKIPSELECTOR)) {
                nodes.push(walker.currentNode);
            }
        }

        var marked = 0;
        var seen = {};
        nodes.forEach(function(node) {
            var text = nfc(node.nodeValue);
            // The words are looked for in the lower-cased text. In the rare case that lower-casing changes
            // the length of the text, positions would not line up, so the text is searched as written (the
            // search ignores case anyway, only less exactly).
            var haystack = lower(text);
            if (haystack.length !== text.length) {
                haystack = text;
            }
            regex.lastIndex = 0;
            var match;
            var last = 0;
            var fragment = null;
            while ((match = regex.exec(haystack)) !== null) {
                var start = match.index + match[1].length;
                var length = match[2].length;
                if (length === 0) {
                    regex.lastIndex++;
                    continue;
                }
                var index = bykey[keyof(match[2])];
                if (index === undefined || (!options.markall && seen[index])) {
                    continue;
                }
                seen[index] = true;
                fragment = fragment || document.createDocumentFragment();
                fragment.appendChild(document.createTextNode(text.slice(last, start)));
                var word = document.createElement('button');
                word.type = 'button';
                word.className = 'ml_rp_gloss';
                word.setAttribute('aria-haspopup', 'dialog');
                word.setAttribute('aria-expanded', 'false');
                word.setAttribute('data-glossindex', index);
                // The word keeps the casing it has in the passage.
                word.textContent = text.slice(start, start + length);
                fragment.appendChild(word);
                last = start + length;
                marked++;
            }
            if (fragment) {
                fragment.appendChild(document.createTextNode(text.slice(last)));
                node.parentNode.replaceChild(fragment, node);
            }
        });
        return marked;
    };

    /**
     * The glossary: mark the words, and show a word's entry in a popup when it is tapped.
     *
     * The popup is a child of the page body, so it never changes the size of the passage box or where
     * it is scrolled to, and is not cut off by the box.
     *
     * @param {HTMLElement} root the outer element of the reading passage
     * @param {HTMLElement} scroller the box that scrolls
     * @param {HTMLElement} passage the passage text
     * @param {Array} glossary entries {term, definition, forms, dir}
     */
    var initglossary = function(root, scroller, passage, glossary) {
        var marked = markwords(passage, glossary, {
            nospaces: root.getAttribute('data-nospaces') === '1',
            markall: root.getAttribute('data-markall') !== '0',
            lang: root.getAttribute('data-contentlang'),
        });
        if (marked === 0) {
            var hint = root.querySelector('.ml_rp_hint');
            if (hint) {
                hint.hidden = true;
            }
            return;
        }

        var popup = document.createElement('div');
        popup.className = 'ml_rp_pop';
        popup.id = root.id + '_pop';
        popup.setAttribute('role', 'dialog');
        popup.setAttribute('aria-label', root.getAttribute('data-poplabel') || '');
        popup.setAttribute('tabindex', '-1');
        // The popup is laid out in the direction of the passage, whatever the direction of the page.
        popup.setAttribute('dir', root.getAttribute('data-contentdir') || 'auto');
        popup.hidden = true;

        var closebutton = document.createElement('button');
        closebutton.type = 'button';
        closebutton.className = 'ml_rp_pop_close';
        closebutton.setAttribute('aria-label', root.getAttribute('data-closelabel') || '');
        closebutton.textContent = '×';

        var termel = document.createElement('div');
        termel.className = 'ml_rp_pop_term';
        termel.setAttribute('dir', root.getAttribute('data-contentdir') || 'auto');
        if (root.getAttribute('data-contentlang')) {
            termel.setAttribute('lang', root.getAttribute('data-contentlang'));
        }
        var definitionel = document.createElement('div');
        definitionel.className = 'ml_rp_pop_definition';
        // Kept empty for now: the place for an entry's audio button.
        var extrasel = document.createElement('div');
        extrasel.className = 'ml_rp_pop_extras';

        popup.appendChild(closebutton);
        popup.appendChild(termel);
        popup.appendChild(definitionel);
        popup.appendChild(extrasel);
        document.body.appendChild(popup);

        var current = null;

        /**
         * Close the popup.
         *
         * @param {boolean} refocus put the focus back on the word
         */
        var close = function(refocus) {
            if (!current) {
                return;
            }
            var word = current;
            current = null;
            word.setAttribute('aria-expanded', 'false');
            word.classList.remove('ml_rp_glossopen');
            popup.hidden = true;
            if (refocus && document.body.contains(word)) {
                word.focus({preventScroll: true});
            }
        };

        // Below the word and centred on it, kept inside the window; above the word when there is no
        // room below. The positions are of the page, as the popup is a child of the body.
        var place = function(word) {
            var margin = 8;
            var rects = word.getClientRects();
            var rect = rects.length ? rects[0] : word.getBoundingClientRect();
            var viewwidth = document.documentElement.clientWidth;
            popup.style.maxWidth = Math.min(340, viewwidth - 2 * margin) + 'px';
            popup.style.left = '0px';
            popup.style.top = '0px';
            var width = popup.offsetWidth;
            var height = popup.offsetHeight;
            var left = rect.left + rect.width / 2 - width / 2;
            left = Math.max(margin, Math.min(left, viewwidth - width - margin));
            var top = rect.bottom + 6;
            if (window.innerHeight - rect.bottom < height + margin && rect.top > height + margin) {
                top = rect.top - height - 6;
            }
            popup.style.left = (left + window.pageXOffset) + 'px';
            popup.style.top = (top + window.pageYOffset) + 'px';
        };

        var open = function(word) {
            var entry = glossary[parseInt(word.getAttribute('data-glossindex'), 10)];
            if (!entry) {
                return;
            }
            close(false);
            termel.textContent = entry.term;
            definitionel.textContent = entry.definition;
            definitionel.setAttribute('dir', entry.dir || 'auto');
            popup.hidden = false;
            place(word);
            current = word;
            word.setAttribute('aria-expanded', 'true');
            word.classList.add('ml_rp_glossopen');
            popup.focus({preventScroll: true});
        };

        passage.addEventListener('click', function(e) {
            var word = e.target.closest('.ml_rp_gloss');
            if (!word || !passage.contains(word)) {
                return;
            }
            e.preventDefault();
            if (current === word) {
                close(true);
            } else {
                open(word);
            }
        });
        closebutton.addEventListener('click', function() {
            close(true);
        });
        // A tap anywhere else closes the popup.
        document.addEventListener('click', function(e) {
            if (current && !popup.contains(e.target) && !(e.target.closest && e.target.closest('.ml_rp_gloss'))) {
                close(false);
            }
        });
        document.addEventListener('keydown', function(e) {
            if (current && (e.key === 'Escape' || e.key === 'Esc')) {
                e.stopPropagation();
                close(true);
            }
        }, true);
        // Tabbing out of the popup closes it, and carries on from the word.
        popup.addEventListener('focusout', function(e) {
            if (current && e.relatedTarget && !popup.contains(e.relatedTarget) && e.relatedTarget !== current) {
                close(false);
            }
        });
        popup.addEventListener('keydown', function(e) {
            if (e.key === 'Tab') {
                e.preventDefault();
                close(true);
            }
        });
        // The popup belongs to a place in the passage, so it closes when the passage moves.
        scroller.addEventListener('scroll', function() {
            close(true);
        });
        window.addEventListener('resize', function() {
            close(false);
        });
    };

    /**
     * The box: its starting height, the hint that there is more below, and resizing by the student.
     *
     * @param {HTMLElement} root the outer element of the reading passage
     * @param {HTMLElement} scroller the box that scrolls
     * @param {HTMLElement} passage the passage text
     */
    var initbox = function(root, scroller, passage) {
        var bar = root.querySelector('.ml_rp_bar');
        var grip = root.querySelector('.ml_rp_grip');
        var expandbutton = root.querySelector('.ml_rp_expand');
        var initial = parseInt(root.getAttribute('data-height'), 10) || 0;
        var minheight = parseInt(root.getAttribute('data-minheight'), 10) || 150;
        var auto = initial <= 0 || !bar || !grip;

        // The soft fade at the bottom edge while there is more of the passage below.
        var updatefade = function() {
            var more = scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight > 2;
            root.classList.toggle('ml_rp_more', more);
        };
        scroller.addEventListener('scroll', updatefade);

        if (auto) {
            return;
        }

        var userheight = null; // The height the student set, if they have.
        var expanded = false;
        var ready = false;

        // The height of the box that shows the whole passage.
        var fullheight = function() {
            var style = window.getComputedStyle(scroller);
            var extra = parseFloat(style.paddingTop) + parseFloat(style.paddingBottom)
                + parseFloat(style.borderTopWidth) + parseFloat(style.borderBottomWidth);
            return Math.ceil(passage.offsetHeight + extra);
        };

        var maxheight = function(full) {
            return Math.max(minheight, Math.min(Math.floor(window.innerHeight * MAXVIEWPORT), full));
        };

        var clamp = function(height, full) {
            return Math.max(minheight, Math.min(height, maxheight(full)));
        };

        // Set the box to the height it should have now. A passage shorter than the starting height is
        // not padded: the box fits it, and there is nothing to resize.
        var refresh = function() {
            if (passage.offsetHeight === 0) {
                // Not on screen yet (another item of the lesson is showing).
                return;
            }
            var full = fullheight();
            if (!ready) {
                scroller.style.maxHeight = '';
                ready = true;
            }
            if (full <= initial + 1) {
                scroller.style.height = '';
                bar.hidden = true;
                root.classList.remove('ml_rp_resizable');
                updatefade();
                return;
            }
            var height = expanded ? full : clamp(userheight === null ? initial : userheight, full);
            scroller.style.height = height + 'px';
            bar.hidden = false;
            root.classList.add('ml_rp_resizable');
            grip.setAttribute('aria-valuemin', minheight);
            grip.setAttribute('aria-valuemax', maxheight(full));
            grip.setAttribute('aria-valuenow', Math.round(height));
            expandbutton.setAttribute('aria-pressed', expanded ? 'true' : 'false');
            var icon = expandbutton.querySelector('.fa');
            if (icon) {
                icon.classList.toggle('fa-expand', !expanded);
                icon.classList.toggle('fa-compress', expanded);
            }
            updatefade();
        };

        var setheight = function(height) {
            expanded = false;
            userheight = clamp(height, fullheight());
            refresh();
        };

        var toggleexpand = function() {
            expanded = !expanded;
            refresh();
        };

        // Dragging the bar. Pointer events cover mouse, touch and pen.
        var drag = null;
        var lasttap = 0;
        grip.addEventListener('pointerdown', function(e) {
            if (e.button !== undefined && e.button > 0) {
                return;
            }
            drag = {id: e.pointerId, y: e.clientY, height: scroller.offsetHeight, moved: false};
            if (grip.setPointerCapture) {
                grip.setPointerCapture(e.pointerId);
            }
            root.classList.add('ml_rp_dragging');
            e.preventDefault();
        });
        grip.addEventListener('pointermove', function(e) {
            if (!drag || e.pointerId !== drag.id) {
                return;
            }
            var delta = e.clientY - drag.y;
            if (!drag.moved && Math.abs(delta) < 4) {
                return;
            }
            drag.moved = true;
            setheight(drag.height + delta);
        });
        var enddrag = function(e) {
            if (!drag || e.pointerId !== drag.id) {
                return;
            }
            var moved = drag.moved;
            drag = null;
            root.classList.remove('ml_rp_dragging');
            if (moved || e.type === 'pointercancel') {
                lasttap = 0;
                return;
            }
            // Two taps on the bar show the whole passage, or go back.
            var now = Date.now();
            if (now - lasttap < DOUBLETAP) {
                lasttap = 0;
                toggleexpand();
            } else {
                lasttap = now;
            }
        };
        grip.addEventListener('pointerup', enddrag);
        grip.addEventListener('pointercancel', enddrag);

        grip.addEventListener('keydown', function(e) {
            var height = scroller.offsetHeight;
            switch (e.key) {
                case 'ArrowUp':
                    setheight(height - KEYSTEP);
                    break;
                case 'ArrowDown':
                    setheight(height + KEYSTEP);
                    break;
                case 'Home':
                    setheight(minheight);
                    break;
                case 'End':
                    setheight(maxheight(fullheight()));
                    break;
                case 'Enter':
                    toggleexpand();
                    break;
                default:
                    return;
            }
            e.preventDefault();
        });
        expandbutton.addEventListener('click', toggleexpand);

        // The passage has no height until its item is shown, and its height changes with the width of
        // the page and as pictures in it load.
        if (window.ResizeObserver) {
            new ResizeObserver(refresh).observe(passage);
        }
        window.addEventListener('resize', refresh);
        refresh();
    };

    /**
     * Set up one reading passage.
     *
     * @param {string} uniqid the id of its outer element
     */
    var init = function(uniqid) {
        var root = document.getElementById(uniqid);
        if (!root || root.getAttribute('data-ready') === '1') {
            return;
        }
        root.setAttribute('data-ready', '1');
        var scroller = root.querySelector('.ml_rp_scroll');
        var passage = root.querySelector('.ml_rp_text');
        if (!scroller || !passage) {
            return;
        }

        var glossary = [];
        try {
            glossary = JSON.parse(root.getAttribute('data-glossary') || '[]') || [];
        } catch (e) {
            glossary = [];
        }
        // The words are marked first, as the box is measured with them in place.
        if (glossary.length > 0) {
            initglossary(root, scroller, passage, glossary);
        }
        initbox(root, scroller, passage);
    };

    return {
        init: init,
    };
});
