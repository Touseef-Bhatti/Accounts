<?php
// Run with the local web container's CLI; temporary test users are removed afterward.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__) . '/includes/bootstrap.php';

use App\AdminRepository;
use App\Auth;
use App\Database;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: {$message}\n";
}
function rejected(callable $action, string $message): void
{
    try {
        $action();
    } catch (DomainException) {
        check(true, $message);
        return;
    }
    throw new RuntimeException($message);
}

$pdo = Database::connection();
$owner = $pdo->query('SELECT id, email FROM authorized_emails WHERE is_active = 1 ORDER BY id LIMIT 1')->fetch();
if (!$owner) {
    throw new RuntimeException('An existing local admin is required.');
}
$email = 'admin-test-' . bin2hex(random_bytes(8)) . '@example.com';
$password = ' Initial-password-123 ';
$newPassword = 'New-password-456';
ob_start();
try {
    Auth::login($owner['email']);
    $ownerSession = $_SESSION;
    rejected(fn () => AdminRepository::create('Test', 'invalid-email', $password), 'invalid email rejected');
    rejected(fn () => AdminRepository::create('Test', $email, 'short'), 'short password rejected');
    AdminRepository::create('Temporary Test Admin', strtoupper($email), $password);
    $find = $pdo->prepare('SELECT * FROM authorized_emails WHERE email = ?');
    $find->execute([$email]);
    $admin = $find->fetch();
    $id = (int) $admin['id'];
    check($admin['password'] !== $password && password_verify($password, $admin['password']), 'password stored as a hash');
    check(Auth::verifyPassword($email, $password) !== null, 'created admin can pass password authentication');
    rejected(fn () => AdminRepository::create('Duplicate', $email, $password), 'duplicate email rejected');
    rejected(fn () => AdminRepository::delete((int) $owner['id']), 'self deletion rejected');
    rejected(fn () => AdminRepository::resetPassword(0, $newPassword), 'missing admin rejected');

    Auth::login($email);
    $oldSession = $_SESSION;
    $oldOtp = Auth::createOtp($email);
    $_SESSION = $ownerSession;
    AdminRepository::resetPassword($id, $newPassword);
    check(Auth::verifyPassword($email, $password) === null, 'old password rejected after reset');
    check(Auth::verifyPassword($email, $newPassword) !== null, 'new password accepted');
    check(!Auth::verifyOtp($email, $oldOtp), 'pending OTP revoked after reset');
    $_SESSION = $oldSession;
    check(!Auth::check(), 'existing session revoked after reset');

    Auth::login($email);
    $deleteSession = $_SESSION;
    $deleteOtp = Auth::createOtp($email);
    $_SESSION = $ownerSession;
    AdminRepository::delete($id);
    // A configured email must not bypass deletion, or reappear after seeding.
    $_ENV['AUTHORIZED_EMAILS'] = $email;
    check(!Auth::isAuthorizedEmail($email), 'deleted admin blocked even when configured in environment');
    check(Auth::verifyPassword($email, $newPassword) === null, 'deleted admin password rejected');
    check(!Auth::verifyOtp($email, $deleteOtp), 'deleted admin OTP rejected');
    $_SESSION = $deleteSession;
    check(!Auth::check(), 'deleted admin session revoked');
    $_SESSION = $ownerSession;
    $pdo->prepare('INSERT IGNORE INTO authorized_emails (email) VALUES (?)')->execute([$email]);
    check(!Auth::isAuthorizedEmail($email), 'installer seeding does not restore deleted admin');
    AdminRepository::create('Recreated Test Admin', $email, $password);
    check(Auth::verifyPassword($email, $password) !== null, 'deleted email can be explicitly recreated');
    $_SESSION = [];
    rejected(fn () => AdminRepository::resetPassword($id, $newPassword), 'unauthenticated management rejected');
} finally {
    foreach (['otp_codes', 'login_attempts', 'authorized_emails'] as $table) {
        $pdo->prepare("DELETE FROM {$table} WHERE email = ?")->execute([$email]);
    }
    ob_end_flush();
}
