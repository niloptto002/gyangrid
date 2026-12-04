<?php
declare(strict_types=1);
require_once __DIR__ . '/Database.php';

class User
{
    public const MAX_ATTEMPTS = 5;
    public const LOCK_MINUTES = 10;

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function create(string $name, string $email, string $password, ?int $dept, ?int $sem): int
    {
        Database::run(
            'INSERT INTO users (full_name, email, password_hash, department_id, semester) VALUES (?,?,?,?,?)',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), $dept, $sem]
        );
        return Database::lastId();
    }

    /** Returns [user|null, error message]. Handles hashed password check and login attempt limits. */
    public static function attempt(string $email, string $password): array
    {
        $generic = 'Wrong email or password.';
        $u = self::findByEmail($email);
        if (!$u) {
            return [null, $generic];
        }
        if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
            return [null, 'Too many failed attempts. Try again in a few minutes.'];
        }
        if (!password_verify($password, $u['password_hash'])) {
            $attempts = (int) $u['failed_attempts'] + 1;
            if ($attempts >= self::MAX_ATTEMPTS) {
                Database::run('UPDATE users SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . self::LOCK_MINUTES . ' MINUTE) WHERE id = ?', [$u['id']]);
                return [null, 'Too many failed attempts. Account locked for ' . self::LOCK_MINUTES . ' minutes.'];
            }
            Database::run('UPDATE users SET failed_attempts = ? WHERE id = ?', [$attempts, $u['id']]);
            return [null, $generic];
        }
        if ($u['status'] !== 'active') {
            return [null, 'This account has been suspended. Contact the administrator.'];
        }
        Database::run('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?', [$u['id']]);
        return [$u, ''];
    }
}
