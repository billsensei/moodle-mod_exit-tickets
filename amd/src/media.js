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
 * Shows a message when a question's image, audio or video cannot be loaded.
 *
 * @module     mod_exitticket/media
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTORS = {
    MEDIA: '[data-region="mod_exitticket-media"]',
    ERROR: '[data-region="mod_exitticket-mediaerror"]',
};

/**
 * Watches every media element on the page.
 */
export const init = () => {
    document.querySelectorAll(SELECTORS.MEDIA).forEach((figure) => {
        const element = figure.querySelector('img, audio, video');
        if (!element) {
            return;
        }
        const show = () => figure.querySelector(SELECTORS.ERROR).classList.remove('d-none');
        element.addEventListener('error', show);
        // The file may have failed before this script ran.
        const brokenimage = element.tagName === 'IMG' && element.complete && !element.naturalWidth;
        if (brokenimage || element.error) {
            show();
        }
    });
};
