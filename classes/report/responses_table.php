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
 * The participants table.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\report;

use mod_exitticket\local\report;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/tablelib.php');

/**
 * Every student with the state of their ticket.
 */
class responses_table extends \table_sql {
    /** @var int The activity's course module id. */
    private int $cmid;

    /** @var bool Whether to offer resetting. */
    private bool $canreset;

    /**
     * Sets up the columns and the query.
     *
     * @param \cm_info $cm The activity.
     * @param int[] $userids The students; must not be empty.
     * @param \moodle_url $url The page's address.
     * @param bool $anonymous Whether the ticket is anonymous: no times, and no reset, which would need the answers.
     */
    public function __construct(\cm_info $cm, array $userids, \moodle_url $url, bool $anonymous = false) {
        global $OUTPUT;
        parent::__construct('mod_exitticket_responses');

        $context = \core\context\module::instance($cm->id);
        $this->cmid = $cm->id;
        $this->canreset = !$anonymous && has_capability('mod/exitticket:resetattempt', $context);
        [$select, $from, $where, $params, $identity] = report::student_sql($context, $cm->instance, $userids);

        $columns = ['fullname' => get_string('fullname')];
        foreach ($identity as $field) {
            $columns[$field] = \core_user\fields::get_display_name($field);
        }
        // When they submitted and how long they took are left out of an anonymous ticket: they could be matched
        // against the order of the answers, or against the log.
        $shown = $anonymous ? ['status'] : ['status', 'timefinish' => 'finished', 'duration'];
        foreach ($shown as $column => $key) {
            $columns[is_int($column) ? $key : $column] = get_string('column:' . $key, 'mod_exitticket');
        }
        if ($this->canreset) {
            $columns['reset'] = get_string('actions');
        }
        $this->define_columns(array_keys($columns));
        $this->define_headers(array_values($columns));
        $this->define_help_for_headers(array_map(
            fn($column) => $column === 'duration' ? new \help_icon('column:duration', 'mod_exitticket') : null,
            array_keys($columns)
        ));
        $this->define_baseurl($url);
        $this->sortable(true, 'lastname');
        $this->no_sorting('reset');
        $this->collapsible(false);
        $this->set_sql($select, $from, $where, $params);
    }

    #[\Override]
    public function other_cols($column, $row) {
        // Identity fields, which can hold whatever the user typed in their profile.
        return s($row->$column ?? '');
    }

    /**
     * Not started, in progress or submitted.
     *
     * @param \stdClass $row The row.
     * @return string
     */
    protected function col_status(\stdClass $row): string {
        return report::status_text($row->status);
    }

    /**
     * When the ticket was submitted.
     *
     * @param \stdClass $row The row.
     * @return string
     */
    protected function col_timefinish(\stdClass $row): string {
        return $row->timefinish ? userdate($row->timefinish, get_string('strftimedatetimeshort', 'langconfig')) : '';
    }

    /**
     * How long it took, with a badge if the page was probably left open.
     *
     * @param \stdClass $row The row.
     * @return string
     */
    protected function col_duration(\stdClass $row): string {
        if ($row->duration === null) {
            return '';
        }
        $text = report::duration_text($row->duration);
        if (report::is_idle($row)) {
            $text .= ' ' . \html_writer::span(get_string('column:idle', 'mod_exitticket'), 'badge bg-warning text-dark');
        }
        return $text;
    }

    /**
     * The link that resets a student's attempt.
     *
     * @param \stdClass $row The row.
     * @return string
     */
    protected function col_reset(\stdClass $row): string {
        if ($row->status === null) {
            return '';
        }
        $url = new \moodle_url('/mod/exitticket/reset.php', ['id' => $this->cmid, 'userid' => $row->id]);
        $label = get_string('resetfor', 'mod_exitticket', fullname($row));
        return \html_writer::link($url, get_string('reset'), ['aria-label' => $label, 'title' => $label]);
    }
}
