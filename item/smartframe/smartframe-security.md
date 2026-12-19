# Smart Frame: how its contents are sandboxed

A Smart Frame item shows a page that a teacher uploads: one HTML file, or a ZIP of HTML, CSS,
JavaScript and media. That page can run any JavaScript its author wrote. This document explains
what stops that JavaScript from acting as the person who is viewing it, and what it can still do.

## Summary

- The page runs in a browser sandbox, in an anonymous origin of its own, not as part of the Moodle
  site.
- It cannot read Moodle's cookies, storage or pages, or the lesson page around it.
- It can only load files from its own folder. It cannot send requests to Moodle or to any other
  site, submit forms, open windows, or move the main page to another address.
- It can talk to the lesson only through a small set of messages: its height, an optional
  score, optional details of its result for the review pages, and requests for things the lesson
  chooses to offer (speaking a text aloud, and listening to the learner, who presses the lesson's
  own record button).

## Where the files are served from

The uploaded package is checked, unpacked into Moodle's file storage, and served by
`mod/minilesson/item/smartframe/widget.php`. Each file has an address of this form:

```
widget.php/<item id>/<revision>/<path in the package>
```

The revision is the SHA-256 hash of the uploaded file. Only the current revision of an item is
kept. A file never changes at a given address.

`widget.php` does not use a Moodle session, and it does not check who is asking. It sets
`NO_MOODLE_COOKIES`, so it does not read or set Moodle's session cookie. Anyone who has the
address can load the files. The revision makes the address hard to guess, but it is not a
password: do not put anything private in a Smart Frame package.

## The sandbox

The sandbox is applied in two places, so it holds both inside the lesson and when the page is
opened on its own:

1. The lesson's iframe has `sandbox="allow-scripts allow-forms"` and
   `referrerpolicy="no-referrer"`.
2. Every response from `widget.php` has a `Content-Security-Policy` header that starts with the
   same `sandbox allow-scripts allow-forms` directive. A browser applies it to the page even when
   someone opens the file's address directly in a tab.

The sandbox does not include `allow-same-origin`. This is the most important part. Without it,
the browser gives the page a unique, anonymous origin (shown as `null`), even though the files
come from the Moodle site's own address. As a result the page:

- cannot read or write Moodle's cookies, `localStorage`, `sessionStorage` or IndexedDB;
- cannot read the lesson page that holds it (the parent window) or any other Moodle page;
- cannot read the responses of requests to Moodle, so it cannot obtain a `sesskey`.

The sandbox also leaves out these permissions, so the page cannot:

- open pop-up windows or new tabs (`allow-popups`);
- move the main page, or the lesson, to another address (`allow-top-navigation`);
- open modal dialogs such as `alert()` (`allow-modals`);
- download files (`allow-downloads`);
- use the camera, microphone, location or other device features. The iframe has no `allow`
  attribute, and these features are off by default for a frame from another origin.

## The content security policy

The rest of the `Content-Security-Policy` header limits what the page can load or send:

| Directive | Effect |
|---|---|
| `default-src 'none'` | Anything not listed below is blocked. |
| `script-src <own folder> 'unsafe-inline'` | Scripts only from the page's own folder, or written in the page. |
| `style-src <own folder> 'unsafe-inline'` | Styles only from the page's own folder, or written in the page. |
| `img-src`, `media-src`, `font-src` `<own folder> data:` (and `blob:` for images and media) | Images, audio, video and fonts only from the page's own folder, or made by the page itself. |
| `connect-src <own folder>` | `fetch()`, `XMLHttpRequest`, `WebSocket` and `EventSource` only to the page's own folder. |
| `form-action 'none'` | A form cannot be submitted to any address. |
| `base-uri 'none'` | The page cannot change the base address that its links are resolved against. |
| `object-src 'none'`, `worker-src 'none'`, `manifest-src 'none'` | No plugins, web workers or web app manifests. |

"Own folder" means `widget.php/<item id>/<revision>/`, not the whole Moodle site. So the page cannot
send a request to any other Moodle address, such as `login/change_password.php`,
`user/editadvanced.php` or `lib/ajax/service.php`. The browser blocks the request before it is
sent.

`allow-forms` is in the sandbox only because some pages handle a form's submit event in
JavaScript, and without it the browser drops the event. `form-action 'none'` still stops the form
from being sent anywhere.

There is no `frame-ancestors` directive, because a lesson may itself be embedded in another site.
A Smart Frame page that some other site frames is still sandboxed, and can reach nothing.

Other headers on each file:

- `X-Content-Type-Options: nosniff`: the browser uses the file type that Moodle sends, and does not
  guess another one.
- `Referrer-Policy: no-referrer`: requests from the page do not reveal the address it came from.
- `Access-Control-Allow-Origin: *`: needed because the page's anonymous origin counts as another
  origin, even when it loads its own files. These files are public anyway (see above).

## An example: changing a password

Say a page's JavaScript tries to set the viewer's Moodle password, and an administrator opens the
lesson. The attempt fails for several separate reasons. Each one would stop it on its own:

1. `connect-src` and `form-action 'none'` stop the request from being sent to any Moodle address.
2. The page runs in an anonymous origin, so it cannot read a Moodle page to get the viewer's
   `sesskey`. Moodle rejects password changes, user edits and web service calls without it.
3. Requests from an anonymous origin count as coming from another site. Browsers then send
   Moodle's session cookie only if it is set with `SameSite=None`, which is a further barrier, not
   one to rely on.

## Checks when a package is uploaded

These checks protect the server, and keep the served files predictable:

- Only these file types are accepted, and each is served with a fixed `Content-Type`: HTML, CSS,
  JavaScript, JSON, plain text, Markdown, WebVTT, common image types (including SVG), web fonts,
  and common audio and video types. Any other file type rejects the package.
- File names are checked: they must be UTF-8, relative paths that stay inside the package. No
  absolute paths, no `.` or `..` parts, no hidden files or folders (names starting with `.`, such
  as `.htaccess`), no backslashes or other special characters, no links, and no two files with the
  same name.
- Password protected ZIPs are rejected.
- Size limits: 20 MB for the ZIP, 15 MB for any one file, 80 MB in total once unpacked, 200 files,
  and folders 8 levels deep. Sizes are measured while reading, and do not trust the sizes the ZIP
  says its files have.
- The package must have a valid manifest (`manifest.json`, or a manifest block in a single HTML
  file).
- Files are read into memory and saved to Moodle's file storage. Nothing is unpacked to the server's
  disk.

SVG files are served for display rather than forced to download. They are sandboxed by the same
header as the HTML pages.

## Messages between the page and the lesson

The page and the lesson talk with `postMessage`, using the `poodll-widget` protocol, version 1.
The lesson treats every message as untrusted:

- It only accepts messages from its own frame's window, with the anonymous origin `null`, and,
  after the first message, carrying a random instance id that the lesson gave the page.
- It accepts seven message types: `hello`, `ready`, `resize`, `grade`, `details`, `request` and
  `cancel`. Anything else is ignored.
- Nothing in a message is ever run, or added to the lesson page as HTML.
- `resize` sets the frame's height, kept between 120 and 5000 pixels.
- `grade` is only used when the item's grade setting allows it. It must be a final score, with
  whole numbers for points earned and points possible (possible between 1 and 100000, earned
  between 0 and possible). Otherwise it is ignored.
- `details` is only used when the lesson offered to take it, and only in the fixed shape described
  in "Result details for the review". Otherwise it is ignored.

The lesson sends the page its interface language, whether scores are reported and which of the
things in "Requests from the page" it offers. It sends no user details, and no Moodle data.

## Requests from the page

A page can ask the lesson to do something it cannot do itself, such as playing speech. The lesson
only does what the item offers. At present that is two actions, `speak` and `listen` (see below); a
request for anything else is answered "unsupported". The checks here apply to everything a page sends, because
the page is code nobody on the site has read.

- **Fixed shapes.** A request names an action and holds some parameters. The request id and the
  action name must match fixed patterns (letters and digits, and a short length). The action must
  be one of the lesson's own list: names such as `constructor` are not actions. A request that is
  not well formed is refused, and is not repaired.
- **Parameters are copied.** They are copied value by value into new plain objects, so nothing the
  page built (a getter, a prototype) comes along. Only objects, lists, text, finite numbers,
  `true`, `false` and `null` are allowed, at most four levels deep, with at most 500 values and
  4096 characters of JSON. Keys named `__proto__`, `constructor` or `prototype` are refused.
- **Limits.** A page can have one request open per action and four in all, an action can limit how
  many a page view may make, and every action has a time limit. A page can cancel a request. When
  a page reloads or is removed, what it had open is stopped and no answer is sent.
- **Answers are fixed text.** An answer is a result, or an error code from a short list with a
  fixed message. Text from a server, a speech service or an error is never passed back to the page.
  A result is a small plain object.
- **Events while a request is open (protocol 3).** An action can tell the page something before it
  answers, as an `event` message, `{requestId, data}`. It is sent only while that request is waiting
  and the page is still the one that asked. `data` is copied like a result is (a small plain object, at
  most 20000 characters of JSON), at most 200 events are sent for one request, and each one starts the
  request's time limit again, so a request that has gone quiet still ends. The page can send nothing
  through an event: it only receives them.
- **Text from the page is cleaned.** Any text that a page sends and the lesson uses (text to
  be spoken, a prompt, details for a review page) is cleaned before it is used: only plain text is
  kept. Control and invisible characters (including text direction overrides) are removed, as are
  `<` and `>`. Text that will be shown also loses links (`javascript:`, `data:`, `mailto:`,
  `https://` and the like), `www.` addresses and bare domain names, and is cut to a length limit.
  Text is only ever shown as text, never as HTML. Result details are also cleaned by the server, with
  the same rules, when the learner's browser posts them, because a posted answer is whatever a
  browser sent (see "Result details for the review").

### Speaking a text aloud

A page that declares it speaks (in its manifest, with `minimumHostProtocol` 2) can ask the lesson to
say a text in one of the item's two voices. What is and is not trusted:

- **The page chooses the text and one of two voices, nothing else.** The voices and the speed are
  set on the item by the teacher. The page can ask for slow speech but never for a voice name, and
  never for the SSML option, which would send its text to the speech service as markup.
- **The text is cleaned twice**, by the lesson page and again by the server, which does not trust the
  page because a learner's browser can call the service directly. Control and invisible characters
  and `<` `>` are removed, white space is collapsed, and the text is cut to 300 characters. Links are
  not removed from text that will be spoken (it becomes sound, not something that is displayed), so a
  page could make the lesson read out a web address. That is the whole of the effect.
- **The audio comes from the server.** The lesson page plays the address the service gives it, in an
  audio element: the page never gives an address, and the audio is never shown as a link or in a frame.
  The lesson page only plays web addresses that start with `http://` or `https://`.
- **Limits.** The server allows each learner 300 requests for each item in an hour (cached audio counts
  too), and the lesson page allows 100 in one page view. The service only answers for a Smart Frame item
  of the lesson it is asked about, to someone who can view that lesson, and for a voice the page
  declared.
- **What is sent out.** The cleaned text, the voice and the speed go to the speech service that the rest
  of the plugin already uses for text to speech, which receives a hashed form of the user name as it does
  for other items. A page that includes what a learner typed in its text sends that to the speech service,
  so a page should not do that for private information.
- **What the page learns.** Only that the text was played, or one of a short list of error codes with fixed
  wording. It is never told what the speech service or the server said.

### Listening to the learner

A page that declares it listens (`"listen": true` in its manifest, with `minimumHostProtocol` 2, or 3 if it
asks for a stream, below) can ask the lesson to listen to the learner and give back what was said. The
page never gets the microphone: the sandbox has no access to it. What is and is not trusted:

- **The learner does it, in the lesson's own controls.** The lesson shows its own speech recorder in a
  panel under the frame, in the lesson page, outside the sandbox. The browser's microphone permission
  and the click that starts and stops the recording are the learner's, as in the free speaking item.
  A page cannot start a recording by itself: it can only open the panel and wait.
- **The prompt is the page's text, shown outside the sandbox.** The page can send a prompt of up to 150
  characters, to say what to speak. It is cleaned with the strict rules above (no links, no `<` `>`, no
  invisible or direction characters), set as text only, and shown in a box headed "From the activity",
  so it cannot pass for a Moodle message or carry a link. It is cleaned by the lesson page; it is never
  sent to a server.
- **The page gets text, not audio.** What comes back is `{transcript}`: the words that were recognised, as
  plain text, cut to 2000 characters. The recording is not saved (the recorder is not told to save or
  convert it) and the page does not get it. The transcript is what the learner said, so a page should
  not ask for private information.
- **What is sent out.** The audio goes to the speech recognition service that the plugin's other speech
  items use, in the same way as in the free speaking item. Nothing is stored in Moodle for it (the item
  is still a `null_provider`), and the page's prompt is not sent anywhere.
- **Limits.** One request at a time. The lesson page allows 100 in one page view, and every recording
  is limited to the item's time limit (30 seconds if there is none, 60 at most), because each one costs
  speech recognition. A request that is not answered ends after two minutes. No recording happens
  unless the learner presses the recorder's button.
- **Leaving.** Cancel, the page cancelling, the page reloading, the learner leaving the item and the time
  limit all stop the recording and release the microphone. Words that arrive late from a recording that was
  cancelled are thrown away, and are never given to a later request.
- **A stream gives the words sooner, and nothing more.** A page can ask `{stream: true}` to get the words
  while the recording is still going, as events: `{type: 'started'}` once the recorder is going, and
  `{type: 'words', transcript}` for each turn the recogniser has finished (the transcript cut to 2000
  characters, as above). Only finished turns are sent, because the words of a turn can change until it is
  over. The page learns nothing that it would not learn when the recording ends: only the time it learns it
  differs. The recording is still the learner's own press of the recorder's button, limited to the item's
  time limit (60 seconds at most), and the page cannot restart it: when it ends the request is answered
  `{ended: true}`, and the page can ask again, but the learner must press the recorder again. The recorder's
  button is also the learner's way to stop. A recogniser that does not work as the learner speaks gives all
  the words in one event at the end. To get the finished turns, the lesson's recorder is given a callback
  that it calls only for a recorder that asked for it, so no other item is affected.
- **When it is not offered.** The page is told it cannot listen (and a request is "unsupported") when its
  manifest does not declare `listen`, or the site has no speech service set up. A learner who refuses the
  microphone gives the page `denied`. The page must work without it, with a typed answer.
- **What the page learns.** The words, or one of a short list of error codes with fixed wording. It is
  never told what the speech service or the browser said.

## Result details for the review

A page that declares `details` (and a score, `grade`, with `minimumHostProtocol` 2) can send the lesson a
short list of details about its result, such as which words were missed. They are shown with the item's
result, under "See answer details" on the learner's finish page and in the teacher's attempt report. The
lesson only takes them when the item's score is set to "Use as the item grade", because those pages list
only items that count in the grade; for other items the page is told they are off and a message is ignored.
Details are text that a page chose, shown to a teacher and a learner, so they are handled in three places:

- **In the lesson page.** The message is `{summary, rows}`, where `summary` is at most 200 characters and
  `rows` at most 20 rows of `{label, value, ok}` (label at most 80, value at most 200, `ok` true, false or
  left out). The lesson builds a new object from those fields only, with every text cleaned with the strict
  rules above. A message in the wrong shape (a list too long, a text that is not text, a row with no label)
  is dropped whole, not repaired. The last valid message is kept, and an empty one clears it.
- **When the answer is posted.** The learner's browser posts the details with the rest of the item's step, and
  a learner can post anything, as easily as a page can. So the server cleans them again, with the PHP version
  of the same rules, before the step is stored: `widgetdetails` is replaced by a clean copy, or removed if it
  is not in the right shape or says nothing. What is stored is therefore always clean and small (at most
  about 5800 characters for an item). The rest of the step is stored as it was posted, as for every item type.
  This is a method the item type provides (`clean_posted_step()`) and `update_step_grade()` calls for the
  item a step belongs to; item types that do not need it keep the step as it is.
- **When they are shown.** Only as text, in a box headed "From the activity" that is labelled as coming from
  the page. The template escapes every field and has no unescaped output, the text has its own direction
  (`dir="auto"`), and a tick or a cross is also given in words for screen readers. The details are not part of
  any spreadsheet or report column: the attempt reports use fixed columns, and the privacy export is the
  user's own data as JSON. A stored copy that is not in the right shape (an attempt saved by an older version,
  say) is read defensively: what cannot be read is left out.

The page gets nothing back from a `details` message.

## What the sandbox does not prevent

- **Misleading content.** The page decides what it shows. It could show a fake login box or other
  false instructions. Its ways of sending out what someone types are limited, but not all of them
  are closed:
  - The score and the result details: points earned and points possible are numbers the page chooses,
    and teachers can see them in the lesson's reports. A few characters could be hidden in them. The
    details are up to about 5800 characters of plain text that the page chooses, shown to the teacher and
    the learner; the page could put something someone typed into it there.
  - WebRTC: a page can start a peer connection, and the server lookups that a peer connection
    makes are not covered by browser content security policies. This is a general limit of these
    policies, not something specific to Moodle.
  Both only matter if someone types private information into the page.
- **Unsuitable content.** Nothing checks what the page says or shows.
- **Heavy pages.** A page can use a lot of processor time or memory, and slow down the learner's
  browser tab.
- **Very old browsers.** The protection relies on the browser supporting iframe sandboxes and
  `Content-Security-Policy`. All current browsers do.
- **Private files.** The files are public to anyone with their address (see "Where the files are
  served from").

## Who can add Smart Frame items

Adding or editing items needs the capability `mod/minilesson:itemedit`, which is marked
`RISK_XSS`. By default the editing teacher and manager roles have it. A site that does not want teachers to
add pages with their own JavaScript can disable the Smart Frame item type on the MiniLesson item
types page in site administration.

## The code

- `widget.php`: serves the files.
- `classes/local/widgetstore.php`: stores the files, and sets the policy and headers (`csp()`,
  `serve()`).
- `classes/local/package.php`: checks uploaded packages.
- `templates/smartframe.mustache`: the sandboxed iframe.
- `amd/src/widgethost.js`: the lesson's side of the message protocol (and the first cleaning of details).
- `classes/itemtype.php`: `clean_posted_step()` (the server's cleaning of details) and `prepare_result()`.
- `classes/local/widgettext.php`: the text cleaner and `clean_details()`.
- `templates/smartframeresults.mustache`: how the details are shown.
- In the parent plugin: `item::clean_posted_step()` (does nothing by default) and the call in
  `utils::update_step_grade()`.
- `amd/src/listenpanel.js`: the panel and recorder used when a page asks to listen.
- `classes/external/speak.php`: the web service behind `speak`.
