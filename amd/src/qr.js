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
 * Buttons on the QR code page. Copying is done by core, which listens for its data attributes.
 *
 * @module     mod_exitticket/qr
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import 'core/copy_to_clipboard';

/**
 * Shows the buttons that need JavaScript.
 */
export const init = () => {
    const print = document.querySelector('[data-region="mod_exitticket-print"]');
    print.addEventListener('click', () => window.print());
    print.hidden = false;
    document.querySelector('.mod_exitticket-qrpage [data-action="copytoclipboard"]').hidden = false;
};
