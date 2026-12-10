// Runs inside the original quotation maker, sharing its live canvas and PDF functions.
const nonFinancial = ['packing', 'gate_pass'].includes(bciConfig.type);
const allowedCommon = new Set(bciConfig.commonFields);
for (const [key, value] of Object.entries(bciConfig.supplierDefaults)) form.elements.namedItem(key).value = value;
// Keep hidden compatibility inputs for the shared renderer, but never submit or render them.
for (const input of [...form.elements].filter(input => input.name && !allowedCommon.has(input.name))) {
  input.value = '';
  input.required = false;
  input.disabled = true;
  input.closest('label').hidden = true;
}
const extension = document.createElement('section');
extension.className = 'card';
const extensionTitle = document.createElement('h2');
extensionTitle.textContent = bciConfig.title + ' details';
const extensionFields = document.createElement('div');
extensionFields.className = 'fields';
extension.append(extensionTitle, extensionFields);
form.prepend(extension);
for (const [key, label] of Object.entries(bciConfig.extraFields)) {
  const wrapper = document.createElement('label');
  wrapper.className = 'stack';
  wrapper.textContent = label;
  const input = document.createElement(key === 'currency' ? 'select' : key.endsWith('_date') || ['freight','discount','insurance','total_packages','total_gross_kg','total_net_kg','total_cbm'].includes(key) ? 'input' : 'textarea');
  if (input.tagName === 'INPUT') {
    input.type = key.endsWith('_date') ? 'date' : 'number';
    if (input.type === 'number') { input.min = 0; input.step = key === 'total_packages' ? '1' : ['freight','discount','insurance'].includes(key) ? '.01' : '.001'; }
  }
  if (key === 'currency') {
    for (const currency of ['PKR','USD','EUR','GBP','AED','SAR']) input.add(new Option(currency, currency));
    input.required = true;
  }
  input.rows = ['bank_details','special_conditions','authorization_note','force_majeure','arbitration'].includes(key) ? 3 : 1;
  input.maxLength = 2000;
  input.dataset.extra = key;
  if (key.endsWith('_date')) input.placeholder = 'YYYY-MM-DD';
  input.value = bciConfig.saved.extra?.[key] ?? (key === 'currency' ? 'PKR' : '');
  wrapper.append(input);
  extensionFields.append(wrapper);
}
function documentExtras() {
  const extra = Object.fromEntries([...extensionFields.querySelectorAll('[data-extra]')].map(input => [input.dataset.extra, input.value.trim()]));
  if (bciConfig.type === 'packing') {
    for (const [key,target] of [['packages','total_packages'],['gross_kg','total_gross_kg'],['net_kg','total_net_kg']]) {
      const values = [...items.querySelectorAll(`[data-key="${key}"]`)].map(input=>input.value.trim()).filter(Boolean);
      const input = extensionFields.querySelector(`[data-extra="${target}"]`);
      input.readOnly = values.length > 0;
      if (values.length) { extra[target] = String(Math.round(values.reduce((sum,value)=>sum+(Number(value)||0),0)*1000)/1000); input.value = extra[target]; input.dataset.calculated = 'true'; }
      else if (input.dataset.calculated) { extra[target] = ''; input.value = ''; delete input.dataset.calculated; }
    }
  }
  return extra;
}
function renderDocumentDetails(data, layout) {
  const entries = Object.entries(bciConfig.extraFields)
    .filter(([key]) => !['currency','freight','discount','insurance'].includes(key) && String(data.extra?.[key] ?? '').trim())
    .map(([key, label]) => [label + ':', String(data.extra[key]).trim()]);
  const gap = 24;
  const width = (RIGHT - MARGIN - gap) / 2;
  const lineHeight = 18;
  for (let index = 0; index < entries.length; index += 2) {
    const cells = entries.slice(index, index + 2).map(([label,value]) => ({
      heading: layout.wrap(label, width, 13, true),
      lines: layout.wrap(value, width, 13)
    }));
    const headingHeight = Math.max(...cells.map(cell => cell.heading.length)) * lineHeight;
    const lineCount = Math.max(...cells.map(cell => cell.lines.length));
    // Paired cells always share a baseline, including when long values continue on another page.
    for (let offset = 0; offset < lineCount;) {
      layout.ensure(headingHeight + lineHeight + 12);
      const top = layout.getY();
      const count = Math.max(1, Math.min(lineCount - offset, Math.floor((CONTENT_BOTTOM - top - headingHeight - 12) / lineHeight)));
      cells.forEach((cell, column) => {
        const x = MARGIN + column * (width + gap);
        cell.heading.forEach((line, i) => layout.text(line, x, top + 14 + i * lineHeight, 13, true));
        cell.lines.slice(offset, offset + count).forEach((line, i) => layout.text(line, x, top + headingHeight + 14 + i * lineHeight, 13));
      });
      layout.setY(top + headingHeight + count * lineHeight + 12);
      offset += count;
    }
  }
}
const rowExtras = bciConfig.type === 'packing'
  ? {packages:'Packages',gross_kg:'Gross weight (kg)',net_kg:'Net weight (kg)',dimensions:'Dimensions'}
  : bciConfig.type === 'gate_pass' ? {remarks:'Item remarks'} : bciConfig.type === 'contract' ? {hs_code:'HS code'} : {hs_code:'HS code',bags:'Bags'};
function extendRow(row, values = {}) {
  for (const [key, label] of Object.entries(rowExtras)) {
    if (row.querySelector(`[data-key="${key}"]`)) continue;
    const wrapper = document.createElement('label');
    wrapper.textContent = label;
    const input = document.createElement('input');
    input.dataset.key = key;
    if (['packages','gross_kg','net_kg','bags'].includes(key)) {
      input.type = 'number'; input.min = 0; input.step = ['packages','bags'].includes(key) ? '1' : '.001';
    }
    input.maxLength = 180;
    if (key === 'hs_code') input.maxLength = 32;
    if (key === 'dimensions') input.maxLength = 128;
    input.value = values[key] ?? '';
    wrapper.append(input);
    row.querySelector('.item-fields').append(wrapper);
  }
  if (nonFinancial) {
    row.querySelector('.pharma').hidden = true;
    row.querySelector('[data-key="rate"]').required = false;
    row.querySelector('[data-key="rate"]').value = 0;
    row.querySelector('.rate-label').hidden = true;
    row.querySelector('output').hidden = true;
  }
  if (bciConfig.type === 'packing') {
    const qty = row.querySelector('[data-key="quantity"]');
    qty.required = false;
    qty.min = 0;
    qty.value = 0;
    qty.closest('label').hidden = true;
    row.querySelector('[data-key="unit"]').closest('label').hidden = true;
  }
  return row;
}
const originalAddItem = addItem;
addItem = function(values = {}) { return extendRow(originalAddItem(values), values); };
for (const key of ['intro','terms','validity','paymentTerms','deliveryTerms','prepared','signature','gst']) form.elements.namedItem(key).value = '';
if (bciConfig.saved.fields) {
  for (const [key, value] of Object.entries(bciConfig.saved.fields)) {
    const input = form.elements.namedItem(key);
    if (input && allowedCommon.has(key)) input.value = value ?? '';
  }
  items.replaceChildren();
  for (const row of bciConfig.saved.rows || []) addItem(row);
  if (!items.children.length) addItem({quantity:1,rate:0});
} else {
  form.elements.number.value = bciConfig.number;
  items.replaceChildren();
  addItem({description:'',quantity:'',unit:'',rate:''});
}
form.elements.gst.required = false;
form.elements.prepared.placeholder = 'Optional';
if (bciConfig.type === 'gate_pass') form.elements.customer.required = false;
if (nonFinancial) form.querySelector('.calc').hidden = true;
const baseQuoteData = quoteData;
quoteData = function() {
  const data = baseQuoteData();
  data.rows = data.rows.map((row, index) => {
    const element = items.children[index];
    const notes = Object.entries(rowExtras).filter(([key]) => element.querySelector(`[data-key="${key}"]`)?.value.trim())
      .map(([key, label]) => label + ': ' + element.querySelector(`[data-key="${key}"]`).value.trim());
    return {...row, description:[row.description, ...notes].join('\n')};
  });
  const extra = data.extra;
  const discount = Math.max(0, Number(extra.discount) || 0);
  const freight = Math.max(0, Number(extra.freight) || 0);
  const insurance = Math.max(0, Number(extra.insurance) || 0);
  const taxable = Math.max(0, data.subtotal - Math.round(discount*100));
  data.tax = Number((BigInt(taxable) * BigInt(Math.round(data.gst * 100)) + 5000n) / 10000n);
  data.total = taxable + data.tax + Math.round((freight+insurance)*100);
  document.getElementById('tax').textContent = formatMoney(data.tax);
  document.getElementById('total').textContent = formatMoney(data.total);
  document.querySelector('.preview-head p').textContent = 'A4 ' + bciConfig.title + ' · ' + (data.extra.currency || 'PKR');
  return data;
};
const originalFormatMoney = formatMoney;
formatMoney = function(cents) { return (documentExtras().currency || 'PKR') + ' ' + money.format(cents / 100); };
const saveButton = document.createElement('button');
saveButton.type = 'submit';
saveButton.setAttribute('form','quote');
saveButton.value = 'save';
saveButton.textContent = 'Save document';
saveButton.className = 'primary';
document.querySelector('.preview-actions').prepend(saveButton);
let saving = false;
form.addEventListener('submit', async event => {
  event.preventDefault();
  if (form.reportValidity()) await saveDocument(event.submitter?.value || 'download');
});
async function saveDocument(action = 'save') {
  if (saving) return false;
  saving = true;
  saveButton.disabled = true;
  document.querySelector('main').inert = true;
  status.textContent = 'Saving document...';
  try {
    await logo.decode();
    const canvases = refreshPreview();
    const fields = Object.fromEntries([...form.elements].filter(input => input.name && !input.disabled).map(input => [input.name, input.value.trim()]));
    const rows = [...items.children].map(row => Object.fromEntries([...row.querySelectorAll('[data-key]')].filter(input=>bciConfig.rowFields.includes(input.dataset.key)).map(input => [input.dataset.key,input.value.trim()])));
    const payload = {fields,rows,extra:documentExtras()};
    const pdf = await makePdf(canvases);
    const body = new FormData();
    body.set('_csrf', bciConfig.csrf);
    body.set('type',bciConfig.type);
    body.set('set_id',bciConfig.setId);
    body.set('payload',JSON.stringify(payload));
    body.set('pdf',pdf,'document.pdf');
    const response = await fetch(bciConfig.saveUrl,{method:'POST',body});
    const result = await response.json();
    if (!response.ok || !result.ok) throw new Error(result.message || 'Save failed.');
    bciConfig.setId = result.setId;
    bciConfig.saved = payload;
    history.replaceState(null,'',bciConfig.editorUrl + '?set_id=' + result.setId);
    if (window.parent !== window) window.parent.history.replaceState(null,'',bciConfig.createUrl + '?set_id=' + result.setId);
    status.textContent = 'Document saved. Preview and PDF saved together.';
    if (action !== 'save') {
      const safeNumber = fields.number.replace(/[^\p{L}\p{N}_-]+/gu, '-');
      const file = new File([pdf], bciConfig.title + '-' + safeNumber + '.pdf', {type:'application/pdf'});
      if (action === 'share' && supportsFileShare(file)) await navigator.share({files:[file],title:bciConfig.title});
      else saveOrOpen(file, action === 'open');
    }
    return true;
  } catch(error) { status.textContent = error.message || 'Could not save the document.'; return false; }
  finally { saving = false; saveButton.disabled = false; document.querySelector('main').inert = false; }
}
