<?php
/** Shared PDF styles — professional export document layout */
function pdf_styles(): string
{
    $topOffset = (int) ($GLOBALS['pdf_top_offset'] ?? 12);
    $topMm = max(0, $topOffset);
    return <<<CSS
<style>
@page { margin: {$topMm}mm 10mm 12mm 10mm; }
body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1f2937; line-height: 1.4; }
.doc-title { text-align: center; font-size: 20px; font-weight: bold; text-transform: uppercase; margin: 8px 0 12px; border-bottom: 2px solid #1a365d; padding-bottom: 4px; color: #1a365d; }
.header-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
.header-table td { vertical-align: top; }
.company-block { font-size: 11px; }
.meta-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
.meta-table td, .meta-table th { border: 1px solid #ccc; padding: 4px 6px; font-size: 9px; }
.meta-table th { background: #edf2f7; text-align: left; width: 22%; }
.party-box { border: 1px solid #ccc; padding: 6px; margin-bottom: 8px; }
.party-box strong { display: block; margin-bottom: 4px; color: #1a365d; }
.items { width: 100%; border-collapse: collapse; margin: 10px 0; }
.items th { background: #1a365d; color: #fff; padding: 5px; font-size: 9px; }
.items td { border: 1px solid #ccc; padding: 4px 5px; font-size: 9px; }
.totals { width: 45%; margin-left: auto; border-collapse: collapse; }
.totals td { padding: 4px 6px; border: 1px solid #ccc; }
.totals .label { font-weight: bold; background: #f7fafc; }
.footer-note { margin-top: 12px; font-size: 9px; }
.sign-row { margin-top: 30px; width: 100%; }
.sign-row td { width: 50%; padding-top: 40px; border-top: 1px solid #333; text-align: center; font-size: 9px; }
.text-pre { white-space: pre-wrap; }
.sample-doc { font-size: 9.5px; }
.for-company { font-size: 11px; font-weight: bold; margin: 0 0 4px; }
.sample-title { text-align: center; font-size: 18px; font-weight: bold; text-transform: uppercase; margin: 10px 0 18px; letter-spacing: 1px; color: #172b4d; }
.sample-split td { padding: 6px 8px; vertical-align: top; font-size: 10px; }
.sample-block { margin: 10px 0; padding: 6px 0; }
.sample-items th { background: #333; color: #fff; text-align: center; font-size: 9px; }
.sample-items td { font-size: 9px; }
.grand-row td { border-top: 2px solid #333; }
.amount-words { margin: 12px 0; font-size: 10px; }
.terms-list { margin: 6px 0 0 18px; padding: 0; }
.terms-list li { margin-bottom: 4px; }
.invoice-uppercase { text-transform: uppercase; }
.buyer-details { padding: 8px 0 10px; margin: 8px 0 12px; font-size: 9px; }
.buyer-details strong { color: #172b4d; font-size: 10px; letter-spacing: 0.4px; }
.certification-block { border: 1px solid #999; padding: 7px 8px; margin: 10px 0; line-height: 1.45; }
.ci-headline, .ci-route { text-align: center; margin: 4px 0; }
.bank-table th { width: 30%; }
.sign-line { margin-top: 24px; }
.gp-company-name { text-align: center; font-size: 14px; font-weight: bold; margin: 0; }
.gp-tagline { text-align: center; font-size: 9px; margin: 0 0 8px; }
.gp-auth-text { text-align: justify; line-height: 1.5; margin: 12px 0; font-size: 9px; }
.gp-signs td { width: 33%; vertical-align: top; padding-top: 20px; font-size: 9px; border: none; }
.doc-type-card.active { background: #edf2f7; color: var(--brand); }
.pdf-preview-frame { width: 100%; min-height: 75vh; border: 1px solid #dee2e6; border-radius: 0.375rem; background: #fff; }
</style>
CSS;
}

function pdf_upper_text(mixed $value): string
{
    return htmlspecialchars(strtoupper(trim((string) $value)));
}

function pdf_upper_multiline(mixed $value): string
{
    return nl2br(htmlspecialchars(strtoupper(trim((string) $value))));
}

function pdf_line_hs_codes(array $lines): string
{
    $codes = [];
    foreach ($lines as $line) {
        $code = trim((string) ($line['hs_code'] ?? ''));
        if ($code !== '') {
            $codes[$code] = true;
        }
    }

    return implode(', ', array_keys($codes));
}

function pdf_invoice_info_block(array $set, array $doc, array $lines): string
{
    $portLoading = trim((string) ($doc['port_loading'] ?? ''));
    $buyer = trim((string) ($doc['buyer_name'] ?? ''));
    $buyerAddress = trim((string) ($doc['buyer_address'] ?? ''));
    $hsCodes = pdf_line_hs_codes($lines);
    $paymentTerms = trim((string) ($doc['payment_terms'] ?? ''));
    $invoiceNo = trim((string) ($doc['invoice_no'] ?? ''));
    $invoiceDate = trim((string) ($doc['invoice_date'] ?? ''));

    // Longhand border properties — dompdf ignores shorthand "border:none" on td
    $nb = 'border-top-width:0;border-right-width:0;border-bottom-width:0;border-left-width:0;border-top-style:none;border-right-style:none;border-bottom-style:none;border-left-style:none;';
    $lbl = $nb . 'text-align:left;padding:4px 4px 4px 0;font-size:7.5px;color:#667085;letter-spacing:0.6px;font-weight:bold;width:15%;';
    $val = $nb . 'padding:4px 12px 4px 0;font-size:9.5px;font-weight:bold;width:35%;vertical-align:top;color:#172b4d;';
    $tbl = $nb . 'border-collapse:separate;border-spacing:0;width:100%;margin:6px 0 10px;';
    $rows = [];
    $labelCell = static fn (string $label): string => '<td style="' . $lbl . '">' . $label . '</td>';
    $valueCell = static fn (string $value, int $colspan = 1): string => '<td' . ($colspan > 1 ? ' colspan="' . $colspan . '"' : '') . ' style="' . $val . '">' . $value . '</td>';
    $addPair = static function (array &$rows, string $leftLabel, string $leftValue, string $rightLabel, string $rightValue) use ($labelCell, $valueCell, $nb): void {
        if ($leftValue !== '' && $rightValue !== '') {
            $rows[] = '<tr style="' . $nb . '">' . $labelCell($leftLabel) . $valueCell($leftValue) . $labelCell($rightLabel) . $valueCell($rightValue) . '</tr>';
        } elseif ($leftValue !== '') {
            $rows[] = '<tr style="' . $nb . '">' . $labelCell($leftLabel) . $valueCell($leftValue, 3) . '</tr>';
        } elseif ($rightValue !== '') {
            $rows[] = '<tr style="' . $nb . '">' . $labelCell($rightLabel) . $valueCell($rightValue, 3) . '</tr>';
        }
    };
    $addPair($rows, 'INVOICE NO:', pdf_upper_text($invoiceNo), 'DATE:', $invoiceDate !== '' ? pdf_upper_text(format_date($invoiceDate)) : '');
    $addPair($rows, 'PORT OF LOADING:', pdf_upper_multiline($portLoading), 'TO:', pdf_upper_multiline($buyer));
    if ($buyerAddress !== '') {
        $rows[] = '<tr style="' . $nb . '">' . $labelCell('ADDRESS:') . $valueCell(pdf_upper_multiline($buyerAddress), 3) . '</tr>';
    }
    $addPair($rows, 'HS CODE:', pdf_upper_text($hsCodes), 'PAYMENT TERMS:', pdf_upper_multiline($paymentTerms));

    if ($rows === []) {
        return '';
    }

    $html = "<table cellspacing='0' cellpadding='0' style='{$tbl}' class='invoice-uppercase'>";
    foreach ($rows as $row) {
        $html .= $row;
    }
    return $html . '</table>';
}

function pdf_buyer_details_block(array $doc): string
{
    $parts = [];
    if (trim((string) ($doc['buyer_name'] ?? '')) !== '') {
        $parts[] = 'BUYER: ' . trim((string) $doc['buyer_name']);
    }
    if (trim((string) ($doc['buyer_address'] ?? '')) !== '') {
        $parts[] = 'ADDRESS: ' . trim((string) $doc['buyer_address']);
    }
    if (trim((string) ($doc['buyer_tel'] ?? '')) !== '') {
        $parts[] = 'TEL: ' . trim((string) $doc['buyer_tel']);
    }
    if (trim((string) ($doc['buyer_fax'] ?? '')) !== '') {
        $parts[] = 'FAX: ' . trim((string) $doc['buyer_fax']);
    }
    if (trim((string) ($doc['consignee_name'] ?? '')) !== '') {
        $parts[] = 'CONCERN PERSON: ' . trim((string) $doc['consignee_name']);
    }
    if (trim((string) ($doc['notify_party'] ?? '')) !== '') {
        $parts[] = 'NOTIFY PARTY: ' . trim((string) $doc['notify_party']);
    }

    if ($parts === []) {
        return '';
    }

    return "<div class='buyer-details invoice-uppercase'><strong>BUYER DETAILS</strong><br>" . pdf_upper_multiline(implode("\n", $parts)) . '</div>';
}

function pdf_invoice_certification_block(array $set): string
{
    $companyName = trim((string) ($set['legal_name'] ?: $set['account_name']));
    $default = "CERTIFIED THAT ALL GOODS ARE PAKISTAN ORIGIN.\nSHIPPING MARKS: AS ADDRESS.\nCERTIFIED THAT THE GOODS ARE PROCESSED BY {COMPANY_NAME}.";
    $text = \App\AccountRepository::getSetting((int) ($set['account_id'] ?? 0), 'invoice_certification_text', $default) ?? $default;
    $text = str_replace(['{COMPANY_NAME}', '($companyName)'], $companyName, $text);

    return "<div class='certification-block invoice-uppercase'><strong>CERTIFICATION</strong><br>" . pdf_upper_multiline($text) . '</div>';
}

function pdf_header(array $set, string $docTitle): string
{
    $styles = '';
    if (empty($GLOBALS['pdf_skip_styles'])) {
        $styles = pdf_styles();
        $GLOBALS['pdf_skip_styles'] = true;
    }

    $logo = \App\PdfGenerator::logoHtml($set['logo_path'] ?? null, $set['account_name'] ?? '');
    $company = $set['legal_name'] ?: $set['account_name'];
    $addr = nl2br(htmlspecialchars(trim(($set['company_address'] ?? '') . "\n" . ($set['city'] ?? '') . ', ' . ($set['country'] ?? ''))));
    $contact = htmlspecialchars(trim(($set['phone'] ?? '') . ' | ' . ($set['company_email'] ?? '')));
    $ntn = $set['ntn'] ? 'NTN: ' . htmlspecialchars($set['ntn']) : '';

    return $styles . "
    <table class='header-table'>
        <tr>
            <td width='25%'>{$logo}</td>
            <td width='50%' class='company-block'>
                <strong style='font-size:13px'>{$company}</strong><br>
                {$addr}<br>
                {$contact}<br>
                <small>{$ntn}</small>
            </td>
            <td width='25%' style='text-align:right;font-size:9px'>
                <strong>Ref:</strong> " . htmlspecialchars($set['reference_no'] ?? '') . "<br>
                <strong>Date:</strong> " . date('d-m-Y') . "
            </td>
        </tr>
    </table>
    <div class='doc-title'>{$docTitle}</div>";
}

function pdf_line_items_table(array $lines, bool $packing = false): string
{
    if ($packing) {
        $html = "<table class='items'><thead><tr><th>#</th><th>Description</th><th>Pkgs</th><th>Gross KG</th><th>Net KG</th><th>Dimensions</th></tr></thead><tbody>";
        foreach ($lines as $i => $row) {
            $html .= '<tr><td>' . ($i + 1) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['description'] ?? '') . '</td>';
            $html .= '<td>' . htmlspecialchars((string) ($row['packages'] ?? '')) . '</td>';
            $html .= '<td>' . htmlspecialchars((string) ($row['gross_kg'] ?? '')) . '</td>';
            $html .= '<td>' . htmlspecialchars((string) ($row['net_kg'] ?? '')) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['dimensions'] ?? '') . '</td></tr>';
        }
    } else {
        $html = "<table class='items'><thead><tr><th>#</th><th>Description</th><th>HS Code</th><th>Qty</th><th>Unit</th><th>Unit Price</th><th>Amount</th></tr></thead><tbody>";
        foreach ($lines as $i => $row) {
            $html .= '<tr><td>' . ($i + 1) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['description'] ?? '') . '</td>';
            $html .= '<td>' . htmlspecialchars($row['hs_code'] ?? '') . '</td>';
            $html .= '<td>' . number_format((float) ($row['quantity'] ?? 0), 3) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['unit'] ?? '') . '</td>';
            $html .= '<td>' . number_format((float) ($row['unit_price'] ?? 0), 4) . '</td>';
            $html .= '<td>' . number_format((float) ($row['amount'] ?? 0), 2) . '</td></tr>';
        }
    }
    return $html . '</tbody></table>';
}
