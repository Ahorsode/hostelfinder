<?php
/**
 * Database connection (PDO + MySQL) and small query helpers.
 * Every query uses prepared statements, so user input can never break the SQL (no SQL injection).
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Ghana uses GMT all year, so the database clock matches the site clock.
        $pdo->exec("SET time_zone = '+00:00'");
    } catch (PDOException $e) {
        http_response_code(500);
        $detail = APP_DEBUG ? '<pre style="white-space:pre-wrap">' . htmlspecialchars($e->getMessage()) . '</pre>' : '';
        echo '<!doctype html><meta charset="utf-8"><title>Database error</title>'
            . '<div style="font-family:system-ui,sans-serif;max-width:640px;margin:60px auto;padding:0 16px;line-height:1.5">'
            . '<h1>Cannot connect to the database</h1>'
            . '<ol><li>Start <b>Apache</b> and <b>MySQL</b> in the XAMPP Control Panel.</li>'
            . '<li>Open <a href="http://localhost/phpmyadmin">phpMyAdmin</a>, click <b>Import</b> and import <code>database/schema.sql</code>, then <code>database/seed.sql</code>.</li>'
            . '<li>Check the settings in <code>includes/config.php</code>.</li></ol>'
            . $detail . '</div>';
        exit;
    }
    return $pdo;
}

/** Run a query with parameters and return the statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute(array_values($params));
    return $stmt;
}

/** First row or null. */
function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

/** All rows. */
function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/** A single value (first column of the first row) or null. */
function val(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}
