<?php
/**
 * Database connection (PDO).
 *
 * Defaults to SQLite so the project runs with zero setup (no MySQL server).
 * To use MySQL instead — exactly as the course brief expects — set the three
 * environment variables below (or edit the DSN) and the rest of the code is
 * unchanged, because everything uses PDO + prepared statements.
 *
 *   MySQL:  $dsn = "mysql:host=localhost;dbname=shop;charset=utf8mb4";
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $driver = getenv('DB_DRIVER') ?: 'sqlite';

    if ($driver === 'mysql') {
        $host = getenv('DB_HOST') ?: 'localhost';
        $name = getenv('DB_NAME') ?: 'shop';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') ?: '';
        $dsn  = "mysql:host=$host;dbname=$name;charset=utf8mb4";
        $pdo  = new PDO($dsn, $user, $pass);
    } else {
        // SQLite file lives next to this project; ":memory:" when testing.
        $path = getenv('DB_PATH') ?: __DIR__ . '/../data/shop.sqlite';
        if ($path !== ':memory:') {
            @mkdir(dirname($path), 0777, true);
        }
        $pdo = new PDO("sqlite:$path");
        $pdo->exec('PRAGMA foreign_keys = ON');
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}
