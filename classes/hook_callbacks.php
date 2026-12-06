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
 * Hooks: no core or theme file is changed.
 *
 * @package    local_classification
 * @copyright  2026 Martin Simard
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_classification;

use core\hook\after_config;
use core\hook\output\before_standard_head_html_generation;
use core\hook\output\before_standard_top_of_body_html_generation;

/**
 * Puts the marking on every page.
 */
class hook_callbacks {
    /**
     * The kit's production rule: an invalid marking is not served. Command line tools keep working.
     *
     * @param after_config $hook
     */
    public static function after_config(after_config $hook): void {
        if (CLI_SCRIPT || during_initial_install()) {
            return;
        }
        $m = settings_source::effective();
        if (!$m['refuse']) {
            return;
        }
        error_log('local_classification: refusing to serve: ' . $m['error']);
        header('HTTP/1.1 503 Service Unavailable');
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        echo "This site is not available: its classification marking is not configured correctly. See the server log.\n";
        exit(1);
    }

    /**
     * @param before_standard_head_html_generation $hook
     */
    public static function head(before_standard_head_html_generation $hook): void {
        if (marking::data() !== null) {
            $hook->add_html(output::print_style(settings_source::effective()));
        }
    }

    /**
     * @param before_standard_top_of_body_html_generation $hook
     */
    public static function top_of_body(before_standard_top_of_body_html_generation $hook): void {
        global $PAGE;
        $m = settings_source::effective();
        if ($m['error'] !== null) {
            error_log('local_classification: marking invalid, showing UNKNOWN: ' . $m['error']);
        }
        if (marking::data() === null) {
            $hook->add_html('<div id="local-classification" style="position:fixed;top:0;left:50%;z-index:2100;'
                . 'background:#4b5563;color:#fff;font-weight:bold;padding:2px 20px">UNKNOWN</div>');
            return;
        }
        $login = $PAGE->pagelayout === 'login';
        $hook->add_html(output::banner($m, !$login && isloggedin() && !isguestuser(), $login));
        $PAGE->requires->js(new \moodle_url('/local/classification/pill.js'));
    }
}
