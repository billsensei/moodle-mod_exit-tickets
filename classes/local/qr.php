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
 * QR code drawing.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local;

/**
 * Draws a QR code as an SVG that scales to any size.
 */
class qr {
    /** @var int The white border scanners need, in QR squares. */
    public const MARGIN = 4;

    /**
     * Draws the code for a piece of text.
     *
     * Core picks a different, equally valid pattern from one call to the next.
     *
     * @param string $text What the code says.
     * @param string $label Description for screen readers.
     * @return string An inline SVG element.
     */
    public static function svg(string $text, string $label): string {
        return self::draw((new \core_qrcode($text))->getBarcodeArray(), $label);
    }

    /**
     * Draws a grid made by core.
     *
     * Core's own SVG output has a fixed pixel size and no border, so only its grid is used.
     *
     * @param array $grid From core_qrcode::getBarcodeArray().
     * @param string $label Description for screen readers.
     * @return string An inline SVG element.
     */
    public static function draw(array $grid, string $label): string {
        $path = '';
        foreach ($grid['bcode'] as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= 'M' . ($x + self::MARGIN) . ' ' . ($y + self::MARGIN) . 'h1v1h-1z';
                }
            }
        }
        $size = $grid['num_cols'] + 2 * self::MARGIN;
        // Black on white whatever the theme: scanners need the contrast.
        $content = \html_writer::empty_tag('rect', ['width' => $size, 'height' => $size, 'fill' => '#fff'])
            . \html_writer::empty_tag('path', ['d' => $path, 'fill' => '#000']);
        return \html_writer::tag('svg', $content, [
            'xmlns' => 'http://www.w3.org/2000/svg',
            'viewBox' => "0 0 $size $size",
            'shape-rendering' => 'crispEdges',
            'role' => 'img',
            'aria-label' => $label,
            'class' => 'mod_exitticket-qr',
        ]);
    }
}
