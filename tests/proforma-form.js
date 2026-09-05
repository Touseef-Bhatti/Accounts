// Run: node tests/proforma-form.js
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const handlers = {};
const input = (value = '') => ({ value: String(value), dataset: {}, disabled: false, focus() {} });
const fields = {
  'pi[subtotal]': input(), 'pi[freight]': input(50), 'pi[discount]': input(100),
  'pi[gst_rate]': input(18), 'pi[gst_amount]': input(), 'pi[total]': input(),
};
function row(description, qty, price, amount = '', unit = 'MT', bags = '') {
  const inputs = {
    '[name$="[description]"]': input(description),
    '[name$="[unit]"]': input(unit),
    '[name$="[bags]"]': input(bags),
    '.qty': input(qty),
    '.price': input(price),
    '.amount': input(amount),
  };
  const result = { querySelector: selector => inputs[selector] };
  inputs['.amount'].closest = () => result;
  return result;
}
const rows = [row('Product A', '', 500, 20000, '25KG Bag', 40), row('Product B', 1, 100, 80), row('No Qty', '', 900), row('', 1, 900)];
const table = { dataset: { type: 'proforma' }, querySelectorAll: () => rows, addEventListener() {} };
const shippingInput = input('Pakistan');
shippingInput.disabled = true;
const panel = { hidden: true, querySelectorAll: () => [shippingInput], querySelector: () => shippingInput };
const addButton = { hidden: false, dataset: { field: 'country_origin' }, setAttribute(name, value) { this[name] = value; }, focus() {} };
let addedRow = '';
const body = { insertAdjacentHTML: (_, html) => { addedRow = html; } };
const document = {
  readyState: 'complete',
  addEventListener: (event, handler) => (handlers[event] ??= []).push(handler),
  querySelector(selector) {
    if (selector === '.line-items') return table;
    if (selector === '.line-items[data-type="proforma"] tbody') return body;
    if (selector.startsWith('.toggle-shipping')) return addButton;
    const match = selector.match(/^input\[name="(.*)"\]$/);
    return match ? fields[match[1]] : null;
  },
  querySelectorAll(selector) {
    if (selector === '.line-items') return [table];
    if (selector === '.line-items[data-type="proforma"] .amount') return rows.map(row => row.querySelector('.amount'));
    return [];
  },
  getElementById(id) {
    return { pi_subtotal: fields['pi[subtotal]'], pi_total: fields['pi[total]'], pi_gst_amount: fields['pi[gst_amount]'], pi_shipping_country_origin: panel }[id] ?? null;
  },
};
vm.runInNewContext(fs.readFileSync('assets/js/app.js', 'utf8'), { document });
assert.equal(fields['pi[subtotal]'].value, '20080.00');
assert.equal(fields['pi[gst_amount]'].value, '3596.40');
assert.equal(fields['pi[total]'].value, '23626.40');
assert.equal(rows[0].querySelector('.amount').dataset.manual, undefined);
assert.equal(rows[1].querySelector('.amount').dataset.manual, '1');

function change(field, value) {
  field.value = String(value);
  const event = { target: { matches: selector => selector.includes('pi[discount]') } };
  handlers.input.forEach(handler => handler(event));
}
rows[0].querySelector('.qty').value = '3';
rows[0].querySelector('[name$="[bags]"]').value = '41';
change(fields['pi[discount]'], 100);
assert.equal(fields['pi[total]'].value, '24216.40');
assert.equal(rows[1].querySelector('.amount').value, '80');
change(fields['pi[discount]'], 2000);
assert.equal(fields['pi[gst_amount]'].value, '3344.40');
assert.equal(fields['pi[total]'].value, '21974.40');
rows[2].querySelector('.qty').value = '2';
change(fields['pi[discount]'], 2000);
assert.equal(rows[2].querySelector('.amount').value, '1800.00');
console.log('PASS: live totals, GST, blank rows, 25KG Bag basis, skipped missing quantities, saved manual amounts and discount bounds');

const click = { target: { closest: () => addButton, classList: { contains: () => false } } };
handlers.click.forEach(handler => handler(click));
assert.equal(panel.hidden, false);
assert.equal(shippingInput.disabled, false);
assert.equal(addButton.hidden, true);
assert.equal(addButton['aria-expanded'], 'true');
handlers.click.forEach(handler => handler(click));
assert.equal(panel.hidden, true);
assert.equal(shippingInput.disabled, true);
assert.equal(addButton.hidden, false);
assert.equal(addButton['aria-expanded'], 'false');
console.log('PASS: shipping add/remove buttons enable and disable submission');
handlers.click.forEach(handler => handler({ target: {
  closest: () => null, dataset: { target: 'proforma' }, classList: { contains: cls => cls === 'add-line' },
} }));
assert.match(addedRow, /lines_proforma\[\]\[bags\]/);
assert.match(addedRow, /lines_proforma\[\]\[quantity\]/);
assert.match(addedRow, /25KG Bag/);
console.log('PASS: added rows include separate BAGs, quantity inputs and 25KG Bag unit');
