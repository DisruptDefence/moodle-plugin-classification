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
 * Hook registrations.
 *
 * @package    local_classification
 * @copyright  2026 Martin Simard
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    ['hook' => \core\hook\after_config::class,
        'callback' => \local_classification\hook_callbacks::class . '::after_config'],
    ['hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => \local_classification\hook_callbacks::class . '::head'],
    ['hook' => \core\hook\output\before_standard_top_of_body_html_generation::class,
        'callback' => \local_classification\hook_callbacks::class . '::top_of_body'],
];
