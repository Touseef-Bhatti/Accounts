<?php
declare(strict_types=1);

namespace App;

use DomainException;
use PDO;
use Throwable;

class AdminRepository
{
    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT id, name, email, created_at FROM authorized_emails WHERE is_active = 1 ORDER BY email'
        )->fetchAll();
    }

    public static function create(string $name, string $email, string $password): void
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        if ($name === '' || mb_strlen($name) > 255) {
            throw new DomainException('Enter a name of up to 255 characters.');
        }
        if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid email address.');
        }
        self::validatePassword($password);
        self::mutate(static function (PDO $pdo) use ($name, $email, $password): void {
            $find = $pdo->prepare('SELECT id, is_active FROM authorized_emails WHERE email = ? FOR UPDATE');
            $find->execute([$email]);
            $existing = $find->fetch();
            if ($existing && (int) $existing['is_active'] === 1) {
                throw new DomainException('An admin with this email already exists.');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            if ($existing) {
                $pdo->prepare('UPDATE authorized_emails SET name = ?, password = ?, is_active = 1 WHERE id = ?')
                    ->execute([$name, $hash, $existing['id']]);
                self::clearLoginTokens($pdo, $email);
            } else {
                $pdo->prepare('INSERT INTO authorized_emails (name, email, password) VALUES (?, ?, ?)')
                    ->execute([$name, $email, $hash]);
            }
        });
    }

    public static function resetPassword(int $id, string $password): void
    {
        self::validatePassword($password);
        self::mutate(static function (PDO $pdo, array $admins) use ($id, $password): void {
            $admin = self::find($admins, $id);
            $pdo->prepare('UPDATE authorized_emails SET password = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            self::clearLoginTokens($pdo, $admin['email']);
        });
    }

    public static function delete(int $id): void
    {
        self::mutate(static function (PDO $pdo, array $admins) use ($id): void {
            $admin = self::find($admins, $id);
            if ($admin['email'] === Auth::userEmail()) {
                throw new DomainException('You cannot delete your own admin account.');
            }
            if (count($admins) <= 1) {
                throw new DomainException('At least one admin must remain.');
            }
            // Retain the email so installation cannot re-enable deleted environment users.
            $pdo->prepare('UPDATE authorized_emails SET is_active = 0 WHERE id = ?')->execute([$id]);
            self::clearLoginTokens($pdo, $admin['email']);
        });
    }

    private static function validatePassword(string $password): void
    {
        if (mb_strlen($password) < 8) {
            throw new DomainException('Use at least 8 characters for the password.');
        }
        if (strlen($password) > 72) {
            throw new DomainException('This password is too long. Use a shorter password.');
        }
        if (str_contains($password, "\0")) {
            throw new DomainException('This password contains an unsupported character.');
        }
    }

    private static function find(array $admins, int $id): array
    {
        foreach ($admins as $admin) {
            if ((int) $admin['id'] === $id) {
                return $admin;
            }
        }
        throw new DomainException('This admin no longer exists. Refresh the page and try again.');
    }

    private static function clearLoginTokens(PDO $pdo, string $email): void
    {
        $pdo->prepare('DELETE FROM otp_codes WHERE email = ?')->execute([$email]);
        $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
    }

    private static function mutate(callable $action): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            // Serialize management changes and recheck the actor under the same lock.
            $admins = $pdo->query('SELECT id, email FROM authorized_emails WHERE is_active = 1 ORDER BY id FOR UPDATE')->fetchAll();
            if (!Auth::check()) {
                throw new DomainException('Your login has expired. Sign in again.');
            }
            $action($pdo, $admins);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
