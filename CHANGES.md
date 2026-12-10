# Changes in 1.1.3

- Downloads: the quote that stops a spreadsheet running an answer, name or identity field as a formula now also covers the full-width forms of `=`, `+`, `-` and `@`, and spaces or invisible characters in front of them. Text that is not valid UTF-8 is checked byte by byte. A lone `-` is still left as it is. No database change.
- Tests: more cases for the quoting rule.
