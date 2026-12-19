<?php
/**
 * Example private configuration for MuscleTech.
 *
 * Copy this file to ONE of these locations and change the values:
 *   - config/config.local.php   (protected from browsers by config/.htaccess), or
 *   - a folder outside the web root and point the MUSCLETECH_CONFIG environment variable at it.
 *
 * Never commit or share the real file.
 */
return [
    'db_host'  => '127.0.0.1',
    'db_port'  => 3306,
    'db_name'  => 'muscletech',
    'db_user'  => 'muscletech_app',          // a dedicated MySQL user is recommended
    'db_pass'  => 'CHANGE-ME',
    'base_url' => '',                        // e.g. '/muscletech' – leave empty to auto-detect
    'debug'    => false,
];
