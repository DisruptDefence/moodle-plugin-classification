<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Classification marking library functions.
 *
 * @package    local_classification
 * @copyright  2026 Martin Simard
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Render a classification marking div.
 *
 * Returns HTML for a classification banner/pill. The marking text is escaped.
 * The CSS class 'govern-marking' is styled by themes (RAPTOR theme hides it by default).
 *
 * @param string $marking The classification marking text (e.g., "UNCLASSIFIED", "PROTECTED B")
 * @param string $position Optional position: 'top', 'bottom', 'inline' (default: 'top')
 * @return string HTML div with the marking
 */
function local_classification_render_marking(string $marking, string $position = 'top'): string {
    $escaped = s($marking);
    $class = "govern-marking govern-marking-{$position}";
    return '<div class="' . $class . '" role="note">' . $escaped . '</div>';
}

/**
 * Wrap content with classification markings (top and bottom).
 *
 * @param string $marking The classification marking text
 * @param string $content The content to wrap
 * @return string HTML with marking divs before and after content
 */
function local_classification_wrap_content(string $marking, string $content): string {
    $top = local_classification_render_marking($marking, 'top');
    $bottom = local_classification_render_marking($marking, 'bottom');
    return $top . "\n" . $content . "\n" . $bottom;
}

/**
 * Check if a marking is valid (non-empty after trimming).
 *
 * @param string $marking The marking to validate
 * @return bool True if valid
 */
function local_classification_is_valid(string $marking): bool {
    return trim($marking) !== '';
}
