<?php
/**
 * Database connection test – evidence that PHP connects to MySQL with the project config.
 * Usage: php tests/db-connection-test.php
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}
define('MT_ROOT', dirname(__DIR__));
$GLOBALS['mt_config'] = require MT_ROOT . '/config/config.php';
require MT_ROOT . '/includes/db.php';

$c = $GLOBALS['mt_config'];
echo "MuscleTech – database connection test (" . date('Y-m-d H:i:s') . ")\n";
echo str_repeat('-', 60) . "\n";
echo "PHP version        : " . PHP_VERSION . "\n";
echo "mysqli extension   : " . (extension_loaded('mysqli') ? 'loaded' : 'MISSING') . "\n";
echo "Host / port / DB   : {$c['db_host']}:{$c['db_port']} / {$c['db_name']}\n";
$conn = db();
echo "Connected          : yes\n";
echo "Server version     : " . $conn->server_info . "\n";
echo "Connection charset : " . $conn->character_set_name() . "\n";
$tables = array_column(db_all('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME'), 'TABLE_NAME');
echo "Tables             : " . count($tables) . "\n";
$fk = db_value('SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()');
echo "Foreign keys       : $fk\n";
echo str_repeat('-', 60) . "\n";
foreach ($tables as $t) {
    $n = db_value("SELECT COUNT(*) FROM `$t`");          // table names come from information_schema
    printf("  %-30s %6d rows\n", $t, $n);
}
// Prepared statement round trip
$row = db_one('SELECT name_en, name_ar FROM muscles WHERE slug = ?', ['biceps-brachii']);
echo str_repeat('-', 60) . "\n";
echo "Prepared statement : SELECT ... WHERE slug = ?  ->  " . ($row ? "{$row['name_en']} / {$row['name_ar']}" : 'no row') . "\n";
echo ($row && count($tables) === 22) ? "RESULT: PASS\n" : "RESULT: CHECK THE OUTPUT ABOVE\n";
