<?php
/**
 * DB Dump config.php
 *
 * This file exists only as a template for the DB Dump settings.
 * It does nothing on its own.
 *
 * Don't edit this file — copy it to `config/db-dump.php` in your Craft project
 * and make your changes there to override default settings.
 *
 * Once copied to `config/`, this file is multi-environment aware, so you can
 * have different settings groups for each environment, just as you do for
 * `general.php`.
 */

return [
    // Secret key required for anonymous web backup requests (actions/db-dump?key=…)
    'key' => '',

    // Volume handle where .sql backups are stored
    'source' => '',

    // Maximum number of .sql backups to keep (null/blank = unlimited)
    'revisions' => null,
];
