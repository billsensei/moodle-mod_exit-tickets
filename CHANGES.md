# Changes in 1.1.2

- Security hardening: question files are shown in the browser only if they are pictures (not SVG), sound or video. Any other file, such as HTML, SVG, PDF or text, is always downloaded. The file picker's type list may not be enforced on the server, so a teacher could have stored an HTML file that ran in a student's session; no such case is known.
- Downloads: an answer, name or identity field that starts with `=`, `+`, `-` or `@` gets a leading `'`, so Excel and LibreOffice do not run it as a formula. Moodle 5.1.10 and 5.3 already do this in core; this covers earlier 5.1 releases. Nothing is quoted twice.
- Tests: file types served inline or downloaded, the new download rule. No database change.
