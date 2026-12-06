# local_classification: the deployment's classification marking on every page

Works on a Moodle that is already running. No core file and no theme file is changed (it uses Moodle's hooks).
Declared minimum: Moodle 4.5. **Tested on 5.3.2 only** (themes boost-based: theme_raptor; PHP 8.3, Apache mod_php).

## 1. Set the marking FIRST

With nothing set, the pill reads a green `UNCLASSIFIED` (the suite's default). Set it before installing.

Either environment variables of the web AND cron processes:

    CLASSIFICATION_LEVEL=PROTECTED B
    CLASSIFICATION_POLICY_IDENTIFIER=CAN     # CAN | NTO (unset = generic ladder, no prefix)
    # optional: CLASSIFICATION_SOURCE=environment.tfvars  CLASSIFICATION_POLICY_URI=...
    #           CLASSIFICATION_CATEGORIES=["Releasable to: CAN"]  CLASSIFICATION_MARKING=...  APP_ENV=production

or, where environment variables are hard to set, in `config.php` before the `require_once(.../lib/setup.php)` line:

    $CFG->forced_plugin_settings['local_classification'] = [
        'level' => 'PROTECTED B',
        'policy_identifier' => 'CAN',
        // 'marking', 'source', 'policy_uri', 'categories' (array), 'app_env'
    ];

A config.php value beats the environment variable, key by key. Nothing in the Moodle database or admin pages can set it.

**PHP-FPM:** the default `clear_env = yes` hides the container's environment from PHP, so the plugin would see nothing
and show the default. In the pool file set `clear_env = no`, or list each one
(`env[CLASSIFICATION_LEVEL] = $CLASSIFICATION_LEVEL`), or use config.php. Apache mod_php (the moodlehq image) passes
them through. Check the status page after installing.

## 2. Install

- Web: Site administration > Plugins > Install plugins, choose the zip (type "Local plugin" if asked), then follow
  the upgrade screens. Needs the Moodle code folder to be writable by the web server.
- Command line (read-only code in the web server, containers): unzip into `<moodle>/public/local/` (Moodle 5.1+) or
  `<moodle>/local/` (older), giving `local/classification/`, then
  `php admin/cli/upgrade.php --non-interactive` and `php admin/cli/purge_caches.php`.
  In a container deployment bake the folder into the image: a copy into a running task is lost with the task.

## 3. Check

Site administration > Plugins > Local plugins > Classification marking (read only): the value shown and where each
setting came from. Every page, sign-in included, must carry the pill.

## Bad values

An unknown level, a policy the profile does not offer, or a `CLASSIFICATION_MARKING` that does not begin with the level:
with `APP_ENV=production` (or `prod`) every web page answers 503 until it is fixed (the command line still works, so
the plugin can be removed); otherwise the pill reads `UNKNOWN` in grey and the reason is logged.

## Limits

Printing: the top of the first page in every browser; the top and bottom margin of every page in Chrome / Edge 131+.
Not covered: the Moodle mobile app, e-mails, downloaded files, certificates.

## Updating labels and colours

`data/kit.json` is generated from app-skeleton-kit by `tools/generate_kit_data.py` (`--check` fails when stale;
not part of the install zip). Never edit it by hand; bump `version.php` and purge caches after regenerating.

Remove: Site administration > Plugins > Plugins overview > uninstall, or
`php admin/cli/uninstall_plugins.php --plugins=local_classification --run`, then delete the folder.
