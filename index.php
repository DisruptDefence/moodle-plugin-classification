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
 * Read only: the effective marking and where each value came from.
 *
 * @package    local_classification
 * @copyright  2026 Martin Simard
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_classification\marking;
use local_classification\output;
use local_classification\settings_source;

admin_externalpage_setup('local_classification_status');
$str = fn($key) => get_string($key, 'local_classification');
$m = settings_source::effective();

echo $OUTPUT->header();
echo $OUTPUT->heading($str('pluginname'));
echo html_writer::tag('p', $str('readonly'));
if ($m['error'] !== null) {
    echo $OUTPUT->notification($str('rejected') . ' ' . s($m['error']), 'error', false);
}
$table = new html_table();
$table->attributes['class'] = 'generaltable';
$table->data = [
    [$str('effective'), output::pill($m, false)],
    [output::label('policy'), s($m['policy'] ?: output::label('none'))],
    [output::label('level'), s($m['level'] ?? 'UNKNOWN')],
    [output::label('source'), s(output::source_text($m))],
    [output::label('categories'), $m['categories'] ? implode('<br>', array_map('s', $m['categories'])) : output::label('none')],
];
echo html_writer::table($table);

$table = new html_table();
$table->attributes['class'] = 'generaltable';
$table->head = [$str('setting'), $str('fromenv'), $str('fromconfig'), $str('used')];
foreach (settings_source::all() as $key => $s) {
    $used = $s['config'] !== null ? 'config.php' : ($s['env'] !== null ? $str('environment') : $str('unset'));
    $table->data[] = [html_writer::tag('code', marking::ENV[$key]) . '<br>' . html_writer::tag('small', "'{$key}'"),
        s($s['env'] ?? '—'), s($s['config'] ?? '—'), $used];
}
echo html_writer::div(html_writer::table($table), 'table-responsive mt-4');
echo $OUTPUT->footer();
