<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/env.php';
require dirname(__DIR__) . '/src/Database.php';
try {
    App\Database::connection()->query('SELECT 1 FROM accounts LIMIT 1');
    $context = stream_context_create(['http' => ['timeout' => 3]]);
    if (file_get_contents('http://127.0.0.1/login.php', false, $context) === false) {
        exit(1);
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
