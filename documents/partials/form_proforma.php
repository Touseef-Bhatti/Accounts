    <?php /** @var array $p @var array $prefill @var array $linesP @var string $refNo */ ?>

<?php $formTitle = ($docType ?? '') === 'draft' ? 'Draft Invoice' : 'Proforma Invoice'; ?>

<div class="card doc-section shadow-sm mb-4">

    <div class="card-header"><?= e($formTitle) ?></div>

    <div class="card-body">

        <div class="row g-3">

            <div class="col-md-4">

                <label class="form-label">Invoice No.</label>

                <input name="pi[invoice_no]" class="form-control suggest" data-field="pi_invoice_no" value="<?= e(v($p,'invoice_no', $refNo)) ?>" required>

            </div>

            <div class="col-md-4">

                <label class="form-label">Date</label>

                <input type="text" name="pi[invoice_date]" class="form-control date-picker" placeholder="DD-MM-YYYY" value="<?= e(format_date(v($p,'invoice_date', v($prefill,'invoice_date')))) ?>" required>

            </div>

            <div class="col-md-4">

                <label class="form-label">Validity</label>

                <input type="text" name="pi[validity_date]" class="form-control date-picker" placeholder="DD-MM-YYYY" value="<?= e(format_date(v($p,'validity_date'))) ?>">

            </div>

            <input type="hidden" name="pi[exporter_name]" value="<?= e(v($p,'exporter_name', v($prefill,'exporter_name'))) ?>">

            <div class="col-md-6">

                <label class="form-label">Currency</label>

                <select name="pi[currency]" class="form-select">

                    <?php foreach (['USD','EUR','GBP','AED','SAR','PKR'] as $cur): ?>

                    <option <?= v($p,'currency', v($prefill,'currency')) === $cur ? 'selected' : '' ?>><?= $cur ?></option>

                    <?php endforeach; ?>

                </select>

            </div>

            <input type="hidden" name="pi[exporter_address]" value="<?= e(v($p,'exporter_address', v($prefill,'exporter_address'))) ?>">

            <div class="col-md-6"><label class="form-label">Buyer</label>
                <input name="pi[buyer_name]" class="form-control suggest" data-field="buyer_name" value="<?= e(v($p,'buyer_name')) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Concern Person</label>
                <input name="pi[consignee_name]" class="form-control suggest" data-field="consignee_name" value="<?= e(v($p,'consignee_name')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Buyer TEL</label>
                <input name="pi[buyer_tel]" class="form-control" value="<?= e(v($p,'buyer_tel')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Buyer FAX</label>
                <input name="pi[buyer_fax]" class="form-control" value="<?= e(v($p,'buyer_fax')) ?>"></div>
            <div class="col-12"><label class="form-label">Buyer Address</label>
                <textarea name="pi[buyer_address]" class="form-control suggest" data-field="buyer_address" rows="2"><?= e(v($p,'buyer_address')) ?></textarea></div>
            <div class="col-12"><label class="form-label">Notify Party</label>
                <textarea name="pi[notify_party]" class="form-control suggest" data-field="notify_party" rows="2"><?= e(v($p,'notify_party')) ?></textarea></div>
            <div class="col-12">
                <label class="form-label">Optional Shipping Details</label>
                <div class="d-flex flex-wrap gap-2">
                <?php $shippingFields = ['country_origin' => 'Origin', 'country_destination' => 'Destination', 'port_loading' => 'Port Loading', 'port_discharge' => 'Port Discharge', 'incoterms' => 'Incoterms']; ?>
                <?php foreach ($shippingFields as $field => $label): $selected = trim((string) v($p, $field)) !== ''; ?>
                    <button type="button" class="btn btn-sm btn-outline-primary toggle-shipping" data-field="<?= e($field) ?>" aria-controls="pi_shipping_<?= e($field) ?>" aria-expanded="<?= $selected ? 'true' : 'false' ?>" <?= $selected ? 'hidden' : '' ?>>+ Add <?= e($label) ?></button>
                <?php endforeach; ?>
                </div>
            </div>
            <?php foreach ($shippingFields as $field => $label): $selected = trim((string) v($p, $field)) !== ''; ?>
            <div class="col-md-4" id="pi_shipping_<?= e($field) ?>" <?= $selected ? '' : 'hidden' ?>>
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label" for="pi_<?= e($field) ?>"><?= e($label) ?></label>
                    <button type="button" class="btn btn-sm btn-link toggle-shipping" data-field="<?= e($field) ?>" aria-label="Remove <?= e($label) ?>">Remove</button>
                </div>
                <input id="pi_<?= e($field) ?>" name="pi[<?= e($field) ?>]" class="form-control suggest" data-field="<?= e($field) ?>" value="<?= e(v($p, $field)) ?>" <?= $selected ? '' : 'disabled' ?>>
            </div>
            <?php endforeach; ?>
            <div class="col-12"><label class="form-label">Payment Terms</label>
                <textarea name="pi[payment_terms]" class="form-control suggest" data-field="payment_terms" rows="3"><?= e(v($p,'payment_terms', v($prefill,'payment_terms', '100% irrevocable L/C at sight'))) ?></textarea></div>

            <div class="col-12"><label class="form-label">Shipping Marks</label>

                <textarea name="pi[shipping_marks]" class="form-control" rows="2"><?= e(v($p,'shipping_marks')) ?></textarea></div>

        </div>



        <h6 class="mt-4">Line Items</h6>

        <div class="table-responsive line-items-wrap">

            <table class="table table-sm line-items" data-type="proforma">

                <thead><tr><th>Description</th><th>HS Code</th><th>BAGs</th><th>Qty</th><th class="unit-cell">Unit</th><th>Unit Price</th><th>Amount</th><th></th></tr></thead>

                <tbody>

                <?php foreach ($linesP as $row): ?>

                <tr>

                    <td><input name="lines_proforma[][description]" class="form-control form-control-sm suggest" data-field="line_description" value="<?= e($row['description'] ?? '') ?>"></td>

                    <td><input name="lines_proforma[][hs_code]" class="form-control form-control-sm suggest" data-field="line_hs_code" value="<?= e($row['hs_code'] ?? '') ?>"></td>

                    <td><input name="lines_proforma[][bags]" type="number" min="0" step="1" class="form-control form-control-sm" aria-label="BAGs" value="<?= e($row['bags'] ?? '') ?>"></td>
                    <td><input name="lines_proforma[][quantity]" type="number" step="0.001" class="form-control form-control-sm qty" value="<?= e($row['quantity'] ?? '') ?>"></td>

                    <td class="unit-cell">
                        <select name="lines_proforma[][unit]" class="form-select form-select-sm">
                            <option value="MT" <?= ($row['unit'] ?? 'MT') === 'MT' ? 'selected' : '' ?>>MT</option>
                            <option value="KG" <?= ($row['unit'] ?? 'MT') === 'KG' ? 'selected' : '' ?>>KG</option>
                            <option value="25KG Bag" <?= ($row['unit'] ?? 'MT') === '25KG Bag' ? 'selected' : '' ?>>25KG Bag</option>
                        </select>
                    </td>

                    <td><input name="lines_proforma[][unit_price]" type="number" step="0.0001" class="form-control form-control-sm price" value="<?= e($row['unit_price'] ?? '') ?>"></td>

                    <td><input name="lines_proforma[][amount]" type="number" step="0.01" class="form-control form-control-sm amount" value="<?= e($row['amount'] ?? '') ?>"></td>

                    <td><button type="button" class="btn btn-sm btn-outline-danger rm-row">×</button></td>

                </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <button type="button" class="btn btn-sm btn-outline-primary add-line" data-target="proforma">+ Add Row</button>



        <div class="row g-3 mt-3">

            <div class="col-md-3"><label class="form-label">Subtotal</label><input name="pi[subtotal]" id="pi_subtotal" class="form-control total-field" readonly value="<?= e(v($p,'subtotal','0')) ?>"></div>

            <div class="col-12">
                <label class="form-label">Optional Amount Adjustments</label>
                <div class="d-flex flex-wrap gap-2">
                    <?php
                    $amountFields = [
                        'freight' => ['label' => 'Freight', 'value' => v($p, 'freight', '0')],
                        'discount' => ['label' => 'Discount', 'value' => v($p, 'discount', '0')],
                        'gst' => ['label' => 'GST', 'value' => v($p, 'gst_rate', '0')],
                    ];
                    ?>
                    <?php foreach ($amountFields as $field => $meta): $selected = (float) str_replace(',', '', (string) $meta['value']) > 0; ?>
                    <button type="button" class="btn btn-sm btn-outline-primary toggle-amount" data-field="<?= e($field) ?>" aria-controls="pi_amount_<?= e($field) ?>" aria-expanded="<?= $selected ? 'true' : 'false' ?>" <?= $selected ? 'hidden' : '' ?>>+ Add <?= e($meta['label']) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php $freightSelected = (float) str_replace(',', '', (string) v($p, 'freight', '0')) > 0; ?>
            <div class="col-md-3" id="pi_amount_freight" <?= $freightSelected ? '' : 'hidden' ?>>
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label" for="pi_freight">Freight</label>
                    <button type="button" class="btn btn-sm btn-link toggle-amount" data-field="freight" aria-label="Remove Freight">Remove</button>
                </div>
                <input id="pi_freight" name="pi[freight]" type="number" step="0.01" class="form-control" value="<?= e(v($p,'freight','0')) ?>" <?= $freightSelected ? '' : 'disabled' ?>>
            </div>

            <?php $discountSelected = (float) str_replace(',', '', (string) v($p, 'discount', '0')) > 0; ?>
            <div class="col-md-3" id="pi_amount_discount" <?= $discountSelected ? '' : 'hidden' ?>>
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label" for="pi_discount">Discount</label>
                    <button type="button" class="btn btn-sm btn-link toggle-amount" data-field="discount" aria-label="Remove Discount">Remove</button>
                </div>
                <input id="pi_discount" type="number" min="0" step="0.01" name="pi[discount]" class="form-control" value="<?= e(v($p,'discount','0')) ?>" <?= $discountSelected ? '' : 'disabled' ?>>
            </div>

            <?php $gstSelected = (float) str_replace(',', '', (string) v($p, 'gst_rate', '0')) > 0; ?>
            <div class="col-md-6" id="pi_amount_gst" <?= $gstSelected ? '' : 'hidden' ?>>
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label" for="pi_gst_rate">GST</label>
                    <button type="button" class="btn btn-sm btn-link toggle-amount" data-field="gst" aria-label="Remove GST">Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <input id="pi_gst_rate" type="number" min="0" max="100" step="0.01" name="pi[gst_rate]" class="form-control" value="<?= e(v($p,'gst_rate','0')) ?>" <?= $gstSelected ? '' : 'disabled' ?>>
                        <div class="form-text">Applied to subtotal after discount.</div>
                    </div>
                    <div class="col-md-6">
                        <input name="pi[gst_amount]" id="pi_gst_amount" class="form-control" readonly value="<?= e(v($p,'gst_amount','0')) ?>" <?= $gstSelected ? '' : 'disabled' ?>>
                    </div>
                </div>
            </div>

            <div class="col-md-3"><label class="form-label">Grand Total</label><input name="pi[total]" id="pi_total" class="form-control" readonly value="<?= e(v($p,'total','0')) ?>"></div>

            <div class="col-12"><label class="form-label">Bank Details</label>

                <textarea name="pi[bank_details]" class="form-control" rows="3"><?= e(v($p,'bank_details', v($prefill,'bank_details'))) ?></textarea></div>

            <div class="col-12"><label class="form-label">Remarks</label>

                <textarea name="pi[remarks]" class="form-control" rows="2"><?= e(v($p,'remarks')) ?></textarea></div>

        </div>

    </div>

</div>

