<?php
/**
 * MuscleTech – application configuration loader.
 *
 * Database credentials are NOT stored in this file. They are read from:
 *   1. The file named by the MUSCLETECH_CONFIG environment variable (recommended:
 *      a file OUTSIDE the web root, e.g. C:\wamp64\private\muscletech-config.php), or
 *   2. config/config.local.php (this folder is blocked from the web by .htaccess).
 * If neither exists, WAMP's default local settings are used (root user, empty password).
 *
 * Copy config/config.local.example.php to one of the locations above and edit it.
 */

$defaults = [
    'db_host'     => '127.0.0.1',
    'db_port'     => 3306,
    'db_name'     => 'muscletech',
    'db_user'     => 'root',
    'db_pass'     => '',
    // Leave empty to auto-detect the URL path of the project (works on WAMP).
    'base_url'    => '',
    // Show detailed PHP errors (only for local debugging; keep false when presenting).
    'debug'       => false,
];

$local = [];
$envPath = getenv('MUSCLETECH_CONFIG');
if ($envPath && is_file($envPath)) {
    $local = require $envPath;
} elseif (is_file(__DIR__ . '/config.local.php')) {
    $local = require __DIR__ . '/config.local.php';
}

return array_merge($defaults, is_array($local) ? $local : []);
