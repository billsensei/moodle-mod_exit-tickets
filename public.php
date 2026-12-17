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
 * The page a student opens from the QR code or public link: answers an anonymous ticket without logging in.
 *
 * Nothing here identifies the student. There is no session and no log entry, only a cookie that says this browser has
 * answered, and a random code on the saved answers.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_exitticket\local\public_link;
use mod_exitticket\local\question_types\question_type;
use mod_exitticket\local\questions;
use mod_exitticket\local\ticket;
use mod_exitticket\output\ticket_page;

define('NO_MOODLE_COOKIES', true);

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

$token = required_param('t', PARAM_ALPHANUM);
$done = optional_param('done', 0, PARAM_BOOL);
$url = new moodle_url('/mod/exitticket/public.php', ['t' => $token]);

$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());

$exitticket = public_link::get_by_token($token);
$state = $exitticket ? public_link::state($exitticket) : public_link::INACTIVE;
$cookie = public_link::cookie_name($token);
$answered = isset($_COOKIE[$cookie]);

$name = '';
$title = '';
$text = '';
$body = '';
if ($state === public_link::INACTIVE) {
    $text = get_string('publicinactive', 'mod_exitticket');
} else {
    $cm = get_coursemodule_from_instance('exitticket', $exitticket->id, $exitticket->course, false, MUST_EXIST);
    $context = \core\context\module::instance($cm->id);
    $name = format_string($exitticket->name, true, ['context' => $context, 'escape' => false]);
    $questions = questions::all($exitticket->id);
    if ($state === public_link::NOT_YET_OPEN) {
        $text = get_string('notyetopen', 'mod_exitticket', userdate($exitticket->timeopen));
    } else if ($state === public_link::CLOSED) {
        $text = get_string('closed', 'mod_exitticket', userdate($exitticket->timeclose));
    } else if (!$questions) {
        $text = get_string('notready', 'mod_exitticket');
    } else if ($answered) {
        $title = $done ? get_string('thankyou', 'mod_exitticket') : '';
        $text = get_string($done ? 'thankyoutext' : 'publicalready', 'mod_exitticket');
    }
}

// Until something uses it, $OUTPUT is only a placeholder here, and the ticket page needs a real renderer.
$output = $PAGE->get_renderer('core');

if ($text === '' && $exitticket && $state === public_link::OPEN) {
    $raw = [];
    $errors = [];
    $generalerror = '';
    if (data_submitted() && optional_param('submitticket', 0, PARAM_BOOL)) {
        foreach ($questions as $question) {
            $raw[$question->id] = question_type::instance($question->qtype)->request_answer($question->id);
        }
        [$values, $errors] = ticket::check($questions, $raw);
        if (!$errors) {
            $result = public_link::accept($exitticket->id, $questions, $values);
            if ($result === public_link::ACCEPTED) {
                setcookie($cookie, '1', [
                    'expires' => time() + public_link::COOKIE_DAYS * DAYSECS,
                    'path' => parse_url($CFG->wwwroot, PHP_URL_PATH) ?: '/',
                    'secure' => is_https(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
                redirect(new moodle_url($url, ['done' => 1]));
            } else if ($result === public_link::FULL) {
                $text = get_string('publicfull', 'mod_exitticket');
            } else {
                $generalerror = get_string('publictoomany', 'mod_exitticket');
                $errors[0] = $generalerror;
            }
        }
    }
    if ($text === '') {
        $intro = '';
        if (trim((string) $exitticket->intro) !== '') {
            $intro = format_text(
                file_rewrite_pluginfile_urls(
                    $exitticket->intro,
                    'mod/exitticket/public_file.php/' . $token,
                    $context->id,
                    'mod_exitticket',
                    'intro',
                    null
                ),
                $exitticket->introformat,
                ['context' => $context]
            );
        }
        $page = new ticket_page($context, $questions, $raw, $errors, [
            'name' => $name,
            'intro' => $intro,
            'fullname' => '',
            'anonymous' => true,
            'public' => true,
            'publictoken' => $token,
            'closes' => $exitticket->timeclose
                ? get_string('closeson', 'mod_exitticket', userdate($exitticket->timeclose)) : '',
            'preview' => false,
            'action' => $url->out(false),
            'sesskey' => '',
            'courseurl' => '',
            'generalerror' => $generalerror,
        ]);
        $data = $page->export_for_template($output);
        $data['haserrors'] = (bool) $errors;
        $data['attemptid'] = 0;
        $body = $output->render_from_template('mod_exitticket/ticket', $data);
    }
}
if ($body === '') {
    $body = $output->render_from_template(
        'mod_exitticket/message',
        ['name' => $name, 'title' => $title, 'text' => $text, 'courseurl' => '']
    );
}

// This page has no Moodle theme: nobody is logged in, and the theme would try to show a user menu and navigation.
// The ticket's own stylesheet supplies the layout, and a few Bootstrap classes the templates use are set here.
$css = preg_replace('~/\*.*?\*/~s', '', file_get_contents(__DIR__ . '/styles.css'))
    . ':root{--bs-border-color:#ced4da;--bs-primary:#0f6cbf}'
    . 'body{margin:0;padding:1rem;font-family:system-ui,sans-serif;line-height:1.5;background:#fff;color:#1d2125}'
    . '.text-center{text-align:center}.d-none{display:none!important}.fw-bold{font-weight:700}.small{font-size:.875rem}'
    . '.text-danger{color:#b02a37}.mb-0{margin-bottom:0}.h4{font-size:1.5rem}'
    . '.alert{padding:.75rem 1rem;margin-bottom:1rem;border:1px solid;border-radius:.5rem}'
    . '.alert-danger{background:#f8d7da;border-color:#b02a37;color:#58151c}'
    . '.alert-warning{background:#fff3cd;border-color:#997404;color:#523e02}'
    . '.alert-info{background:#cff4fc;border-color:#087990;color:#055160}'
    . '.form-control{display:block;width:100%;box-sizing:border-box;padding:.5rem;border:1px solid #ced4da;'
    . 'border-radius:.375rem;font:inherit}'
    . '.btn{display:inline-block;min-height:3rem;padding:.5rem 1.25rem;border:1px solid transparent;'
    . 'border-radius:.5rem;font:inherit;cursor:pointer}'
    . '.btn-primary{background:#0f6cbf;color:#fff}.btn-secondary{background:#e9ecef;color:#1d2125}'
    . '.btn:focus-visible,a:focus-visible,textarea:focus-visible{outline:3px solid #1d2125;outline-offset:2px}'
    . '.mod_exitticket-ticket{max-width:40rem}';

send_headers('text/html; charset=utf-8', false);
header('Referrer-Policy: no-referrer');
echo '<!DOCTYPE html><html ' . get_html_lang(true) . '><head><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<meta name="robots" content="noindex, nofollow"><link rel="icon" href="data:,">'
    . html_writer::tag('title', s($name !== '' ? $name : get_string('modulename', 'mod_exitticket')))
    . '<style>' . $css . '</style></head><body><main>' . $body . '</main></body></html>';
