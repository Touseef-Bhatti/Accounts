<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
use App\AccountRepository;
use App\Auth;
use App\BciDocument;
use App\DocumentRepository;

Auth::requireLogin();
verify_csrf();
header('Content-Type: application/json');
header('Cache-Control: no-store');
try {
    $accountId = (int)($_SESSION['account_id'] ?? 0);
    $account = AccountRepository::find($accountId);
    if (($account['slug'] ?? '') !== 'bhatti-chemicals') { http_response_code(403); throw new RuntimeException('Invalid company.'); }
    $id = (int)($_POST['set_id'] ?? 0);
    $type = (string)($_POST['type'] ?? '');
    if (!DocumentRepository::isValidDocType($type)) throw new RuntimeException('Invalid document type.');
    if ($id) {
        $set = DocumentRepository::loadFull($id);
        if (!$set || (int)$set['set']['account_id'] !== $accountId || DocumentRepository::inferDocType($set) !== $type) {
            http_response_code(403); throw new RuntimeException('Document does not belong to this company or type.');
        }
    }
    $payload = json_decode((string)($_POST['payload'] ?? ''), true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($payload) || !is_array($payload['fields'] ?? null) || !is_array($payload['extra'] ?? null) || !is_array($payload['rows'] ?? null)) throw new RuntimeException('Invalid document data.');
    $fields = array_fill_keys(BciDocument::commonFields($type), '');
    foreach (array_intersect_key($payload['fields'], $fields) as $key=>$value) {
        if (!is_scalar($value) || strlen((string)$value)>3200) throw new RuntimeException('Invalid field value.');
        $fields[$key] = trim((string)$value);
    }
    $extra = array_fill_keys(array_keys(BciDocument::fields($type)), '');
    foreach (array_intersect_key($payload['extra'], $extra) as $key=>$value) {
        if (!is_scalar($value) || strlen((string)$value)>4000) throw new RuntimeException('Invalid document detail.');
        $extra[$key] = trim((string)$value);
    }
    if (isset($extra['currency']) && $extra['currency'] === '') $extra['currency'] = 'PKR';
    $rows = [];
    foreach ($payload['rows'] as $row) {
        if (!is_array($row)) throw new RuntimeException('Invalid item.');
        $clean = array_fill_keys(BciDocument::rowFields($type), '');
        foreach (array_intersect_key($row, $clean) as $key=>$value) {
            if (!is_scalar($value) || strlen((string)$value)>2000) throw new RuntimeException('Invalid item field.');
            $clean[$key] = trim((string)$value);
        }
        $rows[] = $clean;
    }
    $payload = ['fields'=>$fields,'extra'=>$extra,'rows'=>$rows];
    $f = $fields;
    $required = $type === 'gate_pass' ? ['number','date','supplier'] : ['number','date','supplier','customer'];
    foreach ($required as $key) {
        if (!is_string($f[$key] ?? null) || trim($f[$key]) === '') throw new RuntimeException('Enter the document number, date, supplier and customer.');
    }
    if (strlen($f['number']) > 50) throw new RuntimeException('Document number is too long.');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $f['date']);
    if (!$date || $date->format('Y-m-d') !== $f['date']) throw new RuntimeException('Invalid document date.');
    if (!is_array($payload['extra'] ?? []) || !is_array($rows)) throw new RuntimeException('Invalid document data.');
    foreach (['gst'] as $key) {
        if (($f[$key] ?? '') !== '' && (!is_numeric($f[$key]) || (float)$f[$key] < 0 || (float)$f[$key] > 100)) throw new RuntimeException('GST must be between 0 and 100.');
        if (($f[$key] ?? '') !== '' && abs((float)$f[$key] - round((float)$f[$key], 2)) > 0.00000001) throw new RuntimeException('GST supports two decimal places.');
    }
    foreach (['hs_code'=>32,'unit'=>32,'dimensions'=>128] as $key=>$limit) {
        foreach ($rows as $row) if (mb_strlen($row[$key] ?? '') > $limit) throw new RuntimeException('Item ' . $key . ' is too long.');
    }
    foreach (['total_packages'] as $key) {
        $value = $payload['extra'][$key] ?? '';
        if ($value !== '' && (float)$value !== floor((float)$value)) throw new RuntimeException('Total packages must be a whole number.');
    }
    foreach (['freight','discount','insurance','total_packages','total_gross_kg','total_net_kg','total_cbm'] as $key) {
        $value = $payload['extra'][$key] ?? '';
        if ($value !== '' && (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0)) throw new RuntimeException('Enter a nonnegative number for ' . str_replace('_',' ',$key) . '.');
        $precision = in_array($key, ['freight','discount','insurance'], true) ? 2 : 3;
        if ($value !== '' && abs((float)$value - round((float)$value, $precision)) > 0.00000001) throw new RuntimeException('Too many decimal places in ' . $key . '.');
    }
    $currency = $payload['extra']['currency'] ?? 'PKR';
    if (!in_array($currency, ['PKR','USD','EUR','GBP','AED','SAR'], true)) throw new RuntimeException('Use PKR, USD, EUR, GBP, AED or SAR for currency.');
    foreach (['validity_date','lc_date'] as $key) {
        $value = $payload['extra'][$key] ?? '';
        if ($value !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if (!$parsed || $parsed->format('Y-m-d') !== $value) throw new RuntimeException('Use YYYY-MM-DD for ' . str_replace('_',' ',$key) . '.');
        }
    }
    if (!$rows || count($rows) > 100) throw new RuntimeException('Enter between 1 and 100 items.');
    foreach ($rows as $row) {
        if (!is_string($row['description'] ?? null) || trim($row['description']) === '') throw new RuntimeException('Each item needs a description.');
        foreach (['quantity','rate'] as $key) {
            if (!in_array($key, BciDocument::rowFields($type), true)) continue;
            if (!is_numeric($row[$key] ?? null) || !is_finite((float)$row[$key]) || (float)$row[$key] < 0) throw new RuntimeException('Invalid item quantity or rate.');
            if (abs((float)$row[$key] - round((float)$row[$key], $key === 'rate' ? 2 : 3)) > 0.00000001) throw new RuntimeException('Too many decimal places in item ' . $key . '.');
        }
        if (isset($row['quantity']) && (float)$row['quantity'] <= 0) throw new RuntimeException('Item quantity must be greater than zero.');
        if ((float)($row['quantity'] ?? 0) > 99999.999 || (float)($row['rate'] ?? 0) > 999999.99) throw new RuntimeException('Item quantity or rate exceeds the supported limit.');
        foreach (['packages','gross_kg','net_kg','bags'] as $key) {
            $value = $row[$key] ?? '';
            if ($value !== '' && (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0)) throw new RuntimeException('Invalid item ' . str_replace('_',' ',$key) . '.');
            if ($value !== '' && in_array($key, ['packages','bags'], true) && (float)$value !== floor((float)$value)) throw new RuntimeException('Packages and bags must be whole numbers.');
        }
    }
    if ($type === 'packing') {
        foreach (['packages'=>'total_packages','gross_kg'=>'total_gross_kg','net_kg'=>'total_net_kg'] as $key=>$target) {
            $entered = array_filter($rows, static fn($row)=>$row[$key] !== '');
            if ($entered) $payload['extra'][$target] = (string)round(array_sum(array_column($entered, $key)), 3);
        }
    }
    $upload = $_FILES['pdf'] ?? [];
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($upload['size'] ?? 0) > 24*1024*1024) throw new RuntimeException('PDF upload failed or exceeded 24 MB.');
    $pdf = file_get_contents($upload['tmp_name']);
    if (!str_starts_with($pdf, '%PDF-')) throw new RuntimeException('Invalid PDF.');
    $id = BciDocument::save($id, $accountId, $type, $payload, $pdf);
    echo json_encode(['ok'=>true,'setId'=>$id]);
} catch (Throwable $e) {
    if (http_response_code() < 400) http_response_code(422);
    error_log('BCI save: ' . $e->getMessage());
    echo json_encode(['ok'=>false,'message'=>$e instanceof RuntimeException ? $e->getMessage() : 'Could not save the document. Please try again.']);
}
