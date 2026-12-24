<?php
/**
 * Authentication: register and log in users with securely hashed passwords.
 * Passwords are stored with password_hash() (bcrypt) and checked with
 * password_verify() — the plaintext is never written to the database.
 */
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function register_user(string $name, string $email, string $password,
                       string $role = 'customer'): int
{
    $email = strtolower(trim($email));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        throw new InvalidArgumentException('name, valid email and 6+ char password required');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = db()->prepare(
        'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, $hash, $role]);
    return (int) db()->lastInsertId();
}

/** Returns the user row on success, or null on bad credentials. */
function login(string $email, string $password): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');  // prepared → injection-safe
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        unset($user['password']);   // never hand the hash back to the caller
        return $user;
    }
    return null;
}

/** Role-based access check used by admin/vendor pages. */
function require_role(?array $user, string $role): bool
{
    return $user !== null && ($user['role'] ?? '') === $role;
}
