<?php
declare(strict_types=1);

// Reuse the application's idempotent installer, with a failing exit code on error.
$_SERVER['REQUEST_METHOD'] = 'POST';
ob_start();
require dirname(__DIR__) . '/install.php';
ob_end_clean();
if ($errors || !$pdo) {
    fwrite(STDERR, implode("\n", $errors) . "\n");
    exit(1);
}

// Give freshly seeded local users a password; never replace an existing one.
$password = getenv('DESKTOP_LOGIN_PASSWORD');
if ($password === false || $password === '') {
    throw new RuntimeException('DESKTOP_LOGIN_PASSWORD must be configured.');
}
$update = $pdo->prepare("UPDATE authorized_emails SET password = ? WHERE email = ? AND (password IS NULL OR password = '')");
foreach (explode(',', (string) getenv('AUTHORIZED_EMAILS')) as $email) {
    $update->execute([password_hash($password, PASSWORD_DEFAULT), trim($email)]);
}
echo "Local database initialized successfully.\n";
