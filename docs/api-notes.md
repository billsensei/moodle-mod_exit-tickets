# API notes (read from Moodle 5.1.10, `~/test/moodle-5.1`)

Paths are under `public/`. 5.2 and 5.3 still need checking for anything used.

## Module names
`lib/classes/component.php`, `is_valid_plugin_name()`: a `mod` name must match
`^[a-z][a-z0-9]*$`, so `exit_ticket` is invalid.

## QR code
`lib/classes/qrcode.php`: global class `core_qrcode extends TCPDF2DBarcode`;
`new core_qrcode($text)`. Output methods in `lib/tcpdf/tcpdf_barcodes_2d.php`:
- `getBarcodeSVGcode($w = 3, $h = 3, $color = 'black')`: SVG string, use this for `qr.php`
- `getBarcodeSVG(...)`: sends the SVG as a download
- `getBarcodePngData(...)` / `getBarcodePNG(...)`: PNG string / PNG response
- `getBarcodeHTML(...)`, `getBarcodeArray()`

`$w` and `$h` are the size of one module (square), not of the whole image.

## Export
`lib/classes/dataformat.php`, `\core\dataformat`:
- `download_data(string $filename, string $dataformat, array $columns, Iterable $iterator, ?callable $callback = null): void`
- `write_data(...)` (same arguments): returns a file path, useful in tests
- `escape_spreadsheet_formula(mixed $value): ?string`: check in Phase 4 whether the writers
  already apply it to student text.

## Form elements and files
- `lib/form/filemanager.php`: options include `maxfiles`, `maxbytes`, `subdirs` (default 1),
  `accepted_types` (default `*`).
- `lib/filelib.php`: `file_prepare_standard_editor()`, `file_postupdate_standard_editor()`,
  `file_prepare_draft_area()`, `file_save_draft_area_files()`.
- `lib/filelib.php`: `send_stored_file($storedfile, $lifetime, $filter, $forcedownload, $options)`;
  the file sends `Accept-Ranges: bytes` and has `byteserving_send_file()` for range requests.
  Test seeking on a phone in Phase 2.
- `mod/feedback/lib.php`, `feedback_pluginfile()`: example of a callback with an item id.
  It checks capabilities; ours must also call `require_login($course, true, $cm)`.

## Custom completion
- `completion/classes/activity_custom_completion.php`: implement `get_state()`,
  `get_defined_custom_rules()`, `get_custom_rule_descriptions()`, `get_sort_order()`.
- Example: `mod/choice/classes/completion/custom_completion.php`.
- `mod/choice/mod_form.php`: `add_completion_rules()` and `completion_rule_enabled()` must add
  `$this->get_suffix()` (`completion/classes/form/form_trait.php`) to element names.

## Dates
`mod/choice/classes/dates.php`: extend `\core\activity_dates`, read `timeopen`/`timeclose` from
`$this->cm->customdata` (so `exitticket_get_coursemodule_info()` must set them).

## Events and features
- `mod/choice/classes/event/course_module_viewed.php`: extend `\core\event\course_module_viewed`,
  set `objecttable`, add `get_objectid_mapping()`.
- `mod/choice/lib.php`, `choice_supports()`: includes `FEATURE_MOD_PURPOSE`.
- `mod/choice/index.php`: now only calls
  `\core_courseformat\activityoverviewbase::redirect_to_overview_page()`.

## Hooks and navigation
- Core navigation hooks: `lib/classes/hook/navigation/` (`primary_extend`, `secondary_extend`).
  `secondary_extend` is dispatched from `lib/classes/navigation/views/secondary.php`.
- Activity menu entries still use `<modname>_extend_settings_navigation()` (see `mod/choice/lib.php`).
- Registration format: `mod/subsection/db/hooks.php`. Nothing here needs a hook yet.

## Found in Phase 1
- `lib/filestorage/file_storage.php`, `mimetype()`: the type comes from the file extension;
  the content is inspected only for unknown extensions.
- `lib/classes/output/core_renderer.php`: an error page answering a range request uses status 407.

## Found in Phase 3
- `lib/tcpdf/include/barcodes/qrcode.php`: `QR_FIND_FROM_RANDOM = 2`, so `core_qrcode` gives a
  different (valid) pattern from call to call.
- `core_qrcode::getBarcodeSVGcode()` has no `viewBox` and no white border; `mod_exitticket\local\qr`
  draws its own SVG from `getBarcodeArray()`.
- `lib/amd/src/copy_to_clipboard.js`: importing it is enough; it works on `data-action="copytoclipboard"`
  and falls back to `execCommand` on plain http.

## Found in Phase 4
- `dataformat/html` and `dataformat/pdf` writers print cell values and headings unescaped.
- `lib/classes/dataformat/spout_base.php` applies `escape_spreadsheet_formula()` to every data
  cell (not to headings), so CSV, Excel and ODS need no escaping of our own.

## Found in Phase 5
- `calendar_event::create()` records the current user on the entry, so look entries up without `userid`.
- `backup/moodle2/restore_stepslib.php`: action calendar entries are not copied; the queued
  `refresh_mod_calendar_events_task` calls `<modname>_refresh_events()`.
- `lib/gradelib.php`, `grade_course_reset()`: warns in a course with no grade items.
