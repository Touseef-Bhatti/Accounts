/**
 * Price Calculator - USD to PKR
 * Calculates bank charges, shipping, percentage breakdowns, and ZN profit/loss.
 */

const BANK_CHARGES_PERCENT = 1.4244;
const DEFAULT_SHIPPING = 20000;
const KG_PER_MT = 1000;
const BASE_BREAKDOWN_PERCENT = 55;
const USD_STEP_PER_PERCENT = 10;

const usdPriceInput = document.getElementById('usdPrice');
const exchangeRateInput = document.getElementById('exchangeRate');
const shippingInput = document.getElementById('shippingCharges');
const btnCalculate = document.getElementById('btnCalculate');
const btnRefresh = document.getElementById('btnRefresh');
const rateBadge = document.getElementById('rateBadge');
const rateStatus = document.getElementById('rateStatus');
const resultPlaceholder = document.getElementById('resultPlaceholder');
const resultsContent = document.getElementById('resultsContent');
const lastUpdated = document.getElementById('lastUpdated');

const resUsdPrice = document.getElementById('resUsdPrice');
const resRate = document.getElementById('resRate');
const resAmountPKR = document.getElementById('resAmountPKR');
const resBankCharges = document.getElementById('resBankCharges');
const resNetPrice = document.getElementById('resNetPrice');
const resAfterShipping = document.getElementById('resAfterShipping');
const resPerKG = document.getElementById('resPerKG');
const resFormula = document.getElementById('resFormula');

const percentTable = document.getElementById('percentTable');
const percentRows = document.getElementById('percentRows');
const tableSubtitle = document.getElementById('tableSubtitle');
const marginInput = document.getElementById('marginPercent');
const contractMTInput = document.getElementById('contractMT');
const profitMarginHeader = document.getElementById('profitMarginHeader');
const purchasePriceHeader = document.getElementById('purchasePriceHeader');

const btnOpenZnModal = document.getElementById('btnOpenZnModal');
const znModal = document.getElementById('znModal');
const btnCloseZnModal = document.getElementById('btnCloseZnModal');
const znPercentInput = document.getElementById('znPercent');
const znQuantityMTInput = document.getElementById('znQuantityMT');
const znShippingChargesInput = document.getElementById('znShippingCharges');
const znPurchasePriceInput = document.getElementById('znPurchasePrice');
const headOfficeExpenseInput = document.getElementById('headOfficeExpense');
const znRows = document.getElementById('znRows');
const znPurchasePriceHeader = document.getElementById('znPurchasePriceHeader');
const znProfitLossPerMT = document.getElementById('znProfitLossPerMT');
const znTotalProfitLoss = document.getElementById('znTotalProfitLoss');
const znPurchasePerMT = document.getElementById('znPurchasePerMT');
const znExpenseView = document.getElementById('znExpenseView');
const profitLossStatement = document.getElementById('profitLossStatement');
const btnPrintZnReport = document.getElementById('btnPrintZnReport');
const btnExportProfitLoss = document.getElementById('btnExportProfitLoss');
const znPrintContent = document.getElementById('znPrintContent');
const znPrintDateTime = document.getElementById('znPrintDateTime');
const znPrintRateRef = document.getElementById('znPrintRateRef');

let currentBase = null;
let currentZn = null;

const RATE_APIS = [
    {
        name: 'Frankfurter (ECB)',
        url: 'https://api.frankfurter.app/latest?from=USD&to=PKR',
        extract: (data) => data.rates?.PKR
    },
    {
        name: 'ExchangeRate-API',
        url: 'https://api.exchangerate-api.com/v4/latest/USD',
        extract: (data) => data.rates?.PKR
    },
    {
        name: 'Open Exchange Rates (free)',
        url: 'https://open.er-api.com/v6/latest/USD',
        extract: (data) => data.rates?.PKR
    },
    {
        name: 'Currency API',
        url: 'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.json',
        extract: (data) => data.usd?.pkr
    }
];

async function fetchExchangeRate() {
    btnRefresh.classList.add('spinning');
    rateStatus.textContent = 'Fetching rate...';
    rateBadge.classList.remove('live', 'error');

    for (const api of RATE_APIS) {
        try {
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 8000);
            const response = await fetch(api.url, { signal: controller.signal });
            clearTimeout(timeout);

            if (!response.ok) continue;

            const data = await response.json();
            const rate = api.extract(data);

            if (rate && !isNaN(rate)) {
                exchangeRateInput.value = parseFloat(rate).toFixed(2);
                rateStatus.textContent = `Live: 1 USD = ${parseFloat(rate).toFixed(2)} PKR (${api.name})`;
                rateBadge.classList.add('live');
                btnRefresh.classList.remove('spinning');

                lastUpdated.textContent = new Date().toLocaleString('en-PK', {
                    dateStyle: 'medium',
                    timeStyle: 'short'
                });
                return;
            }
        } catch (err) {
            console.warn(`[${api.name}] failed:`, err.message);
        }
    }

    btnRefresh.classList.remove('spinning');
    rateStatus.textContent = 'Rate unavailable - enter manually';
    rateBadge.classList.add('error');
    exchangeRateInput.placeholder = 'Enter rate manually';
    exchangeRateInput.focus();
}

function calculate() {
    const usdPrice = parseFloat(usdPriceInput.value);
    const rate = parseFloat(exchangeRateInput.value);

    if (isNaN(usdPrice) || usdPrice <= 0) {
        shakeElement(usdPriceInput.closest('.input-wrapper'));
        usdPriceInput.focus();
        return false;
    }

    if (isNaN(rate) || rate <= 0) {
        shakeElement(exchangeRateInput.closest('.input-wrapper'));
        exchangeRateInput.focus();
        return false;
    }

    const shipping = parseFloat(shippingInput.value) || DEFAULT_SHIPPING;
    const amountPKR = usdPrice * rate;
    const bankCharges = amountPKR * (BANK_CHARGES_PERCENT / 100);
    const netPrice = amountPKR - bankCharges;
    const afterShipping = netPrice - shipping;
    const perKG = afterShipping / KG_PER_MT;

    currentBase = {
        usdPrice,
        rate,
        shipping,
        amountPKR,
        bankCharges,
        netPrice,
        afterShipping,
        perKG
    };

    populateResults(currentBase);
    buildMainTable();
    renderZnCalculation();

    resultPlaceholder.style.display = 'none';
    resultsContent.classList.remove('hidden');
    percentTable.classList.remove('hidden');

    resultsContent.style.animation = 'none';
    resultsContent.offsetHeight;
    resultsContent.style.animation = '';
    return true;
}

function populateResults(base) {
    resUsdPrice.textContent = `$${formatNumber(base.usdPrice)}`;
    resRate.textContent = `PKR ${formatNumber(base.rate)}`;
    resAmountPKR.textContent = `PKR ${formatNumber(base.amountPKR)}`;
    resBankCharges.textContent = `PKR ${formatNumber(base.bankCharges)}`;
    resNetPrice.textContent = `PKR ${formatNumber(base.netPrice)}`;
    resAfterShipping.textContent = `PKR ${formatNumber(base.afterShipping)}`;
    resPerKG.textContent = `PKR ${formatNumber(base.perKG)}`;
    resFormula.textContent = `(PKR ${formatNumber(base.netPrice)} - PKR ${formatNumber(base.shipping)}) / 1000 = PKR ${formatNumber(base.perKG)} / KG`;

    setText('printDateTime', new Date().toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' }));
    setText('printRateRef', `1 USD = PKR ${formatNumber(base.rate)}`);
    setText('printUsdPrice', `$${formatNumber(base.usdPrice)} / MT`);
    setText('printRate', `PKR ${formatNumber(base.rate)}`);
    setText('printAmountPKR', `PKR ${formatNumber(base.amountPKR)}`);
    setText('printBankCharges', `PKR ${formatNumber(base.bankCharges)}`);
    setText('printNetPrice', `PKR ${formatNumber(base.netPrice)}`);
    setText('printShipping', `PKR ${formatNumber(base.shipping)}`);
    setText('printAfterShipping', `PKR ${formatNumber(base.afterShipping)}`);
    setText('printPerKG', `PKR ${formatNumber(base.perKG)} / KG`);
    setText('printFormulaVal', `(PKR ${formatNumber(base.netPrice)} - PKR ${formatNumber(base.shipping)}) / 1000 = PKR ${formatNumber(base.perKG)} / KG`);
}

function buildMainTable() {
    if (!currentBase) return;

    const margin = getMargin();
    const contractMT = getZnContractMT();

    tableSubtitle.textContent = `${BASE_BREAKDOWN_PERCENT}% = $${formatNumber(currentBase.usdPrice)} / MT | Qty ${formatNumber(contractMT)} MT`;
    percentRows.innerHTML = '';
    profitMarginHeader.textContent = `Profit Margin ${formatPercent(margin)} / MT`;
    purchasePriceHeader.textContent = `Purchase Price After ${formatPercent(margin)} / MT`;
    setText('printMarginVal', formatPercent(margin));

    for (let p = 45; p <= 60; p++) {
        const data = buildBreakdownData(p, margin, contractMT, 0);
        const row = document.createElement('tr');
        row.innerHTML = buildBreakdownCells(data, false);
        if (p === 50 || p === BASE_BREAKDOWN_PERCENT) row.classList.add('row-highlight');
        percentRows.appendChild(row);
    }
}

function renderZnCalculation() {
    if (!currentBase || !znRows) return;

    const contractMT = getZnContractMT();
    const znPercent = getNumber(znPercentInput, BASE_BREAKDOWN_PERCENT);
    const znShippingTotal = getNumber(znShippingChargesInput, currentBase.shipping * contractMT);
    const znShipping = contractMT > 0 ? znShippingTotal / contractMT : 0;
    const enteredPurchasePrice = parseFloat(znPurchasePriceInput?.value);
    const purchasePriceOverride = isNaN(enteredPurchasePrice) ? null : enteredPurchasePrice;
    const headOfficeExpenseTotal = getNumber(headOfficeExpenseInput, 0);
    const headOfficeExpense = contractMT > 0 ? headOfficeExpenseTotal / contractMT : 0;
    const data = buildBreakdownData(znPercent, 0, contractMT, headOfficeExpense, znShipping, headOfficeExpenseTotal, purchasePriceOverride, znShippingTotal);

    currentZn = data;
    znRows.innerHTML = '';

    const row = document.createElement('tr');
    row.classList.add(data.profitLoss >= 0 ? 'row-highlight' : 'row-loss');
    row.innerHTML = buildBreakdownCells(data, 'zn');
    znRows.appendChild(row);

    znPurchasePriceHeader.textContent = 'Purchase Price / MT';
    znProfitLossPerMT.textContent = `PKR ${formatNumber(data.profitLoss)} / MT`;
    znTotalProfitLoss.textContent = `PKR ${formatNumber(data.totalProfitLoss)}`;
    znPurchasePerMT.textContent = `PKR ${formatNumber(data.purchasePrice)} / MT`;
    znExpenseView.textContent = `PKR ${formatNumber(data.headOfficeExpense)} / MT | Total PKR ${formatNumber(data.totalHeadOfficeExpense)}`;

    znProfitLossPerMT.classList.toggle('negative-text', data.profitLoss < 0);
    znTotalProfitLoss.classList.toggle('negative-text', data.totalProfitLoss < 0);

    profitLossStatement.innerHTML = buildProfitLossStatement(data);
    buildZnPrintReport(data);
}

function buildBreakdownData(percent, margin, contractMT, headOfficeExpense, shippingOverride = null, headOfficeExpenseTotal = null, purchasePriceOverride = null, shippingTotal = null) {
    const unitPriceUSD = currentBase.usdPrice + ((percent - BASE_BREAKDOWN_PERCENT) * USD_STEP_PER_PERCENT);
    const priceInPKR = unitPriceUSD * currentBase.rate;
    const rowBankCharges = priceInPKR * (BANK_CHARGES_PERCENT / 100);
    const netSalePriceBeforeShipping = priceInPKR - rowBankCharges;
    const shipping = shippingOverride === null ? currentBase.shipping : shippingOverride;
    const netSalePrice = netSalePriceBeforeShipping - shipping;
    const profitMarginAmount = netSalePrice * (margin / 100);
    const purchasePrice = purchasePriceOverride ?? netSalePrice - profitMarginAmount;
    const profitLoss = netSalePrice - purchasePrice - headOfficeExpense;

    return {
        percent,
        margin,
        contractMT,
        unitPriceUSD,
        rate: currentBase.rate,
        priceInPKR,
        bankCharges: rowBankCharges,
        netSalePriceBeforeShipping,
        shipping,
        totalShipping: shippingTotal ?? shipping * contractMT,
        netSalePrice,
        profitMarginAmount,
        purchasePrice,
        headOfficeExpense,
        profitLoss,
        totalProfitMargin: profitMarginAmount * contractMT,
        totalPurchasePrice: purchasePrice * contractMT,
        totalHeadOfficeExpense: headOfficeExpenseTotal ?? headOfficeExpense * contractMT,
        totalProfitLoss: profitLoss * contractMT
    };
}

function buildBreakdownCells(data, mode = 'main') {
    const shippingTotal = mode === 'zn' ? `<br>Total PKR ${formatNumber(data.totalShipping)}` : '';
    const baseCells = `
        <td><span class="pct-badge">${formatPercent(data.percent)}</span></td>
        <td class="amount-cell">$ ${formatNumber(data.unitPriceUSD)}</td>
        <td class="amount-cell">PKR ${formatNumber(data.rate)}</td>
        <td class="amount-cell">PKR ${formatNumber(data.priceInPKR)}</td>
        <td class="amount-cell negative">PKR ${formatNumber(data.bankCharges)}</td>
        <td class="amount-cell">PKR ${formatNumber(data.netSalePriceBeforeShipping)}</td>
        <td class="amount-cell negative">PKR ${formatNumber(data.shipping)} / MT${shippingTotal}</td>
        <td class="amount-cell">PKR ${formatNumber(data.netSalePrice)}</td>
    `;

    if (mode === 'main') {
        return `${baseCells}
        <td class="amount-cell profit-cell">PKR ${formatNumber(data.profitMarginAmount)} / MT<br>Total PKR ${formatNumber(data.totalProfitMargin)}</td>
        <td class="amount-cell purchase-cell">PKR ${formatNumber(data.purchasePrice)} / MT<br>Total PKR ${formatNumber(data.totalPurchasePrice)}</td>
        `;
    }

    return `${baseCells}
        <td class="amount-cell purchase-cell">PKR ${formatNumber(data.purchasePrice)} / MT<br>Total PKR ${formatNumber(data.totalPurchasePrice)}</td>
        <td class="amount-cell negative">PKR ${formatNumber(data.headOfficeExpense)} / MT<br>Total PKR ${formatNumber(data.totalHeadOfficeExpense)}</td>
        <td class="amount-cell ${data.profitLoss < 0 ? 'loss-cell' : 'profit-cell'}">PKR ${formatNumber(data.profitLoss)} / MT<br>Total PKR ${formatNumber(data.totalProfitLoss)}</td>
    `;
}

function buildProfitLossStatement(data) {
    const status = data.profitLoss >= 0 ? 'Profit' : 'Loss';
    return `
        <h3>Profit/Loss Statement</h3>
        <table class="statement-table">
            <tbody>
                <tr><th>ZN Percentage</th><td>${formatPercent(data.percent)}</td></tr>
                <tr><th>Quantity</th><td>${formatNumber(data.contractMT)} MT</td></tr>
                <tr><th>Unit Price</th><td>$ ${formatNumber(data.unitPriceUSD)} / MT</td></tr>
                <tr><th>USD Exchange Rate</th><td>PKR ${formatNumber(data.rate)}</td></tr>
                <tr><th>Price in PKR / MT</th><td>PKR ${formatNumber(data.priceInPKR)}</td></tr>
                <tr><th>Bank Charges</th><td>PKR ${formatNumber(data.bankCharges)} / MT</td></tr>
                <tr><th>Net Sale Before Shipping / MT</th><td>PKR ${formatNumber(data.netSalePriceBeforeShipping)}</td></tr>
                <tr><th>Total Shipping Charges</th><td>PKR ${formatNumber(data.totalShipping)}</td></tr>
                <tr><th>Shipping Charges / MT</th><td>PKR ${formatNumber(data.shipping)}</td></tr>
                <tr><th>Net Sale Price / MT</th><td>PKR ${formatNumber(data.netSalePrice)}</td></tr>
                <tr><th>Purchase Price / MT</th><td>PKR ${formatNumber(data.purchasePrice)}</td></tr>
                <tr><th>Head Office Expense / MT</th><td>PKR ${formatNumber(data.headOfficeExpense)}</td></tr>
                <tr><th>Total Head Office Expense</th><td>PKR ${formatNumber(data.totalHeadOfficeExpense)}</td></tr>
                <tr class="${data.profitLoss < 0 ? 'statement-loss' : 'statement-profit'}"><th>Net ${status} / MT</th><td>PKR ${formatNumber(data.profitLoss)}</td></tr>
                <tr class="${data.totalProfitLoss < 0 ? 'statement-loss' : 'statement-profit'}"><th>Total ${status}</th><td>PKR ${formatNumber(data.totalProfitLoss)}</td></tr>
            </tbody>
        </table>
    `;
}

function buildZnPrintReport(data) {
    if (!znPrintContent) return;
    znPrintDateTime.textContent = new Date().toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' });
    znPrintRateRef.textContent = `1 USD = PKR ${formatNumber(data.rate)}`;
    znPrintContent.innerHTML = `
        <div class="print-params-box">
            <div class="print-param-item"><span class="param-name">ZN:</span><span class="param-value">${formatPercent(data.percent)}</span></div>
            <div class="print-param-item"><span class="param-name">Qty:</span><span class="param-value">${formatNumber(data.contractMT)} MT</span></div>
            <div class="print-param-item"><span class="param-name">Shipping:</span><span class="param-value">Total PKR ${formatNumber(data.totalShipping)}; PKR ${formatNumber(data.shipping)} / MT</span></div>
            <div class="print-param-item"><span class="param-name">Purchase Price:</span><span class="param-value">PKR ${formatNumber(data.purchasePrice)} / MT</span></div>
            <div class="print-param-item"><span class="param-name">Head Office Expense:</span><span class="param-value">Total PKR ${formatNumber(data.totalHeadOfficeExpense)}; PKR ${formatNumber(data.headOfficeExpense)} / MT</span></div>
        </div>
        <div class="table-wrapper">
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
                        <th>Purchase Price / MT</th>
                        <th>Head Office Expense</th>
                        <th>Profit/Loss</th>
                    </tr>
                </thead>
                <tbody><tr class="${data.profitLoss < 0 ? 'row-loss' : 'row-highlight'}">${buildBreakdownCells(data, 'zn')}</tr></tbody>
            </table>
        </div>
        ${buildProfitLossStatement(data)}
    `;
}

function openZnModal() {
    if (!currentBase && !calculate()) return;
    if (znQuantityMTInput && (!znQuantityMTInput.value || parseFloat(znQuantityMTInput.value) === 1)) {
        znQuantityMTInput.value = getContractMT();
    }
    renderZnCalculation();
    znModal.classList.remove('hidden');
    znModal.setAttribute('aria-hidden', 'false');
    znPercentInput.focus();
}

function closeZnModal() {
    znModal.classList.add('hidden');
    znModal.setAttribute('aria-hidden', 'true');
}

function triggerPrint(mode = 'main') {
    if (!currentBase && !calculate()) return;

    if (mode === 'zn') {
        renderZnCalculation();
        document.body.classList.add('print-zn-mode');
    } else {
        document.body.classList.add('print-main-mode');
    }

    window.print();
    setTimeout(clearPrintModes, 500);
}

function clearPrintModes() {
    document.body.classList.remove('print-main-mode', 'print-zn-mode');
}

function exportProfitLossCsv() {
    if (!currentBase && !calculate()) return;
    renderZnCalculation();

    const data = currentZn;
    const status = data.profitLoss >= 0 ? 'Profit' : 'Loss';

    const totalPriceInPKR = data.priceInPKR * data.contractMT;
    const totalBankCharges = data.bankCharges * data.contractMT;
    const totalNetSaleBeforeShipping = data.netSalePriceBeforeShipping * data.contractMT;
    const totalNetSalePrice = data.netSalePrice * data.contractMT;
    const csvRows = [
        ['Bhatti Export Documents', '', '', '', ''],
        ['ZN Custom Calculation & Profit/Loss Statement', '', '', '', ''],
        ['Report Information', 'Generated At', new Date().toLocaleString('en-US'), '', ''],
        ['Report Information', 'Result', status, '', ''],
        ['', '', '', '', ''],
        ['Inputs', 'ZN Percentage', formatPercent(data.percent), '', '%'],
        ['Inputs', 'Quantity', formatPlainNumber(data.contractMT), '', 'MT'],
        ['Inputs', 'Unit Price', formatPlainNumber(data.unitPriceUSD), formatPlainNumber(data.unitPriceUSD * data.contractMT), 'USD / MT; USD total'],
        ['Inputs', 'USD Exchange Rate', formatPlainNumber(data.rate), '', 'PKR per USD'],
        ['Inputs', 'Shipping Charges', formatPlainNumber(data.shipping), formatPlainNumber(data.totalShipping), 'PKR / MT; complete shipment total'],
        ['Inputs', 'Purchase Price', formatPlainNumber(data.purchasePrice), formatPlainNumber(data.totalPurchasePrice), 'PKR / MT; entered or calculated'],
        ['Inputs', 'Head Office Expense', formatPlainNumber(data.headOfficeExpense), formatPlainNumber(data.totalHeadOfficeExpense), 'PKR / MT; total divided by quantity'],
        ['', '', '', '', ''],
        ['Calculation', 'Price in PKR', formatPlainNumber(data.priceInPKR), formatPlainNumber(totalPriceInPKR), 'PKR / MT'],
        ['Calculation', 'Bank Charges', formatPlainNumber(data.bankCharges), formatPlainNumber(totalBankCharges), `PKR / MT; ${BANK_CHARGES_PERCENT}%`],
        ['Calculation', 'Net Sale Before Shipping', formatPlainNumber(data.netSalePriceBeforeShipping), formatPlainNumber(totalNetSaleBeforeShipping), 'PKR / MT'],
        ['Calculation', 'Shipping Charges', formatPlainNumber(data.shipping), formatPlainNumber(data.totalShipping), 'PKR / MT; deducted'],
        ['Calculation', 'Net Sale Price', formatPlainNumber(data.netSalePrice), formatPlainNumber(totalNetSalePrice), 'PKR / MT'],
        ['Calculation', 'Purchase Price', formatPlainNumber(data.purchasePrice), formatPlainNumber(data.totalPurchasePrice), 'PKR / MT'],
        ['Calculation', 'Head Office Expense', formatPlainNumber(data.headOfficeExpense), formatPlainNumber(data.totalHeadOfficeExpense), 'PKR / MT; deducted'],
        ['Calculation', 'Profit/Loss Before Head Office', formatPlainNumber(data.netSalePrice - data.purchasePrice), formatPlainNumber((data.netSalePrice - data.purchasePrice) * data.contractMT), 'PKR / MT'],
        ['Calculation', `Net ${status}`, formatPlainNumber(data.profitLoss), formatPlainNumber(data.totalProfitLoss), 'PKR / MT'],
        ['', '', '', '', ''],
        ['Profit/Loss Statement', 'Description', 'Per MT', 'Total', 'Unit / Notes'],
        ['Profit/Loss Statement', 'Net Sale Price', formatPlainNumber(data.netSalePrice), formatPlainNumber(totalNetSalePrice), 'PKR'],
        ['Profit/Loss Statement', 'Purchase Price', formatPlainNumber(data.purchasePrice), formatPlainNumber(data.totalPurchasePrice), 'PKR'],
        ['Profit/Loss Statement', 'Head Office Expense', formatPlainNumber(data.headOfficeExpense), formatPlainNumber(data.totalHeadOfficeExpense), 'PKR'],
        ['Profit/Loss Statement', `Net ${status}`, formatPlainNumber(data.profitLoss), formatPlainNumber(data.totalProfitLoss), 'PKR'],
        ['', '', '', '', ''],
        ['Formula', 'Shipping per MT', 'Total shipping charges / quantity', '', ''],
        ['Formula', 'Head Office Expense per MT', 'Total Head Office Expense / quantity', '', ''],
        ['Formula', 'Net Profit/Loss per MT', 'Net Sale Price - Purchase Price - Head Office Expense per MT', '', '']
    ];

    const csv = csvRows.map((row) => row.map(escapeCsvValue).join(',')).join('\r\n');
    const blob = new Blob([`\uFEFF${csv}`], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const stamp = new Date().toISOString().slice(0, 10);
    link.href = URL.createObjectURL(blob);
    link.download = `zn-profit-loss-${stamp}.csv`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(link.href);
}

function getMargin() {
    return getNumber(marginInput, 5);
}

function getContractMT() {
    return getNumber(contractMTInput, 1);
}

function getZnContractMT() {
    return getNumber(znQuantityMTInput, getContractMT());
}

function getNumber(input, fallback) {
    const value = parseFloat(input?.value);
    return isNaN(value) ? fallback : value;
}

function formatNumber(num) {
    return num.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function formatPlainNumber(num) {
    return Number(num).toFixed(2);
}

function formatPercent(num) {
    return `${parseFloat(num.toFixed(2)).toLocaleString('en-US')}%`;
}

function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
}

function escapeCsvValue(value) {
    const text = String(value ?? '');
    return /[",\r\n]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
}

function shakeElement(el) {
    el.style.animation = 'none';
    el.offsetHeight;
    el.style.animation = 'shake 0.4s ease';
    el.addEventListener('animationend', () => {
        el.style.animation = '';
    }, { once: true });
}

const shakeStyle = document.createElement('style');
shakeStyle.textContent = `
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        20% { transform: translateX(-6px); }
        40% { transform: translateX(6px); }
        60% { transform: translateX(-4px); }
        80% { transform: translateX(4px); }
    }
`;
document.head.appendChild(shakeStyle);

function initBackToDocuments() {
    const btnBack = document.getElementById('btnBackToDocs') || document.querySelector('.btn-back');
    if (!btnBack) return;

    if (window.location.protocol === 'file:') {
        let targetUrl = 'http://localhost:8082/index.php';
        btnBack.href = targetUrl;

        const ports = [8082, 8080, 80];
        (async () => {
            for (const port of ports) {
                try {
                    const ctrl = new AbortController();
                    const tid = setTimeout(() => ctrl.abort(), 600);
                    await fetch(`http://localhost:${port}/favicon.ico`, { mode: 'no-cors', signal: ctrl.signal });
                    clearTimeout(tid);
                    targetUrl = `http://localhost:${port}/index.php`;
                    btnBack.href = targetUrl;
                    break;
                } catch (e) {
                    // Try next port.
                }
            }
        })();

        btnBack.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.href = btnBack.href || targetUrl;
        });
    }
}

btnCalculate.addEventListener('click', calculate);
btnRefresh.addEventListener('click', fetchExchangeRate);
marginInput.addEventListener('input', () => {
    buildMainTable();
    renderZnCalculation();
});
contractMTInput.addEventListener('input', () => {
    buildMainTable();
    renderZnCalculation();
});
znPercentInput.addEventListener('input', renderZnCalculation);
znQuantityMTInput.addEventListener('input', renderZnCalculation);
znShippingChargesInput.addEventListener('input', renderZnCalculation);
znPurchasePriceInput.addEventListener('input', renderZnCalculation);
headOfficeExpenseInput.addEventListener('input', renderZnCalculation);
btnOpenZnModal.addEventListener('click', openZnModal);
btnCloseZnModal.addEventListener('click', closeZnModal);
btnPrintZnReport.addEventListener('click', () => triggerPrint('zn'));
btnExportProfitLoss.addEventListener('click', exportProfitLossCsv);

document.getElementById('btnPrint')?.addEventListener('click', () => triggerPrint('main'));
document.getElementById('btnTablePrint')?.addEventListener('click', () => triggerPrint('main'));
window.addEventListener('afterprint', clearPrintModes);

usdPriceInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') calculate();
});

exchangeRateInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') calculate();
});

znModal.addEventListener('click', (e) => {
    if (e.target === znModal) closeZnModal();
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !znModal.classList.contains('hidden')) closeZnModal();
});

initBackToDocuments();
fetchExchangeRate();
