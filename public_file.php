<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Serves a question's picture, sound or video to someone on the public page, who is not logged in.
 *
 * The address is public_file.php/CODE/contextid/mod_exitticket/area/questionid/file. It works only while the
 * ticket's public link does, and serves only the files exitticket_pluginfile() serves, with the same download rule.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_exitticket\local\public_link;

define('NO_MOODLE_COOKIES', true);

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');
require_once(__DIR__ . '/lib.php');

$args = explode('/', ltrim(get_file_argument(), '/'));
if (count($args) < 6) {
    send_file_not_found();
}
$token = array_shift($args);
$contextid = (int) array_shift($args);
$component = array_shift($args);
$filearea = array_shift($args);

$exitticket = public_link::get_by_token((string) $token);
if (!$exitticket || $component !== 'mod_exitticket' || public_link::state($exitticket) !== public_link::OPEN) {
    send_file_not_found();
}
$cm = get_coursemodule_from_instance('exitticket', $exitticket->id, $exitticket->course, false, MUST_EXIST);
$context = \core\context\module::instance($cm->id);
if ($context->id !== $contextid || !in_array($filearea, ['questiontext', 'questionmedia', 'intro'], true)) {
    send_file_not_found();
}
$file = exitticket_find_file($exitticket->id, $context, $filearea, $args);
if (!$file) {
    send_file_not_found();
}
send_stored_file($file, null, 0, exitticket_force_download($file, false));
