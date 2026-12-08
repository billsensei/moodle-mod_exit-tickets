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
