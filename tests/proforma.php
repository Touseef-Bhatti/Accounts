<?php
// Run with the local web container CLI. All test documents are rolled back.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__) . '/includes/bootstrap.php';

use App\Database;
use App\DocumentRepository;
use App\ProformaInvoice;
use App\PdfGenerator;

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
    echo "PASS: {$message}\n";
}
function v(array $arr, string $key, $default = '') { return $arr[$key] ?? $default; }
function formHtml(array $p, array $linesP): string
{
    $prefill = [];
    $refNo = 'TEST';
    ob_start();
    require dirname(__DIR__) . '/documents/partials/form_proforma.php';
    return ob_get_clean();
}

$doc = ['invoice_no' => 'PI-TEST', 'invoice_date' => '2026-09-05', 'exporter_name' => 'Test Exporter',
    'buyer_name' => 'Test Buyer', 'buyer_address' => 'Buyer address', 'consignee_name' => 'Contact & Person',
    'consignee_address' => 'Must not appear', 'currency' => 'USD', 'freight' => 50, 'insurance' => 500,
    'discount' => 100, 'gst_rate' => 18, 'subtotal' => 9999, 'total' => 9999,
    'bank_details' => 'Test Bank', 'payment_terms' => 'Payment on delivery'];
$lines = [['description' => 'Product A', 'quantity' => '', 'unit' => '25KG Bag', 'unit_price' => 500, 'bags' => 40, 'amount' => ''],
    ['description' => 'Product B', 'quantity' => 1, 'unit' => 'KG', 'unit_price' => 100, 'bags' => '', 'amount' => 80],
    ['description' => 'Product C', 'quantity' => '', 'unit' => 'MT', 'unit_price' => 900, 'bags' => '', 'amount' => ''],
    ['description' => '', 'amount' => 900]];
$calculated = ProformaInvoice::calculate($doc, $lines);
check($calculated['subtotal'] === 20080.0 && $calculated['gst_amount'] === 3596.4 && $calculated['total'] === 23626.4, 'subtotal, discount, GST, freight, 25KG Bag basis, manual amount and ignored blank/missing quantity rows');
check($calculated['insurance'] === 0 && $calculated['consignee_address'] === null, 'removed fields excluded from new saves');
$zero = ProformaInvoice::calculate(['discount' => 30000, 'gst_rate' => 18], $lines);
check($zero['total'] === 0.0 && $zero['gst_amount'] === 0.0, 'discount cannot make taxable amount negative');
$rounded = ProformaInvoice::calculate(['gst_rate' => 5], [['description' => 'Rounding', 'quantity' => 3, 'unit_price' => 0.335]]);
check($rounded['subtotal'] === 1.01 && $rounded['gst_amount'] === 0.05 && $rounded['total'] === 1.06, 'currency rounding');
$form = formHtml([], $lines);
check(substr_count($form, 'aria-expanded="false"') === 5 && substr_count($form, ' disabled') === 5, 'new form shipping fields are opt-in and disabled');
check(str_contains($form, 'Concern Person') && !str_contains($form, 'Consignee Address') && str_contains($form, 'lines_proforma[][bags]') && str_contains($form, '25KG Bag'), 'updated contact, separate BAGs column and 25KG Bag unit');

$pdo = Database::connection();
$accountId = (int) $pdo->query('SELECT id FROM accounts ORDER BY id LIMIT 1')->fetchColumn();
if (!$accountId) throw new RuntimeException('A local account is required.');
$pdo->beginTransaction();
try {
    $setId = DocumentRepository::createSet($accountId, 'PI-TEST-' . bin2hex(random_bytes(5)), 'invoice-test@example.com');
    DocumentRepository::saveForType($setId, 'proforma', $doc, $lines);
    $saved = DocumentRepository::loadFull($setId);
    $doc = $saved['proforma'];
    $lines = $saved['lines_proforma'];
    $set = $saved['set'];
    check((float) $doc['total'] === 23626.4 && (float) $doc['discount'] === 100.0 && (float) $doc['gst_rate'] === 18.0, 'new totals survive database round trip');
    check(($lines[0]['unit'] ?? '') === '25KG Bag' && $lines[0]['quantity'] === null, '25KG Bag unit and blank quantity survive database round trip');
    check(count($lines) === 2 && (int) $lines[0]['bags'] === 40 && $lines[1]['bags'] === null, 'BAGs survives database round trip independently of quantity and missing-quantity rows are skipped');
    $html = require dirname(__DIR__) . '/templates/proforma_pdf.php';
    foreach (['Origin:', 'Destination:', 'Port Loading:', 'Port Discharge:', 'Incoterms:', 'GRAND TOTAL (', 'Must not appear'] as $absent) {
        check(!str_contains($html, $absent), 'PDF omits ' . $absent);
    }
    check(str_contains($html, '<th>BAGs</th>') && str_contains($html, 'Contact &amp; Person') && str_contains($html, 'GST (18.00%)') && str_contains($html, 'Discount'), 'PDF includes contact, bags and adjustments');
    check(!str_contains($html, '0.000 25KG Bag'), 'PDF does not print blank quantity as zero');
    $bagOnlyLines = [array_merge($lines[0], ['quantity' => null])];
    $linesBeforeBagOnlyCheck = $lines;
    $lines = $bagOnlyLines;
    $html = require dirname(__DIR__) . '/templates/proforma_pdf.php';
    check(!str_contains($html, '<th>Quantity</th>') && !str_contains($html, '<td align="center"></td>'), 'PDF skips Quantity column header and cells when all quantities are blank');
    $lines = $linesBeforeBagOnlyCheck;
    $html = require dirname(__DIR__) . '/templates/proforma_pdf.php';
    file_put_contents('/tmp/proforma-minimal.pdf', PdfGenerator::generate($html));
    foreach (['country_origin' => 'Pakistan', 'country_destination' => 'UAE', 'port_loading' => 'Karachi', 'port_discharge' => 'Dubai', 'incoterms' => 'CFR'] as $field => $value) $doc[$field] = $value;
    DocumentRepository::saveForType($setId, 'proforma', $doc, $lines);
    $doc = DocumentRepository::loadFull($setId)['proforma'];
    check(substr_count(formHtml($doc, $lines), 'aria-expanded="true"') === 5, 'selected shipping fields reopen expanded');
    $html = require dirname(__DIR__) . '/templates/proforma_pdf.php';
    check(str_contains($html, 'Origin: Pakistan') && str_contains($html, 'Destination: UAE') && str_contains($html, 'Port Loading: Karachi') && str_contains($html, 'Port Discharge: Dubai') && str_contains($html, 'Incoterms: CFR'), 'all selected shipping fields print');
    file_put_contents('/tmp/proforma-shipping.pdf', PdfGenerator::generate($html));
    unset($doc['country_origin'], $doc['country_destination'], $doc['port_loading'], $doc['port_discharge'], $doc['incoterms']);
    DocumentRepository::saveForType($setId, 'proforma', $doc, $lines);
    $doc = DocumentRepository::loadFull($setId)['proforma'];
    check($doc['country_origin'] === '' && $doc['incoterms'] === '', 'removed shipping fields stay removed after save');
    $lines = array_map(static function ($line) { $line['bags'] = null; return $line; }, $lines);
    $html = require dirname(__DIR__) . '/templates/proforma_pdf.php';
    check(!str_contains($html, '<th>BAGs</th>') && str_contains($html, 'colspan="3"'), 'legacy invoices without bags retain four-column PDF');
    DocumentRepository::saveForType($setId, 'commercial', ['invoice_no' => 'CI-TEST', 'invoice_date' => '2026-09-05', 'exporter_name' => 'Test', 'buyer_name' => 'Test', 'insurance' => 25], $lines);
    check((float) DocumentRepository::loadFull($setId)['commercial']['insurance'] === 25.0, 'commercial insurance remains supported');
} finally {
    $pdo->rollBack();
}
