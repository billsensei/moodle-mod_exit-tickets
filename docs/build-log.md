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
