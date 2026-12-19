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
 * The lesson page's side of the Poodll widget message protocol (v1).
 *
 * One message listener serves every widget on the page. A message is only acted on when it comes from a
 * mounted widget's own frame, in the protocol's format, and (after the hello) with that widget's current
 * instance id. Widgets run untrusted code, so nothing in a message is ever run or put into the page as HTML:
 * the host resizes the frame, hands on a checked score and checked result details and, when the lesson offers
 * them, runs the actions a widget asks for (see Widget.handleRequest()) and, while one runs, tells the widget what
 * it has so far (see Widget.emit()). Text that comes from a widget goes through cleanText() before anything uses it.
 *
 * Widgets are served with a sandbox policy that gives them an opaque origin, so their messages arrive with
 * the origin "null". "null" proves nothing on its own (any sandboxed frame has it), so the sender is known by
 * its window: it must be the contentWindow of a frame this module mounted, which no other frame can be.
 * Messages to a widget go to "*", as an opaque origin can not be named. That is fine because nothing sent to
 * a widget is secret.
 *
 * @module     minilessonitem_smartframe/widgethost
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import log from 'core/log';

const PROTOCOL = 'poodll-widget';
const VERSION = 1;
const MIN_HEIGHT = 120;
const MAX_HEIGHT = 5000;
const INITIAL_HEIGHT = 360;
// A widget that does not report its height gets this much room.
const NORESIZE_HEIGHT = 640;
const MAX_POSSIBLE = 100000;
// A report that moves by what the frame moved, give or take this many pixels (rounding), may be the page
// following its frame. See Widget.resize().
const FOLLOW_TOLERANCE = 1;
// Only a report that comes this soon after the host moved the frame can be the page following it.
const FOLLOW_WINDOW_MS = 500;
// How long a suspected follow waits for another report before the frame is moved to it anyway.
const PROBE_DELAY_MS = 250;

// Requests from a widget (see Widget.handleRequest()).
const REQUEST_ID_PATTERN = /^[A-Za-z0-9_-]{1,40}$/;
const ACTION_PATTERN = /^[a-z][A-Za-z0-9]{0,29}$/;
// What may be asked at once: one request per action, and this many in all.
const MAX_PENDING = 4;
// The most a request's params may hold: JSON length, nesting depth and values.
const MAX_PARAMS_LENGTH = 4096;
const MAX_PARAMS_DEPTH = 4;
const MAX_PARAMS_NODES = 500;
// The most a result may hold when it is sent back, as JSON.
const MAX_RESULT_LENGTH = 20000;
// The most events an action may send the widget while one request is open (see Widget.emit()).
const MAX_EVENTS = 200;
const MIN_ACTION_TIMEOUT_MS = 1000;
const MAX_ACTION_TIMEOUT_MS = 120000;
// Names that are never accepted as keys of a widget's object.
const FORBIDDEN_KEYS = ['__proto__', 'constructor', 'prototype'];
// The codes a response can carry, and the fixed text for each. The text is for a developer's console. It is
// never taken from a server, a speech service or an error, because those could be made to say anything.
const ERROR_MESSAGES = {
    unsupported: 'This action is not available here.',
    invalid: 'The request was not valid.',
    busy: 'Too many requests at once.',
    limit: 'A limit was reached.',
    cancelled: 'The request was cancelled.',
    denied: 'Permission was refused.',
    failed: 'The request failed.',
};

// The text cleaner, which is also written in PHP (classes/local/widgettext.php, the one that counts).
// Keep the two the same: both are tested against tests/fixtures/hostile.json.
const MAX_SUMMARY = 200;
const MAX_ROWS = 20;
const MAX_LABEL = 80;
const MAX_VALUE = 200;
const READ_FACTOR = 10;
const READ_MINIMUM = 1000;

/** @type {Set<Widget>} The mounted widgets. */
const widgets = new Set();
let listening = false;
let resizeTimer = null;

/**
 * Make an instance id: random, and new each time a widget (re)loads, so messages from an old load are
 * ignored. It identifies the load; it is not a secret.
 *
 * @returns {string}
 */
const newInstanceId = () => {
    const bytes = new Uint8Array(12);
    window.crypto.getRandomValues(bytes);
    return Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
};

/**
 * Is this a plain object (not null, not an array)?
 *
 * @param {*} value
 * @returns {boolean}
 */
const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value);

/**
 * Is this a plain object, made by an object literal or JSON, and not a Map, a Date or the like?
 *
 * @param {*} value
 * @returns {boolean}
 */
const isPlainObject = (value) => {
    if (!isObject(value)) {
        return false;
    }
    const proto = Object.getPrototypeOf(value);
    return proto === Object.prototype || proto === null;
};

/**
 * The value of an object's own property, or undefined. Never reads anything inherited.
 *
 * @param {Object} object
 * @param {string} key
 * @returns {*}
 */
const own = (object, key) => (Object.prototype.hasOwnProperty.call(object, key) ? object[key] : undefined);

/**
 * Clean one piece of text that a widget sent. The same rules as widgettext::clean_text() in PHP, which is the
 * version that counts: this one only stops a bad message early.
 *
 * Anything but a string is refused. Every kind of space becomes a plain space; control, format (text direction
 * overrides, zero-width characters), surrogate, private use and unassigned characters go; "<" and ">" go. Strict
 * text (anything shown on a page) also loses links (a word, a colon and more text), "www." addresses and bare
 * domain names. Text that will be spoken is not strict. Spaces are then collapsed and the text is cut to max
 * characters.
 *
 * @param {*} value what the widget sent
 * @param {number} max the most characters to keep
 * @param {boolean} [strict] true for text that is shown, false for text that is spoken
 * @returns {string|null} the clean text (possibly empty), or null if the value is not a string
 */
export const cleanText = (value, max, strict = true) => {
    if (typeof value !== 'string' || !Number.isInteger(max) || max < 1) {
        return null;
    }
    const limit = Math.max(max * READ_FACTOR, READ_MINIMUM);
    // Two UTF-16 units per character is the most there can be, so this never cuts short of the limit.
    let text = Array.from(value.length > limit * 2 ? value.slice(0, limit * 2) : value).slice(0, limit).join('');

    text = text.replace(/[\t\n\r\f\v\u0085\p{Z}]+/gu, ' ');
    text = text.replace(/[\p{Cc}\p{Cf}\p{Cs}\p{Co}\p{Cn}]+/gu, '');
    text = text.replace(/[<>]/g, '');
    if (strict) {
        text = text.replace(/[a-z][a-z0-9+.\-]*:\S+/giu, ' ');
        text = text.replace(/www\.\S*/giu, ' ');
        text = text.replace(/\S*[\p{L}\p{N}]\.\p{L}{2,}\S*/gu, ' ');
    }
    text = text.replace(/ {2,}/g, ' ').trim();
    return Array.from(text).slice(0, max).join('').trim();
};

/**
 * Clean the details a widget sends for the review page: {summary, rows: [{label, value, ok}]}. The result has
 * exactly that shape, built field by field. Anything out of shape is refused whole, never repaired. The same
 * as widgettext::clean_details() in PHP.
 *
 * @param {*} value what the widget sent
 * @returns {{summary: string, rows: Array<{label: string, value: string, ok: (boolean|null)}>}|null}
 */
export const cleanDetails = (value) => {
    if (!isPlainObject(value)) {
        return null;
    }
    let summary = '';
    const sentSummary = own(value, 'summary');
    if (sentSummary !== undefined && sentSummary !== null) {
        summary = cleanText(sentSummary, MAX_SUMMARY);
        if (summary === null) {
            return null;
        }
    }
    const rows = [];
    const sentRows = own(value, 'rows');
    if (sentRows !== undefined && sentRows !== null) {
        if (!Array.isArray(sentRows) || sentRows.length > MAX_ROWS) {
            return null;
        }
        for (const item of sentRows) {
            if (!isPlainObject(item)) {
                return null;
            }
            const label = cleanText(own(item, 'label'), MAX_LABEL);
            const sentValue = own(item, 'value');
            const text = sentValue === undefined || sentValue === null ? '' : cleanText(sentValue, MAX_VALUE);
            let ok = own(item, 'ok');
            ok = ok === undefined ? null : ok;
            if (label === null || text === null || (ok !== null && typeof ok !== 'boolean')) {
                return null;
            }
            rows.push({label: label, value: text, ok: ok});
        }
    }
    return {summary: summary, rows: rows};
};

const INVALID = Symbol('invalid');

/**
 * Copy a request's params into a new, plain value, or say they are not acceptable. Only objects made of plain
 * objects, arrays, strings, finite numbers, booleans and null get through, nested at most MAX_PARAMS_DEPTH deep,
 * with at most MAX_PARAMS_NODES values and MAX_PARAMS_LENGTH characters of JSON, and with no key that could
 * reach the prototype. The copy is made value by value, so nothing the widget built (a getter, a prototype)
 * comes along. The strings in it are still the widget's: an action cleans each one it uses with cleanText().
 *
 * @param {*} value the params as the widget sent them
 * @returns {Object|null} the copy, or null if the params are not acceptable
 */
const copyParams = (value) => {
    let nodes = 0;
    const copy = (item, depth) => {
        if (++nodes > MAX_PARAMS_NODES) {
            return INVALID;
        }
        if (item === null || typeof item === 'boolean' || typeof item === 'string') {
            return item;
        }
        if (typeof item === 'number') {
            return Number.isFinite(item) ? item : INVALID;
        }
        if (depth >= MAX_PARAMS_DEPTH) {
            return INVALID;
        }
        if (Array.isArray(item)) {
            const list = [];
            for (let i = 0; i < item.length; i++) {
                const entry = copy(item[i], depth + 1);
                if (entry === INVALID) {
                    return INVALID;
                }
                list.push(entry);
            }
            return list;
        }
        if (isPlainObject(item)) {
            const object = {};
            for (const key of Object.keys(item)) {
                const entry = FORBIDDEN_KEYS.includes(key) ? INVALID : copy(item[key], depth + 1);
                if (entry === INVALID) {
                    return INVALID;
                }
                object[key] = entry;
            }
            return object;
        }
        return INVALID;
    };
    if (!isPlainObject(value)) {
        return null;
    }
    const result = copy(value, 0);
    if (result === INVALID || JSON.stringify(result).length > MAX_PARAMS_LENGTH) {
        return null;
    }
    return result;
};

/**
 * Check the actions a lesson offers a widget, and keep the well-formed ones. An action is
 * {run: async (params, {signal, emit}) => result, timeout: milliseconds, max: most requests per page view (optional),
 * replace: true if a new request for the action should stop the open one, which is answered as cancelled, in place
 * of being refused as busy (optional)}. An action that has something to tell the widget before it is done (words
 * heard so far) calls emit(data), with a plain object. The timeout counts from the last thing the action emitted.
 *
 * @param {Object} [actions] by action name
 * @returns {Map<string, Object>}
 */
const normalizeActions = (actions) => {
    const known = new Map();
    if (!isPlainObject(actions)) {
        return known;
    }
    for (const name of Object.keys(actions)) {
        const action = actions[name];
        if (!ACTION_PATTERN.test(name) || !isPlainObject(action) || typeof action.run !== 'function'
                || !Number.isInteger(action.timeout) || action.timeout < MIN_ACTION_TIMEOUT_MS
                || action.timeout > MAX_ACTION_TIMEOUT_MS
                || (action.max !== undefined && (!Number.isInteger(action.max) || action.max < 1))
                || (action.replace !== undefined && typeof action.replace !== 'boolean')) {
            log.debug('Widget action ignored: it is not well formed');
            continue;
        }
        known.set(name, {run: action.run, timeout: action.timeout, max: action.max ?? null, replace: action.replace === true});
    }
    return known;
};

/**
 * What the lesson tells the widget it offers: which voices it can speak with, whether it can listen (and whether the
 * words come while the learner is still speaking) and take details. Anything else in what was given is dropped.
 *
 * @param {Object} [offers]
 * @returns {{speak: string[], listen: boolean, listenStream: boolean, details: boolean}}
 */
const normalizeOffers = (offers) => {
    const given = isPlainObject(offers) ? offers : {};
    const speak = Array.isArray(given.speak) ? ['A', 'B'].filter((voice) => given.speak.includes(voice)) : [];
    const listen = given.listen === true;
    return {speak: speak, listen: listen, listenStream: listen && given.listenStream === true, details: given.details === true};
};

/**
 * One widget frame on the page.
 */
class Widget {
    /**
     * @param {HTMLIFrameElement} iframe the frame, with no src yet
     * @param {Object} options see mount()
     */
    constructor(iframe, options) {
        this.iframe = iframe;
        this.url = options.url;
        this.parentOrigin = options.parentOrigin;
        this.uiLanguage = options.uiLanguage;
        this.gradeReporting = !!options.gradeReporting;
        this.onReady = options.onReady || (() => null);
        this.onGrade = options.onGrade || (() => null);
        this.onDetails = options.onDetails || (() => null);
        this.actions = normalizeActions(options.actions);
        this.offers = normalizeOffers(options.offers);
        // Requests that have been accepted and not answered yet, by request id.
        this.pending = new Map();
        // How many requests of each action have been accepted in this page view.
        this.used = new Map();
        this.instanceId = null;
        this.ready = false;
        this.height = options.resizes === false ? NORESIZE_HEIGHT : INITIAL_HEIGHT;
        this.iframe.style.height = this.height + 'px';
        this.resetHeightTracking();
    }

    /**
     * Forget what is known about the page's height reports (a new load of the widget starts afresh).
     */
    resetHeightTracking() {
        // The height of the last report, null until there is one.
        this.lastReport = null;
        // How much the host has moved the frame since that report, and when.
        this.frameDelta = 0;
        this.frameMovedAt = 0;
        // True once the page has been seen to follow its frame: its height depends on the frame's.
        this.dependent = false;
        // True while the frame stands at a height that was held back as a suspected follow.
        this.probed = false;
        this.heldHeight = null;
        clearTimeout(this.probeTimer);
        this.probeTimer = null;
    }

    /**
     * Act on a height that the widget reported.
     *
     * A page that is as tall as its frame (a min-height of 100vh with some padding, say) reports a taller page
     * each time the frame grows, so the frame and the reports chase each other up to MAX_HEIGHT. The guide asks
     * widgets not to do that, but AI-written widgets often do. What gives it away is that a report moved by
     * as much as the host moved the frame since the last report, and soon after: the page may be following its
     * frame. But a page that really grows by equal steps (a row added now and then) looks the same, so the host
     * does not decide from the numbers alone:
     *
     * - a suspected follow is held back for a moment. If another report comes, the page is changing by itself,
     *   and that report is dealt with as usual;
     * - if none comes, the frame is moved to the held height (the probe). If the page then follows again, it is
     *   following: from then on its reports that follow the frame are ignored. The frame stays where it is, and
     *   the page may keep a small scrollbar of its own. If it does not follow, the change was real, and the
     *   frame now has it.
     *
     * @param {number} height the reported height in pixels
     */
    resize(height) {
        const bounded = Math.min(MAX_HEIGHT, Math.max(MIN_HEIGHT, Math.ceil(height)));
        const follows = this.lastReport !== null && this.frameDelta !== 0
            && Date.now() - this.frameMovedAt <= FOLLOW_WINDOW_MS
            && Math.abs((bounded - this.lastReport) - this.frameDelta) <= FOLLOW_TOLERANCE;
        this.lastReport = bounded;
        this.frameDelta = 0;
        clearTimeout(this.probeTimer);
        this.probeTimer = null;
        this.heldHeight = null;

        if (!follows) {
            this.probed = false;
            this.setFrameHeight(bounded);
            return;
        }
        if (this.dependent) {
            return;
        }
        if (this.probed) {
            log.debug('Widget height ignored from now on: the page follows its frame');
            this.dependent = true;
            this.probed = false;
            return;
        }
        this.heldHeight = bounded;
        this.probeTimer = setTimeout(() => this.probe(), PROBE_DELAY_MS);
    }

    /**
     * Move the frame to the height that was held back, to see whether the page follows it.
     */
    probe() {
        const held = this.heldHeight;
        this.probeTimer = null;
        this.heldHeight = null;
        if (held === null || !this.iframe.isConnected) {
            return;
        }
        this.probed = true;
        this.setFrameHeight(held);
    }

    /**
     * Set the frame's height, unless it is already (nearly) that.
     *
     * @param {number} height the height in pixels, within the limits
     */
    setFrameHeight(height) {
        if (Math.abs(height - this.height) >= 2) {
            this.frameDelta = height - this.height;
            this.frameMovedAt = Date.now();
            this.height = height;
            this.iframe.style.height = height + 'px';
        }
    }

    /**
     * Send a message to the widget's frame.
     *
     * @param {string} type message type, without the protocol prefix
     * @param {Object} payload
     */
    send(type, payload) {
        const win = this.iframe.contentWindow;
        if (!win || !this.instanceId) {
            return;
        }
        win.postMessage({
            protocol: PROTOCOL,
            version: VERSION,
            type: PROTOCOL + ':' + type,
            instanceId: this.instanceId,
            payload: payload,
        }, '*');
    }

    /**
     * Act on a message that has passed the checks common to all messages.
     *
     * @param {string} type message type, without the protocol prefix
     * @param {Object} message the whole message
     */
    handle(type, message) {
        const payload = isObject(message.payload) ? message.payload : {};

        // A hello starts (or restarts, if the widget reloaded) a session with a new instance id.
        if (type === 'hello') {
            this.instanceId = newInstanceId();
            this.ready = false;
            this.resetHeightTracking();
            this.dropRequests();
            this.send('init', {
                uiLanguage: this.uiLanguage,
                parentOrigin: this.parentOrigin,
                gradeReportingEnabled: this.gradeReporting,
                capabilities: this.offers,
            });
            return;
        }

        if (!this.instanceId || message.instanceId !== this.instanceId) {
            return;
        }

        switch (type) {
            case 'ready': {
                this.ready = true;
                // The protocol names it uiLanguage; an early draft called it effectiveUiLanguage.
                let lang = payload.uiLanguage ?? payload.effectiveUiLanguage;
                lang = typeof lang === 'string' && lang.length <= 35 ? lang : null;
                this.onReady({uiLanguage: lang});
                break;
            }
            case 'resize': {
                const height = payload.height;
                if (typeof height !== 'number' || !Number.isFinite(height)) {
                    return;
                }
                this.resize(height);
                break;
            }
            case 'grade': {
                if (!this.gradeReporting) {
                    return;
                }
                const {earned, possible} = payload;
                if (payload.final !== true || !Number.isInteger(earned) || !Number.isInteger(possible)
                        || possible <= 0 || possible > MAX_POSSIBLE || earned < 0 || earned > possible) {
                    log.debug('Widget grade ignored: not a valid final score');
                    return;
                }
                this.onGrade({earned: earned, possible: possible});
                break;
            }
            case 'details':
                this.handleDetails(message.payload);
                break;
            case 'request':
                this.handleRequest(payload);
                break;
            case 'cancel':
                this.handleCancel(payload);
                break;
            default:
                // Unknown types are ignored, so later protocol additions do not break this host.
                break;
        }
    }

    /**
     * A widget sends details of its result, for the review of the attempt.
     *
     * Only when the lesson offered to take them, and only a message in the right shape: the host builds a clean copy
     * of it, field by field (cleanDetails()), and passes on that copy and never the widget's own object.
     *
     * @param {*} payload the message's payload, as the widget sent it
     */
    handleDetails(payload) {
        if (!this.offers.details || !isPlainObject(payload)) {
            return;
        }
        const details = cleanDetails(payload);
        if (details === null) {
            log.debug('Widget details ignored: not in the right shape');
            return;
        }
        this.onDetails(details);
    }

    /**
     * Answer a request.
     *
     * @param {string} requestId
     * @param {boolean} ok
     * @param {Object|string} outcome the result (an object) if ok, otherwise an error code
     */
    respond(requestId, ok, outcome) {
        if (ok) {
            this.send('response', {requestId: requestId, ok: true, result: outcome});
            return;
        }
        const code = Object.prototype.hasOwnProperty.call(ERROR_MESSAGES, outcome) ? outcome : 'failed';
        this.send('response', {requestId: requestId, ok: false, error: {code: code, message: ERROR_MESSAGES[code]}});
    }

    /**
     * A widget asks the lesson to do something it cannot do itself, such as play speech.
     *
     * The request is {requestId, action, params}. The host checks all of it before anything runs: the id and
     * action name have fixed patterns, the action must be one this lesson offers, the params are copied
     * through copyParams(), a widget may have one request per action and four in all open at once, and an
     * action may limit how many a page view can make. The action runs with a time limit and can be stopped
     * (its signal), by a cancel, the time limit, a reload of the widget or the widget being removed. The
     * answer is {requestId, ok, result} or {requestId, ok: false, error: {code, message}} where the message
     * is one of ERROR_MESSAGES: text from the action or from a server never reaches the widget. Before the answer
     * an action may send events, {requestId, data}, see emit().
     *
     * @param {Object} payload the message's payload, as the widget sent it
     */
    handleRequest(payload) {
        const requestId = own(payload, 'requestId');
        if (typeof requestId !== 'string' || !REQUEST_ID_PATTERN.test(requestId)) {
            // There is no usable id to answer to.
            log.debug('Widget request ignored: no valid request id');
            return;
        }
        if (this.pending.has(requestId)) {
            this.respond(requestId, false, 'invalid');
            return;
        }
        const name = own(payload, 'action');
        if (typeof name !== 'string' || !ACTION_PATTERN.test(name)) {
            this.respond(requestId, false, 'invalid');
            return;
        }
        const action = this.actions.get(name);
        if (!action) {
            this.respond(requestId, false, 'unsupported');
            return;
        }
        const sentParams = own(payload, 'params');
        const params = sentParams === undefined ? {} : copyParams(sentParams);
        if (params === null) {
            this.respond(requestId, false, 'invalid');
            return;
        }
        if (action.replace) {
            // A new request for this action takes the place of the one that is open, which is answered as cancelled.
            Array.from(this.pending.entries())
                .filter(([, entry]) => entry.action === name)
                .forEach(([openId, entry]) => this.settle(openId, entry, false, 'cancelled'));
        }
        const open = Array.from(this.pending.values());
        if (open.length >= MAX_PENDING || open.some((entry) => entry.action === name)) {
            this.respond(requestId, false, 'busy');
            return;
        }
        const used = this.used.get(name) || 0;
        if (action.max !== null && used >= action.max) {
            this.respond(requestId, false, 'limit');
            return;
        }
        this.used.set(name, used + 1);

        const controller = new AbortController();
        const entry = {
            action: name, instanceId: this.instanceId, controller: controller, timer: null, timeout: action.timeout, events: 0,
        };
        this.arm(requestId, entry);
        this.pending.set(requestId, entry);
        const emit = (data) => this.emit(requestId, entry, data);
        Promise.resolve()
            .then(() => action.run(params, {signal: controller.signal, emit: emit}))
            .then((result) => this.finish(requestId, entry, result))
            .catch((error) => {
                // Only a code from the list is passed on. The error's own text never is.
                const code = isObject(error) && typeof error.code === 'string' ? error.code : 'failed';
                this.settle(requestId, entry, false, code);
            });
    }

    /**
     * Start (or start again) the time limit of a request. It fails if nothing ends it in time.
     *
     * @param {string} requestId
     * @param {Object} entry the pending request
     */
    arm(requestId, entry) {
        clearTimeout(entry.timer);
        entry.timer = setTimeout(() => this.settle(requestId, entry, false, 'failed'), entry.timeout);
    }

    /**
     * Make a clean copy of what an action gave: a plain object that is not too big, or null.
     *
     * @param {*} value what the action gave
     * @returns {Object|null}
     */
    cleanResult(value) {
        let copy = null;
        try {
            const json = JSON.stringify(value === undefined ? {} : value);
            if (typeof json === 'string' && json.length <= MAX_RESULT_LENGTH) {
                copy = JSON.parse(json);
            }
        } catch (e) {
            copy = null;
        }
        return isPlainObject(copy) ? copy : null;
    }

    /**
     * An action has something to tell the widget while its request is still open (the words a learner has said so
     * far). It is sent as a copy that has been checked, like a result is, and only while the request is waiting,
     * at most MAX_EVENTS times. Each one starts the request's time limit again, so a request that is still doing
     * something is not timed out, and one that has gone quiet is.
     *
     * @param {string} requestId
     * @param {Object} entry the pending request
     * @param {*} data what to tell the widget
     * @returns {boolean} true if the widget was told
     */
    emit(requestId, entry, data) {
        if (this.pending.get(requestId) !== entry || !this.instanceId || this.instanceId !== entry.instanceId
                || entry.events >= MAX_EVENTS) {
            return false;
        }
        const copy = this.cleanResult(data);
        if (copy === null) {
            return false;
        }
        entry.events++;
        this.arm(requestId, entry);
        this.send('event', {requestId: requestId, data: copy});
        return true;
    }

    /**
     * An action has finished. Check what it gave, and answer.
     *
     * @param {string} requestId
     * @param {Object} entry the pending request
     * @param {*} result what the action returned
     */
    finish(requestId, entry, result) {
        const copy = this.cleanResult(result);
        if (copy !== null) {
            this.settle(requestId, entry, true, copy);
        } else {
            this.settle(requestId, entry, false, 'failed');
        }
    }

    /**
     * End a pending request and answer it, if it is still waiting and the widget it came from is still there.
     * An answer is only ever sent once.
     *
     * @param {string} requestId
     * @param {Object} entry the pending request
     * @param {boolean} ok
     * @param {Object|string} outcome the result if ok, otherwise an error code
     */
    settle(requestId, entry, ok, outcome) {
        if (this.pending.get(requestId) !== entry) {
            return;
        }
        this.pending.delete(requestId);
        clearTimeout(entry.timer);
        entry.controller.abort();
        if (this.instanceId && this.instanceId === entry.instanceId) {
            this.respond(requestId, ok, outcome);
        }
    }

    /**
     * The widget gives up on a request. If it is still waiting, it is stopped and answered as cancelled.
     *
     * @param {Object} payload the message's payload, {requestId}
     */
    handleCancel(payload) {
        const requestId = own(payload, 'requestId');
        if (typeof requestId !== 'string' || !REQUEST_ID_PATTERN.test(requestId)) {
            return;
        }
        const entry = this.pending.get(requestId);
        if (entry) {
            this.settle(requestId, entry, false, 'cancelled');
        }
    }

    /**
     * Stop every pending request without answering. Used when the widget reloads or is removed: there is no
     * longer a widget that asked, so nobody can read an answer.
     */
    dropRequests() {
        this.pending.forEach((entry) => {
            clearTimeout(entry.timer);
            entry.controller.abort();
        });
        this.pending.clear();
    }

    /**
     * Ask the widget to report its height again (after the page width changes).
     */
    measure() {
        if (this.ready) {
            this.send('measure', {});
        }
    }

    /**
     * Stop listening to this widget.
     */
    destroy() {
        widgets.delete(this);
        this.dropRequests();
        this.instanceId = null;
        clearTimeout(this.probeTimer);
        this.probeTimer = null;
        if (!widgets.size) {
            stopListening();
        }
    }
}

/**
 * Forget widgets whose frame has left the page.
 */
const prune = () => {
    widgets.forEach((widget) => {
        if (!widget.iframe.isConnected) {
            widget.destroy();
        }
    });
};

/**
 * The one message listener for all widgets.
 *
 * @param {MessageEvent} event
 */
const onMessage = (event) => {
    const message = event.data;
    if (!isObject(message) || message.protocol !== PROTOCOL || message.version !== VERSION
            || typeof message.type !== 'string' || message.type.indexOf(PROTOCOL + ':') !== 0) {
        return;
    }
    prune();
    for (const widget of widgets) {
        // The sender must be this widget's own frame, running sandboxed as the widget store serves it.
        if (event.source === widget.iframe.contentWindow && event.origin === 'null') {
            widget.handle(message.type.substring(PROTOCOL.length + 1), message);
            return;
        }
    }
};

/**
 * Ask every widget to measure itself once the page has stopped resizing.
 */
const onWindowResize = () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
        prune();
        widgets.forEach((widget) => widget.measure());
    }, 200);
};

/**
 * Start listening, if not already.
 */
const startListening = () => {
    if (!listening) {
        window.addEventListener('message', onMessage);
        window.addEventListener('resize', onWindowResize);
        listening = true;
    }
};

/**
 * Stop listening.
 */
const stopListening = () => {
    if (listening) {
        window.removeEventListener('message', onMessage);
        window.removeEventListener('resize', onWindowResize);
        clearTimeout(resizeTimer);
        listening = false;
    }
};

/**
 * Mount a widget: start listening for it, then load it into its frame.
 *
 * @param {HTMLIFrameElement} iframe the frame, with no src
 * @param {Object} options
 * @param {string} options.url the widget's entry URL, built by the server
 * @param {string} options.base the URL of the widget's own folder, which the URL must be in
 * @param {string} options.parentOrigin this page's origin, as given to the widget in its URL
 * @param {string} options.uiLanguage the interface language for the widget
 * @param {boolean} options.gradeReporting whether the widget should report a score
 * @param {boolean} [options.resizes] false if the widget says it does not report its height
 * @param {Object} [options.actions] what a widget may ask the lesson to do, by action name. Each is
 *        {run: async (params, {signal}) => result, timeout: milliseconds, max: most per page view (optional)}.
 *        The result must be a plain object. An action throws {code} (one of the response codes) to fail.
 * @param {Object} [options.offers] what the lesson tells the widget it can do: {speak: ['A', 'B'], listen, details}
 * @param {Function} [options.onReady] called with {uiLanguage} when the widget is ready
 * @param {Function} [options.onGrade] called with {earned, possible} for each valid final score
 * @param {Function} [options.onDetails] called with the clean {summary, rows} for each valid details message, when offered
 * @returns {Widget|null} the widget, or null if the URL is not in the widget's folder
 */
export const mount = (iframe, options) => {
    let url;
    try {
        url = new URL(options.url);
    } catch (e) {
        return null;
    }
    // Never load anything into the frame but the widget's own page.
    if (!iframe || typeof options.base !== 'string' || !options.base || url.href.indexOf(options.base) !== 0) {
        log.debug('Widget not mounted: its URL is not in the widget folder');
        return null;
    }
    const widget = new Widget(iframe, options);
    widgets.add(widget);
    startListening();
    iframe.src = url.href;
    return widget;
};
