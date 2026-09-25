<?php

declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');

$assetVersion = rawurlencode((string) time());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="description" content="USD to PKR Price Calculator with live exchange rates and bank charges">
    <title>Price Calculator — USD to PKR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?= $assetVersion ?>">
</head>
<body>
    <div class="bg-grid"></div>
    <div class="glow glow-1"></div>
    <div class="glow glow-2"></div>

    <main class="container">
        <header class="header">
            <div class="logo">
                <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
                    <rect width="32" height="32" rx="8" fill="url(#logoGrad)"/>
                    <path d="M8 16L14 10L20 16L14 22Z" fill="white" opacity="0.9"/>
                    <path d="M14 16L20 10L26 16L20 22Z" fill="white" opacity="0.6"/>
                    <defs><linearGradient id="logoGrad" x1="0" y1="0" x2="32" y2="32"><stop stop-color="#6366f1"/><stop offset="1" stop-color="#8b5cf6"/></linearGradient></defs>
                </svg>
                <h1>Price Calculator</h1>
            </div>
            <div class="header-actions">
                <button type="button" class="btn-action btn-print" id="btnPrint" title="Print Detailed Report">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span>Print Report</span>
                </button>
                <a href="../index.php" class="btn-action btn-back" id="btnBackToDocs">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    <span>Back to Documents</span>
                </a>
                <div class="rate-badge" id="rateBadge">
                    <span class="rate-dot"></span>
                    <span id="rateStatus">Fetching rate...</span>
                </div>
            </div>
        </header>

        <!-- Dedicated Print Report (Rendered in Print / PDF view) -->
        <div class="print-only-report" id="printOnlyReport">
            <div class="print-header">
                <div class="print-title-block">
                    <h1 class="print-company">Bhatti Export Documents</h1>
                    <p class="print-doc-title">Price Calculation & Margin Analysis Report</p>
                </div>
                <div class="print-meta-block">
                    <div><strong>Date & Time:</strong> <span id="printDateTime">—</span></div>
                    <div><strong>Exchange Rate:</strong> <span id="printRateRef">—</span></div>
                </div>
            </div>

            <table class="print-summary-table">
                <tbody>
                    <tr>
                        <td class="print-lbl">Price in USD</td>
                        <td class="print-val" id="printUsdPrice">—</td>
                        <td class="print-lbl">USD → PKR Rate</td>
                        <td class="print-val" id="printRate">—</td>
                        <td class="print-lbl">Amount in PKR</td>
                        <td class="print-val" id="printAmountPKR">—</td>
                    </tr>
                    <tr>
                        <td class="print-lbl">Bank Charges (1.4244%)</td>
                        <td class="print-val" id="printBankCharges" style="color: #dc2626;">—</td>
                        <td class="print-lbl highlight-lbl">Net Price (PKR / MT)</td>
                        <td class="print-val highlight-val" id="printNetPrice">—</td>
                        <td class="print-lbl">Shipping Charges</td>
                        <td class="print-val" id="printShipping">—</td>
                    </tr>
                    <tr>
                        <td class="print-lbl">After Shipping</td>
                        <td class="print-val" id="printAfterShipping">—</td>
                        <td class="print-lbl highlight-lbl">Per KG Rate (÷ 1000)</td>
                        <td class="print-val highlight-val" id="printPerKG" colspan="3">—</td>
                    </tr>
                </tbody>
            </table>

            <div class="print-params-box">
                <div class="print-param-item">
                    <span class="param-name">Purchase Margin:</span>
                    <span class="param-value" id="printMarginVal">5%</span>
                    <span class="param-note">(Net Sale Price − Margin = Purchase Price)</span>
                </div>
                <div class="print-param-item">
                    <span class="param-name">Formula:</span>
                    <span class="font-mono" id="printFormulaVal">—</span>
                </div>
            </div>

            <div class="print-table-heading">Percentage Breakdown & Profit Margins (45% to 60%)</div>
        </div>

        <div class="card-grid">
            <!-- Input Card -->
            <section class="card card-input">
                <div class="card-header">
                    <div class="card-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </div>
                    <h2>Enter Price</h2>
                </div>
                <div class="input-group">
                    <label for="usdPrice">Price in USD / Metric Ton</label>
                    <div class="input-wrapper">
                        <span class="input-prefix">$</span>
                        <input type="number" id="usdPrice" placeholder="0.00" min="0" step="0.01" autofocus>
                        <span class="input-suffix">USD</span>
                    </div>
                </div>
                <div class="input-group">
                    <label for="exchangeRate">USD → PKR Rate (Today)</label>
                    <div class="input-wrapper">
                        <span class="input-prefix">₨</span>
                        <input type="number" id="exchangeRate" placeholder="Loading..." step="0.01">
                        <button class="btn-refresh" id="btnRefresh" title="Refresh Rate">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                        </button>
                    </div>
                </div>
                <div class="input-group">
                    <label for="shippingCharges">Shipping Charges (PKR)</label>
                    <div class="input-wrapper">
                        <span class="input-prefix">₨</span>
                        <input type="number" id="shippingCharges" placeholder="20000" min="0" step="100" value="20000">
                        <span class="input-suffix">PKR</span>
                    </div>
                </div>
                <div class="info-row">
                    <span class="info-label">Bank Charges</span>
                    <span class="info-value">1.4244%</span>
                </div>
                <button class="btn-calculate" id="btnCalculate">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="10" y2="10"/><line x1="14" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="10" y2="14"/><line x1="14" y1="14" x2="16" y2="14"/><line x1="8" y1="18" x2="10" y2="18"/><line x1="14" y1="18" x2="16" y2="18"/></svg>
                    Calculate
                </button>
            </section>

            <!-- Results Card -->
            <section class="card card-results" id="resultsCard">
                <div class="card-header">
                    <div class="card-icon card-icon-success">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <h2>Calculation Results</h2>
                </div>

                <div class="result-placeholder" id="resultPlaceholder">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" opacity="0.3"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <p>Enter a USD price and click Calculate</p>
                </div>

                <div class="results-content hidden" id="resultsContent">
                    <div class="result-row">
                        <div class="result-item">
                            <span class="result-label">USD Price</span>
                            <span class="result-value" id="resUsdPrice">—</span>
                        </div>
                        <div class="result-divider">×</div>
                        <div class="result-item">
                            <span class="result-label">Exchange Rate</span>
                            <span class="result-value" id="resRate">—</span>
                        </div>
                    </div>

                    <div class="result-box result-box-amount">
                        <span class="result-box-label">Amount in PKR</span>
                        <span class="result-box-value" id="resAmountPKR">—</span>
                        <span class="result-box-unit">PKR / Metric Ton</span>
                    </div>

                    <div class="result-box result-box-charges">
                        <span class="result-box-label">Bank Charges (1.4244%)</span>
                        <span class="result-box-value negative" id="resBankCharges">—</span>
                        <span class="result-box-unit">PKR</span>
                    </div>

                    <div class="result-box result-box-net">
                        <span class="result-box-label">Net Price</span>
                        <span class="result-box-value" id="resNetPrice">—</span>
                        <span class="result-box-unit">PKR / Metric Ton</span>
                    </div>

                    <div class="result-divider-line"></div>

                    <div class="result-box result-box-shipping">
                        <span class="result-box-label">After Shipping Charges</span>
                        <span class="result-box-value" id="resAfterShipping">—</span>
                        <span class="result-box-unit">Net Price − Shipping = PKR / MT</span>
                    </div>

                    <div class="result-row">
                        <div class="result-item result-item-highlight">
                            <span class="result-label">Per KG Rate</span>
                            <span class="result-value" id="resPerKG">—</span>
                            <span class="result-unit">÷ 1000</span>
                        </div>
                    </div>

                    <div class="result-formula">
                        <code id="resFormula">—</code>
                    </div>
                </div>
            </section>
        </div>

        <!-- Percentage Breakdown Table -->
        <section class="card card-table hidden" id="percentTable">
            <div class="card-header">
                <div class="card-icon card-icon-table">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/></svg>
                </div>
                <h2>Percentage Breakdown</h2>
                <div class="table-header-actions">
                    <span class="table-subtitle" id="tableSubtitle"></span>
                    <button type="button" class="btn-action btn-print-table" id="btnTablePrint" title="Print Detailed Report">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        <span>Print</span>
                    </button>
                    <button type="button" class="btn-action btn-profit" id="btnOpenZnModal" title="Open ZN Custom Calculation">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-4 4"/></svg>
                        <span>ZN Profit/Loss</span>
                    </button>
                </div>
            </div>
            <div class="table-controls-bar">
                <div class="margin-input-row">
                    <label for="marginPercent">Purchase Margin:</label>
                    <div class="margin-input-wrapper">
                        <input type="number" id="marginPercent" value="5" min="0" max="100" step="0.5">
                        <span class="margin-suffix">%</span>
                    </div>
                    <span class="margin-hint">Net Sale Price − Margin = Purchase Price</span>
                </div>
                <div class="margin-input-row">
                    <label for="contractMT">Quantity:</label>
                    <div class="margin-input-wrapper">
                        <input type="number" id="contractMT" value="1" min="0" step="0.1">
                        <span class="margin-suffix">MT</span>
                    </div>
                    <span class="margin-hint">Totals are calculated from MT × per MT value</span>
                </div>
            </div>
            <div class="table-wrapper">
                <table class="percent-table" id="percentTableBody">
                    <thead>
                        <tr>
                            <th>%</th>
                            <th>Unit Price $</th>
                            <th>Today USD Rate</th>
                            <th>Price In PKR / MT</th>
                            <th>Bank Charges</th>
                            <th>Net Sale Price / MT PKR</th>
                            <th>Shipping Charges</th>
                            <th>Net Sale Price MT</th>
                            <th id="profitMarginHeader">Profit Margin 5% / MT</th>
                            <th id="purchasePriceHeader">Purchase Price After 5% / MT</th>
                        </tr>
                    </thead>
                    <tbody id="percentRows">
                    </tbody>
                </table>
            </div>
        </section>

        <div class="print-zn-report" id="znPrintReport">
            <div class="print-header">
                <div class="print-title-block">
                    <h1 class="print-company">Bhatti Export Documents</h1>
                    <p class="print-doc-title">ZN Custom Calculation & Profit/Loss Statement</p>
                </div>
                <div class="print-meta-block">
                    <div><strong>Date & Time:</strong> <span id="znPrintDateTime">-</span></div>
                    <div><strong>Exchange Rate:</strong> <span id="znPrintRateRef">-</span></div>
                </div>
            </div>
            <div id="znPrintContent"></div>
        </div>

        <div class="modal-backdrop hidden" id="znModal" aria-hidden="true">
            <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="znModalTitle">
                <div class="modal-header">
                    <div>
                        <h2 id="znModalTitle">ZN % Custom Calculation</h2>
                        <p id="znModalSubtitle">Enter ZN %, quantity, and expenses to calculate profit/loss.</p>
                    </div>
                    <button type="button" class="modal-close" id="btnCloseZnModal" aria-label="Close ZN calculation">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                <div class="modal-controls">
                    <div class="margin-input-row">
                        <label for="znPercent">ZN %:</label>
                        <div class="margin-input-wrapper">
                            <input type="number" id="znPercent" value="55" min="0" max="100" step="0.1">
                            <span class="margin-suffix">%</span>
                        </div>
                        <span class="margin-hint">Each 1% point adjusts Unit Price by $10</span>
                    </div>
                    <div class="margin-input-row">
                        <label for="znQuantityMT">Quantity:</label>
                        <div class="margin-input-wrapper expense-input-wrapper">
                            <input type="number" id="znQuantityMT" value="1" min="0" step="0.01">
                            <span class="margin-suffix">MT</span>
                        </div>
                        <span class="margin-hint">Enter MT quantity like 1, 129, or 1200</span>
                    </div>
                    <div class="margin-input-row">
                        <label for="znShippingCharges">Shipping Charges:</label>
                        <div class="margin-input-wrapper expense-input-wrapper">
                            <input type="number" id="znShippingCharges" value="20000" min="0" step="100">
                            <span class="margin-suffix">PKR</span>
                        </div>
                        <span class="margin-hint">Complete shipment shipping; divided by quantity</span>
                    </div>
                    <div class="margin-input-row">
                        <label for="znPurchasePrice">Purchase Price / MT:</label>
                        <div class="margin-input-wrapper expense-input-wrapper">
                            <input type="number" id="znPurchasePrice" placeholder="Calculated from net sale price" min="0" step="0.01">
                            <span class="margin-suffix">PKR/MT</span>
                        </div>
                        <span class="margin-hint">Enter a purchase price to use for profit/loss</span>
                    </div>
                    <div class="margin-input-row">
                        <label for="headOfficeExpense">Head Office Expense:</label>
                        <div class="margin-input-wrapper expense-input-wrapper">
                            <input type="number" id="headOfficeExpense" value="0" min="0" step="100">
                            <span class="margin-suffix">PKR</span>
                        </div>
                        <span class="margin-hint">Total expense divided by quantity, then deducted from profit/loss</span>
                    </div>
                    <button type="button" class="btn-action btn-print-table" id="btnPrintZnReport">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        <span>Print ZN</span>
                    </button>
                    <button type="button" class="btn-action btn-excel" id="btnExportProfitLoss">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>CSV</span>
                    </button>
                </div>

                <div class="zn-summary-grid">
                    <div class="zn-summary-card"><span>Profit/Loss / MT</span><strong id="znProfitLossPerMT">-</strong></div>
                    <div class="zn-summary-card"><span>Total Profit/Loss</span><strong id="znTotalProfitLoss">-</strong></div>
                    <div class="zn-summary-card"><span>Purchase Price / MT</span><strong id="znPurchasePerMT">-</strong></div>
                    <div class="zn-summary-card"><span>Head Office Expense</span><strong id="znExpenseView">-</strong></div>
                </div>

                <div class="table-wrapper modal-table-wrapper">
                    <table class="percent-table zn-table">
                        <thead>
                            <tr>
                                <th>%</th>
                                <th>Unit Price $</th>
                                <th>Today USD Rate</th>
                                <th>Price In PKR / MT</th>
                                <th>Bank Charges</th>
                                <th>Net Sale Price / MT PKR</th>
                                <th>Shipping Charges</th>
                                <th>Net Sale Price MT</th>
                                <th id="znPurchasePriceHeader">Purchase Price / MT</th>
                                <th>Head Office Expense</th>
                                <th>Profit/Loss</th>
                            </tr>
                        </thead>
                        <tbody id="znRows"></tbody>
                    </table>
                </div>

                <div class="profit-loss-statement" id="profitLossStatement"></div>
            </div>
        </div>

        <footer class="footer">
            <p>Exchange rate sourced live • Last updated: <span id="lastUpdated">—</span></p>
        </footer>
    </main>

    <script src="script.js?v=<?= $assetVersion ?>"></script>
</body>
</html>
