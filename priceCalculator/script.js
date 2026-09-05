/**
 * Price Calculator — USD to PKR
 * Fetches live exchange rate and calculates net price with bank charges.
 */

const BANK_CHARGES_PERCENT = 1.4244;
const DEFAULT_SHIPPING = 20000;
const KG_PER_MT = 1000;
const PERCENT_DIVISOR = 50;

// ─── DOM Elements ───────────────────────────────────────────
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

// Result elements
const resUsdPrice = document.getElementById('resUsdPrice');
const resRate = document.getElementById('resRate');
const resAmountPKR = document.getElementById('resAmountPKR');
const resBankCharges = document.getElementById('resBankCharges');
const resNetPrice = document.getElementById('resNetPrice');
const resAfterShipping = document.getElementById('resAfterShipping');
const resPerKG = document.getElementById('resPerKG');
const resPerPercent = document.getElementById('resPerPercent');
const resFormula = document.getElementById('resFormula');

// ─── Exchange Rate APIs (fallback chain) ────────────────────
// Ordered by accuracy to Google's rate (ECB-based first)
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

// ─── Fetch Exchange Rate ────────────────────────────────────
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

                const now = new Date();
                lastUpdated.textContent = now.toLocaleString('en-PK', {
                    dateStyle: 'medium',
                    timeStyle: 'short'
                });
                return;
            }
        } catch (err) {
            // Try next API
            console.warn(`[${api.name}] failed:`, err.message);
        }
    }

    // All APIs failed
    btnRefresh.classList.remove('spinning');
    rateStatus.textContent = 'Rate unavailable — enter manually';
    rateBadge.classList.add('error');
    exchangeRateInput.placeholder = 'Enter rate manually';
    exchangeRateInput.focus();
}

// ─── Calculate ──────────────────────────────────────────────
function calculate() {
    const usdPrice = parseFloat(usdPriceInput.value);
    const rate = parseFloat(exchangeRateInput.value);

    if (isNaN(usdPrice) || usdPrice <= 0) {
        shakeElement(usdPriceInput.closest('.input-wrapper'));
        usdPriceInput.focus();
        return;
    }

    if (isNaN(rate) || rate <= 0) {
        shakeElement(exchangeRateInput.closest('.input-wrapper'));
        exchangeRateInput.focus();
        return;
    }

    const amountPKR = usdPrice * rate;
    const bankCharges = amountPKR * (BANK_CHARGES_PERCENT / 100);
    const netPrice = amountPKR - bankCharges;

    // New calculations
    const shipping = parseFloat(shippingInput.value) || DEFAULT_SHIPPING;
    const afterShipping = netPrice - shipping;
    const perKG = afterShipping / KG_PER_MT;
    const perPercent = perKG / PERCENT_DIVISOR;

    // Populate results
    resUsdPrice.textContent = `$${formatNumber(usdPrice)}`;
    resRate.textContent = `₨ ${formatNumber(rate)}`;
    resAmountPKR.textContent = `₨ ${formatNumber(amountPKR)}`;
    resBankCharges.textContent = `₨ ${formatNumber(bankCharges)}`;
    resNetPrice.textContent = `₨ ${formatNumber(netPrice)}`;
    resAfterShipping.textContent = `₨ ${formatNumber(afterShipping)}`;
    resPerKG.textContent = `₨ ${formatNumber(perKG)}`;
    resPerPercent.textContent = `₨ ${formatNumber(perPercent)}`;
    resFormula.textContent = `(₨${formatNumber(netPrice)} − ₨${formatNumber(shipping)}) ÷ 1000 ÷ 50 = ₨ ${formatNumber(perPercent)} /% `;

    // Populate dedicated print report
    const printDateTime = document.getElementById('printDateTime');
    if (printDateTime) {
        printDateTime.textContent = new Date().toLocaleString('en-US', {
            dateStyle: 'medium',
            timeStyle: 'short'
        });
    }
    const printRateRef = document.getElementById('printRateRef');
    if (printRateRef) printRateRef.textContent = `1 USD = ₨ ${formatNumber(rate)} PKR`;
    const printUsdPrice = document.getElementById('printUsdPrice');
    if (printUsdPrice) printUsdPrice.textContent = `$${formatNumber(usdPrice)} / MT`;
    const printRate = document.getElementById('printRate');
    if (printRate) printRate.textContent = `₨ ${formatNumber(rate)}`;
    const printAmountPKR = document.getElementById('printAmountPKR');
    if (printAmountPKR) printAmountPKR.textContent = `₨ ${formatNumber(amountPKR)}`;
    const printBankCharges = document.getElementById('printBankCharges');
    if (printBankCharges) printBankCharges.textContent = `₨ ${formatNumber(bankCharges)}`;
    const printNetPrice = document.getElementById('printNetPrice');
    if (printNetPrice) printNetPrice.textContent = `₨ ${formatNumber(netPrice)}`;
    const printShipping = document.getElementById('printShipping');
    if (printShipping) printShipping.textContent = `₨ ${formatNumber(shipping)}`;
    const printAfterShipping = document.getElementById('printAfterShipping');
    if (printAfterShipping) printAfterShipping.textContent = `₨ ${formatNumber(afterShipping)}`;
    const printPerKG = document.getElementById('printPerKG');
    if (printPerKG) printPerKG.textContent = `₨ ${formatNumber(perKG)} / KG`;
    const printPerPercent = document.getElementById('printPerPercent');
    if (printPerPercent) printPerPercent.textContent = `₨ ${formatNumber(perPercent)} / %`;
    const printFormulaVal = document.getElementById('printFormulaVal');
    if (printFormulaVal) printFormulaVal.textContent = `(₨${formatNumber(netPrice)} − ₨${formatNumber(shipping)}) ÷ 1000 ÷ 50 = ₨ ${formatNumber(perPercent)}`;

    // Show results
    resultPlaceholder.style.display = 'none';
    resultsContent.classList.remove('hidden');

    // Generate percentage breakdown table (40% to 60%)
    const percentTable = document.getElementById('percentTable');
    const percentRows = document.getElementById('percentRows');
    const tableSubtitle = document.getElementById('tableSubtitle');
    const marginInput = document.getElementById('marginPercent');
    const profitInput = document.getElementById('profitContract');

    function buildTable() {
        const margin = isNaN(parseFloat(marginInput.value)) ? 5 : parseFloat(marginInput.value);
        const profitContract = isNaN(parseFloat(profitInput.value)) ? 1 : parseFloat(profitInput.value);
        tableSubtitle.textContent = `Per % Rate = ₨ ${formatNumber(perPercent)}`;
        percentRows.innerHTML = '';

        const printMarginVal = document.getElementById('printMarginVal');
        if (printMarginVal) printMarginVal.textContent = `${margin}%`;
        const printContractVal = document.getElementById('printContractVal');
        if (printContractVal) printContractVal.textContent = `${profitContract} MT (${formatNumber(profitContract * 1000)} KG)`;

        for (let p = 40; p <= 60; p++) {
            const saleRate = perPercent * p;
            const marginAmount = saleRate * (margin / 100);
            const purchaseRate = saleRate - marginAmount;
            const profit = profitContract * 1000 * marginAmount;
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><span class="pct-badge">${p}%</span></td>
                <td>₨ ${formatNumber(perPercent)} × ${p}</td>
                <td class="amount-cell">₨ ${formatNumber(saleRate)}</td>
                <td class="amount-cell purchase-cell">₨ ${formatNumber(purchaseRate)}</td>
                <td class="amount-cell profit-cell">₨ ${formatNumber(profit)}</td>
            `;
            if (p === 50) row.classList.add('row-highlight');
            percentRows.appendChild(row);
        }
    }

    buildTable();
    marginInput.oninput = buildTable;
    profitInput.oninput = buildTable;

    percentTable.classList.remove('hidden');

    // Re-trigger animation
    resultsContent.style.animation = 'none';
    resultsContent.offsetHeight; // force reflow
    resultsContent.style.animation = '';
}

// ─── Helpers ────────────────────────────────────────────────
function formatNumber(num) {
    return num.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function shakeElement(el) {
    el.style.animation = 'none';
    el.offsetHeight;
    el.style.animation = 'shake 0.4s ease';
    el.addEventListener('animationend', () => {
        el.style.animation = '';
    }, { once: true });
}

// Inject shake keyframes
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

// ─── Event Listeners ────────────────────────────────────────
btnCalculate.addEventListener('click', calculate);
btnRefresh.addEventListener('click', fetchExchangeRate);

usdPriceInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') calculate();
});

exchangeRateInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') calculate();
});

// ─── Print Report ───────────────────────────────────────────
function triggerPrint() {
    if (resultsContent.classList.contains('hidden')) {
        calculate();
    }
    if (!resultsContent.classList.contains('hidden')) {
        window.print();
    }
}

const btnPrint = document.getElementById('btnPrint');
if (btnPrint) btnPrint.addEventListener('click', triggerPrint);

const btnTablePrint = document.getElementById('btnTablePrint');
if (btnTablePrint) btnTablePrint.addEventListener('click', triggerPrint);

// ─── Back to Documents Navigation ───────────────────────────
function initBackToDocuments() {
    const btnBack = document.getElementById('btnBackToDocs') || document.querySelector('.btn-back');
    if (!btnBack) return;

    if (window.location.protocol === 'file:') {
        // When opened directly as a file (file:///), relative links to ../index.php
        // open the PHP file as plain text because browsers do not have a PHP runtime.
        // Direct the user to the local web server where PHP executes properly.
        let targetUrl = 'http://localhost:8082/index.php';
        btnBack.href = targetUrl;

        // Auto-detect responsive local port (8082, 8080, 80) in background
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
                    // Try next port
                }
            }
        })();

        btnBack.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.href = btnBack.href || targetUrl;
        });
    }
}

// ─── Init ───────────────────────────────────────────────────
initBackToDocuments();
fetchExchangeRate();

