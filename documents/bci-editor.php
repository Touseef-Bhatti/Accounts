<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\AccountRepository;
use App\Auth;
use App\BciDocument;
use App\DocumentRepository;

Auth::requireLogin();
header('Cache-Control: no-store, max-age=0');
$accountId = (int) ($_SESSION['account_id'] ?? 0);
$account = AccountRepository::find($accountId);
if (($account['slug'] ?? '') !== 'bhatti-chemicals') {
    http_response_code(403); exit('This editor is for Bhatti Chemicals Industry.');
}
$setId = (int) ($_GET['set_id'] ?? 0);
$existing = $setId ? DocumentRepository::loadFull($setId) : [];
if ($setId && (!$existing || (int)$existing['set']['account_id'] !== $accountId)) {
    http_response_code(404); exit('Document not found.');
}
$type = $existing ? DocumentRepository::inferDocType($existing) : (string)($_GET['type'] ?? 'draft');
if (!DocumentRepository::isValidDocType($type)) { http_response_code(400); exit('Invalid document type.'); }
$title = DocumentRepository::docTypeLabel($type);
$saved = $setId ? (BciDocument::load($setId) ?? BciDocument::legacy($existing, $type)) : [];
$config = ['type'=>$type,'title'=>$title,'setId'=>$setId,'csrf'=>csrf_token(), 'saved'=>$saved,
    'supplierDefaults'=>AccountRepository::supplierDefaults($account),
    'extraFields'=>BciDocument::fields($type), 'commonFields'=>BciDocument::commonFields($type), 'rowFields'=>BciDocument::rowFields($type), 'saveUrl'=>base_url('documents/bci-save.php'),
    'editorUrl'=>base_url('documents/bci-editor.php'),'createUrl'=>base_url('documents/create.php'),
    'number'=>'BCI-' . strtoupper($type) . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2))];
$source = file_get_contents(dirname(__DIR__) . '/quotationMaker/index.html');
$source = str_replace("\r\n", "\n", $source);
// All BCI types run the quotation's actual styles, item controls, canvas renderer and PDF encoder.
$source = preg_replace_callback('/\b(QUOTATION|Quotation|quotation)\b/', static fn($m) => match($m[1]) {
    'QUOTATION'=>strtoupper($title), 'Quotation'=>$title, default=>strtolower($title)
}, $source);
$source = str_replace('<script>', '<script>const bciConfig = ' . json_encode($config, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) . ';', $source);
$source = str_replace('  paragraph(data.intro);', "  paragraph(data.intro);\n  renderDocumentDetails(data, {wrap, text, ensure, getY: () => y, setY: value => { y = value; }});", $source);
$source = str_replace('  return {...Object.fromEntries(names.map(name => [name, field(name)])), terms, rows, subtotal, gst, tax, total};', '  return {...Object.fromEntries(names.map(name => [name, field(name)])), terms, rows, subtotal, gst, tax, total, extra: documentExtras()};', $source);
$source = str_replace('text("' . strtoupper($title) . '", MARGIN + 15, y + 42, 28, true);', 'text(bciConfig.title.toUpperCase(), MARGIN + 15, y + 42, bciConfig.title.length > 16 ? 20 : 28, true);', $source);
$source = preg_replace('/form\.addEventListener\("submit", async event => \{.*?\n\}\);/s', '', $source, 1);
// Packing lists and gate passes retain the same item table without financial columns.
if (in_array($type, ['packing','gate_pass'], true)) {
    $source = str_replace([
        '    text("Unit rate (PKR)", rateRight, y + 23, 12, true, ink, "right");',
        '    text("Total amount (PKR)", RIGHT - 10, y + 23, 12, true, ink, "right");',
        '        text(money.format(row.rate / 100), rateRight, baseline, 13, false, ink, "right");',
        '        text(money.format(row.amount / 100), RIGHT - 10, baseline, 13, true, ink, "right");',
    ], '', $source);
    $source = preg_replace('/  ensure\(124\);.*?  y \+= 18;/s', '', $source, 1);
    if ($type === 'packing') {
        $source = str_replace('    text("Quantity", quantityX, y + 23, 12, true);', '', $source);
        $source = str_replace('        quantity.forEach((segment, i) => text(segment, quantityX, baseline + i * 18, 13));', '', $source);
        $source = str_replace('quantityX - descriptionX - 13', 'RIGHT - descriptionX - 13', $source);
    }
}
$source = str_replace('"Unit rate (PKR)"', '"Unit rate (" + (data.extra.currency || "PKR") + ")"', $source);
$source = str_replace('"Total amount (PKR)"', '"Total amount (" + (data.extra.currency || "PKR") + ")"', $source);
$source = str_replace('const totals = [["Subtotal (excl. GST)", data.subtotal],', 'const totals = [["Subtotal (excl. GST)", data.subtotal], ["Discount", -Math.round((Number(data.extra.discount)||0)*100)], ["Freight", Math.round((Number(data.extra.freight)||0)*100)], ["Insurance", Math.round((Number(data.extra.insurance)||0)*100)],', $source);
$source = str_replace('  ensure(124);', '  ensure(240);', $source);
$source = str_replace('  totals.forEach(', '  const visibleTotals = totals.filter(([label, amount], index) => !["Discount","Freight","Insurance"].includes(label) || amount !== 0).filter(([label]) => !label.startsWith("GST @") || (data.gst > 0 && field("gst") !== ""));\n  visibleTotals.forEach(', $source);
$source = str_replace('index === totals.length - 1', 'index === visibleTotals.length - 1', $source);
$source = str_replace('"Subtotal (excl. GST)"', '(data.gst > 0 ? "Subtotal (excl. GST)" : "Subtotal")', $source);
$source = str_replace('"Total value (incl. GST)"', '(data.gst > 0 ? "Total value (incl. GST)" : "Total value")', $source);
$source = str_replace('data.customer || "Recipient company"', 'data.customer', $source);
$source = str_replace('  const customerHeight =', '  if (wrappedCustomer.length) {\n  const customerHeight =', $source);
$source = str_replace('  paragraph(data.intro);', '  }\n  paragraph(data.intro);', $source);
$source = str_replace('  const signWidth = 240;', '  if (data.prepared || data.signature) {\n  const signWidth = 240;', $source);
$source = str_replace('data.prepared || supplier', 'data.prepared || ""', $source);
$source = str_replace('data.signature || "Stamp & Signature"', 'data.signature || ""', $source);
$source = str_replace('  rect(MARGIN, y, signWidth, 1, line);', '  if (data.prepared) rect(MARGIN, y, signWidth, 1, line);', $source);
$source = str_replace('  rect(signatureX, y, signWidth, 1, line);', '  if (data.signature) rect(signatureX, y, signWidth, 1, line);', $source);
$source = str_replace('  text("Prepared By",', '  if (data.prepared) text("Prepared By",', $source);
$source = str_replace('  text("Authorized Signatory",', '  if (data.signature) text("Authorized Signatory",', $source);
$source = str_replace('  result.forEach((canvas, index)', '  }\n  result.forEach((canvas, index)', $source);
// Replacement snippets above use literal escaped newlines for readability.
$source = str_replace('\\n  ', "\n  ", $source);
$source = str_replace("refreshPreview();\n</script>", file_get_contents(__DIR__ . '/bci-editor.js') . "\nrefreshPreview();\n</script>", $source);
echo $source;
