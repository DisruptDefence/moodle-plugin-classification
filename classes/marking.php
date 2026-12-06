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
 * The deployment marking: the PHP mirror of app-skeleton-kit skeleton.classification. No Moodle calls.
 *
 * @package    local_classification
 * @copyright  2026 Martin Simard
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_classification;

/**
 * Resolves the settings against data/kit.json (generated from the kit).
 *
 * One deliberate difference from the kit: an INVALID value outside production is logged by the kit and served as
 * UNCLASSIFIED. Here it is shown as UNKNOWN grey (the kit frontend's rule for a value it cannot read), so a typo never
 * draws a greener marking. In production both refuse to serve.
 */
class marking {
    /** @var array setting key => environment variable. */
    public const ENV = [
        'level' => 'CLASSIFICATION_LEVEL',
        'policy_identifier' => 'CLASSIFICATION_POLICY_IDENTIFIER',
        'marking' => 'CLASSIFICATION_MARKING',
        'source' => 'CLASSIFICATION_SOURCE',
        'policy_uri' => 'CLASSIFICATION_POLICY_URI',
        'categories' => 'CLASSIFICATION_CATEGORIES',
        'nation_profile' => 'NATION_PROFILE',
        'nation_profile_overrides' => 'NATION_PROFILE_OVERRIDES',
        'app_env' => 'APP_ENV',
    ];

    /** @var array|null|false */
    private static $data = null;

    /** @return array|null data/kit.json, or null when it cannot be read. */
    public static function data(): ?array {
        if (self::$data === null) {
            $raw = @file_get_contents(__DIR__ . '/../data/kit.json');
            $parsed = $raw === false ? null : json_decode($raw, true);
            self::$data = is_array($parsed) && isset($parsed['profiles'], $parsed['colours']['unknown']) ? $parsed : false;
        }
        return self::$data ?: null;
    }

    /**
     * Uppercase; "_", "-" and whitespace runs become one space (the kit's rule).
     *
     * @param string|null $raw
     * @return string
     */
    public static function normalise(?string $raw): string {
        $s = preg_replace(['/[_-]+/u', '/[\s\p{Z}]+/u'], ' ', (string) $raw);
        return mb_strtoupper(trim((string) $s), 'UTF-8');
    }

    /**
     * @param array $in setting key (see ENV) => string; missing or blank means unset.
     * @param array $fromconfig setting keys that came from config.php.
     * @return array The effective marking.
     */
    public static function resolve(array $in, array $fromconfig = []): array {
        $in = array_map('strval', $in) + array_fill_keys(array_keys(self::ENV), '');
        $production = in_array(strtolower(trim($in['app_env'])), ['production', 'prod'], true);
        $data = self::data();
        if ($data === null) {
            return self::finish($in, $fromconfig, $production, null, '', null, null, false,
                'data/kit.json of local_classification cannot be read');
        }

        // Nation profile: NATION_PROFILE, else derived from the policy identifier, else the default.
        $requested = strtolower(trim($in['nation_profile']));
        if ($requested === '') {
            $requested = $data['policy_profile'][strtoupper(trim($in['policy_identifier']))] ?? $data['default_profile'];
        }
        $error = null;
        if (!isset($data['profiles'][$requested])) {
            $error = "NATION_PROFILE='{$in['nation_profile']}' is not a bundled nation profile (expected one of "
                . implode(', ', array_keys($data['profiles'])) . ')';
            $requested = $data['default_profile'];
        }
        if (trim($in['nation_profile_overrides']) !== '') {
            $over = json_decode($in['nation_profile_overrides']);
            if (!is_object($over)) {
                $error = 'NATION_PROFILE_OVERRIDES is not a JSON object';
            } else if (property_exists($over, 'classification') || (isset($over->id) && $over->id !== $requested)) {
                $error = 'NATION_PROFILE_OVERRIDES changes the classification settings, which this plugin does not support';
            }
        }
        $profile = $data['profiles'][$requested];
        $policy = self::normalise($in['policy_identifier']);
        $policy = $policy === '' ? $profile['default_policy'] : $policy;
        if ($error === null && !in_array($policy, $profile['policies'], true)) {
            $error = "CLASSIFICATION_POLICY_IDENTIFIER='{$in['policy_identifier']}' is not a known scheme (expected one of "
                . implode(', ', $profile['policies']) . ')';
        }
        if ($error !== null) {
            return self::finish($in, $fromconfig, $production, $profile, $policy, null, null, true, $error);
        }

        $domain = $profile['domains'][$policy];
        $key = self::normalise($in['level']);
        if ($key === '') {
            // Unset: the kit's default for the policy (PO 2026-10-09).
            return self::finish($in, $fromconfig, $production, $profile, $policy, $domain['default_level'],
                $domain['default_level'], false, null);
        }
        $canon = $domain['codes'][$key] ?? null;
        if ($canon === null) {
            return self::finish($in, $fromconfig, $production, $profile, $policy, null, null, true,
                "CLASSIFICATION_LEVEL='{$in['level']}' is not a level of the {$policy} policy (levels: "
                . implode(', ', $domain['levels']) . ')');
        }
        $text = trim($in['marking']);
        if ($text !== '') {
            // The marking decorates the level; it may never replace it.
            $mk = self::normalise($text);
            if (!($mk === $canon || str_starts_with($mk, $canon . ' ') || $mk === $key || str_starts_with($mk, $key . ' '))) {
                return self::finish($in, $fromconfig, $production, $profile, $policy, null, null, true,
                    "CLASSIFICATION_MARKING='{$in['marking']}' does not begin with the classification it marks ({$canon})");
            }
        }
        return self::finish($in, $fromconfig, $production, $profile, $policy, $canon, $text === '' ? $canon : $text, true, null);
    }

    /**
     * The result: pill text and colours, and the provenance.
     */
    private static function finish(array $in, array $fromconfig, bool $production, ?array $profile, string $policy,
            ?string $level, ?string $marking, bool $configured, ?string $error): array {
        $data = self::data();
        $tone = 'unknown';
        $text = 'UNKNOWN';
        if ($error === null && $level !== null) {
            $key = self::normalise($level);
            $tone = $data['tones'][$key] ?? 'unknown';
            $text = self::with_prefix($marking, $policy, $profile);
        }
        $colour = $data['colours'][$tone] ?? ['background' => '#4b5563', 'foreground' => '#ffffff'];
        $stated = $data['stated_sources'][strtolower(trim($in['source']))] ?? null;
        if ($stated !== null) {
            $source = $stated;
        } else if (!$configured) {
            $source = 'kit-default';
        } else if (in_array('level', $fromconfig, true)) {
            $source = 'config';
        } else {
            $source = $production ? 'environment' : 'dev';
        }
        return [
            'level' => $level,
            'marking' => $marking,
            'policy' => $policy,
            'policy_name' => $profile['catalogue'][$policy]['name'] ?? [],
            'text' => $text,
            'tone' => $tone,
            'background' => $colour['background'],
            'foreground' => $colour['foreground'],
            'configured' => $configured,
            'source' => $source,
            'stated' => $stated !== null,
            'policy_uri' => trim($in['policy_uri']),
            'categories' => self::categories($in['categories']),
            'error' => $error,
            'refuse' => $error !== null && $production,
        ];
    }

    /**
     * "UNCLASSIFIED" under CAN reads "CAN UNCLASSIFIED"; never doubled (the kit's withPolicyPrefix).
     */
    private static function with_prefix(string $text, string $policy, array $profile): string {
        $prefix = $profile['catalogue'][$policy]['prefix'] ?? null;
        $text = mb_strtoupper($text, 'UTF-8');
        if (!$prefix) {
            return $text;
        }
        $heads = [$prefix];
        foreach ($profile['catalogue'] as $entry) {
            $heads = array_merge($heads, $entry['label_heads']);
        }
        foreach ($heads as $head) {
            if (str_starts_with(trim($text), mb_strtoupper($head, 'UTF-8') . ' ')) {
                return $text;
            }
        }
        return "{$prefix} {$text}";
    }

    /**
     * CLASSIFICATION_CATEGORIES: a JSON list (strings or {tag_name|name, values}) or ";"-separated text.
     */
    public static function categories(string $raw): array {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }
        $parsed = json_decode($raw);
        if (json_last_error() === JSON_ERROR_NONE) {
            $items = is_array($parsed) ? $parsed : [$parsed];
        } else {
            $items = explode(';', $raw);
        }
        $out = [];
        foreach ($items as $item) {
            if (is_object($item)) {
                $item = (array) $item;
                $name = trim((string) (($item['tag_name'] ?? '') ?: ($item['name'] ?? '') ?: ($item['type'] ?? '')));
                $values = ($item['values'] ?? null) ?: ($item['value'] ?? []);
                $values = array_filter(array_map(fn($v) => is_scalar($v) ? trim((string) $v) : '', (array) $values), 'strlen');
                $joined = implode(', ', $values);
                $item = ($name !== '' && $joined !== '') ? "{$name}: {$joined}" : ($name !== '' ? $name : $joined);
            }
            $text = is_scalar($item) ? trim((string) $item) : '';
            if ($text !== '') {
                $out[] = mb_substr($text, 0, 200, 'UTF-8');
            }
        }
        return array_slice($out, 0, 20);
    }
}
