# Exit Tickets Plus (mod_exitticket)

An end-of-class exit ticket for Moodle. A teacher adds an **Exit Tickets Plus** activity with one to
five questions. At the end of class the teacher shows a QR code on the projector, students scan
it with their phones, log in to Moodle if needed, answer and press Submit. The teacher sees who
answered, how long it took, a summary of each question and every student's answers, and can
download them as CSV, Excel or ODS.

**Status:** 1.2.1 (stable). The first release was piloted with a real class on phones.

## Requirements

- Moodle 5.1, 5.2 or 5.3.
- Students' phones must be able to reach the site's address (`$CFG->wwwroot`): the QR code holds
  that address. A site that is only reachable as `localhost`, or only on a school network,
  will not work from a phone on mobile data.

## Install

You need to be a site administrator.

### From the zip file

1. Download `mod_exitticket_1.2.1.zip`. Do not unzip it.
2. Go to **Site administration > Plugins > Install plugins**.
3. Press **Choose a file...**, then **Upload a file**, choose the zip and press
   **Upload this file**. (If Moodle does not pick the plugin type by itself, press **Show more...**
   and choose "Activity module (mod)".)
4. Press **Install plugin from the ZIP file**. Moodle checks the file and says
   "Validating mod_exitticket ... OK".
   Press **Continue**. On the pages that follow, press **Continue**, then
   **Upgrade Moodle database now**, then **Continue**.

### By copying the folder

1. Unzip the file. It holds one folder named `exitticket`.
2. Copy that folder to `public/mod/` inside your Moodle folder, so that
   `public/mod/exitticket/version.php` exists. (Moodle 5.1 and later keep web files in `public/`.)
3. Either open **Site administration > Notifications** in a browser and press
   **Upgrade Moodle database now**, or run this from the Moodle folder (the one that holds
   `admin/`, not `public/`):

   ```
   php admin/cli/upgrade.php --non-interactive
   ```

### Check that it worked

Open **Site administration > Plugins > Plugins overview**. "Exit Tickets Plus" (`mod_exitticket`)
should be listed as an activity module, version 1.2.1. In any course, turn editing on and use
**Add an activity or resource** to add an **Exit Tickets Plus** activity.

## Using it

See `docs/teacher-quickstart.md` in the repository for a one-page guide with screenshots, and
`docs/student-note.md` for three lines you can paste into a course. In short:

1. Add an Exit Tickets Plus activity, open it and choose **Edit questions**.
2. Choose **Show QR code** and project it.
3. Choose **Responses** to see who answered and what.

## What it does

- Five question types: one answer, several answers, scale 1 to 5 with labels you write,
  yes/no, and short text (500 characters). Each question can have one image, audio or video file
  (with alt text and a transcript) and its own text with embedded media.
- Students log in and answer once each. A teacher can reset one student. An anonymous ticket can also
  have a public link for students who are not logged in.
- Optional anonymous mode: the teacher sees who has submitted, but the answers are stored with no
  link to the student (see "Anonymous tickets" below).
- The time from first opening the ticket to pressing Submit is recorded on the server. A ticket
  taking over ten minutes, or with the page hidden for over two, is marked "Idle" in the report.
- Optional opening and closing times, shown on the course page, calendar and timeline.
- Groups: in separate-groups mode a teacher sees only their own groups' students.
- Completion rule "Student must submit the exit ticket".
- No grades.
- Backup and restore (with or without answers), course reset (deletes answers, keeps questions),
  duplication, and the Moodle privacy API (export and delete a student's answers).

## Works with the Accessibility plugin

The student ticket and the QR code page work with
[local_accessibility](https://marketplace.moodle.com/plugins/local_accessibility): its panel
appears on both pages, and a student's text size, spacing, font, colour scheme, link and focus
settings apply to the ticket. Tried with its version 3.0.10 on Moodle 5.3 at 200% text, high
contrast, yellow on black, dark, cream with a reading ruler, and with images hidden or dimmed.
The QR code stays visible and black on white whatever the setting. Its panel does not appear on
Moodle's "embedded" page layout, so these pages use the standard one, which shows Moodle's top
bar and breadcrumb above the ticket. On the QR code page Moodle's breadcrumb, title and tabs are
hidden, so the whole code, its address and the student count stay in view when projected.

## Anonymous tickets

Tick **Anonymous responses** in the settings to make a ticket anonymous. Students still log in,
so only enrolled students can answer, and only once, and the Moodle completion rule still works.
What changes is where the answers go:

- An anonymous answer is saved with no user, no attempt and no time, only a random code that
  keeps one response's answers together. The student's own record keeps only that they
  submitted, and when, not how long they took.
- The responses are shown as "Response 1, 2, 3..." in the order of those random codes, not the
  order they arrived in. They are hidden until there are at least three responses.
- The Participants tab lists who has submitted, with no times. There is no reset for one
  student, because their answers cannot be found. Downloads have no names.
- Results are not split by group, so in separate groups mode only teachers who can access all
  groups see them.
- The setting is fixed once a student has opened the ticket.
- Backup, restore, duplication, course reset and deleting the activity keep to this: anonymous
  answers are included with user data and removed with it. A user's data export and deletion
  cover their submission record, but cannot find their answers, because they are not linked to
  them.

This is anonymous in the report and in the data the plugin owns. It does not hide what a site
administrator can read in Moodle's logs (who submitted, and when). The database also keeps rows
in the order they were saved, so someone who reads the tables can line the answers up with the
order of submissions; backup files leave that order out. And a teacher who reloads the report
after each student submits can notice which response is new. Tell students what is and is not
hidden, especially in a small class.

## Public link

An anonymous ticket can also be answered without logging in. Tick **Public link** in the settings
(it needs **Anonymous responses**). The QR code page then shows the public address instead of the
login address, and students scan it and answer, with no account.

- The address has a random code. Anyone who has it can answer, so share it only with the class.
  **Make a new link** on the QR code page gives a new code and the old one stops working.
- One answer is allowed from each browser, using a cookie. It is a courtesy, not a lock: a student can
  answer again from another browser or in private mode, so count the answers as approximate. For the
  same reason the minimum of three responses is not a guarantee: anyone with the link can add answers
  to reach it. With a public link on, do not rely on that minimum to protect one student in a small class.
- A public answer is saved exactly like a logged-in anonymous one: no user, no attempt, no time, only a
  random code. No log entry is written either, and the page starts no Moodle session. Nothing
  records who answered, so the Participants tab and the "submitted" count cover only students who
  logged in, and there is no completion tracking for the public link.
- Answers from both ways are mixed in the results and counted together: "Response 1, 2, 3...", shown
  once at least three have come in. The report adds the total and does not need any student to be enrolled.
- The link works only while the ticket is open (the opening and closing times apply) and the
  activity, its section and its course are visible. It does not work if the activity has an access
  restriction, because nobody is logged in to be checked. It stops when the public link is switched
  off. The link is not copied when the activity is duplicated, backed up or restored.
- A ticket takes at most 500 responses, and 120 public answers a minute, so a leaked link cannot fill the
  database. There is no way to remove single responses, so switch the link off or make a new one
  as soon as the lesson ends.
- Students see the questions with their pictures, sound and video through a separate address that works
  only with the link. Moodle's theme and navigation are not shown on the page.

## Capabilities

| Capability | Default roles |
|---|---|
| `mod/exitticket:addinstance` | Teacher (editing), Manager |
| `mod/exitticket:view` | Student, Teacher, Teacher (editing), Manager |
| `mod/exitticket:submit` | Student |
| `mod/exitticket:viewreport` | Teacher, Teacher (editing), Manager |
| `mod/exitticket:resetattempt` | Teacher (editing), Manager |

Adding and editing questions needs `moodle/course:manageactivities`.

## Limits

- At most five questions per ticket, and two to six options in a choice question.
- Once any student has started, a question's type, options and scale labels cannot change and
  questions cannot be deleted (their text and media can).
- Uploaded media must be a format browsers can play (for example JPG, PNG, MP3, M4A, MP4).
- Anonymity is a setting of the ticket, chosen before anyone answers, by logging in or through the public
  link. A ticket cannot be made anonymous, or named, afterwards.

## Uninstall

**Site administration > Plugins > Plugins overview**, then **Uninstall** next to Exit Tickets Plus.
This deletes every Exit Tickets Plus activity in every course, with all questions and answers. Back up first.

## Licence

GNU GPL v3 or later. See `LICENSE`. Author: Bill White (SenseiMoodle).
