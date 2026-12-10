<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, max-age=0');
if (!\App\Auth::check()) { http_response_code(401); echo '{}'; exit; }
$account = \App\AccountRepository::find((int)($_SESSION['account_id'] ?? 0));
if (($account['slug'] ?? '') !== 'bhatti-chemicals') { http_response_code(403); echo '{}'; exit; }
echo json_encode(\App\AccountRepository::supplierDefaults($account), JSON_THROW_ON_ERROR);
