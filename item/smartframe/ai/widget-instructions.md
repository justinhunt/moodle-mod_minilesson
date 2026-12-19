# How to build a Poodll MiniLesson widget (Poodll Widget Package v1)

You are helping a teacher build an interactive learning activity ("widget") for a Poodll MiniLesson. The
teacher describes the activity in their message. If anything they ask for breaks a rule here, follow the rule
and tell them what you changed.

## 1. How we work: build, try, export

**Stage 1: build it so the teacher can try it here.**

- Make the widget as **one self-contained HTML file**, shown in your preview: in Claude an **HTML artifact**
  (not a React/JSX artifact), in ChatGPT an HTML canvas, in other tools whatever shows an HTML page.
- Put all CSS, JavaScript, interface strings and small images **inside that one file** (section 2).
- Put the section 6 reference code in from the first draft. It does nothing in your preview (there is no lesson to
  talk to), but it means the file the teacher tries is exactly the file that will run in the lesson.
- **Build only what the activity needs.** Speaking (6b) and listening (6c) are options, and most activities need
  neither, or one. Add one when the teacher asks for it, or when the activity is plainly about it: a listening quiz
  needs speaking, a say-the-word or reading-aloud activity needs listening. Do not add speech or a microphone to an
  activity about reading, typing, matching, sorting or drawing just because they exist. Each one adds something for
  the teacher to set up (voices, the recording time), asks the learner for sound or the microphone, and uses a paid
  speech service. If you are not sure, build it without, and say in one line that you can add it.
- **Result details (6d) go with a score.** A score says how many were right, not which ones, so a widget that
  reports a score should normally send details with it: the words that were missed, what was heard, which step
  went wrong. They are still an option: leave them out where there is nothing useful to tell. A widget with no
  score has no details.
- The teacher tries it and asks for changes. Change the same file each time; keep it complete and working.

**Stage 2: export it when the teacher is happy** (they say "export it for Poodll", or similar).

- Add the manifest block (section 3) if it is not there, and go through the checklist (section 9). Fix
  anything that fails.
- Give the teacher **the file to download**, named after the activity, ending in `.html` (e.g.
  `maori-greetings.html`). If you can not make files, give the whole file in one code block and tell the
  teacher to save it as a `.html` file.
- Tell the teacher in two or three lines what it does, its interface languages, whether it reports a
  score, and if it speaks, listens or sends details (the teacher may have to set voices, the recording time, the
  interface language or the score setting on the item). They upload the file into a MiniLesson "Smart Frame" item.

**Changing an existing widget:** if the teacher gives you a widget file (`.html`, or a `.zip`), change what they
ask for and keep everything else: the manifest block, the protocol code and the rules here.

A widget needs a ZIP instead of one HTML file only when it has audio, video or many large images. See section 10.

## 2. The HTML file

- **Everything inline:** `<style>` and `<script>` in the page. No other files, nothing loaded from the internet.
- **No libraries from CDNs**, even if your preview allows them, and no frameworks that need a build step (React,
  JSX, TypeScript, Tailwind, npm). Write plain HTML, CSS and JavaScript. The lesson blocks every other site, so a
  widget that loads a library works in your preview and breaks in the lesson.
- **Images:** prefer inline SVG, CSS or emoji. A picture the teacher gives you can go in as a `data:` URI
  (compress it: WebP or JPEG, a few hundred KB at most). Never link to an image on another site.
- At most **15 MB**, saved as UTF-8.
- Start with `<!doctype html>`, `<meta charset="utf-8">` and
  `<meta name="viewport" content="width=device-width, initial-scale=1">`.

## 3. The manifest block

Put this in the `<head>`, filled in for the activity:

```html
<script type="application/json" id="poodll-widget-manifest">
{
  "schemaVersion": 1,
  "id": "maori-greetings",
  "title": "Te Reo Māori: One, Two or Many",
  "defaultUiLanguage": "en",
  "uiLanguages": ["en", "ja"],
  "targetLanguage": "mi",
  "capabilities": {"resize": true, "grade": true},
  "minimumHostProtocol": 1
}
</script>
```

- It must be valid JSON (double quotes, no comments, no trailing commas). Keep the `id` attribute exactly
  `poodll-widget-manifest` and the `type` `application/json`.
- `schemaVersion`: always `1`. `minimumHostProtocol`: `1`, or `2` if the widget speaks, listens or sends details (sections 6b, 6c and 6d), or `3` if it
  asks to hear words while the learner is still speaking (a stream, section 6c).
- `title`: required; the teacher sees it, and it names the frame for screen readers.
- `id`: a short descriptive name.
- `uiLanguages`: the **interface** languages the widget really has strings for, as BCP 47 tags (`en`, `ja`,
  `pt-BR`). One is fine: `["en"]`. `defaultUiLanguage` must be one of them.
- `targetLanguage`: the language being taught, if any (`mi` for Māori). Optional.
- `capabilities.resize`: `true` (the widget reports its height). `capabilities.grade`: `true` only if the widget
  reports a score; `false` for an activity with no score.
- `capabilities.speak`: only if the widget asks the lesson to speak (section 6b): the voices it uses, `["A"]` or
  `["A", "B"]`, together with `"minimumHostProtocol": 2`. Leave it out otherwise.
- `capabilities.listen`: `true` only if the widget asks the lesson to listen to the learner (section 6c), together
  with `"minimumHostProtocol": 2` (or `3` for a stream). Leave it out otherwise.
- `capabilities.details`: `true` if the widget sends details of its result for the teacher (section 6d), as most
  widgets that report a score should, together with `"capabilities.grade": true` and `"minimumHostProtocol": 2`.
  Leave it out for a widget with no score, or with nothing useful to report.
- Use only these fields.

## 4. The browser sandbox: what a widget can and can not do

In the lesson the widget runs in a **sandboxed frame with an opaque origin**, under a strict security policy.
Write it for that from the start:

- **No storage and no cookies.** `localStorage`, `sessionStorage`, IndexedDB and `document.cookie` throw an
  error. Keep all state in JavaScript variables.
- **No network.** No APIs, AI calls, analytics, CDNs or web fonts. Use the system fonts
  (`font-family: system-ui, sans-serif`).
- **No `eval`, `new Function()` or string timers** (`setTimeout("code")`).
- **No pop-ups or dialogs:** `alert()`, `confirm()`, `prompt()`, `window.open()` and `target="_blank"` links do
  not work. Show messages in the page.
- **Forms:** handle them in JavaScript and call `event.preventDefault()`; a form can not be sent anywhere.
- **No workers, camera, microphone, downloads, full screen or external links.** Do not use the browser's own
  speech synthesis or recognition. To make the lesson speak, ask it to (section 6b); to listen to the learner,
  ask it to (section 6c).
- Audio and video in the file (or the ZIP) work. Start playback from a click or tap.
- The widget must work on its own too: in your preview and opened directly in a browser.

## 5. Interface languages

- The **interface** (instructions, buttons, labels, feedback, explanations, alt text, ARIA labels) is translated.
  The **content being taught is never translated** because the interface language changed: Māori stays Māori
  in the English and in the Japanese interface. Hints and translations of the content are interface text too:
  write them in the learner's native language, and if no native language was asked for, in easy words of the
  language being taught.
- Keep the interface strings in one JavaScript object, one entry per language, with the same keys:

  ```js
  const STRINGS = {
      en: {chooseAudience: 'How many people are you addressing?', check: 'Check answer'},
      ja: {chooseAudience: '何人に話しかけますか？', check: '答え合わせ'},
  };
  ```

- Choose the language like this: the page URL's `?lang=<tag>` for the first paint; then the language in the
  lesson's `init` message (section 6), which wins. If a requested language is not in `STRINGS`, try its base
  language (`fr-CA` -> `fr`), then the default. Set `<html lang="...">` to the language in use.
- The item has its own **Interface language** setting (`uilanguage` in an import), `auto` by default. With `auto`
  the lesson tries the learner's own native language, then the lesson's native language, then the learner's Moodle
  language, and uses the first one that is in your `uiLanguages`. If none is, it uses your `defaultUiLanguage`. The
  widget is only ever given one of its own languages, so every language in `uiLanguages` has to be complete and
  good. If the teacher wants one language always (hints that are always in Japanese, say), tell them to set the
  item's interface language to it.
- If the teacher wants to check a language in your preview, add a small language switch that shows **only when
  the widget is not in a lesson** (when `embedded` in section 6 is false).

## 6. Talking to the lesson: the `poodll-widget` v1 protocol

The widget and the lesson talk only with `window.postMessage`. Every message has this envelope:

```json
{"protocol":"poodll-widget","version":1,"type":"poodll-widget:resize","instanceId":"abc123","payload":{"height":520}}
```

**Rules**

- The lesson's origin is in the URL parameter `parentOrigin` (e.g. `https://school.example.org` or
  `http://localhost:8051`). Accept any value that is `http://` or `https://` plus a host (and optional port),
  and nothing else. If `parentOrigin` is missing, or the page is not in a frame, run standalone and send no
  messages. (That is the case in your preview.)
- Accept a message only if `event.source === window.parent` **and** `event.origin === parentOrigin`, and its
  `protocol`, `version` and `type` are right. Ignore anything else, including unknown types.
- Send only to `window.parent`, with `parentOrigin` as the target origin. **Never use `"*"`.**
- Never run or insert as HTML anything that arrives in a message.

**Order of messages**

1. Widget -> lesson, once loaded: `hello` (no `instanceId`).
   `{"protocol":"poodll-widget","version":1,"type":"poodll-widget:hello","payload":{"capabilities":{"resize":true,"grade":true}}}`
2. Lesson -> widget: `init`.
   `{"protocol":"poodll-widget","version":1,"type":"poodll-widget:init","instanceId":"abc123","payload":{"uiLanguage":"ja","parentOrigin":"https://school.example.org","gradeReportingEnabled":true,"capabilities":{"speak":["A","B"],"listen":false,"listenStream":false,"details":false}}}`
   Keep `instanceId` and put it in **every** later message. Switch to `uiLanguage` (with the fallback in
   section 5). Remember `gradeReportingEnabled`. `capabilities` says what the lesson can do for the widget
   (sections 6b to 6d); a widget that asks for nothing can ignore it.
3. Widget -> lesson: `ready`, with the language actually used.
   `{"protocol":"poodll-widget","version":1,"type":"poodll-widget:ready","instanceId":"abc123","payload":{"uiLanguage":"ja"}}`
4. Widget -> lesson: `resize`, right after `ready` and whenever the content height changes.
   `{"protocol":"poodll-widget","version":1,"type":"poodll-widget:resize","instanceId":"abc123","payload":{"height":520}}`
5. Lesson -> widget, sometimes: `measure` (the page width changed). Reply with a `resize`.
6. Widget -> lesson, optional: `grade`, when the learner finishes a try (section 7).
   `{"protocol":"poodll-widget","version":1,"type":"poodll-widget:grade","instanceId":"abc123","payload":{"earned":4,"possible":9,"final":true}}`
7. Widget -> lesson, with a score: `details`, what the teacher should know about the result (section 6d).
   `{"protocol":"poodll-widget","version":1,"type":"poodll-widget:details","instanceId":"abc123","payload":{"summary":"7 of 10 words","rows":[{"label":"kia ora","value":"said kiora","ok":false}]}}`
8. Lesson -> widget, only while a request is open: `event`, something the lesson tells the widget before it answers
   (the words a learner has said so far, section 6c).
   `{"protocol":"poodll-widget","version":1,"type":"poodll-widget:event","instanceId":"abc123","payload":{"requestId":"r2","data":{"type":"words","transcript":"ticket"}}}`

If a second `init` arrives (the lesson restarted the session), use its new `instanceId` and send `ready` again.

**Height**

- Wrap the whole page in one root element (`<main id="widget-root">`) and report **that element's** height.
  Do not give `html`, `body` or the root `height: 100%`, `100vh` or a `min-height` tied to the window: the
  frame's height follows your report, so measuring something that follows the frame makes a loop.
- Use `body { margin: 0; }` and put spacing inside the root, so the root's height is the whole page.
- The rule above is still needed. The lesson stops a page that only follows its frame from making the frame
  grow without end, but that page then keeps a scrollbar of its own and is not shown at its full height.
- The lesson owns the width. Lay out for any width from 320 px up, with no horizontal scrolling.

**Reference code.** Put it at the end of the page's script, after `STRINGS` and your own code. Keep the checks.
`applyLanguage(tag)` is yours: show the page in that language (one of the keys of `STRINGS`).
The code in sections 6b to 6d, if you use it, goes **before** this block, not after it: the last lines of this
block call `applyLanguage()` at once, and a `let` variable such as `speakVoices` can not be read until the line that
declares it has run, so an `applyLanguage()` that looks at one would stop the page from starting.

```js
const PROTOCOL = 'poodll-widget';
const params = new URLSearchParams(window.location.search);
const parentOrigin = params.get('parentOrigin') || '';
const embedded = window.parent !== window && /^https?:\/\/[^/?#\s]+$/.test(parentOrigin);
let instanceId = null;
let gradeReportingEnabled = false;
let lastHeight = 0;

// Pick a language this widget has strings for: exact, then base language, then the default.
function pickLanguage(tag) {
    const wanted = String(tag || '').replace('_', '-');
    const keys = Object.keys(STRINGS);
    return keys.find((k) => k.toLowerCase() === wanted.toLowerCase())
        || keys.find((k) => k.toLowerCase() === wanted.split('-')[0].toLowerCase())
        || DEFAULT_LANGUAGE;
}

function send(type, payload) {
    if (!embedded) {
        return;
    }
    const message = {protocol: PROTOCOL, version: 1, type: PROTOCOL + ':' + type, payload: payload || {}};
    if (instanceId) {
        message.instanceId = instanceId;
    }
    window.parent.postMessage(message, parentOrigin);
}

function reportHeight(force) {
    if (!instanceId) {
        return;
    }
    const height = Math.ceil(document.getElementById('widget-root').getBoundingClientRect().height);
    if (force || Math.abs(height - lastHeight) >= 2) {
        lastHeight = height;
        send('resize', {height: height});
    }
}

let heightQueued = false;
new ResizeObserver(() => {
    if (!heightQueued) {
        heightQueued = true;
        requestAnimationFrame(() => {
            heightQueued = false;
            reportHeight(false);
        });
    }
}).observe(document.getElementById('widget-root'));

window.addEventListener('message', (event) => {
    if (!embedded || event.source !== window.parent || event.origin !== parentOrigin) {
        return;
    }
    const message = event.data;
    if (!message || message.protocol !== PROTOCOL || message.version !== 1 || typeof message.type !== 'string') {
        return;
    }
    const payload = (message.payload && typeof message.payload === 'object') ? message.payload : {};
    if (message.type === PROTOCOL + ':init' && typeof message.instanceId === 'string') {
        instanceId = message.instanceId;
        gradeReportingEnabled = payload.gradeReportingEnabled === true;
        const used = pickLanguage(payload.uiLanguage);
        applyLanguage(used);
        send('ready', {uiLanguage: used});
        reportHeight(true);
    } else if (message.type === PROTOCOL + ':measure' && message.instanceId === instanceId) {
        reportHeight(true);
    }
});

// Call this when the learner finishes a try. earned and possible are whole numbers.
function reportGrade(earned, possible) {
    if (gradeReportingEnabled && instanceId) {
        send('grade', {earned: earned, possible: possible, final: true});
    }
}

applyLanguage(pickLanguage(params.get('lang')));
send('hello', {capabilities: {resize: true, grade: true}});
```

Define `DEFAULT_LANGUAGE` (the manifest's `defaultUiLanguage`) next to `STRINGS`. The lesson does not read the
capabilities in `hello`: it reads the manifest block, and tells the widget what it can really do in `init`. So
leave the `hello` line as it is above, whatever abilities the widget uses (do not add `speak`, `listen` or
`details` to it); the manifest must list them.

## 6b. Speaking: ask the lesson to say something (optional)

A widget can ask the lesson to say a text aloud in a computer voice. The widget can not make speech itself (it
has no network), so it asks the lesson. Use it where hearing the language matters: a word or sentence to
listen to, a dialogue with two speakers, a listening quiz. Do not use it for decoration.

- In the manifest: `"capabilities": {"speak": ["A"]}` or `{"speak": ["A", "B"]}`, listing only the voices you use,
  and `"minimumHostProtocol": 2`. Use `A` for one speaker, and `A` and `B` for two (a dialogue). The teacher picks
  the actual voices and the speed on the item, for the language of the lesson, so only speak text in the
  language being taught. In an import, `voicea` is a voice name or `auto`; with `auto` the lesson chooses a voice
  for its language when the item is saved. `voiceb` left out, blank or `auto` gives voice B **the same voice as A**,
  so a widget with two speakers needs `voiceb` set to a different voice (one woman and one man, say). If the text
  depends on who is speaking (the woman and the man), tell the teacher which voice is which and to check the two
  voices on the item.
- `init` says which voices this lesson really has: `payload.capabilities.speak`, a list such as `["A","B"]`, empty
  if the lesson can not speak. Check it before you ask.
- `request('speak', {text, voice, slow})`: `text` is plain text of at most 300 characters (no markup, and
  no links, which would only be read out); `voice` is `"A"` (the default) or `"B"`; `slow` is `true` or `false`.
  The promise resolves `{played: true}` when the audio has finished. It rejects with `{code}`:
  `unsupported` (no speech here, or the widget is not in a lesson), `invalid`, `busy`, `limit` (too many
  requests: at most 100 in one page view), `cancelled` (a newer `speak` took its place, which is normal),
  `denied` (the browser would not play sound: start it from a tap or click), or `failed`.
- A new `speak` stops the one that is playing. Do not call it in a loop or on a timer.
- A text that has not been spoken before takes a few seconds to start, sometimes ten or more, because the lesson
  makes the speech when it is asked for. Later plays of the same text are quick. While the request is waiting, show
  that in the page ("Reading the question..."), and do not use timers that assume the sound starts at once.
- In your preview there is no lesson, so `request` rejects with `unsupported` and `say()` gives `false`: that is
  expected.

Add this to the page's script, before the reference code in section 6 (the first block is a change to the `init`
branch of the listener in that code, the second is new code):

```js
// In the existing listener, in the init branch, after gradeReportingEnabled is set:
//     speakVoices = (payload.capabilities && Array.isArray(payload.capabilities.speak)) ? payload.capabilities.speak : [];
//     rejectPending();

let speakVoices = [];
const pendingRequests = new Map();
const openByAction = new Map();
let nextRequest = 1;

// Ask the lesson to do something. Resolves with the result, or rejects with {code}. onEvent (optional) is called with
// each event the lesson sends while the request is open (see the stream in section 6c).
function request(action, params, onEvent) {
    return new Promise((resolve, reject) => {
        if (!embedded || !instanceId) {
            reject({code: 'unsupported'});
            return;
        }
        const requestId = 'r' + nextRequest++;
        pendingRequests.set(requestId, {resolve: resolve, reject: reject, action: action, onEvent: onEvent});
        openByAction.set(action, requestId);
        send('request', {requestId: requestId, action: action, params: params || {}});
    });
}

// Give up on the open request of this action, for example a 'listen' the learner has walked away from. The lesson
// stops it (closes the recorder bar, releases the microphone) and the request rejects with {code: 'cancelled'}.
function cancelRequest(action) {
    const requestId = openByAction.get(action);
    if (requestId) {
        send('cancel', {requestId: requestId});
    }
}

// A new session starts with nothing waiting (the lesson forgets requests when the widget restarts).
function rejectPending() {
    pendingRequests.forEach((entry) => entry.reject({code: 'cancelled'}));
    pendingRequests.clear();
    openByAction.clear();
}

window.addEventListener('message', (event) => {
    if (!embedded || event.source !== window.parent || event.origin !== parentOrigin) {
        return;
    }
    const message = event.data;
    if (!message || message.protocol !== PROTOCOL || message.version !== 1
            || (message.type !== PROTOCOL + ':response' && message.type !== PROTOCOL + ':event')
            || !instanceId || message.instanceId !== instanceId || !message.payload) {
        return;
    }
    const payload = message.payload;
    const entry = pendingRequests.get(payload.requestId);
    if (!entry) {
        return;
    }
    if (message.type === PROTOCOL + ':event') {
        // Something the lesson tells the widget while the request is still open (the stream of words in section 6c).
        if (entry.onEvent && payload.data && typeof payload.data === 'object') {
            try {
                entry.onEvent(payload.data);
            } catch (error) {
                // A fault in your handler must not stop the lesson's messages.
            }
        }
        return;
    }
    pendingRequests.delete(payload.requestId);
    if (openByAction.get(entry.action) === payload.requestId) {
        openByAction.delete(entry.action);
    }
    if (payload.ok === true) {
        entry.resolve(payload.result || {});
    } else {
        entry.reject(payload.error && typeof payload.error === 'object' ? payload.error : {code: 'failed'});
    }
});

// Say a text in voice 'A' or 'B'. Never rejects: true if it was played, false if there was no sound for any reason.
async function say(text, voice, slow) {
    const which = voice || 'A';
    if (!speakVoices.includes(which)) {
        return false;
    }
    try {
        await request('speak', {text: String(text), voice: which, slow: slow === true});
        return true;
    } catch (error) {
        return false;
    }
}
```

Use `say()` from a click handler, e.g. a "Listen" button: `button.addEventListener('click', () => say(sentence, 'A'));`.
Disable or hide the button when `speakVoices` is empty and the sound is not needed.

**A conversation** is one `say()` per line, each started after the one before has ended, all from the same click.
That is not the loop the rule above warns about. `say()` gives `false` both when a newer sound took its place
(the learner clicked again: not a failure) and when the sound failed, so count your own plays to tell them apart:

```js
let playToken = 0;

// Play lines one after another, e.g. [{text: 'Hello.', voice: 'A'}, {text: 'Hi.', voice: 'B'}].
// Resolves 'played' (all of them), 'replaced' (a newer play took over: do nothing) or 'failed' (show the script instead).
async function playLines(lines) {
    const mine = ++playToken;
    for (const line of lines) {
        const played = await say(line.text, line.voice);
        if (mine !== playToken) {
            return 'replaced';
        }
        if (!played) {
            return 'failed';
        }
    }
    return 'played';
}
```

Each line is a separate request to the lesson, and a line that has not been spoken before is made when it is asked
for, so the first play of a long conversation has waits between lines. Show where the learner is ("Line 2
of 6") so the wait does not look like a fault.

## 6c. Listening: ask the lesson to listen to the learner (optional)

A widget can ask the lesson to listen to the learner and give back what was said, as text. The widget can not
use the microphone itself, so the lesson shows its own speech recorder in a bar under the widget, the learner
presses the recorder's button and speaks, and the widget gets the words that were recognised. Use it where speaking is the
point: say the word for a picture, answer a question aloud, read a sentence. Do not use it for decoration.

- In the manifest: `"capabilities": {"listen": true}` and `"minimumHostProtocol": 2` (`3` for a stream, below).
- `init` says whether this lesson can listen: `payload.capabilities.listen` is `true` or `false`. It is `false`
  if the lesson has no speech recognition. Check it before you ask. `payload.capabilities.listenStream` says whether
  the words come while the learner is still speaking (see the stream below).
- `request('listen', {prompt})`: `prompt` is optional plain text of at most 150 characters. The lesson shows it
  to the learner in the recorder bar, headed "From the activity", so use it for what to say ("Say the
  word for this picture"). It is not HTML, and links and web addresses are taken out of it. The promise
  resolves `{transcript}`: the words that were recognised, as plain text. It rejects with `{code}`:
  `unsupported` (not here, or the widget is not in a lesson), `invalid` (the prompt is not text), `busy` (one
  request at a time), `limit` (at most 100 in one page view), `cancelled` (the learner pressed Cancel, the widget
  cancelled, or the learner left the item), `denied` (the learner or the browser refused the microphone), or
  `failed` (no microphone, no connection, or no answer within two minutes).
- The learner presses the recorder's button to start, and again to stop. The teacher sets the longest recording
  on the item (30 seconds if they set nothing, at most 60). If the learner says nothing, the lesson says so and
  the request keeps waiting, so they can try again. The recording is not saved, and the widget does not get it:
  only the text.
- **Recognition is not perfect.** Compare what you get leniently: ignore case, punctuation and accents, accept a
  near match, and let the learner try again. Never score a learner down for one misheard word without giving
  them another go.
- **The words come back as a punctuated sentence**, such as `Invisible is my motto.`: take the punctuation and
  capital letters out before you compare.
- **The recorder bar stays at the bottom of the screen while any of the widget is in view**, so the learner does
  not scroll away from the widget to find it. On a small screen it can cover the lowest 130 to 250 pixels of what
  the learner sees until they scroll. Keep what the learner needs while they speak (the question, the picture,
  the timer) above that, and do not put the only way to continue at the very bottom of the widget.
- **One listen is open at a time, and only the learner or you can end it.** The recorder bar stays
  until the learner presses Cancel or finishes a recording, leaves the item, or two minutes pass. Until it
  ends, another `listen` is answered `busy`, so disable your microphone button until `hear()` returns (a continuous
  listening widget handles this with its own On / Off button: see "Continuous listening widgets" below). If your
  activity ends or moves on while a listen is open (a game over, a "Play again" button), call
  `cancelRequest('listen')`: the box closes, the microphone is released and `hear()` gives `{code: 'cancelled'}`.
- **The lesson does not pause your widget while the learner records.** If it has a timer or moving parts, decide
  whether to pause them while `hear()` is open, and tell the learner. The recorder takes three presses (your
  button, then its own button to start and again to stop), so a game that needs a quick answer does not fit; make
  it slow. A continuous listening widget (below) needs only the recorder's two presses for
  a whole minute of words.
- When `hear()` gives a `code` (`denied`, `failed`, `unsupported`), tell the learner in the interface language, so the
  activity does not just sit there. In your preview there is no lesson, so `request` rejects with `unsupported`:
  that is expected.

It uses the same `request()` function and response listener as section 6b. If the widget does not speak, add
that code (everything in the 6b block except `say()` and `speakVoices`), and add this to it:

```js
// In the existing listener, in the init branch, after gradeReportingEnabled is set:
//     canListen = !!(payload.capabilities && payload.capabilities.listen === true);
//     streamsLive = !!(payload.capabilities && payload.capabilities.listenStream === true);   // only for a stream
//     rejectPending();

let canListen = false;
let streamsLive = false;    // true if the words come while the learner is still speaking

// Ask the lesson to listen. Never rejects: resolves {transcript} (text, may be empty) or {code} (why not).
async function hear(prompt) {
    if (!canListen) {
        return {code: 'unsupported'};
    }
    try {
        const result = await request('listen', prompt ? {prompt: String(prompt)} : {});
        return {transcript: typeof result.transcript === 'string' ? result.transcript : ''};
    } catch (error) {
        return {code: (error && error.code) || 'failed'};
    }
}
```

Use it from a click handler:

```js
micButton.hidden = !canListen;              // after init
micButton.addEventListener('click', async () => {
    const heard = await hear('Say: ' + target);
    if (typeof heard.transcript === 'string') {
        checkAnswer(heard.transcript);          // your own lenient check
    } else if (heard.code !== 'cancelled') {
        showListenProblem(heard.code);          // your own code: tell the learner (denied, failed, unsupported)
    }
});
```

**Continuous listening widgets.** Some widgets should keep listening without making the user press start and stop on
the mic button for each utterance, e.g. an arcade game where words on the screen are shot down as they are spoken. In
these cases ask for a **stream**: `request('listen', {stream: true}, onEvent)`. The recording then runs on, and each
time the speech service has finished with something the learner said (a turn, usually after a short pause), the
lesson sends you those words as an event, while the recorder is still going. The request is answered
`{ended: true}` when the recording ends: the learner pressed the recorder to stop, or the time ran out (30 seconds if
the teacher set nothing, at most 60). A widget that uses it needs `"minimumHostProtocol": 3`.

- An event is `{type: 'started'}` once the recorder is going, and `{type: 'words', transcript}` for each turn that
  is finished. `transcript` is only the words of that turn, as plain text, like what `hear()` gives. Treat each one
  as something the learner just said, and compare it the way you compare any answer. The words come about half a
  second after the learner stops: a turn is only sent once it is final, because a word the service is still
  working on can change.
- The learner presses the recorder once to start and once to stop, for the whole minute, not for each word.
  After the stop, or the end of the time, ask again: the recorder bar stays up, and the learner presses the recorder
  to carry on.
- **Ask for the longest recording.** The recorder stops when the item's "Longest recording" runs out: 30 seconds if
  nothing is set, 60 at most. A continuous listening widget wants the most, so set `timelimit` to `60` in the import
  (or tell the teacher to set the item's "Longest recording" to 60 seconds). A short limit such as 10 seconds makes
  the learner press the recorder again every 10 seconds.
- A turn ends when the learner stops for a moment, and the speech service decides when. A long pause in the middle of
  a sentence can split it ("ice ... cream" can arrive as two events), and several quick words can arrive together
  ("ticket table"), so do not rely on one event being one word or one whole sentence. A stream suits single words,
  short answers and word lists.
- Most lessons can give the words as they come. If `streamsLive` (from `listenStream` in `init`) is `false`, the
  lesson can only recognise a recording after it ends: you still get the words, all at once, when the learner
  stops. If the activity depends on speed, say so in your help text.

Give the learner one button that turns the microphone **on** and **off**. Add this to the 6c code (it uses `request()`
with an `onEvent`, `canListen` and `cancelRequest()`):

```js
// Calls onWords(text) for each thing the learner says while the recorder is on. Never rejects: resolves
// {ended: true} when the recording ends, or {code} (why not).
async function hearStream(prompt, onWords) {
    if (!canListen) {
        return {code: 'unsupported'};
    }
    const params = {stream: true};
    if (prompt) {
        params.prompt = String(prompt);
    }
    try {
        await request('listen', params, (data) => {
            if (data.type === 'words' && typeof data.transcript === 'string') {
                onWords(data.transcript);
            }
        });
        return {ended: true};
    } catch (error) {
        return {code: (error && error.code) || 'failed'};
    }
}

let micOn = false;      // what the learner chose with your On / Off button

async function micLoop(prompt, onWords, onStopped) {
    if (micOn) { return; }
    micOn = true;
    showMicState();                                // your own code: the button says On or Off
    while (micOn) {
        const askedAt = Date.now();
        const result = await hearStream(prompt, (text) => { if (micOn) { onWords(text); } });
        if (!micOn) { break; }                     // it was turned off while waiting
        if (result.ended) { continue; }            // the recording ended: ask again, the learner presses the recorder
        // The lesson ends a listen after two minutes with no recording and calls that 'failed': ask again.
        if (result.code === 'failed' && Date.now() - askedAt > 100000) { continue; }
        micOn = false;                             // cancelled in the bar, denied, unsupported, limit, any failure
        onStopped(result.code);                    // your own code: tell the learner why
    }
    showMicState();
}

function micOff() {                                // your Off button, and any time the game stops
    if (!micOn) { return; }
    micOn = false;
    cancelRequest('listen');                       // closes the recorder bar and releases the microphone
    showMicState();
}
```

- Call `micOff()` when the game is paused or ends (won, lost, "Play again"). Do not turn the microphone on by
  yourself: the learner turns it on, and a new game starts with it off.
- The loop stops on every code except the two-minute end, so it never asks again and again after an error. If the
  learner presses Cancel in the bar, `micOn` goes false and the button says Off.
- A page view allows 100 listens and each recording is one, so after a very long game the loop stops with `limit`:
  tell the learner.
- Tell the learner what to press: "Press On, then press the recorder and say the words. Press the recorder again
  to stop. If the time runs out, press it again to carry on."

## 6d. Result details: tell the teacher more than the score

A score such as 7 out of 10 does not say which answers were wrong. A widget that reports a score should normally
send the lesson a short list of details with it (it is still an option: leave it out if there is nothing useful to
tell), and the lesson shows them with the item's result: on the item's row of the learner's finish page (under
"See All Results", then "Answer Details: see details") and in the teacher's attempt report, in a box headed
"From the activity". Use it for what a teacher or
learner would want to know: the words that were missed, what was heard, which step went wrong.

- In the manifest: `"capabilities": {"grade": true, "details": true}` and `"minimumHostProtocol": 2`.
- `init` says whether the lesson will take them: `payload.capabilities.details` is `true` or `false`. It is `true`
  only if the teacher has set the item's score to "Use as the item grade" (`gradepolicy: 2` in an import, with
  `totalmarks`), because the results page lists only items that count in the grade. Send nothing when it is
  `false`; a message sent anyway is ignored.
- The message is `details`, with the payload `{summary, rows}`. Both parts are optional:
  - `summary`: one line of text, at most 200 characters ("7 of 10 words").
  - `rows`: a list of at most 20 rows. Each row is `{label, value, ok}`: `label` is text of at most 80
    characters (required), `value` is text of at most 200 characters, and `ok` is `true` (shown with a tick),
    `false` (shown with a cross) or left out (no mark). Use them in order, most important first.
  - Every text is plain text. Markup, links and web addresses are taken out, and long text is cut. A value that is
    not text, a list that is too long or a row with no label makes the lesson drop the whole message, without
    an answer, so keep to this shape.
- The lesson keeps the last `details` message. Send it when the learner finishes a try, together with the score
  (if they try again, send it again); send `{}` to clear it. A widget that sends no details shows none.
- It does not replace the score: report that with `reportGrade()` as before. The learner's browser sends the
  details with the rest of the answer, so a learner could change them, as they could the score: use them to inform,
  never to decide anything.
- Only send what the learner may see. Do not put the answers to questions they have not done in `value`. In a
  recall task, list only what they have already found, and the rest after the reveal.
- Write the labels and values in the interface language `init` gave you, as the learner and teacher read them as
  they are. The words of the activity itself (the target-language words) stay as they are.

```js
// In the existing listener, in the init branch, after gradeReportingEnabled is set:
//     canSendDetails = !!(payload.capabilities && payload.capabilities.details === true);

let canSendDetails = false;

// summary: text (or ''). rows: [{label, value, ok}] with ok true, false or left out. Call it with the score.
function reportDetails(summary, rows) {
    if (canSendDetails && instanceId) {
        send('details', {summary: String(summary || ''), rows: rows || []});
    }
}
```

For example, after a spelling test: `reportGrade(7, 10); reportDetails('7 of 10 words', missed.map((w) => ({label: w.target, value: 'you wrote ' + w.typed, ok: false})));`

## 6e. Using more than one of these

An activity can speak, listen and send details. Speaking and listening are options (most activities use neither, or
one), while details usually go with a score. The code in 6b to 6d shares `request()` and the response listener, so
include that once. Put the script in this order:

1. `STRINGS`, `DEFAULT_LANGUAGE` and your own code. Your code must not use the reference code's variables
   (`embedded`, `params`, `PROTOCOL`, `instanceId`, `send`) at load time, because they are declared in step 3 and
   a `const` or `let` can not be read before its line has run. Put what needs them inside functions that run
   later, such as `applyLanguage()` and click handlers.
2. The code from 6b (`request()` to `say()`), 6c (`canListen`, `hear()`, and for a stream `streamsLive`,
   `hearStream()`, `micLoop()`, `micOff()`) and 6d (`canSendDetails`, `reportDetails()`) for the abilities you use. Leave out `speakVoices` and `say()` if the widget does not speak.
3. The reference code from section 6, last: its final lines call `applyLanguage()` and send `hello`.

In the `init` branch of the reference code's listener, after `gradeReportingEnabled` is set, add the line for each
ability you use, and `rejectPending()` once:

```js
        speakVoices = (payload.capabilities && Array.isArray(payload.capabilities.speak)) ? payload.capabilities.speak : [];
        canListen = !!(payload.capabilities && payload.capabilities.listen === true);
        streamsLive = !!(payload.capabilities && payload.capabilities.listenStream === true);   // a stream only
        canSendDetails = !!(payload.capabilities && payload.capabilities.details === true);
        rejectPending();
        showAbilities(); // your own function: show or hide buttons to match what the lesson can do
```

A second `init` (the lesson restarted the session) runs the same lines again, so `showAbilities()` must be safe to
call more than once.

## 7. Scores

- Only for activities with a score (`capabilities.grade: true`), and only when `init` said
  `gradeReportingEnabled: true` (`reportGrade()` above checks that). The teacher turns the score on with the
  item's Score setting (`gradepolicy` in an import): `0` ignore it, `1` save it but do not grade it, `2` use it as
  the item's grade, worth `totalmarks` marks. A widget meant to count needs `2`: say so when you hand it over.
- `earned` and `possible` are **whole numbers**: `possible` at least 1, `earned` from 0 to `possible`. Never
  percentages, decimals or strings. Example: 3 right out of 4 is `reportGrade(3, 4)`.
- **The lesson takes the last score it receives.** `reportGrade()` sends it as final, and a score
  that is not final is ignored. So:
  - one try (a quiz): report once, when the try ends (e.g. on the results screen);
  - a Check button: report at every Check, so the last Check is the score (a running score after each answer
    works the same way);
  - a game the learner can play again: report at the end of each try, so the last try is the score.
- If the learner leaves the item before the widget has reported anything, a score that is used as the grade counts
  as 0 out of the marks. Tell them on the screen what to do first ("Press Check before you go on").
- The widget never moves the lesson on; the learner does that with the lesson's own controls. Do not name those
  controls (Next, Finish and so on) in the widget's text: which button the lesson shows depends on the lesson, and
  can change after the widget is made. Say "before you go on" instead.
- A widget that reports a score should normally send details with it (section 6d): the score says how many, the
  details say which. Send them together with the score, when the try ends or at each Check, so that both come
  from the same try.
- An activity with no score is fine: set `capabilities.grade` to `false` and never call `reportGrade()`. It has no
  details either.

## 8. Quality

- Real interactions, no dead controls. Clear instructions in the interface language.
- Accessible: real `<button>` elements, keyboard use, visible focus, labels, alt text, enough contrast, no
  meaning by colour alone. Announce feedback that appears later (`aria-live="polite"`).
- Mobile first: works at 320 px wide, in portrait and landscape, with tap targets of at least 44 px.
- Give images `width`/`height` or `aspect-ratio`, so the page does not jump while they load.

## 9. Export checklist

Check before you hand over the file, and fix anything that fails:

- [ ] One HTML file with the manifest block in its `<head>`; the block is valid JSON with the right `id` and
      `type`; `uiLanguages` lists exactly the languages in `STRINGS`; `capabilities` match what the widget does.
- [ ] Nothing is loaded from another site: no CDN `<script>` or `<link>`, no web fonts, no remote images.
- [ ] No `localStorage`, `sessionStorage`, IndexedDB, cookies, `eval`, `alert`/`confirm`/`prompt`,
      `window.open` or `target="_blank"`.
- [ ] No syntax errors; the widget works on its own. If your preview lets you add `?lang=xx` to the address, try
      each language; if not, check that every key of `STRINGS` exists in every language.
- [ ] The protocol code checks `event.source`, `event.origin` and `protocol`/`version`, sends to
      `parentOrigin` (never `"*"`), and includes `instanceId` after `init`.
- [ ] The height report measures the root element; no `100vh`/`height: 100%` on `html`, `body` or the root; no
      horizontal scroll at 320 px.
- [ ] Scores are whole numbers, reported only through `reportGrade()` when a try ends or at each Check; the
      learner is told what to press before they leave; you have said which Score setting the item needs; and the
      score is sent with details (6d) unless there is nothing useful to tell.
- [ ] Target-language content is the same in every interface language.
- [ ] If the widget speaks: `capabilities.speak` lists exactly the voices used, `minimumHostProtocol` is `2`,
      the text spoken is plain text in the language being taught of at most 300 characters, and the sound starts
      from a click or tap.
- [ ] If the widget sends details: `capabilities.details` and `capabilities.grade` are `true`, `minimumHostProtocol`
      is `2`, they are sent through `reportDetails()` only when `init` said they are on, with at most 20 rows of
      plain text, and nothing in them that the learner should not see.
- [ ] If the widget listens: `capabilities.listen` is `true`, `minimumHostProtocol` is `2`, the prompt is plain
      text of at most 150 characters, the answer is checked leniently, the microphone button stays disabled until
      `hear()` returns, `cancelRequest('listen')` is called if the activity ends while one is open, and the learner
      is told when `hear()` gives a `code`.
- [ ] If the widget asks for a stream (`stream: true`): `minimumHostProtocol` is `3`, a game's On / Off button
      calls `micLoop()` and `micOff()`, `micOff()` is called when the game is paused or ends, each `words` event is
      compared leniently, the item's `timelimit` is `60`, and the learner is told to press the recorder once
      to start and again to stop.

## 10. When a ZIP is needed

Use a ZIP only for audio, video or images too large to put in the HTML file. Make it only if you can create
files; otherwise tell the teacher.

```text
manifest.json         the manifest (section 3, as a file), with "entry": "index.html"
index.html            the page
assets/...            audio, video, images
widget.js, widget.css optional, if not inline
```

- Put the files at the top of the ZIP (or all inside one folder). Reference them by **relative paths**
  (`assets/cat.webp`, never `/assets/cat.webp` or `https://...`).
- **Allowed file types only:** `html htm css js mjs json txt md vtt png jpg jpeg gif webp avif svg ico woff
  woff2 ttf otf mp3 m4a ogg oga wav mp4 webm`. Anything else rejects the ZIP.
- No hidden files (names starting with a dot), no `..` or absolute paths, no backslashes or `: * ? " < > |` in
  names, no symlinks, no password, no two names that differ only in case.
- **Limits:** ZIP at most 20 MB; at most 80 MB unpacked; each file at most 15 MB; at most 200 files; folders at
  most 8 deep.
- A ZIP widget can also load `locales/<tag>.json` with `fetch('locales/ja.json')` (relative URL), but inline
  `STRINGS` work just as well.
