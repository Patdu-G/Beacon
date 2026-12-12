<?php

class UserError extends RuntimeException {}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $file = __DIR__ . '/config.php';
    if (!is_file($file)) {
        http_response_code(500);
        exit('BEACON is not set up yet. Copy includes/config.example.php to includes/config.php and enter the database password.');
    }
    $c = require $file;
    if (($c['db_password'] ?? '') === '') {
        http_response_code(500);
        exit('BEACON is not set up yet. Enter the beacon_app password in includes/config.php (see database/5_roles.sql).');
    }

    $dsn = "pgsql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};"
         . 'target_session_attrs=read-write;connect_timeout=5';
    $pdo = new PDO($dsn, $c['db_user'], $c['db_password'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("SET TIME ZONE 'Asia/Manila'");
    return $pdo;
}

function db_run(string $verb, string $name, array $args): PDOStatement
{
    if (!preg_match('/^[a-z_]+$/', $name)) {
        throw new InvalidArgumentException("Bad database routine name: $name");
    }
    $list = implode(', ', array_map(fn($k) => "$k => :$k", array_keys($args)));
    $sql  = $verb === 'CALL' ? "CALL $name($list)" : "SELECT * FROM $name($list)";

    $stmt = db()->prepare($sql);
    foreach ($args as $key => $value) {
        if (is_bool($value)) $value = $value ? 'true' : 'false';
        $stmt->bindValue(":$key", $value, $value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    }
    try {
        $stmt->execute();
    } catch (PDOException $e) {
        if (($e->errorInfo[0] ?? '') === 'P0001' && preg_match('/ERROR:\s+(.+)/', $e->errorInfo[2] ?? '', $m)) {
            throw new UserError(trim($m[1]));
        }
        throw $e;
    }
    return $stmt;
}

function db_rows(string $function, array $args = []): array
{
    return db_run('SELECT', $function, $args)->fetchAll();
}

function db_row(string $function, array $args = []): ?array
{
    return db_run('SELECT', $function, $args)->fetch() ?: null;
}

function db_value(string $function, array $args = [])
{
    return db_run('SELECT', $function, $args)->fetchColumn();
}

function db_call(string $procedure, array $args = []): array
{
    return db_run('CALL', $procedure, $args)->fetch() ?: [];
}

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    $down = $e instanceof PDOException && str_contains($e->getMessage(), 'SQLSTATE[08');
    $hint = $down && str_contains($e->getMessage(), 'password authentication failed')
        ? ' (The password in includes/config.php does not match the one set with ALTER ROLE beacon_app.)' : '';
    echo '<!doctype html><meta charset="utf-8"><title>BEACON</title>'
       . '<div style="font:16px/1.5 system-ui;max-width:520px;margin:15vh auto;padding:0 20px">'
       . '<h1 style="font-size:22px">' . ($down ? 'BEACON cannot reach the database' : 'Something went wrong') . '</h1>'
       . '<p>Please try again in a moment. In an emergency, call <a href="tel:911">911</a>.</p>'
       . ($hint ? '<p style="color:#6b6b6b">' . $hint . '</p>' : '') . '</div>';
});
