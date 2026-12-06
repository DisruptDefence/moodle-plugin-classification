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
 * Where each setting comes from: config.php forced values first, then the process environment.
 *
 * @package    local_classification
 * @copyright  2026 Martin Simard
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_classification;

/**
 * Deployment configuration only. Nothing is read from the database, so no administrator page can change the level.
 */
class settings_source {
    /**
     * @return array key => ['env' => string|null, 'config' => string|null, 'value' => string]
     */
    public static function all(): array {
        global $CFG;
        $forced = (array) ($CFG->forced_plugin_settings['local_classification'] ?? []);
        $out = [];
        foreach (marking::ENV as $key => $name) {
            $env = getenv($name);
            $env = ($env === false || trim($env) === '') ? null : $env;
            $config = $forced[$key] ?? null;
            if (is_array($config)) {
                $config = json_encode($config, JSON_UNESCAPED_UNICODE);
            }
            $config = ($config === null || trim((string) $config) === '') ? null : (string) $config;
            $out[$key] = ['env' => $env, 'config' => $config, 'value' => $config ?? $env ?? ''];
        }
        return $out;
    }

    /** @return array The effective marking. */
    public static function effective(): array {
        $all = self::all();
        return marking::resolve(array_map(fn($s) => $s['value'], $all),
            array_keys(array_filter($all, fn($s) => $s['config'] !== null)));
    }
}
