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
 * The HTML of the marking.
 *
 * @package    local_classification
 * @copyright  2026 Martin Simard
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_classification;

use html_writer;

/**
 * The pill, and for a signed-in person its details.
 */
class output {
    /** @return string "fr" or "en". */
    public static function language(): string {
        return str_starts_with(current_language(), 'fr') ? 'fr' : 'en';
    }

    /** @return string The kit's word for $key in the current language. */
    public static function label(string $key): string {
        return marking::data()['labels'][self::language()][$key] ?? $key;
    }

    /**
     * @param array $m From settings_source::effective().
     * @return string Where the marking comes from, in words.
     */
    public static function source_text(array $m): string {
        $kit = ['environment' => 'srcEnvironment', 'application-default' => 'srcApplication', 'kit-default' => 'srcKit',
            'dev' => 'srcDev'];
        if ($m['source'] === 'config') {
            return get_string('srcconfig', 'local_classification');
        }
        return self::label($kit[$m['source']] ?? 'srcUnknown');
    }

    /**
     * @param array $m
     * @return string The coloured marking. The colour is inline so a missing style sheet cannot change it.
     */
    public static function pill(array $m, bool $status = true): string {
        $attributes = ['class' => 'lc-pill', 'data-classification' => $m['tone'], 'lang' => 'en',
            'style' => "background-color:{$m['background']};color:{$m['foreground']}"];
        if ($status) {
            $attributes['role'] = 'status';
        }
        return html_writer::span(s($m['text']), '', $attributes);
    }

    /**
     * @param array $m
     * @param bool $details Whether to offer the details (signed-in people only, as in the apps).
     * @param bool $bottom Also draw a second pill at the foot of the page (the sign-in screen).
     * @return string
     */
    public static function banner(array $m, bool $details, bool $bottom): string {
        $region = ['class' => 'lc lc-top', 'id' => 'local-classification', 'role' => 'region',
            'aria-label' => get_string('regionlabel', 'local_classification')];
        if (!$details) {
            $inner = html_writer::span(self::pill($m), 'lc-anchor');
            $pop = '';
        } else {
            $inner = html_writer::tag('button', self::pill($m), ['type' => 'button', 'class' => 'lc-trigger',
                'aria-expanded' => 'false', 'aria-describedby' => 'local-classification-details',
                'aria-label' => $m['text'] . ' — ' . self::label('heading')]);
            $inner = html_writer::span($inner, 'lc-anchor');
            $pop = self::details($m);
        }
        $html = html_writer::div($inner . $pop, '', $region);
        return $html;
    }

    /** @return string The popover. */
    private static function details(array $m): string {
        $none = self::label('none');
        $level = $m['level'] ?? 'UNKNOWN';
        $policy = s($m['policy_name'][self::language()] ?? ($m['policy'] ?: $none));
        if ($m['policy_uri'] !== '') {
            $policy .= html_writer::span(s($m['policy_uri']), 'lc-muted');
        }
        $source = s(self::source_text($m));
        if ($m['error'] !== null) {
            $source .= html_writer::span(s(get_string('rejected', 'local_classification')), 'lc-bad');
        }
        $categories = $m['categories'] ? implode('<br>', array_map('s', $m['categories'])) : s($none);
        $rows = ['policy' => $policy, 'level' => s($level), 'categories' => $categories, 'source' => $source,
            'ceiling' => s($m['level'] ?? $none)];
        $colon = self::language() === 'fr' ? "\u{00A0}:" : ':';
        $list = '';
        foreach ($rows as $key => $value) {
            $list .= html_writer::div(html_writer::tag('dt', s(self::label($key)) . $colon) . html_writer::tag('dd', $value));
        }
        return html_writer::div(html_writer::div(self::pill($m, false), 'lc-popmark') . html_writer::tag('dl', $list),
            'lc-pop', ['id' => 'local-classification-details', 'role' => 'tooltip']);
    }

    /**
     * @param string $text
     * @return string $text as a CSS string literal, safe inside a style element.
     */
    private static function css_string(string $text): string {
        return '"' . preg_replace_callback('/[^A-Za-z0-9 .,:()\/]/u',
            fn($c) => '\\' . dechex(mb_ord($c[0], 'UTF-8')) . ' ', $text) . '"';
    }

    /**
     * @param array $m
     * @return string The marking in the top and bottom margin of every printed page (browsers with @page margin boxes).
     */
    public static function print_style(array $m): string {
        $box = 'content:' . self::css_string($m['text']) . ";background:{$m['background']};color:{$m['foreground']};"
            . 'font:bold 9pt sans-serif;letter-spacing:.15em;padding:0 5mm;margin:2mm 0;'
            . '-webkit-print-color-adjust:exact;print-color-adjust:exact';
        return "<style media=\"print\">@page{@top-center{{$box}}@bottom-center{{$box}}}</style>\n";
    }
}
