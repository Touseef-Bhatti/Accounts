<?php
/** @var array $set @var array $doc @var array $lines */

require_once __DIR__ . '/pdf_layout.php';

$cur = $doc['currency'] ?? 'USD';
$incoterms = trim($doc['incoterms'] ?? '');
$discharge = trim($doc['port_discharge'] ?? '') ?: trim($doc['country_destination'] ?? '');
$shippingSummary = trim($incoterms . ' ' . $discharge);
$grandLabel = 'GRAND TOTAL' . ($shippingSummary !== '' ? ' (' . htmlspecialchars($shippingSummary) . ')' : '');
$showBags = count(array_filter($lines, static fn ($row) => isset($row['bags']) && $row['bags'] !== '')) > 0;
$showQuantity = count(array_filter($lines, static fn ($row) => isset($row['quantity']) && $row['quantity'] !== '' && $row['quantity'] !== null)) > 0;
$totalColspan = 2 + ($showBags ? 1 : 0) + ($showQuantity ? 1 : 0);

$html = pdf_styles();
// Watermark for the original export template (Bhatti Trader).
$html .= "<div style='position:fixed; top:40%; left:50%; transform:translate(-50%, -50%); font-size:120px; color:rgba(200,200,200,0.3); transform:rotate(-45deg); pointer-events:none;'>DRAFT</div>";

$html .= "<div class='sample-doc invoice-uppercase'>";
$html .= "<h1 class='sample-title'>DRAFT INVOICE</h1>";
$html .= pdf_invoice_info_block($set, $doc, $lines);
$html .= pdf_buyer_details_block($doc);

$html .= "<table class='items sample-items'><thead><tr><th>Description of Goods &amp; Specifications</th>";
if ($showBags) { $html .= "<th>BAGs</th>"; }
if ($showQuantity) { $html .= "<th>Quantity</th>"; }
$html .= "<th>Unit Price<br>({$cur})</th><th>Total Amount<br>({$cur})</th></tr></thead><tbody>";
foreach ($lines as $row) {
    $html .= "<tr><td>" . htmlspecialchars($row['description'] ?? '') . "</td>";
    if ($showBags) {
        $html .= "<td align='center'>" . (isset($row['bags']) && $row['bags'] !== '' ? number_format((int) $row['bags']) : '') . "</td>";
    }
    if ($showQuantity) {
        $quantity = $row['quantity'] ?? '';
        $quantityText = ($quantity === '' || $quantity === null) ? '' : number_format((float) $quantity, 3) . ' ' . htmlspecialchars($row['unit'] ?? '');
        $html .= "<td align='center'>" . $quantityText . "</td>";
    }
    $html .= "<td align='right'>" . format_money((float) ($row['unit_price'] ?? 0), $cur) . "</td>";
    $html .= "<td align='right'>" . format_money((float) ($row['amount'] ?? 0), $cur) . "</td></tr>";
}

$freight = (float) ($doc['freight'] ?? 0);
$discount = (float) ($doc['discount'] ?? 0);
$gstRate = (float) ($doc['gst_rate'] ?? 0);
if ($discount > 0 || $gstRate > 0 || $freight > 0) {
    $html .= "<tr><td colspan='" . $totalColspan . "' align='right'>Subtotal</td><td align='right'>" . format_money((float) ($doc['subtotal'] ?? 0), $cur) . "</td></tr>";
}
if ($discount > 0) {
    $html .= "<tr><td colspan='" . $totalColspan . "' align='right'>Discount</td><td align='right'>-" . format_money($discount, $cur) . "</td></tr>";
}
if ($gstRate > 0) {
    $html .= "<tr><td colspan='" . $totalColspan . "' align='right'>GST (" . number_format($gstRate, 2) . "%)</td><td align='right'>" . format_money((float) ($doc['gst_amount'] ?? 0), $cur) . "</td></tr>";
}
if ($freight > 0) {
    $html .= "<tr><td colspan='" . $totalColspan . "' align='right'>Ocean Freight Charges</td><td align='right'>" . format_money($freight, $cur) . "</td></tr>";
}
$html .= "<tr class='grand-row'><td colspan='" . $totalColspan . "' align='right'><strong>{$grandLabel}</strong></td><td align='right'><strong>" . format_money((float) ($doc['total'] ?? 0), $cur) . "</strong></td></tr>";
$html .= "</tbody></table>";

$html .= "<p class='amount-words'><strong>Amount in Words:</strong> " . htmlspecialchars(amount_in_words((float) ($doc['total'] ?? 0), $cur)) . "</p>";

$html .= "<div class='sample-block'><strong>BANKING DETAILS (FOR LC ISSUANCE)</strong><br><span class='text-pre'>" . pdf_upper_text($doc['bank_details'] ?? '') . "</span></div>";

$html .= pdf_invoice_certification_block($set);

$html .= "<div class='sample-block'><strong>TERMS &amp; CONDITIONS</strong><ul class='terms-list'>";
$html .= "<li>Payment: " . htmlspecialchars($doc['payment_terms'] ?? '') . "</li>";
foreach (['country_origin' => 'Origin', 'country_destination' => 'Destination', 'port_loading' => 'Port Loading', 'port_discharge' => 'Port Discharge', 'incoterms' => 'Incoterms'] as $field => $label) {
    $value = trim((string) ($doc[$field] ?? ''));
    if ($value !== '') {
        $html .= "<li>{$label}: " . htmlspecialchars($value) . "</li>";
    }
}
if (!empty($doc['validity_date'])) {
    $html .= "<li>Validity: " . format_date($doc['validity_date']) . "</li>";
}
$html .= "</ul></div>";

$html .= "<table class='sign-row' style='margin-top:60px;'><tr><td style='width:50%;text-align:center;border-top:1px solid #000;padding-top:10px;'>Seller Signature & Stamp</td><td style='width:50%;text-align:center;border-top:1px solid #000;padding-top:10px;'>Buyer Signature & Stamp</td></tr></table>";

$html .= "</div>";

return $html;
?>
