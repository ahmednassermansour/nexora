<?php
/**
 * Database configuration.
 *
 * Local (XAMPP or `php -S`): nothing to do, it uses SQLite in data/app.sqlite.
 * Live hosting: copy config.sample.php to config.local.php and fill in the MySQL
 * credentials from the hosting control panel. Environment variables win over the
 * file, so a host that provides them needs no file at all.
 */
function db_config(): array
{
    $env = getenv('APP_DB_DRIVER');
    if ($env) {
        return [
            'driver'   => $env,
            'host'     => getenv('APP_DB_HOST') ?: 'localhost',
            'name'     => getenv('APP_DB_NAME') ?: 'app',
            'user'     => getenv('APP_DB_USER') ?: '',
            'password' => getenv('APP_DB_PASSWORD') ?: '',
        ];
    }
    $local = __DIR__ . '/config.local.php';
    if (is_file($local)) {
        return require $local;
    }
    return [
        'driver'   => 'sqlite',
        'path'     => __DIR__ . '/data/app.sqlite',
    ];
}

function pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = db_config();
    if ($c['driver'] === 'mysql') {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $c['host'], $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } else {
        $path = $c['path'] ?? (__DIR__ . '/data/app.sqlite');
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

function is_sqlite(): bool { return db_config()['driver'] !== 'mysql'; }
