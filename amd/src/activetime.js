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
 * Counts how long the ticket was on screen, so that a page left open can be told apart.
 *
 * @module     mod_exitticket/activetime
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTOR = '[data-region="mod_exitticket-activetime"]';

/**
 * Starts counting.
 *
 * @param {Number} attemptid The attempt, so that a reload carries on counting.
 */
export const init = (attemptid) => {
    const input = document.querySelector(SELECTOR);
    const key = 'mod_exitticket-activetime-' + attemptid;
    let total = 0;
    try {
        total = Number(window.sessionStorage.getItem(key)) || 0;
    } catch (error) {
        // Storage can be blocked; a reload then starts again from nothing.
    }
    // Include the time this page took to load.
    let since = document.visibilityState === 'visible' ? Date.now() - window.performance.now() : null;

    const update = () => {
        const now = Date.now();
        if (since !== null) {
            total += now - since;
        }
        since = document.visibilityState === 'visible' ? now : null;
        input.value = Math.round(total / 1000);
        try {
            window.sessionStorage.setItem(key, Math.round(total));
        } catch (error) {
            // As above.
        }
    };

    document.addEventListener('visibilitychange', update);
    window.addEventListener('pagehide', update);
    input.form.addEventListener('submit', update);
};
