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
 * Tests for the QR code.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket;

use mod_exitticket\local\qr;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the QR code drawing.
 */
#[CoversClass(qr::class)]
final class qr_test extends \advanced_testcase {
    /**
     * The drawing has exactly core's dark squares, moved in by the white border.
     */
    public function test_draw_matches_grid(): void {
        $url = 'https://example.com/mod/exitticket/view.php?id=2';
        $grid = (new \core_qrcode($url))->getBarcodeArray();
        $svg = simplexml_load_string(qr::draw($grid, 'A "label" & more'));

        $size = $grid['num_cols'] + 2 * qr::MARGIN;
        $this->assertSame("0 0 $size $size", (string) $svg['viewBox']);
        $this->assertSame('A "label" & more', (string) $svg['aria-label']);

        preg_match_all('/M(\d+) (\d+)h1v1h-1z/', (string) $svg->path['d'], $matches, PREG_SET_ORDER);
        $drawn = array_fill(0, $grid['num_rows'], array_fill(0, $grid['num_cols'], 0));
        foreach ($matches as [, $x, $y]) {
            $drawn[$y - qr::MARGIN][$x - qr::MARGIN] = 1;
        }
        $this->assertEquals($grid['bcode'], $drawn);
    }

    /**
     * Encoding a URL gives a drawing of the right size with the label.
     */
    public function test_svg_encodes_the_text(): void {
        $url = 'https://example.com/mod/exitticket/view.php?id=2';
        $size = (new \core_qrcode($url))->getBarcodeArray()['num_cols'] + 2 * qr::MARGIN;
        $svg = simplexml_load_string(qr::svg($url, 'label'));

        $this->assertSame("0 0 $size $size", (string) $svg['viewBox']);
        $this->assertSame('label', (string) $svg['aria-label']);
        // The top left finder square starts just inside the border.
        $this->assertStringStartsWith('M4 4h1v1h-1z', (string) $svg->path['d']);
    }
}
