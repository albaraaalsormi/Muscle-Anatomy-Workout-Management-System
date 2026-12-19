<?php
/**
 * Database connection (MySQLi) and small query helpers.
 * Every query that contains user input MUST use prepared statements –
 * the helpers below always bind parameters, never concatenate values.
 */

/** Return the shared MySQLi connection (created on first use). */
function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }
    $c = $GLOBALS['mt_config'];
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // throw exceptions on errors
    try {
        $conn = new mysqli($c['db_host'], $c['db_user'], $c['db_pass'], $c['db_name'], (int) $c['db_port']);
        $conn->set_charset('utf8mb4');
    } catch (mysqli_sql_exception $e) {
        // Log the real reason; show a safe message only.
        error_log('[MuscleTech] Database connection failed: ' . $e->getMessage());
        http_response_code(503);
        echo '<!doctype html><meta charset="utf-8"><title>Database unavailable</title>'
           . '<body style="font-family:sans-serif;background:#062C30;color:#D9FAF6;padding:3rem">'
           . '<h1>Database unavailable</h1><p>MuscleTech could not connect to MySQL. '
           . 'Check that WAMP/MySQL is running and that the database settings in config are correct.</p></body>';
        exit;
    }
    return $conn;
}

/**
 * Run a prepared statement and return the mysqli_stmt.
 * $types follows bind_param rules: i = int, d = double, s = string.
 * If $types is empty it is inferred from the PHP values.
 */
function db_run(string $sql, array $params = [], string $types = ''): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($params) {
        if ($types === '') {
            foreach ($params as $p) {
                $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
            }
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

/** Fetch all rows as associative arrays. */
function db_all(string $sql, array $params = [], string $types = ''): array
{
    $stmt = db_run($sql, $params, $types);
    $res = $stmt->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

/** Fetch a single row or null. */
function db_one(string $sql, array $params = [], string $types = ''): ?array
{
    $rows = db_all($sql, $params, $types);
    return $rows[0] ?? null;
}

/** Fetch the first column of the first row (e.g. COUNT(*)). */
function db_value(string $sql, array $params = [], string $types = '')
{
    $row = db_one($sql, $params, $types);
    return $row ? reset($row) : null;
}

/** Execute INSERT/UPDATE/DELETE; returns affected rows. */
function db_exec(string $sql, array $params = [], string $types = ''): int
{
    $stmt = db_run($sql, $params, $types);
    $n = $stmt->affected_rows;
    $stmt->close();
    return $n;
}

/** Last auto-increment id. */
function db_insert_id(): int
{
    return (int) db()->insert_id;
}
