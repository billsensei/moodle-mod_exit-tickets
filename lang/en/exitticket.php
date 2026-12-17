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
 * English strings.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addquestion'] = 'Add question';
$string['alreadysubmitted'] = 'You have already submitted this exit ticket.';
$string['anonymous'] = 'Anonymous responses';
$string['anonymous_desc'] = 'Do not keep who gave which answer';
$string['anonymous_help'] = 'Students still log in, and you can still see who has submitted. But their answers are stored without their name or any link to their account, so neither you nor anyone who reads the report can tell which answers are whose.

In an anonymous ticket:
* the responses are shown as "Response 1, 2, 3..." in an order that does not follow who submitted first, and only once there are at least three responses;
* the report does not show when each student submitted or how long they took;
* an answer cannot be reset for one student;
* results cannot be limited to a group, so in separate groups mode only teachers who can access all groups see them.

You cannot change this setting once a student has opened the ticket. Anyone who can read the site\'s database or logs, or who watches the report update as each student submits, may still be able to guess whose answer is whose.';
$string['anonymousgroups'] = 'This ticket is anonymous, so its answers cannot be limited to a group. Only teachers who can access all groups see them.';
$string['anonymouslocked'] = 'This cannot be changed now that a student has opened the ticket.';
$string['anonymousnotbygroup'] = 'Anonymous responses are not split by group: this shows everyone.';
$string['anonymousnotice'] = 'This ticket is anonymous. Your teacher will see that you submitted it, but not which answers are yours.';
$string['anonymousreportnote'] = 'This ticket is anonymous. You can see who has submitted, but not which answers are theirs.';
$string['anonymousticket'] = 'This ticket is anonymous: answers are not linked to names.';
$string['anonymoustoofew'] = 'Answers appear once there are at least {$a} responses, so that with only one or two it is not clear whose they are.';
$string['answeredcount'] = 'Answered: {$a}';
$string['answeringas'] = 'Answering as: {$a}';
$string['answeroptional'] = 'Answer optional';
$string['answerrequired'] = 'Answer required';
$string['answerticket'] = 'Answer the exit ticket';
$string['average'] = 'Average: {$a}';
$string['backtocourse'] = 'Back to the course';
$string['backtoticket'] = 'Back to the exit ticket';
$string['cachedef_publicthrottle'] = 'Answers through a public link in the last minute';
$string['calendar:close'] = '{$a} closes';
$string['calendar:open'] = '{$a} opens';
$string['cannotanswer'] = 'You cannot answer this exit ticket.';
$string['chooseseveral'] = 'You can choose more than one.';
$string['closed'] = 'This exit ticket closed on {$a}.';
$string['closeson'] = 'Closes on {$a}.';
$string['column:duration'] = 'Time taken';
$string['column:duration_help'] = 'The time from first opening the ticket to pressing Submit. Time spent listening to audio or watching video counts. "Idle" marks a ticket that was probably left open: it took more than 10 minutes, or the page was hidden for more than 2 minutes.';
$string['column:durationseconds'] = 'Time taken (seconds)';
$string['column:finished'] = 'Submitted at';
$string['column:idle'] = 'Idle';
$string['column:started'] = 'Started at';
$string['column:status'] = 'Status';
$string['completiondetail:submit'] = 'Submit the exit ticket';
$string['completionsubmit'] = 'Student must submit the exit ticket';
$string['copylink'] = 'Copy link';
$string['deleteconfirm'] = 'Delete question {$a} and its files? This cannot be undone.';
$string['downloadas'] = 'Download {$a}';
$string['editquestion'] = 'Edit question';
$string['editquestions'] = 'Edit questions';
$string['error:altrequired'] = 'Describe the image for students who cannot see it.';
$string['error:anonymousreset'] = 'An anonymous ticket cannot be reset for one student: their answers cannot be told apart from the others.';
$string['error:answerrequired'] = 'Answer this question.';
$string['error:choose'] = 'Choose from the options shown.';
$string['error:closebeforeopen'] = 'The closing time must be after the opening time.';
$string['error:fewoptions'] = 'Enter at least two options.';
$string['error:filetype'] = 'This kind of file cannot be played in a web browser. Use for example JPG, PNG, MP3, M4A or MP4.';
$string['error:locked'] = 'Students have already started this ticket, so questions cannot be deleted.';
$string['error:resubmit'] = 'Your answers were not sent because the page was out of date. Press Submit again.';
$string['error:sameoptions'] = 'Each option must be different.';
$string['error:toolong'] = 'Use {$a} characters or fewer.';
$string['error:toomany'] = 'A ticket can have at most {$a} questions.';
$string['errorsummary'] = 'Your answers were not sent. Check these questions:';
$string['event:attemptreset'] = 'Exit ticket reset';
$string['event:attemptstarted'] = 'Exit ticket started';
$string['event:attemptsubmitted'] = 'Exit ticket submitted';
$string['event:reportviewed'] = 'Exit ticket responses viewed';
$string['exitticket:addinstance'] = 'Add a new Exit Tickets Plus activity';
$string['exitticket:resetattempt'] = 'Reset a student\'s exit ticket';
$string['exitticket:submit'] = 'Submit an exit ticket';
$string['exitticket:view'] = 'View Exit Tickets Plus';
$string['exitticket:viewreport'] = 'View exit ticket responses';
$string['hiddenwarning'] = 'This activity is hidden, so students cannot open it.';
$string['lockedform'] = 'Students have already started this ticket. The question type, options and scale labels cannot be changed. If you change the text or media, earlier answers may no longer match the question.';
$string['lockedlist'] = 'Students have already started this ticket. Questions cannot be deleted, and their type, options and scale labels cannot be changed.';
$string['maxchars'] = 'Up to {$a} characters.';
$string['maxreached'] = 'This ticket has the maximum of {$a} questions.';
$string['media'] = 'Media';
$string['mediaalt'] = 'Alt text or description';
$string['mediaalt_help'] = 'Says what the media shows. Required for images.';
$string['mediafailed'] = 'This file could not be loaded.';
$string['mediafile'] = 'Media file';
$string['mediahint'] = 'Students may be on mobile data, so keep files small (under 5 MB if you can). MP3 or M4A audio and MP4 (H.264) video at 720p or less play on most phones.';
$string['mediatranscript'] = 'Transcript';
$string['mediatranscript_help'] = 'The words spoken in the audio or video. Strongly recommended for students who cannot hear it.';
$string['modulename'] = 'Exit Tickets Plus';
$string['modulename_help'] = 'A short set of questions that students answer at the end of a class.';
$string['modulenameplural'] = 'Exit Tickets Plus';
$string['newlink'] = 'Make a new link';
$string['newlinkdone'] = 'There is a new public link. The old one no longer works.';
$string['nogroup'] = 'You are not in a group, so there are no students to count.';
$string['noquestions'] = 'This ticket has no questions yet.';
$string['noquestionswarning'] = 'Students cannot answer until you add a question.';
$string['nostudents'] = 'There are no students to show.';
$string['notready'] = 'This exit ticket is not ready yet.';
$string['notyetopen'] = 'This exit ticket opens on {$a}.';
$string['openfile'] = 'Open the file';
$string['optionalmark'] = 'optional';
$string['optionnumber'] = 'Option {$a}';
$string['pluginadministration'] = 'Exit Tickets Plus administration';
$string['pluginname'] = 'Exit Tickets Plus';
$string['previewnotice'] = 'Preview: nothing you enter here is saved.';
$string['print'] = 'Print';
$string['privacy'] = 'Privacy';
$string['privacy:anonymousnote'] = 'This ticket is anonymous: your answers are stored without your name or any link to your account, so they cannot be exported or deleted by user.';
$string['privacy:metadata:exitticket_answer'] = 'The answers a user gave.';
$string['privacy:metadata:exitticket_answer:answernum'] = 'The number of the chosen option, the scale value, or yes or no.';
$string['privacy:metadata:exitticket_answer:answertext'] = 'The text typed, or the options chosen in a several-answer question.';
$string['privacy:metadata:exitticket_answer:questionid'] = 'The question answered.';
$string['privacy:metadata:exitticket_answer:responsekey'] = 'For an anonymous ticket only: a random code that groups the answers of one response. It is not linked to any user.';
$string['privacy:metadata:exitticket_attempt'] = 'Each user\'s attempt at an exit ticket.';
$string['privacy:metadata:exitticket_attempt:activetime'] = 'How many seconds the page was visible.';
$string['privacy:metadata:exitticket_attempt:duration'] = 'How many seconds passed between opening and submitting.';
$string['privacy:metadata:exitticket_attempt:status'] = 'Whether the attempt is in progress or finished.';
$string['privacy:metadata:exitticket_attempt:timefinish'] = 'When the ticket was submitted.';
$string['privacy:metadata:exitticket_attempt:timestart'] = 'When the ticket was first opened.';
$string['privacy:metadata:exitticket_attempt:userid'] = 'The user who answered.';
$string['publicalready'] = 'You have already answered from this device. Thank you.';
$string['publicfull'] = 'This exit ticket cannot take any more answers.';
$string['publicinactive'] = 'This link is not active.';
$string['publiclink'] = 'Public link';
$string['publiclink_desc'] = 'Let students answer without logging in';
$string['publiclink_help'] = 'Students scan the QR code or open the link and answer without logging in, so they do not need an account on this site.

The answers are anonymous, like the ones from students who log in, and you see them as "Response 1, 2, 3..." once at least three have come in. But you cannot see who has answered, and a ticket answered this way has no completion tracking.

One answer is allowed from each browser. This is a courtesy, not a lock: a student can answer again from another browser or in private mode. For the same reason the minimum of three responses is not a guarantee: anyone with the link can add answers to reach it, so with a public link on, do not rely on it to protect one student in a small class. The link stops working if you switch the public link off, make a new link, hide the activity or its course, or add an access restriction, and outside the opening and closing times. Anyone who has the link can answer, so share it only with the class.

Only anonymous tickets can have a public link.';
$string['publiclinkon'] = 'Public link: on. Students can answer without logging in.';
$string['publicloginlink'] = 'Students who log in can use this address instead: {$a}';
$string['publicnotice'] = 'You do not need to log in. Your answers are not linked to you in any way.';
$string['publicqrnote'] = 'This code opens the public link. Students do not need to log in.';
$string['publicresponses'] = 'Responses in all, including those from the public link: {$a}';
$string['publicresponsesneeded'] = 'Answers appear once there are at least {$a->needed} responses, including those from the public link. So far: {$a->count}';
$string['publictoomany'] = 'Many answers are coming in at once. Please try again in a minute.';
$string['qrcode'] = 'QR code';
$string['qrcodelabel'] = 'QR code that opens the exit ticket';
$string['qtype_multichoice'] = 'Multiple choice, one answer';
$string['qtype_multiselect'] = 'Multiple choice, several answers';
$string['qtype_scale'] = 'Scale 1 to 5';
$string['qtype_shorttext'] = 'Short text';
$string['qtype_yesno'] = 'Yes / No';
$string['questioncount'] = 'Questions: {$a}';
$string['questionnumber'] = 'Question {$a}';
$string['questionnumbersuffix'] = 'question {$a}';
$string['questionof'] = 'Question {$a->number} of {$a->total}';
$string['questiontext'] = 'Question text';
$string['questiontype'] = 'Question type';
$string['requiredmark'] = 'required';
$string['resetanswers'] = 'Delete all exit ticket answers';
$string['resetconfirm'] = 'Reset the ticket for {$a}? Their answers are deleted and they can answer again. This cannot be undone.';
$string['resetdone'] = 'The ticket has been reset for {$a}.';
$string['resetfor'] = 'Reset the ticket for {$a}';
$string['response'] = 'Response';
$string['responses'] = 'Responses';
$string['scalehigh'] = 'Label for 5 (high end)';
$string['scalelow'] = 'Label for 1 (low end)';
$string['scantoanswer'] = 'Scan to answer the exit ticket';
$string['showqr'] = 'Show QR code';
$string['statusinprogress'] = 'In progress';
$string['statusnotstarted'] = 'Not started';
$string['statusopen'] = 'The ticket is open.';
$string['statussubmitted'] = 'Submitted';
$string['submittedcount'] = '{$a->submitted} of {$a->total} students submitted';
$string['submitticket'] = 'Submit';
$string['tab:individual'] = 'Individual';
$string['tab:participants'] = 'Participants';
$string['tab:summary'] = 'Summary';
$string['thankyou'] = 'Thank you';
$string['thankyoutext'] = 'Your answers have been sent.';
$string['timeclose'] = 'Close the ticket';
$string['timeopen'] = 'Open the ticket';
$string['updatecount'] = 'Update count';
$string['viewresponses'] = 'View responses';
$string['youranswer'] = 'Your answer';
