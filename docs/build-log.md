# Build log

## Phase 0: environment and scaffold (2026-12-08)

### Environment
- New site `~/test/moodle-5.1`: shallow clone of `MOODLE_501_STABLE`, 5.1.10 (Build: 20261207),
  code under `public/`. PHP 8.4.26, MariaDB 11.8.6.
- Database `moodle51_et`; data folders `~/test/moodledata_51`, `phpunit_dataroot_51`,
  `behat_dataroot_51`; web address `http://localhost:8004`. Admin password is in
  `~/test/moodledata_51/admin-password.txt`.
- The older `moodle51` database and `m51*` folders were left untouched.
- `composer.phar` copied from `~/test/moodle`; `npm ci` done.

### Choices that differ from the plan
- `$plugin->requires` is 2025100600 (5.1.0, read from tag `v5.1.0`), not the checkout's
  2025100610, which would shut out earlier 5.1 sites.
- Phase 0 also needed the `exitticket` table, `mod_form.php`, `view.php` and `index.php`,
  or an activity could not be added.
- Only `pix/monologo.svg`; no `icon.svg`.
- Added `LICENSE`, a null privacy provider (to be replaced when answers are stored) and one
  Behat smoke test.
- `FEATURE_BACKUP_MOODLE2` is false until Phase 5, so the activity cannot yet be backed up
  or duplicated.

### Module name check
```
$ core_component::is_valid_plugin_name('mod', ...)
is_valid_plugin_name(mod, exit_ticket) = false
is_valid_plugin_name(mod, exitticket) = true
```

### Install, uninstall, reinstall
```
$ php admin/cli/upgrade.php --non-interactive
--- upgrade 1
-->mod_exitticket
++ Success (0.26 seconds) ++
== Setting new default values ==
Command line upgrade from 5.1.10 (Build: 20261207) (2025100610) to 5.1.10 (Build: 20261207) (2025100610) completed successfully.
exit 0
```

```
$ php admin/cli/uninstall_plugins.php --plugins=mod_exitticket --run
--- uninstall
Uninstalling: mod_exitticket	Exit Ticket
-->exitticket
++ Success ++

exit 0
table exists: false
capabilities left: 0
```

```
$ php admin/cli/upgrade.php --non-interactive
--- upgrade 2
-->mod_exitticket
++ Success (0.26 seconds) ++
== Setting new default values ==
Command line upgrade from 5.1.10 (Build: 20261207) (2025100610) to 5.1.10 (Build: 20261207) (2025100610) completed successfully.
exit 0
```

### PHPUnit site (mod_choice used as proof; the plugin has no PHPUnit tests yet)
```
$ php public/admin/tool/phpunit/cli/init.php

PHPUnit test environment setup complete.
```

```
$ vendor/bin/phpunit --testsuite mod_choice_testsuite
..................................................              113 / 113 (100%)

Time: 02:35.847, Memory: 115.00 MB

OK, but there were issues!
Tests: 113, Assertions: 462, PHPUnit Deprecations: 11.
```

### Behat
```
$ vendor/bin/behat --config ~/test/behat_dataroot_51/behatrun/behat/behat.yml --tags=@mod_exitticket
Moodle 5.1.10 (Build: 20261207)
Php: 8.4.26, mariadb: 11.8.6, OS: Linux 6.12.118+deb13-amd64 x86_64
Run optional tests:
- Accessibility: Yes
- SCSS deprecations: No
- Icon deprecations: Yes
Server OS "Linux", Browser: "chrome"
Started at 08-12-2026, 20:29
...............

2 scenarios (2 passed)
15 steps (15 passed)
0m47.57s (78.31Mb)
```

### Static checks, first run
`phpcs` gave two warnings and `savepoints` was called with an option it does not have.

```
=== moodle-plugin-ci phplint
 RUN  PHP Lint on mod_exitticket
PHP 8.4.26 | 10 parallel jobs
........                                                     8/8 (100%)


Checked 8 files in 0.2 seconds
No syntax error found
exit 0
=== moodle-plugin-ci phpcs --max-warnings 0
 RUN  Moodle CodeSniffer standard on mod_exitticket
.....WW. 8 / 8 (100%)



FILE: /home/bill/test/moodle-5.1/public/mod/exitticket/index.php
------------------------------------------------------------------------------------------------------------------------------------
FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
------------------------------------------------------------------------------------------------------------------------------------
 25 | WARNING | Expected login check (require_login, require_course_login, require_admin, admin_externalpage_setup) following
    |         | config inclusion. None found. (moodle.Files.RequireLogin.Missing)
------------------------------------------------------------------------------------------------------------------------------------


FILE: /home/bill/test/moodle-5.1/public/mod/exitticket/lib.php
------------------------------------------------------------------------------------------------------------------------------------
FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
------------------------------------------------------------------------------------------------------------------------------------
 25 | WARNING | Unexpected MOODLE_INTERNAL check. No side effects or multiple artifacts detected.
    |         | (moodle.Files.MoodleInternal.MoodleInternalNotNeeded)
------------------------------------------------------------------------------------------------------------------------------------

Time: 192ms; Memory: 10MB

exit 1
=== moodle-plugin-ci phpdoc
 RUN  Moodle PHPDoc Checker on mod_exitticket
/home/bill/test/moodle-5.1/public/mod/exitticket/view.php
/home/bill/test/moodle-5.1/public/mod/exitticket/mod_form.php
/home/bill/test/moodle-5.1/public/mod/exitticket/lang/en/exitticket.php
/home/bill/test/moodle-5.1/public/mod/exitticket/version.php
/home/bill/test/moodle-5.1/public/mod/exitticket/db/access.php
/home/bill/test/moodle-5.1/public/mod/exitticket/index.php
/home/bill/test/moodle-5.1/public/mod/exitticket/lib.php
/home/bill/test/moodle-5.1/public/mod/exitticket/classes/privacy/provider.php
exit 0
=== moodle-plugin-ci validate
 RUN  Validating mod_exitticket
> Found required file: version.php
> Found required file: lang/en/exitticket.php
> Found required file: lib.php
> Found required file: mod_form.php
> Found required file: view.php
> Found required file: index.php
> Found required file: db/install.xml
> Found required file: db/access.php
> In lib.php, found function exitticket_add_instance
> In lib.php, found function exitticket_update_instance
! Skipping validation of missing or optional file: db/upgrade.php
> In lang/en/exitticket.php, found language modulename OR pluginname
> In lang/en/exitticket.php, found language exitticket:addinstance
> In db/access.php, found capability mod/exitticket:addinstance
> In db/install.xml, found table exitticket
> In db/install.xml, found table prefixes exitticket OR mod_exitticket
> In tests/behat/add_exitticket.feature, found Behat tag @mod
> In tests/behat/add_exitticket.feature, found Behat tag @mod_exitticket
exit 0
=== moodle-plugin-ci savepoints

                                   
  The "-m" option does not exist.  
                                   

savepoints <plugin>

exit 1
=== moodle-plugin-ci mustache
 RUN  Mustache Lint on mod_exitticket
No relevant files found to process, free pass!
exit 0
=== moodle-plugin-ci grunt
 RUN  Grunt on mod_exitticket
Running "gherkinlint" task

Done.
exit 0
```

### Static checks after the fixes
PHPMD's own PHP 8.4 deprecation lines are cut.

```
=== moodle-plugin-ci phplint
 RUN  PHP Lint on mod_exitticket
PHP 8.4.26 | 10 parallel jobs
........                                                     8/8 (100%)


Checked 8 files in 0.2 seconds
No syntax error found
exit 0
=== moodle-plugin-ci phpcs --max-warnings 0
 RUN  Moodle CodeSniffer standard on mod_exitticket
........ 8 / 8 (100%)


Time: 117ms; Memory: 10MB

exit 0
=== moodle-plugin-ci savepoints
 RUN  Check upgrade savepoints on mod_exitticket
No relevant files found to process, free pass!
exit 0
=== moodle-plugin-ci phpmd
 RUN  PHP Mess Detector on mod_exitticket

exit 0
```

## Phase 1: data layer and teacher settings (2026-12-08)

Version 2026120801, release 0.2.0.

### Choices and differences from the plan
- All three new tables (question, attempt, answer) are created now; locking depends on attempts.
- The edit page needs `moodle/course:manageactivities`; the plan named no capability for it.
- Adding a question is still allowed after students have started; only type, options, scale
  labels and deletion are locked.
- The "Preview" button moves to Phase 2, because it needs the student view.
- Moodle takes a file's MIME type from its extension, so type detection cannot inspect content.
- The upload box accepts Moodle's whole `audio`, `video` and `image` groups, as the plan says.
  These include formats phones cannot show (for example .tif, .avi, .wma).

### Open items
- Core's `test_table_coverage` fails until the privacy provider is written (planned for Phase 5).
- The plan has no course reset support in any phase.

### Upgrade from 0.1.0 and schema check
```
$ php admin/cli/upgrade.php --non-interactive; php admin/cli/check_database_schema.php
-->mod_exitticket
++ Success (0.21 seconds) ++
== Setting new default values ==
Command line upgrade from 5.1.10 (Build: 20261207) (2025100610) to 5.1.10 (Build: 20261207) (2025100610) completed successfully.
exit 0
Database structure is ok.
exit 0
```

### Tables, saved rows and stored files
```
+------------------------------------------+
| Tables_in_moodle51_et (mdl\_exitticket%) |
+------------------------------------------+
| mdl_exitticket                           |
| mdl_exitticket_answer                    |
| mdl_exitticket_attempt                   |
| mdl_exitticket_question                  |
+------------------------------------------+
-- mdl_exitticket_question
+-----------------------+--------------+------+-----+---------+----------------+
| Field                 | Type         | Null | Key | Default | Extra          |
+-----------------------+--------------+------+-----+---------+----------------+
| id                    | bigint(10)   | NO   | PRI | NULL    | auto_increment |
| exitticketid          | bigint(10)   | NO   | MUL | NULL    |                |
| sortorder             | smallint(4)  | NO   |     | 0       |                |
| qtype                 | varchar(20)  | NO   |     |         |                |
| questiontext          | longtext     | NO   |     | NULL    |                |
| questiontextformat    | smallint(4)  | NO   |     | 0       |                |
| required              | tinyint(1)   | NO   |     | 1       |                |
| options               | longtext     | YES  |     | NULL    |                |
| scalelow              | varchar(100) | YES  |     | NULL    |                |
| scalehigh             | varchar(100) | YES  |     | NULL    |                |
| mediaalt              | longtext     | YES  |     | NULL    |                |
| mediatranscript       | longtext     | YES  |     | NULL    |                |
| mediatranscriptformat | smallint(4)  | NO   |     | 0       |                |
+-----------------------+--------------+------+-----+---------+----------------+
-- mdl_exitticket_attempt
+--------------+-------------+------+-----+------------+----------------+
| Field        | Type        | Null | Key | Default    | Extra          |
+--------------+-------------+------+-----+------------+----------------+
| id           | bigint(10)  | NO   | PRI | NULL       | auto_increment |
| exitticketid | bigint(10)  | NO   | MUL | NULL       |                |
| userid       | bigint(10)  | NO   | MUL | NULL       |                |
| timestart    | bigint(10)  | NO   |     | 0          |                |
| timefinish   | bigint(10)  | NO   |     | 0          |                |
| duration     | bigint(10)  | YES  |     | NULL       |                |
| activetime   | bigint(10)  | YES  |     | NULL       |                |
| status       | varchar(20) | NO   |     | inprogress |                |
+--------------+-------------+------+-----+------------+----------------+
-- mdl_exitticket_answer
+------------+------------+------+-----+---------+----------------+
| Field      | Type       | Null | Key | Default | Extra          |
+------------+------------+------+-----+---------+----------------+
| id         | bigint(10) | NO   | PRI | NULL    | auto_increment |
| attemptid  | bigint(10) | NO   | MUL | NULL    |                |
| questionid | bigint(10) | NO   | MUL | NULL    |                |
| answertext | longtext   | YES  |     | NULL    |                |
| answernum  | bigint(10) | YES  |     | NULL    |                |
+------------+------------+------+-----+---------+----------------+
-- rows saved by the browser test (Behat site, bht_ tables)
+--------+-----------+-------------+---------------------------------+----------+------------------+-----------+------------+-------------------------+
| id     | sortorder | qtype       | questiontext                    | required | options          | scalelow  | scalehigh  | mediaalt                |
+--------+-----------+-------------+---------------------------------+----------+------------------+-----------+------------+-------------------------+
| 243000 |         1 | multichoice | <p>Which word did you hear?</p> |        1 | ["ship","sheep"] | NULL      | NULL       |                         |
| 243001 |         2 | scale       | <p>How clear was the video?</p> |        1 | NULL             | Not clear | Very clear |                         |
| 243002 |         3 | yesno       | <p>Do you know this place?</p>  |        1 | NULL             | NULL      | NULL       | A coloured test pattern |
+--------+-----------+-------------+---------------------------------+----------+------------------+-----------+------------+-------------------------+
-- stored files
+----------------+---------------+--------+-------------+------------+----------+
| component      | filearea      | itemid | filename    | mimetype   | filesize |
+----------------+---------------+--------+-------------+------------+----------+
| mod_exitticket | questionmedia | 243000 | sound.mp3   | audio/mp3  |    18407 |
| mod_exitticket | questionmedia | 243001 | clip.mp4    | video/mp4  |    10889 |
| mod_exitticket | questionmedia | 243002 | picture.jpg | image/jpeg |     9059 |
+----------------+---------------+--------+-------------+------------+----------+
```

### Downloads over HTTP (dev site)
Core answers refused range requests with 407 on purpose (`core_renderer.php`).

```
demostudent   sound.mp3    whole  200 audio/mp3   18407 bytes 
demostudent   sound.mp3    range  206 audio/mp3     100 bytes bytes 0-99/18407
demostudent   clip.mp4     whole  200 video/mp4   10889 bytes 
demostudent   clip.mp4     range  206 video/mp4     100 bytes bytes 0-99/10889
demostudent   picture.jpg  whole  200 image/jpeg   9059 bytes 
demostudent   picture.jpg  range  206 image/jpeg    100 bytes bytes 0-99/9059
demooutsider  sound.mp3    whole  303 text/html    1506 bytes http://localhost:8004/enrol/index.php?id=2
demooutsider  sound.mp3    range  407 text/html   125363 bytes 
demooutsider  clip.mp4     whole  303 text/html    1506 bytes http://localhost:8004/enrol/index.php?id=2
demooutsider  clip.mp4     range  407 text/html   125363 bytes 
demooutsider  picture.jpg  whole  303 text/html    1506 bytes http://localhost:8004/enrol/index.php?id=2
demooutsider  picture.jpg  range  407 text/html   125363 bytes 
logged out    sound.mp3    whole  303 text/html    1501 bytes http://localhost:8004/login/index.php
logged out    sound.mp3    range  407 text/html   22825 bytes 
logged out    clip.mp4     whole  303 text/html    1501 bytes http://localhost:8004/login/index.php
logged out    clip.mp4     range  407 text/html   22825 bytes 
logged out    picture.jpg  whole  303 text/html    1501 bytes http://localhost:8004/login/index.php
logged out    picture.jpg  range  407 text/html   22825 bytes
```

### PHPUnit
The first run had one error: logged-out access is refused by a redirect, not by
`require_login_exception`. The test was corrected.

```
$ vendor/bin/phpunit --testsuite mod_exitticket_testsuite

...............                                                   15 / 15 (100%)

Time: 00:14.109, Memory: 89.50 MB

OK (15 tests, 35 assertions)
```

```
$ vendor/bin/phpunit --filter test_table_coverage public/privacy/tests/privacy/provider_test.php

There was 1 failure:

1) core_privacy\privacy\provider_test::test_table_coverage with data set "mod_exitticket" ('mod_exitticket', 'mod_exitticket\privacy\provider')
The following tables with user fields must be covered with metadata providers: 
  - exitticket_attempt (userid)

/home/bill/test/moodle-5.1/public/privacy/tests/privacy/provider_test.php:313

FAILURES!
Tests: 471, Assertions: 85, Failures: 1, PHPUnit Deprecations: 5.
```

### Behat
```
$ vendor/bin/behat --config ~/test/behat_dataroot_51/behatrun/behat/behat.yml --tags=@mod_exitticket
Moodle 5.1.10 (Build: 20261207)
Php: 8.4.26, mariadb: 11.8.6, OS: Linux 6.12.118+deb13-amd64 x86_64
Run optional tests:
- Accessibility: Yes
- SCSS deprecations: No
- Icon deprecations: Yes
Server OS "Linux", Browser: "chrome"
Started at 08-12-2026, 20:43
...................................................................... 70


5 scenarios (5 passed)
70 steps (70 passed)
2m22.44s (79.70Mb)
```

### Static checks
The `phpcs` warning below was then fixed and rerun (exit 0). `moodle-plugin-ci phpdoc` did not
check anything (see its coding error), so the checker was run directly after a cache purge.

```
=== moodle-plugin-ci phplint
 RUN  PHP Lint on mod_exitticket
PHP 8.4.26 | 10 parallel jobs
......................                                       22/22 (100%)

Checked 22 files in 0.5 seconds
No syntax error found
exit 0
=== moodle-plugin-ci phpcs --max-warnings 0
 RUN  Moodle CodeSniffer standard on mod_exitticket
..W................... 22 / 22 (100%)

FILE: /home/bill/test/moodle-5.1/public/mod/exitticket/tests/generator/lib.php
------------------------------------------------------------------------------------------------------------------------------------
FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
------------------------------------------------------------------------------------------------------------------------------------
 25 | WARNING | Unexpected MOODLE_INTERNAL check. No side effects or multiple artifacts detected.
    |         | (moodle.Files.MoodleInternal.MoodleInternalNotNeeded)
------------------------------------------------------------------------------------------------------------------------------------

Time: 430ms; Memory: 12MB

exit 1
=== moodle-plugin-ci phpmd
 RUN  PHP Mess Detector on mod_exitticket

FILE: public/mod/exitticket/classes/local/question_types/question_type.php
FOUND 0 ERRORS AND 3 VIOLATIONS
 ==== =========== ============================================== 
  67   VIOLATION   Avoid unused parameters such as '$data'.      
  77   VIOLATION   Avoid unused parameters such as '$data'.      
  87   VIOLATION   Avoid unused parameters such as '$question'.  
 ==== =========== ============================================== 

exit 0
=== moodle-plugin-ci savepoints
 RUN  Check upgrade savepoints on mod_exitticket
  - /home/bill/test/moodle-5.1/public/mod/exitticket/db/upgrade.php: 
    + found 1 matching 'if' blocks and 'savepoint' calls
    + versions in upgrade blocks properly ordered
    + versions in savepoint calls properly matching upgrade blocks
exit 0
=== moodle-plugin-ci phpdoc --max-warnings 0
 RUN  Moodle PHPDoc Checker on mod_exitticket
!!! Coding error detected, it must be fixed by a programmer: Invalid component specified in renderer request !!!
exit 0
=== moodle-plugin-ci validate
 RUN  Validating mod_exitticket
> Found required file: version.php
> Found required file: lang/en/exitticket.php
> Found required file: lib.php
> Found required file: mod_form.php
> Found required file: view.php
> Found required file: index.php
> Found required file: db/install.xml
> Found required file: db/access.php
> In lib.php, found function exitticket_add_instance
> In lib.php, found function exitticket_update_instance
> In db/upgrade.php, found function xmldb_exitticket_upgrade
> In lang/en/exitticket.php, found language modulename OR pluginname
> In lang/en/exitticket.php, found language exitticket:addinstance
> In db/access.php, found capability mod/exitticket:addinstance
> In db/install.xml, found table exitticket
> In db/install.xml, found table prefixes exitticket OR mod_exitticket
> In tests/behat/edit_questions.feature, found Behat tag @mod
> In tests/behat/edit_questions.feature, found Behat tag @mod_exitticket
> In tests/behat/add_exitticket.feature, found Behat tag @mod
> In tests/behat/add_exitticket.feature, found Behat tag @mod_exitticket
exit 0
=== moodle-plugin-ci mustache
 RUN  Mustache Lint on mod_exitticket

INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/edit_questions.mustache - OK: Mustache rendered html succesfully
exit 0
=== moodle-plugin-ci grunt
 RUN  Grunt on mod_exitticket
Running "gherkinlint" task

Done.
exit 0
```

```
$ php public/local/moodlecheck/cli/moodlecheck.php -p=mod/exitticket -f=text   # no problems listed
mod/exitticket/view.php
mod/exitticket/tests/generator/behat_mod_exitticket_generator.php
mod/exitticket/tests/generator/lib.php
mod/exitticket/tests/questions_test.php
mod/exitticket/tests/lib_test.php
mod/exitticket/mod_form.php
mod/exitticket/lang/en/exitticket.php
mod/exitticket/edit_questions.php
mod/exitticket/version.php
mod/exitticket/db/access.php
mod/exitticket/db/upgrade.php
mod/exitticket/index.php
mod/exitticket/lib.php
mod/exitticket/classes/form/question_form.php
mod/exitticket/classes/local/questions.php
mod/exitticket/classes/local/question_types/yesno.php
mod/exitticket/classes/local/question_types/question_type.php
mod/exitticket/classes/local/question_types/multiselect.php
mod/exitticket/classes/local/question_types/scale.php
mod/exitticket/classes/local/question_types/shorttext.php
mod/exitticket/classes/local/question_types/multichoice.php
mod/exitticket/classes/privacy/provider.php
```

## Phase 2: student ticket (2026-12-08)

Version 2026120802, release 0.3.0. No database changes.

### Choices and differences from the plan
- The student form is a Mustache template with its own checking, not a `moodleform`: the card
  layout, scale buttons, fieldsets and error list need markup a `moodleform` does not give.
  So there is no `classes/form/answer_form.php`.
- Layout `embedded`, chosen after measuring all three (see below).
- The transcript is in a closed "Transcript" section, so it does not give away a listening answer.
  The alt text or description is always visible.
- A submission after the closing time is refused, with no grace period; the typed answers are lost.
- Stored answers: option number (one answer), JSON list of option numbers (several), 1 to 5
  (scale), 1 or 0 (yes/no), the text as typed (short text).
- Privacy provider written now; media uploads limited to web formats.
- `@moodlehq/design-system` is not installed here (and is a React library), so the page uses
  Boost's Bootstrap classes and variables.

### Not verified
- Real phones (iPhone Safari, Android Chrome), actual audio or video playback, screen readers,
  slow connections, dark mode (Boost 5.1 has none), Moodle 5.2 and 5.3.

### Problems found and fixed
- `questions::save()` failed outside the editing page: `EDITOR_UNLIMITED_FILES` undefined.
- On a small screen the pinned Submit bar covered controls: added `scroll-padding-bottom`.
- Invalid HTML in `media.mustache`; an `aria-describedby` pointing outside `question_text.mustache`.

### Upgrade
```
$ php admin/cli/upgrade.php --non-interactive; php admin/cli/check_database_schema.php
-->mod_exitticket
++ Success (0.08 seconds) ++
== Setting new default values ==
Command line upgrade from 5.1.10 (Build: 20261207) (2025100610) to 5.1.10 (Build: 20261207) (2025100610) completed successfully.
exit 0
Database structure is ok.
```

### PHPUnit
```
$ vendor/bin/phpunit --testsuite mod_exitticket_testsuite
.................................                                 33 / 33 (100%)

Time: 00:27.192, Memory: 97.00 MB

OK (33 tests, 93 assertions)
```

```
$ vendor/bin/phpunit --filter test_table_coverage public/privacy/tests/privacy/provider_test.php
Time: 00:02.297, Memory: 84.50 MB

OK, but there were issues!
Tests: 471, Assertions: 84, PHPUnit Deprecations: 5.
```

### Behat
```
$ vendor/bin/behat --config ~/test/behat_dataroot_51/behatrun/behat/behat.yml --tags=@mod_exitticket
Moodle 5.1.10 (Build: 20261207)
Php: 8.4.26, mariadb: 11.8.6, OS: Linux 6.12.118+deb13-amd64 x86_64
Run optional tests:
- Accessibility: Yes
- SCSS deprecations: No
- Icon deprecations: Yes
Server OS "Linux", Browser: "chrome"
Started at 08-12-2026, 21:16
...................................................................... 70
...................................................................... 140
......

10 scenarios (10 passed)
146 steps (146 passed)
2m31.64s (80.04Mb)
```

### Emulated phones (headless Chromium, touch, 360 and 320 px)
"Under the Submit bar" lists focus stops where the video player was partly covered: at most
39 of 240 px at 360 px and 14 of 215 px at 320 px.

```
360 logged out lands on: /login/index.php
360 after login: /mod/exitticket/view.php?id=2
{
 "failedshown": 0,
 "media": [
  "AUDIO 326px preload=metadata autoplay=false error=false",
  "VIDEO 320px preload=metadata autoplay=false error=false",
  "IMG 320px preload=null autoplay=false error=false"
 ],
 "overflowing": [],
 "pagewidth": 360,
 "scale": {
  "height": 54,
  "onerow": true,
  "width": 62
 },
 "smalltargets": [],
 "submitfullwidth": 344,
 "submitpinned": true,
 "targets": 15,
 "textareasize": "16px",
 "textsize": "16px",
 "viewport": 360
}
360 tabbed controls: 36 under the Submit bar: ['VIDEO ', 'VIDEO ', 'VIDEO ', 'VIDEO ', 'VIDEO ']
360 200% text: page width 360 overflowing [] scale {'height': 106, 'onerow': True, 'width': 52}
360 messages after breaking all three files: 3
320 logged out lands on: /login/index.php
320 after login: /mod/exitticket/view.php?id=2
{
 "failedshown": 0,
 "media": [
  "AUDIO 286px preload=metadata autoplay=false error=false",
  "VIDEO 286px preload=metadata autoplay=false error=false",
  "IMG 286px preload=null autoplay=false error=false"
 ],
 "overflowing": [],
 "pagewidth": 320,
 "scale": {
  "height": 54,
  "onerow": true,
  "width": 54
 },
 "smalltargets": [],
 "submitfullwidth": 304,
 "submitpinned": true,
 "targets": 15,
 "textareasize": "16px",
 "textsize": "16px",
 "viewport": 320
}
320 tabbed controls: 36 under the Submit bar: ['VIDEO ', 'VIDEO ', 'VIDEO ', 'VIDEO ', 'VIDEO ']
320 200% text: page width 320 overflowing [] scale {'height': 106, 'onerow': True, 'width': 44}
320 messages after breaking all three files: 3
```

### Page layouts at 360 px
```
popup     ticket starts  61 px down, content width 320, page width 360, small targets 0, submit pinned True
incourse  ticket starts 218 px down, content width 328, page width 360, small targets 0, submit pinned True
embedded  ticket starts   1 px down, content width 344, page width 360, small targets 0, submit pinned True
after submit: Today's exit ticket | Thank you | Your answers have been sent. | Back to the course
```

### A real submission (timer ran from the first visit, across reloads)
```
+----------+------------+------------+----------+
| status   | timestart  | timefinish | duration |
+----------+------------+------------+----------+
| finished | 1796735540 | 1796735663 |      123 |
+----------+------------+------------+----------+
+------------+-----------+--------------+
| questionid | answernum | answertext   |
+------------+-----------+--------------+
|          1 |         0 | NULL         |
|          2 |         1 | NULL         |
|          3 |         1 | NULL         |
|          5 |      NULL | [0]          |
|          6 |      NULL | 長い母音     |
+------------+-----------+--------------+
```

### Out-of-date security key
```
asks to press Submit again: True
typed text kept: True
```

### Static checks
`phpcs` and `mustache` failed on the first run, below, and passed after the fixes.
PHPMD's notes are unused parameters in overridable or interface methods.

```
=== moodle-plugin-ci phplint
 RUN  PHP Lint on mod_exitticket
PHP 8.4.26 | 10 parallel jobs
...........................                                  27/27 (100%)

Checked 27 files in 0.6 seconds
No syntax error found
exit 0
=== moodle-plugin-ci phpcs --max-warnings 0
 RUN  Moodle CodeSniffer standard on mod_exitticket
.....W..................... 27 / 27 (100%)

FILE: /home/bill/test/moodle-5.1/public/mod/exitticket/tests/ticket_test.php
--------------------------------------------------------------------------------------------------------
FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
--------------------------------------------------------------------------------------------------------
 130 | WARNING | Line exceeds 132 characters; contains 139 characters (moodle.Files.LineLength.TooLong)
--------------------------------------------------------------------------------------------------------

Time: 674ms; Memory: 12MB

exit 1
=== moodle-plugin-ci phpmd
 RUN  PHP Mess Detector on mod_exitticket

FILE: public/mod/exitticket/classes/local/question_types/question_type.php
FOUND 0 ERRORS AND 3 VIOLATIONS
 ===== =========== ============================================== 
  67    VIOLATION   Avoid unused parameters such as '$data'.      
  77    VIOLATION   Avoid unused parameters such as '$data'.      
  126   VIOLATION   Avoid unused parameters such as '$question'.  
 ===== =========== ============================================== 

FILE: public/mod/exitticket/classes/output/ticket_page.php
FOUND 0 ERRORS AND 1 VIOLATIONS
 ==== =========== ============================================ 
  60   VIOLATION   Avoid unused parameters such as '$output'.  
 ==== =========== ============================================ 

exit 0
=== moodle-plugin-ci savepoints
 RUN  Check upgrade savepoints on mod_exitticket
  - /home/bill/test/moodle-5.1/public/mod/exitticket/db/upgrade.php: 
    + found 1 matching 'if' blocks and 'savepoint' calls
    + versions in upgrade blocks properly ordered
    + versions in savepoint calls properly matching upgrade blocks
exit 0
=== moodle-plugin-ci validate
 RUN  Validating mod_exitticket
> Found required file: version.php
> Found required file: lang/en/exitticket.php
> Found required file: lib.php
> Found required file: mod_form.php
> Found required file: view.php
> Found required file: index.php
> Found required file: db/install.xml
> Found required file: db/access.php
> In lib.php, found function exitticket_add_instance
> In lib.php, found function exitticket_update_instance
> In db/upgrade.php, found function xmldb_exitticket_upgrade
> In lang/en/exitticket.php, found language modulename OR pluginname
> In lang/en/exitticket.php, found language exitticket:addinstance
> In db/access.php, found capability mod/exitticket:addinstance
> In db/install.xml, found table exitticket
> In db/install.xml, found table prefixes exitticket OR mod_exitticket
> In tests/behat/edit_questions.feature, found Behat tag @mod
> In tests/behat/edit_questions.feature, found Behat tag @mod_exitticket
> In tests/behat/answer_ticket.feature, found Behat tag @mod
> In tests/behat/answer_ticket.feature, found Behat tag @mod_exitticket
> In tests/behat/add_exitticket.feature, found Behat tag @mod
> In tests/behat/add_exitticket.feature, found Behat tag @mod_exitticket
exit 0
=== moodle-plugin-ci mustache
 RUN  Mustache Lint on mod_exitticket

INFO: ESLint did not run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/ticket.mustache - INFO: ESLint did not run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/ticket.mustache - OK: Mustache rendered html succesfully

/home/bill/test/moodle-5.1/public/mod/exitticket/templates/media.mustache - WARNING: HTML Validation error, line 9: Element “details” not allowed as child of element “figure” in this context. (Suppressing further errors from this subtree.) (>        <details>     )
INFO: ESLint did run

INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/message.mustache - OK: Mustache rendered html succesfully

INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/edit_questions.mustache - OK: Mustache rendered html succesfully

INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/question_scale.mustache - OK: Mustache rendered html succesfully

/home/bill/test/moodle-5.1/public/mod/exitticket/templates/question_text.mustache - WARNING: HTML Validation error, line 4: The “aria-describedby” attribute must point to an element in the same document. ()</label><textarea class="form-control" id="mod_exitticket-input1" name="q1" rows="4" maxlength="500"    aria-describedby="mod_exitticket-text1 mod_exitticket-limit1"></text)
INFO: ESLint did run

INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/question_choice.mustache - OK: Mustache rendered html succesfully
exit 1
=== moodle-plugin-ci grunt
 RUN  Grunt on mod_exitticket
>> Running tasks for component directory public/mod/exitticket

Running "ignorefiles" task

Running "eslint:amd" (eslint) task
Browserslist: caniuse-lite is outdated. Please run:
  npx browserslist@latest --update-db
  Why you should do it regularly: https://github.com/browserslist/browserslist#browsers-data-updating

Running "rollup:dist" (rollup) task

Done.
Running "gherkinlint" task

Done.
>> Running tasks for component directory public/mod/exitticket

Running "stylelint:css" (stylelint) task
>> Linted 1 files without errors

Done.
exit 0
=== eslint
Browserslist: caniuse-lite is outdated. Please run:
  npx browserslist@latest --update-db
  Why you should do it regularly: https://github.com/browserslist/browserslist#browsers-data-updating
exit 0
=== stylelint
(only the tool's own deprecation notices)
exit 0

=== moodlecheck (run directly after a cache purge)
mod/exitticket/view.php
mod/exitticket/tests/generator/behat_mod_exitticket_generator.php
mod/exitticket/tests/generator/lib.php
mod/exitticket/tests/questions_test.php
mod/exitticket/tests/lib_test.php
mod/exitticket/tests/ticket_test.php
mod/exitticket/tests/privacy/provider_test.php
mod/exitticket/mod_form.php
mod/exitticket/lang/en/exitticket.php
mod/exitticket/edit_questions.php
mod/exitticket/version.php
mod/exitticket/db/access.php
mod/exitticket/db/upgrade.php
mod/exitticket/index.php
mod/exitticket/lib.php
mod/exitticket/classes/form/question_form.php
mod/exitticket/classes/output/ticket_page.php
mod/exitticket/classes/local/ticket.php
mod/exitticket/classes/local/questions.php
mod/exitticket/classes/local/question_types/yesno.php
mod/exitticket/classes/local/question_types/question_type.php
mod/exitticket/classes/local/question_types/multiselect.php
mod/exitticket/classes/local/question_types/scale.php
mod/exitticket/classes/local/question_types/choice_based.php
mod/exitticket/classes/local/question_types/shorttext.php
mod/exitticket/classes/local/question_types/multichoice.php
mod/exitticket/classes/privacy/provider.php
exit 0
```

After the fixes:

```
=== phpcs
 RUN  Moodle CodeSniffer standard on mod_exitticket
........................... 27 / 27 (100%)


Time: 634ms; Memory: 12MB

exit 0
=== mustache
 RUN  Mustache Lint on mod_exitticket

Deprecated: cli_input(): Implicitly marking parameter $options as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 55

Deprecated: cli_get_params(): Implicitly marking parameter $shortmapping as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 81

Deprecated: Mustache_Engine::loadSource(): Implicitly marking parameter $cache as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Engine.php on line 727

Deprecated: Mustache_Parser::buildTree(): Implicitly marking parameter $parent as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Parser.php on line 73
INFO: ESLint did not run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/ticket.mustache - INFO: ESLint did not run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/ticket.mustache - OK: Mustache rendered html succesfully

Deprecated: cli_input(): Implicitly marking parameter $options as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 55

Deprecated: cli_get_params(): Implicitly marking parameter $shortmapping as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 81

Deprecated: Mustache_Engine::loadSource(): Implicitly marking parameter $cache as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Engine.php on line 727

Deprecated: Mustache_Parser::buildTree(): Implicitly marking parameter $parent as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Parser.php on line 73
INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/media.mustache - OK: Mustache rendered html succesfully

Deprecated: cli_input(): Implicitly marking parameter $options as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 55

Deprecated: cli_get_params(): Implicitly marking parameter $shortmapping as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 81

Deprecated: Mustache_Engine::loadSource(): Implicitly marking parameter $cache as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Engine.php on line 727

Deprecated: Mustache_Parser::buildTree(): Implicitly marking parameter $parent as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Parser.php on line 73
INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/message.mustache - OK: Mustache rendered html succesfully

Deprecated: cli_input(): Implicitly marking parameter $options as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 55

Deprecated: cli_get_params(): Implicitly marking parameter $shortmapping as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 81

Deprecated: Mustache_Engine::loadSource(): Implicitly marking parameter $cache as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Engine.php on line 727

Deprecated: Mustache_Parser::buildTree(): Implicitly marking parameter $parent as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Parser.php on line 73
INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/edit_questions.mustache - OK: Mustache rendered html succesfully

Deprecated: cli_input(): Implicitly marking parameter $options as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 55

Deprecated: cli_get_params(): Implicitly marking parameter $shortmapping as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 81

Deprecated: Mustache_Engine::loadSource(): Implicitly marking parameter $cache as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Engine.php on line 727

Deprecated: Mustache_Parser::buildTree(): Implicitly marking parameter $parent as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Parser.php on line 73
INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/question_scale.mustache - OK: Mustache rendered html succesfully

Deprecated: cli_input(): Implicitly marking parameter $options as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 55

Deprecated: cli_get_params(): Implicitly marking parameter $shortmapping as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 81

Deprecated: Mustache_Engine::loadSource(): Implicitly marking parameter $cache as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Engine.php on line 727

Deprecated: Mustache_Parser::buildTree(): Implicitly marking parameter $parent as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Parser.php on line 73
INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/question_text.mustache - OK: Mustache rendered html succesfully

Deprecated: cli_input(): Implicitly marking parameter $options as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 55

Deprecated: cli_get_params(): Implicitly marking parameter $shortmapping as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/moodlehq/moodle-local_ci/phplib/clilib.php on line 81

Deprecated: Mustache_Engine::loadSource(): Implicitly marking parameter $cache as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Engine.php on line 727

Deprecated: Mustache_Parser::buildTree(): Implicitly marking parameter $parent as nullable is deprecated, the explicit nullable type must be used instead in /home/bill/test/moodle-plugin-ci/vendor/mustache/mustache/src/Mustache/Parser.php on line 73
INFO: ESLint did run
/home/bill/test/moodle-5.1/public/mod/exitticket/templates/question_choice.mustache - OK: Mustache rendered html succesfully
exit 0
```

## Phase 3: QR page (2026-12-09, 0.4.0)

Choices: an "Update count" link rather than polling (the plan allows either, no web service
needed); core's `core/copy_to_clipboard` instead of the planned `copy_link.js`; `amd/src/qr.js`
only shows the Copy and Print buttons and prints.

### Checks
```
$ php admin/cli/upgrade.php --non-interactive
-->mod_exitticket ++ Success (0.08 seconds) ++
$ vendor/bin/phpunit --testsuite mod_exitticket_testsuite
OK (37 tests, 102 assertions)
$ vendor/bin/phpunit public/mod/exitticket/tests/qr_test.php      # 15 times
     15 OK (2 tests, 6 assertions)
$ vendor/bin/phpunit --filter test_table_coverage public/privacy/tests/privacy/provider_test.php
Tests: 471, Assertions: 84, PHPUnit Deprecations: 5.
$ vendor/bin/behat ... --tags=@mod_exitticket     # ~/test/behat-logs/exitticket-phase3.log
13 scenarios (13 passed)
182 steps (182 passed)
```
moodle-plugin-ci phplint, phpcs (0 warnings), savepoints, validate, mustache and grunt: exit 0.
phpmd: exit 0, same unused-parameter notes as before. local_moodlecheck: no findings.
First grunt run failed (`min()` in CSS) and the first qr test was flaky; both in learn.md.
phpmd, savepoints, validate and mustache ran before those two fixes, which touched only
`styles.css`, `classes/local/qr.php` and its test.

### QR decode (demo site, headless Chromium screenshots decoded with zxing-cpp)
Encoded URL: `http://localhost:8004/mod/exitticket/view.php?id=2`
```
1920x1080  QR 702px  decoded: matches   (printout to A4: 1 page, decoded: matches)
1280x720   QR 468px  decoded: matches
1024x768   QR 499px  decoded: matches
360x740    QR 324px  decoded: matches
student on qr.php: "Sorry, but you do not currently have permissions to do that"
decoded URL, logged out -> /login/index.php; after login -> /mod/exitticket/view.php?id=2
```

### Real phone test (reported by the user, 2026-12-09)
Done with the test site temporarily on its LAN address. It worked as expected: the audio
could be heard, and the video and the colour pattern were seen clearly.

### Not verified
- Moodle 5.2 and 5.3.

## Phase 4: reports and export (2026-12-09, 0.5.0)

No database changes.

### Choices and differences from the plan
- One download for all three tabs: a row per student with status, times, seconds taken, idle
  mark and every answer. CSV, Excel and ODS only, because core's HTML and PDF writers print
  values unescaped.
- Only the Participants tab uses `table_sql` (50 a page). Individual shows everyone and scrolls
  sideways.
- "Idle": more than 600 seconds, or the page hidden for more than 120 seconds. The second rule
  has no effect until `activetime` is recorded (Phase 5); its help text then needs updating.
- The report lists current students, the same people as the submitted count. Someone no longer
  enrolled is left out, although their attempt is still stored.
- Written answers in Summary carry no names.
- The `attempt_reset` and `report_viewed` events are Phase 5.

### Checks
```
$ vendor/bin/phpunit --testsuite mod_exitticket_testsuite
OK (41 tests, 129 assertions)
$ vendor/bin/behat ... --tags=@mod_exitticket     # ~/test/behat-logs/exitticket-phase4.log
15 scenarios (15 passed)
222 steps (222 passed)
$ vendor/bin/behat ... tests/behat/report.feature # after adding the group scenario
3 scenarios (3 passed)
57 steps (57 passed)
```
moodle-plugin-ci phplint, phpcs (0 warnings, after one long line), savepoints, validate,
mustache and grunt: exit 0. local_moodlecheck: no findings. phpmd: exit 0, with notes on unused
parameters, the short class name `qr`, 12 public methods in `question_type` and the complexity
of `report::export()`.

### Demo site (30 fake students added to the one demo student)
```
Participants rows 31: Submitted 25, In progress 3, Not started 3
CSV: starts with a UTF-8 byte order mark, 31 rows, Japanese names and answers intact
Idle: two rows (911 and 922 seconds)
Submitted at - Started at = seconds taken: 0 mismatches
download=csv, excel, ods: files; download=html: the report page, no file
```
The fake accounts are `fake01` to `fake30` (no login). Their times were set by the seed script.

### Not verified
- Opening the CSV or Excel file in Microsoft Excel (the phase's "Done when").
- Moodle 5.2 and 5.3.

## Phase 5: Moodle plumbing (2026-12-09, 0.6.0)

No database changes.

### Choices and differences from the plan
- The completion rule is ticked by default for a new activity, as in core's Choice.
- Calendar: one entry each for opening and closing. The closing one (or the opening one if
  there is no closing time) appears on the student's timeline.
- Existing activities get calendar entries when next saved; there is no upgrade step.
- Resetting one student also sets their completion back to not done.
- Active time is counted by `amd/src/activetime.js`, kept across reloads in the same tab, and
  never stored as more than the server's duration. Without JavaScript it stays empty.
- Restore leaves out a question of an unknown type, and the report ignores a stored choice
  that its question does not have.

### Checks
```
$ vendor/bin/phpunit --testsuite mod_exitticket_testsuite
OK (46 tests, 166 assertions)
$ vendor/bin/phpunit --filter 'mod_exitticket|test_table_coverage' public/privacy/tests/privacy/provider_test.php
Tests: 474, Assertions: 124, PHPUnit Deprecations: 5.
$ vendor/bin/behat ... --tags=@mod_exitticket     # ~/test/behat-logs/exitticket-phase5.log
21 scenarios (21 passed)
323 steps (323 passed)
```
moodle-plugin-ci phplint, phpcs (0 warnings), savepoints, validate, mustache and grunt: exit 0.
local_moodlecheck: no findings. phpmd: exit 0, advisory notes as before plus the long names core
requires for the backup and restore classes.

### Accessibility pass
Moodle's automated (axe) check passed on: the ticket, the ticket with errors, thank you,
teacher's page, the three report tabs, QR page, question list and question form.

### Active time in headless Chromium (temporary student, removed afterwards)
```
when hidden: 9   after 20 s hidden: 9
after reload: 13
stored: status=finished duration=32 activetime=13
```
Hiding was simulated by overriding `document.visibilityState`.

### Not verified
- Active time on a real phone (screen lock, switching apps).
- Screen reader, keyboard-only and 200% zoom checks of the teacher pages.
- Moodle 5.2 and 5.3.

## Phase 6: tests and quality (2026-12-09, 0.7.0)

### New test site
`~/test/moodle-5.3`: shallow clone of `MOODLE_503_STABLE`, 5.3.2+ (Build: 20261208), PHP 8.4.26,
MariaDB 11.8.6. The `moodle` database user cannot create databases, so the site shares the
`moodle` database with its own prefixes (`et3_`, `et3p_`, `et3b_`). Data folders
`moodledata_53`, `phpunit_dataroot_53`, `behat_dataroot_53`; address `http://localhost:8005`.
Behat runs on port 8001, so run 5.1 and 5.3 one at a time.

### Tests added
- `lib_test`: an enrolled student is given a question's media and text files (the sending itself
  closes PHPUnit's output buffers, so the lookup was split out as `exitticket_get_question_file()`
  and tested; the real download is in the HTTP check below).
- `generator_test`: activity, questions with sort order, attempts.
- Behat: dark mode accessibility scenario (5.3 only; the settings do nothing on 5.1); a check
  that no course navigation footer is on the ticket or QR page.
- `course_delete_module()` is deprecated from 5.2, so two tests use `formatactions` when it exists.

### Found by looking at the page, then fixed
On 5.3 the course navigation footer ("Next") was drawn over the pinned Submit button on a
phone-sized screen (`elementFromPoint` on the button returned the footer). 5.1 does not have it.
`view.php` and `qr.php` now call `set_show_navigation_footer(false) ` when it exists. The new Behat
check failed with the old files and passes with the new ones. A first version of the check, on
`body.hasstickyfooter`, passed even without the fix and was replaced.

### Checks (both sites, final code)
```
                         5.1.10                    5.3.2+
PHPUnit                  OK (48 tests, 176 asserts)  OK (48 tests, 176 asserts)
core privacy coverage    OK (474 tests)            OK (474 tests)
Behat @mod_exitticket    22 scenarios, 345 steps   22 scenarios, 345 steps, all passed
phplint, phpcs 0 warnings, phpmd, savepoints, validate, mustache, grunt   exit 0 on both
local_moodlecheck        no findings               no findings
```
Logs: `~/test/behat-logs/exitticket-phase6-5.1.log`, `...-5.3.log`; the rest in `~/test/logs/`.

### Emulated manual checks (headless Chromium, 360 px, touch, 5.3 demo ticket)
```
dark mode: data-bs-theme=dark on the ticket, QR page and both report tabs; no sideways scroll
Moodle accessibility check passes on the student and teacher pages in dark mode (Behat)
200% text: no element past the screen edge; Submit still reachable
QR code stays black on white in dark mode
enrolled student downloads: sound.mp3 200 whole / 206 range, clip.mp4 200 / 206, picture.jpg 200 / 206
slow connection (400 ms, 50 kB/s, empty cache): first visit 36.5 s, first paint 11.0 s, 1648 kB
  of which this plugin 38 kB (the demo media); the rest is Moodle's own scripts and styles,
  sent uncompressed by PHP's built-in server. Second visit 1.4 s from cache.
```

### Not verified
- Real iPhone Safari and Android Chrome; a real screen reader; keyboard use of the teacher pages.
- A real server with compression on a slow connection.
- Moodle 5.2 (inside the supported range, not tested).
- GitHub CI: the repository has no remote, so no workflow has run. Local checks can pass what CI
  rejects (see CLAUDE.md).

## Phase 7: packaging and documentation (2026-12-09, 0.9.0 beta)

### Added
- `README.md` (install, use, capabilities, limits, uninstall), `docs/teacher-quickstart.md` with
  seven screenshots in `docs/images/`, `docs/student-note.md`.
- `scripts/build-zip.sh` (builds from the last commit with `git archive --prefix=exitticket/`,
  refuses uncommitted changes, checks `CHANGES.md` and `changelog.md` match the release, runs
  `scripts/check-zip.sh`, prints the file list and SHA-256) and `scripts/check-zip.sh` (copy of
  peerreview's). `docs/` and `scripts/` are not in the zip.
- Version 2026120904, release 0.9.0, `MATURITY_BETA`.

### Install on fresh sites (no earlier copy of the plugin; own database prefix and data folder)
```
fresh 5.1.10  (f51_, http://localhost:8010)  README "By copying the folder":
   unzip, copy exitticket/ to public/mod/, php admin/cli/upgrade.php --non-interactive
   -> mod_exitticket Success; check_database_schema ok; plugin 0.9.0 uptodate
fresh 5.3.2+  (f53_, http://localhost:8011)  README "From the zip file", in a browser:
   Install plugins > Choose a file > Upload > "Validating mod_exitticket ... OK" (beta warning)
   > Continue > Continue > Upgrade Moodle database now > Success
```
On both: listed as 0.9.0 in the plugins overview; a ticket was added through the settings form;
a question was added through the questions page; the QR page, responses report, a student
answering and the report afterwards ("1 of 1 students submitted") all worked.
The README's steps were corrected after this run to match Moodle's pages; the final zip differs
from the one tested only in `README.md`.

### Not done
- After the 0.9.0 bump, PHPUnit (48 tests) and the code checks were rerun on 5.1 only, not on 5.3 (the code did not change).
- 1.0.0 follows a pilot class, as planned.
- No GitHub repository exists, so there is no release or CI.

## Release 1.0.0 (2026-12-09)

Pilot class (docs/pilot-checklist.md): no open problems, reported by the user. Bumped to 2026120905,
release 1.0.0, MATURITY_STABLE; README, CHANGES.md and changelog.md updated. CI green on all six
combinations for commit 6f3c25e, then tagged v1.0.0. Zip: mod_exitticket_1.0.0.zip,
sha256 1a759c6ab6d37338e442bd15dae6e009395da73252f7e6499d94d0cedc379573. The repository is private.

## 1.0.1: works with local_accessibility (2026-12-09)

Asked for: the plugin must work with local_accessibility (Marketplace, 3.0.10, Moodle 4.5 to 5.3).
I read its source (cloned to the scratchpad, installed only on the throwaway `fresh-5.3` site).

### Findings
- It adds `data-a11y-*` attributes to `<html>`, loads its panel and renders a floating launcher through
  core hooks, and does nothing on the page layouts `embedded`, `popup` and `frametop`
  (`hook_callbacks::SUPPRESSED_LAYOUTS`). The student ticket and the QR page used `embedded`, so on
  them there was no panel and none of the student's saved settings applied (no `data-a11y` attributes).
- Its "hide images" and "dim images" settings match `svg[role="img"]` inside `#page`. Our QR code is
  exactly that: hidden (`visibility: hidden`) or faded to 0.4 opacity. No opt-out exists in the plugin.

### Changes
- `view.php` (student) and `qr.php`: layout `base` instead of `embedded`. Cost: Moodle's top bar and
  breadcrumb show; on a 360 px phone the ticket starts about 220 px down instead of 1 px, and the page
  title shows twice (page heading and the ticket card).
- `styles.css`: `html[data-a11y-images] #page .mod_exitticket-qr` keeps the code visible and opaque.
- Behat: both pages assert the body has none of the three suppressed layout classes. Verified to fail
  with the old layout (2 failures), pass with the new.
- Version 2026120906, release 1.0.1; README, CHANGES.md and changelog.md.

### Checked on fresh 5.3 with the plugin installed (phone 390 px for students, 1280 px for teacher)
size 200 and 400, high contrast + highlighted links, yellow on black, dark, images hidden, images
dimmed, cream + OpenDyslexic + reading ruler + line height 200, the low-vision profile: panel present,
no horizontal overflow, Submit reachable (except 400% on a phone, where Moodle's own bar and the
plugin's launcher scale up and fill the screen), QR black on white, visible and opaque; report pages
read well, bars, tabs and the Idle badge included. Without the CSS rule the QR check showed
`visibility: hidden` and `opacity: 0.4`, with it `visible` and `1`.

### Results
PHPUnit 48 tests / 176 assertions and Behat `@mod_exitticket` 22 scenarios / 347 steps on 5.1.10 and
5.3.2+; phplint, phpcs (0 warnings), phpmd, savepoints, validate, mustache, grunt pass on 5.1.

### Not verified
- Read aloud, the keyboard shortcut and the user-menu entry were not exercised.
- Moodle 4.5 and 5.0 (this plugin supports 5.1 and later), and the Moodle app (the accessibility
  plugin does not load there).
- The floating launcher can sit over the right end of the 1 to 5 scale while scrolling; it is the
  plugin's own button.

Tagged v1.0.1 on commit 39e38c2 after green CI. Zip mod_exitticket_1.0.1.zip, sha256 81ee5a22c7e6ae03c9e2687124a147fff9f88102233ef5fcdd30b51649212562. Repository still private.

## 1.0.2: QR code page back in view, new screenshots (2026-12-09)

Asked for: new README and teacher-quickstart screenshots for 1.0.1. Retaking the QR page shot showed a
regression in 1.0.1: with the standard layout, Moodle's breadcrumb, title and tabs put the code about 430 px
down, so in a 900 px window the bottom of the code was off screen.

- `qr.php` adds body class `exitticket-qr-view`; `styles.css` hides `#page-header` and
  `.secondary-navigation` under it. The page keeps its own title and "Back to the ticket" link. (A first
  attempt used `mod_exitticket-qr`, already the class of the QR drawing; caught before it shipped.)
- Measured on 5.1 with the new CSS: window 1280x720: whole code visible (375 px), buttons need a short
  scroll; 1366x768: 406 px; 1920x1080: 609 px and everything fits.
- Behat: the QR scenario asserts `#page-header` is not visible; verified to fail without the body class.
- Screenshots retaken on the 5.1 demo site: `docs/images/04-qr-code.png` (1100x900) and
  `07-student-phone.png` (360x740 at 2x). The other images show teacher pages whose layout did not change.
  The temporary student used for the phone shot was deleted afterwards; its welcome notification badge
  was cleared before the shot.
- README paragraph on the accessibility plugin updated. Version 2026120907, release 1.0.2.
- Results: PHPUnit 48/176 and Behat 22 scenarios / 348 steps on 5.1.10 and 5.3.2+; phplint, phpcs,
  phpmd, savepoints, validate, mustache, grunt pass on both.

## 1.1.0: anonymous tickets (2026-12-09)

Asked for: the option to make an Exit Ticket anonymous, for when names are not wanted or needed.

### Design
- A setting on the ticket, **Anonymous responses** (`exitticket.anonymous`), in a Privacy section that
  is open by default. It is fixed once any student has started: named answers cannot be unlinked
  afterwards and anonymous ones cannot be given names. The form freezes it and `exitticket_update_instance()`
  ignores a change, so the form is not the only guard.
- Students still log in. The **attempt** row keeps who has submitted and when (needed to stop a second
  answer, for completion and for the Participants list). For an anonymous ticket it keeps no duration.
- The **answers** of an anonymous ticket belong to no attempt: `attemptid = 0`, a random 32-character
  `responsekey` shared by the answers of one response (new column `exitticket_answer.responsekey`, default
  `named` for answers that belong to an attempt), and no user, time or other column. The unique index is now
  (attemptid, responsekey, questionid), which still stops duplicates for named answers and allows many
  anonymous ones. (A first draft used an empty default; XMLDB refuses that for a NOT NULL char column, see
  "CI failure" below.)
- Reports: Participants lists students with Submitted or not (no times, no reset). Summary, Individual and
  the downloads read `report::anonymous_rows()`: "Response 1, 2, 3..." ordered by the random key, not by
  arrival. They show only once at least three students have submitted (`MIN_ANONYMOUS_RESPONSES`). In
  separate groups mode a teacher without `moodle/site:accessallgroups` sees none, because answers cannot be
  filtered by group. A named ticket is unchanged.
- `report::reset()` refuses an anonymous ticket (its answers cannot be found, so they would stay and be
  counted twice); `reset.php` and the table do not offer it.
- The student page shows "This ticket is anonymous. Your teacher will see that you submitted it, but not
  which answers are yours." instead of "Answering as: name".
- Backup writes anonymous answers in their own element, ordered by the random key and without their row
  ids; restore puts them back with `attemptid = 0`. (An automated security review of the commit pointed out
  that the ids run in the order the answers were saved, so with the attempts' finish times they would say
  whose answer is whose. The backup test now checks the file has no ids and is in key order.) The database
  itself still has those ids, which the README now says. Course reset, deleting the activity and the privacy provider's "delete all in
  context" remove them. Per-user export and deletion cover the attempt only and say why.
- Version 2026121000, release 1.1.0. Upgrade step adds the two fields and swaps the index.

### What this does not protect against (stated in the README, help text and guide)
Someone who can read Moodle's logs (who submitted, when) or the database server, or a teacher who reloads
the report after each submission and notices which response is new. With few students that can identify an
answer.

### Checks
- PHPUnit: 11 new tests (storage unlinked, named control, complete and numbered rows in key order, the
  three-response rule, separate groups, download without names, reset refused, setting fixed after a
  start, course reset and activity delete, privacy, backup and restore). Each of five deliberate breaks
  (anonymous stored as named, threshold 0, backup skipping the answers, privacy delete skipping them, course
  reset skipping them) failed exactly the test meant for it.
- Behat: new `tests/behat/anonymous.feature`, 6 scenarios; two deliberate breaks (table showing times,
  student seeing no notice) failed two of them.
- Final run on Moodle 5.1.10 and 5.3.2+: PHPUnit 59 tests / 267 assertions, Behat `@mod_exitticket` 28
  scenarios / 453 steps, phplint, phpcs (0 warnings), phpmd, savepoints, validate, mustache, grunt all pass.
  local_moodlecheck reported nothing for the plugin (and reported a deliberate defect when added).
- Upgrade: the fresh 5.1 site on 0.9.0 with one real named answer was upgraded to 2026121000: schema ok,
  the answer still reported for its student, `anonymous` 0. Repeated on fresh 5.3 (from 1.0.0) after the
  default was corrected: no XMLDB message, schema ok, the existing answer has `responsekey` `named`.
- Real browser (5.1 demo site, chromedriver): settings checkbox, locked after answers exist, the three tabs
  of an anonymous ticket seeded with five responses, and a student's phone view. New screenshots
  `docs/images/08-anonymous-setting.png`, `09-anonymous-responses.png`, `10-anonymous-student-phone.png`.
  The demo anonymous ticket and the temporary student were deleted afterwards.

### CI failure on the first push, and the fix
The first push failed all six jobs at install: "XMLDB has detected one CHAR NOT NULL column (responsekey)
with '' (empty string) as DEFAULT value", which CI treats as an install error. My local PHPUnit init had its
output thrown away and the existing test database was reused, so I never saw it. Fixed by the `named`
default (kept as a real value so the unique index still protects named answers). Dev sites that had run the
draft step were repaired with a one-off script; no released version had the draft. Now the PHPUnit database
is dropped and reinstalled and its output read for "XMLDB has detected" (none).

### Not verified
- Moodle 5.2 (CI covers it); the Moodle app; screen reader use of the new notices.
- That teachers understand "at least three": the message explains it, but a class of two never sees results.
- Whether to allow a different minimum, or a per-ticket choice. Not built.

## CI matrix tightened (2026-12-10)
Audited `.github/workflows/ci.yml` against the moodle-ci-matrix checklist and changed three things: each row
now pins the lowest database its Moodle branch supports (read from each branch's `public/admin/environment.xml`:
PostgreSQL 15 / 16 / 17 and MariaDB 10.11 / 10.11 / 11.4 for 5.1 / 5.2 / 5.3) instead of one floating
`postgres:17`; a MariaDB row for 5.3 was added (it had none), with the `healthcheck.sh` health check that
MariaDB 11 needs; Behat runs with `--scss-deprecations`, and the Faildump artifact name uses named fields.
Locally, Behat on 5.3 with SCSS deprecation checking enabled: 28 scenarios, 453 steps pass. No plugin code or
version change. Not added: PHP 8.4 on 5.1 (not verified), and a non-blocking `main` row.

## Query budget tests (2026-12-10)
Added `tests/performance_test.php`: for a named and an anonymous ticket, the queries used to build the
summary, the individual rows and the download are counted for 3 students and for 25, and must be equal. The
numbers on 5.1 and 5.3: named 5, anonymous 3, with 3 or 25 students. The first run of the report code is not
counted, because it loads strings and settings once (my first draft counted it and wrongly showed the count
growing, 11 against 5). A deliberate break, a lookup per answer, made both tests fail (104 and 102 queries
against 16 and 14). The assertion is on `perf_get_queries()` only, not reads, which differ between databases.
No plugin code or version change.

## Accessibility scenarios for anonymous tickets (2026-12-10)
Added `tests/behat/anonymous_accessibility.feature` (`@accessibility`, 2 scenarios, 54 steps): axe on the
student's anonymous ticket and thank-you page, the teacher's dashboard, the report with too few responses, the
settings form, and, with dark mode set (it does nothing before 5.3), the participants, Summary and Individual
pages of an anonymous ticket with three responses. Passes on 5.1 and 5.3. A deliberate break (an image with no
alt text in the anonymous notice) failed it with axe `image-alt`. Not covered: keyboard, screen reader and phone
use, which are still manual checks. No plugin code or version change.

## Clearer link names in the question list (2026-12-10)
The hidden part of the Edit, Move up, Move down and Delete links in `templates/edit_questions.mustache` was a bare
number ("Edit 1"); it now reads "question 1" (new string `questionnumbersuffix`), so a screen reader says
"Edit question 1". The visible text is unchanged, so it still matches the accessible name. Behat link names updated
in three features. Both versions: 30 scenarios / 507 steps, phplint, phpcs, validate, mustache, grunt pass. Listed
under "Unreleased" in `changelog.md`; `CHANGES.md` (one file per release) will be written at the next version bump.

## 1.1.1 (2026-12-10)
Version 2026121001, release 1.1.1: collects the work after 1.1.0 (clearer question-list link names for screen
readers, the report download checking the full-names permission once, query-count tests, accessibility scenarios
for anonymous tickets, a stricter CI matrix). No database change. On Moodle 5.1.10 and 5.3.2+: upgrade runs,
PHPUnit database reinstalled with no XMLDB warning, PHPUnit 61 tests / 278 assertions, Behat `@mod_exitticket`
30 scenarios / 507 steps, phplint, phpcs (0 warnings), phpmd, savepoints, validate, mustache, grunt pass.
Not verified: the items still listed under 1.1.0 (Excel, real phones, screen reader, 5.2 by hand).

## Release preflight fixes, 1.1.2 (2026-12-10)
A release preflight audit found five low findings and no blocker. Fixed two: F1, `exitticket_pluginfile()` passed the
client's download flag through and I found no server-side check of the file picker's `accepted_types` in core (not
tested with an upload), so a teacher could possibly store HTML or SVG and have it shown inline (now `exitticket_force_download()`: only images other than SVG,
audio and video are shown); F4, download cells that start with `= + - @` are quoted by `report::spreadsheet_safe()`
(core 5.1.10 and 5.3 do it too; this covers earlier 5.1 releases). Each new test failed with its fix switched off.
Version 2026121002, release 1.1.2, no database change. Left open: F2 (the attempt starts on a GET, which
is how the answering time begins), F3 (`PARAM_RAW` for `activetime`, checked right after), F5 (restore writes
ticket fields as backed up; every output escapes them).

## 1.1.3: the quoting rule covers full-width characters (2026-12-10)
An automated security review of the 1.1.2 commit noted that `report::spreadsheet_safe()` looked only at the ASCII
`= + - @` and only past plain spaces. It now uses a pattern that skips spaces, other separators and invisible or
control characters, and also quotes the full-width forms (U+FF1D, U+FF0B, U+FF0D, U+FF20); invalid UTF-8 falls back to
a byte pattern. Spreadsheets are not known to read the full-width forms as formulas (not tested in Excel), so this is
precaution. A test with 14 quoted and 10 plain cells failed when the full-width characters were taken out of the
pattern. Version 2026121003, release 1.1.3, no database change.

## 1.2.0: public link (2026-12-10)
Asked for after a teacher found that an anonymous ticket still needs a login. Chosen with the user: a secret
link the teacher can switch off or renew; one answer per browser by cookie (honest limit); responses only, shown from
three. Design: it is a second way into an anonymous ticket, not a new kind, so the answers are the same rows
(`attemptid` 0, random key) and every existing report, download, backup, reset and delete path already handles them.
`publiclink` needs `anonymous`; `publictoken` is random, unique, null when never used, and not backed up (a
restored or duplicated ticket gets no link). `public.php` follows Classroom Toolbox's `vote.php` (no cookies, own HTML
page, own CSS from `styles.css`); no event is triggered, so nothing is logged. Pictures, sound and video come through
`public_file.php/CODE/...`, which serves only while the link is open and applies the same download rule. Limits:
500 responses (`public_link::MAX_RESPONSES`), 120 a minute (cache `publicthrottle`). `ticket::has_responses()` now
also counts anonymous answers, so the setting and the question list lock after a public answer. The report's early
exit for "no students" is skipped on the Summary and Individual pages of a ticket with a public link.
Also fixed in passing: files in the activity description were never served (the `intro` area was refused).
Tests: `tests/public_link_test.php` (12 tests) and, in Behat, `public_link.feature` (9 scenarios) and
`public_link_accessibility.feature` (2); mutation checks on the hidden-activity rule, the access-restriction rule,
the rate limit and the anonymous flag each failed a test. Behat found two things PHPUnit could not: `public.php`
lacked `filelib.php`, and unchecking an advcheckbox does not post in the non-JavaScript test browser.
Not verified: a real phone, a screen reader, Excel, and flooding a real server.

An automated review of the 1.2.0 commit (before any tag) added three points. Fixed: section access restrictions and
parent subsections were not checked (`public_link::section_blocked()`); the rate limit and the response cap were checked and
used without a lock (`public_link::accept()` now holds a per-ticket lock). Documented, not changed: the minimum of
three responses can be met by anyone with the link adding filler answers, and public answers cannot be told apart from
logged-in ones without changing the design, so the help text, README and CHANGES say the minimum is not a guarantee
when the public link is on.

2026-12-13, clean install from the 1.2.0 zip (before any tag): the public page threw a TypeError for a ticket with no
description, because `$OUTPUT` was still Moodle's placeholder renderer. Formatting a description happens to replace
it, and the Behat activity generator always writes one, even for an empty table cell, so no test saw it. Fixed with
`$PAGE->get_renderer('core')` in `public.php`; `public_link.feature` now clears the description in the settings form.

2026-12-13, phone test (before any tag): one public answer looked lost, because the activity and QR code pages count
only enrolled students. They now add the total (`report::response_total_line()`), the too-few message says
"responses", and the total and the no-students report depend on `public_link::has_had_link()` so that switching the
link off does not hide answers. With no students to list, the report now opens on Summary.

## 1.2.1: fixes from a release preflight (2026-12-17)
A preflight of the 1.2.0 tag found five defects, fixed as listed in CHANGES.md, and `PARAM_RAW` reads with no
stated reason, now commented. The rate limit is a fixed window (the cache key holds the minute), so up to twice the
limit can pass across the boundary between two minutes. Version 2026121700, release 1.2.1, no database change.

Renamed to Exit Tickets Plus (2026-12-18): display name only; the component, folder and tables keep `exitticket`.
PHPUnit (85 tests) and Behat (43 scenarios) passed again on 5.3; not re-run on 5.1.
