# Changelog

## 1.2.1 (2026-12-17)

- Changed: the plugin is now called Exit Tickets Plus. The component is still `mod_exitticket`, so existing activities and data are unaffected.
- Fixed: the public link's limit of 120 answers a minute now counts each minute on its own. Before, it went on counting while answers kept arriving less than a minute apart, so a large class could be refused.
- Fixed: restoring a backup never switches on a public link, even if the backup file was edited to hold one.
- Fixed: students can no longer fetch a question's picture, sound or video by its address before the ticket opens or after it closes.
- Fixed: a scale label over 100 characters shows a message instead of a database error.
- Fixed: the student's name is escaped in the message shown after a reset.

## 1.2.0 (2026-12-10)

- New: **Public link**. An anonymous ticket can also be answered without logging in. Tick *Public link* in the settings; the QR code page then shows a link with a random code, students scan it and answer, and the teacher can switch it off or make a new link (the old one stops working). One answer per browser (a cookie, so approximate), at most 500 responses and 120 a minute. Answers are stored exactly like logged-in anonymous ones, with no user, attempt, time or log entry, and are mixed in the same results (shown from three responses). The report works with no student enrolled.
- The minimum of three responses is not a guarantee when the link is on, because anyone with the link can add answers; the help text and README say so. A ticket handles one public answer at a time, so concurrent requests cannot pass the 500-response and 120-a-minute limits, and a section or subsection that is hidden or restricted stops the link too.
- The activity and QR code pages now show the total number of responses for a ticket with a public link, and say when three are still needed. The total, and the report in a course with no students, stay after the link is switched off. With no students to list, the report opens on the Summary tab.
- The public page works for a ticket with no description (it crashed in the first 1.2.0 build).
- The link works only while the ticket is open and its activity, section and course are visible, and not when the activity has an access restriction. It is not copied by backup, restore or duplication. The page uses no Moodle theme or session, and its pictures, sound and video come through `public_file.php`, which works only with the link.
- Fixed: pictures and files in an activity description (intro) now display; before, they were refused.
- The settings form's anonymous choice is now also fixed once anyone has answered through the public link; the question list locks then too.
- Database: `exitticket.publiclink` and `exitticket.publictoken` (unique) added, and a cache definition for the answer rate limit. The upgrade is automatic.

## 1.1.3 (2026-12-10)

- Downloads: the quote that stops a spreadsheet running an answer, name or identity field as a formula now also covers the full-width forms of `=`, `+`, `-` and `@`, and spaces or invisible characters in front of them. Text that is not valid UTF-8 is checked byte by byte. A lone `-` is still left as it is. No database change.
- Tests: more cases for the quoting rule.

## 1.1.2 (2026-12-10)

- Security hardening: question files are shown in the browser only if they are pictures (not SVG), sound or video. Any other file, such as HTML, SVG, PDF or text, is always downloaded. The file picker's type list may not be enforced on the server, so a teacher could have stored an HTML file that ran in a student's session; no such case is known.
- Downloads: an answer, name or identity field that starts with `=`, `+`, `-` or `@` gets a leading `'`, so Excel and LibreOffice do not run it as a formula. Moodle 5.1.10 and 5.3 already do this in core; this covers earlier 5.1 releases. Nothing is quoted twice.
- Tests: file types served inline or downloaded, the new download rule. No database change.

## 1.1.1 (2026-12-10)

- Accessibility: the links in the question list are now named "Edit question 1", "Move up question 1", "Move down question 1" and "Delete question 1" for screen readers (new string `questionnumbersuffix`). Only the hidden part of the link text changed.
- Tests and CI only otherwise: a check that the report's query count does not grow with the number of students, accessibility checks for anonymous ticket pages, and a stricter CI matrix (each branch's lowest database, MariaDB 11.4 on 5.3, SCSS deprecation check). The download now checks the full-names permission once instead of once per row. No database change.

## 1.1.0 (2026-12-09)

- New: **Anonymous responses** setting. The teacher still sees who has submitted, but the answers are stored with no link to the student: no user, no attempt, no time, only a random code that groups one response. Responses show as "Response 1, 2, 3..." in an order that does not follow who submitted first, and only once at least three students have submitted.
- An anonymous ticket tells students it is anonymous instead of showing their name, shows no submission time or duration in the report, has no per-student reset, and its results are not split by group (in separate groups mode only teachers who can access all groups see them). The setting cannot be changed once a student has opened the ticket.
- Backup, restore, course reset, deleting the activity and the privacy provider handle anonymous answers.
- Database: `exitticket.anonymous` and `exitticket_answer.responsekey` added; the unique index of answers now includes the key. The upgrade is automatic.

## 1.0.2 (2026-12-09)

- Fixed: since 1.0.1 the QR code page showed Moodle's breadcrumb, title and tabs above the code,
  which pushed the bottom of the code off the screen in an ordinary browser window. They are
  hidden on that page again; the page keeps its own title and a link back to the ticket.
- Documentation: new screenshots of the QR code page and the student phone view.

## 1.0.1 (2026-12-09)

- Works with the Accessibility plugin (local_accessibility): the student ticket and the QR code
  page now use Moodle's standard page layout, because that plugin does nothing on the "embedded"
  layout, and its text size, colour and spacing settings were lost on these pages. Moodle's top
  bar and breadcrumb now show above the ticket.
- Fixed: the plugin's "hide images" and "dim images" settings hid or faded the QR code. It now
  stays fully visible.

## 1.0.0 (2026-12-09)

- First stable release. The 0.9.0 beta was tried in a pilot class (phones, Excel export, screen
  reader) with no open problems. No change to how the plugin works.

## 0.9.0 (2026-12-09)

- First beta, for a pilot class. No change to how the plugin works.
- README with install steps, a teacher quick-start with screenshots, and a note for students.
- `scripts/build-zip.sh` builds the release zip and checks it.

## 0.7.0 (2026-12-09)

- Fixed: on Moodle 5.3 the course navigation footer covered the Submit button on phones. It is
  now left off the student ticket and the QR code page.

## 0.6.0 (2026-12-09)

- Backup, restore and duplication, with or without students' answers.
- "Student must submit the exit ticket" activity completion rule.
- Course reset can delete all answers (questions are kept) and moves the opening and closing times.
- Opening and closing times show on the course page, in the calendar and on the timeline.
- Log entries for viewing, starting, submitting, resetting and reading responses.
- The time the page was on screen is recorded, so the report can mark a ticket left open as "Idle".

## 0.5.0 (2026-12-09)

- A responses report with three tabs: Participants (status, time submitted, time taken and an
  "Idle" mark), Summary (counts and bars for each question, and the written answers) and
  Individual (every student's answers). It follows the activity's group setting.
- Download of all responses as CSV, Excel or ODS.
- Teachers who can reset attempts can let one student answer again.

## 0.4.0 (2026-12-09)

- A QR code page to project at the end of class, with the ticket's address, a count of
  students who have submitted, and Copy link and Print buttons.
- The teacher's page shows the submitted count. Both counts follow the activity's group setting.

## 0.3.0 (2026-12-08)

- Students can answer the ticket on one page designed for phones, with images, audio and
  video, and send it once. The time taken is recorded.
- Messages for a ticket that is not open yet, closed, empty or already submitted.
- Teachers can preview the student page.
- Privacy API: students' answers can be exported and deleted.
- Media uploads are limited to formats web browsers can show or play.

## 0.2.0 (2026-12-08)

- Teachers can add, edit, reorder and delete up to five questions on a new "Edit questions" page.
- Five question types: one answer, several answers, scale 1 to 5, yes/no and short text.
- Each question can have an image, audio or video file with alt text and a transcript.
- Optional opening and closing times in the activity settings.
- Once students have started, question types, options and scale labels are locked and
  questions cannot be deleted.

## 0.1.0 (2026-12-08)

- First scaffold: an installable, empty Exit Ticket activity.
