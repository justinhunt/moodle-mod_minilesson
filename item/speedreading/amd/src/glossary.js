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
 * The speed reading glossary: underline the glossary words in a passage, and show a word's
 * definition in a small popover when it is tapped.
 *
 * @module     minilessonitem_speedreading/glossary
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    "use strict";

    var popcount = 0;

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
     * The pattern for one glossary word: any run of spaces matches any other, and a straight
     * apostrophe matches a curly one, since authors and passages often differ in both.
     *
     * @param {string} term
     * @returns {string}
     */
    var termpattern = function(term) {
        return term.trim().split(/\s+/).map(function(part) {
            return escape(part).replace(/['’]/g, "['’]");
        }).join('\\s+');
    };

    /**
     * Build the regular expression that finds every glossary word. Longer words come first, so a phrase
     * wins over a word inside it. For languages with spaces a word must stand alone ("cat" is not
     * found in "category"); the letter before it is matched in group 1, as not every browser has
     * lookbehind.
     *
     * @param {Array} glossary entries {term, definition, dir}
     * @param {boolean} nospaces the language does not put spaces between words
     * @returns {RegExp}
     */
    var buildregex = function(glossary, nospaces) {
        var terms = glossary.map(function(entry) {
            return entry.term;
        }).sort(function(a, b) {
            return b.length - a.length;
        }).map(termpattern);
        var alternatives = '(' + terms.join('|') + ')';
        if (nospaces) {
            return new RegExp('()' + alternatives, 'giu');
        }
        return new RegExp('(^|[^\\p{L}\\p{N}\\p{M}])' + alternatives + '(?![\\p{L}\\p{N}\\p{M}])', 'giu');
    };

    /**
     * Wrap every glossary word in the passage's text in a tappable span.
     *
     * @param {HTMLElement} root the passage
     * @param {Array} glossary entries {term, definition, dir}
     * @param {boolean} nospaces the language does not put spaces between words
     */
    var markwords = function(root, glossary, nospaces) {
        var bykey = {};
        glossary.forEach(function(entry, index) {
            bykey[entry.term.trim().replace(/\s+/g, ' ').replace(/’/g, "'").toLocaleLowerCase()] = index;
        });
        var keyof = function(text) {
            return text.replace(/\s+/g, ' ').replace(/’/g, "'").toLocaleLowerCase();
        };
        var regex = buildregex(glossary, nospaces);

        // Collect the text nodes first: wrapping words changes the tree being walked.
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
        var nodes = [];
        while (walker.nextNode()) {
            nodes.push(walker.currentNode);
        }
        nodes.forEach(function(node) {
            var text = node.nodeValue;
            regex.lastIndex = 0;
            var match;
            var last = 0;
            var fragment = null;
            while ((match = regex.exec(text)) !== null) {
                var start = match.index + match[1].length;
                var word = match[2];
                if (word === '') {
                    regex.lastIndex++;
                    continue;
                }
                var index = bykey[keyof(word)];
                if (index === undefined) {
                    continue;
                }
                fragment = fragment || document.createDocumentFragment();
                fragment.appendChild(document.createTextNode(text.slice(last, start)));
                var span = document.createElement('span');
                span.className = 'ml_sr_gloss';
                span.setAttribute('role', 'button');
                span.setAttribute('tabindex', '0');
                span.setAttribute('aria-expanded', 'false');
                span.setAttribute('data-glossindex', index);
                span.textContent = word;
                fragment.appendChild(span);
                last = start + word.length;
            }
            if (fragment) {
                fragment.appendChild(document.createTextNode(text.slice(last)));
                node.parentNode.replaceChild(fragment, node);
            }
        });
    };

    /**
     * Underline the glossary words in a passage and show the definition of a word when it is tapped.
     * The popover goes inside the passage's box, so it scrolls with the passage.
     *
     * @param {HTMLElement} box the element around the passage; the popover is placed inside it
     * @param {HTMLElement} passage the passage
     * @param {object} options glossary (entries {term, definition, dir}), nospaces, contentdir, contentlang
     */
    var init = function(box, passage, options) {
        var glossary = options.glossary || [];
        if (!box || !passage || glossary.length === 0) {
            return;
        }
        markwords(passage, glossary, options.nospaces);

        popcount++;
        var popover = document.createElement('div');
        popover.className = 'ml_sr_glosspop';
        popover.id = 'ml_sr_glosspop_' + popcount;
        popover.setAttribute('role', 'tooltip');
        popover.hidden = true;
        var termel = document.createElement('div');
        termel.className = 'ml_sr_glosspop_term';
        termel.setAttribute('dir', options.contentdir || 'auto');
        if (options.contentlang) {
            termel.setAttribute('lang', options.contentlang);
        }
        var definitionel = document.createElement('div');
        definitionel.className = 'ml_sr_glosspop_definition';
        popover.appendChild(termel);
        popover.appendChild(definitionel);
        box.classList.add('ml_sr_glossbox');
        box.appendChild(popover);

        var current = null;

        var close = function() {
            if (current) {
                current.setAttribute('aria-expanded', 'false');
                current.removeAttribute('aria-describedby');
                current.classList.remove('ml_sr_glossopen');
            }
            current = null;
            popover.hidden = true;
        };

        // Below the word, centred on it but kept inside the box; above it when there is no room below
        // in the window.
        var place = function(word) {
            var boxrect = box.getBoundingClientRect();
            var wordrect = word.getClientRects()[0] || word.getBoundingClientRect();
            var width = popover.offsetWidth;
            var height = popover.offsetHeight;
            var left = wordrect.left + wordrect.width / 2 - width / 2 - boxrect.left;
            left = Math.max(4, Math.min(left, box.clientWidth - width - 4));
            var top = wordrect.bottom - boxrect.top + 6;
            var roombelow = window.innerHeight - wordrect.bottom;
            if (roombelow < height + 12 && wordrect.top > height + 12) {
                top = wordrect.top - boxrect.top - height - 6;
            }
            popover.style.left = left + 'px';
            popover.style.top = top + 'px';
        };

        var open = function(word) {
            var entry = glossary[parseInt(word.getAttribute('data-glossindex'), 10)];
            if (!entry) {
                return;
            }
            close();
            termel.textContent = entry.term;
            definitionel.textContent = entry.definition;
            definitionel.setAttribute('dir', entry.dir || 'auto');
            popover.hidden = false;
            place(word);
            current = word;
            word.setAttribute('aria-expanded', 'true');
            word.setAttribute('aria-describedby', popover.id);
            word.classList.add('ml_sr_glossopen');
        };

        var toggle = function(word) {
            if (current === word) {
                close();
            } else {
                open(word);
            }
        };

        passage.addEventListener('click', function(e) {
            var word = e.target.closest('.ml_sr_gloss');
            if (word && passage.contains(word)) {
                toggle(word);
            }
        });
        passage.addEventListener('keydown', function(e) {
            var word = e.target.closest('.ml_sr_gloss');
            if (!word) {
                return;
            }
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggle(word);
            } else if (e.key === 'Escape' && current) {
                close();
            }
        });
        // A tap anywhere else, or Escape, closes the popover.
        document.addEventListener('click', function(e) {
            if (current && !e.target.closest('.ml_sr_gloss') && !popover.contains(e.target)) {
                close();
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && current) {
                var word = current;
                close();
                word.focus();
            }
        });
        window.addEventListener('resize', function() {
            if (current) {
                place(current);
            }
        });
    };

    return {
        init: init,
    };
});
