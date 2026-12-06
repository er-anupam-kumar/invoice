@extends('layouts.app')
@section('title','Create invoice')
@section('content')
<form method="POST" action="{{ route('business.invoices.store') }}">
    @csrf
    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Invoice details</div>
        <div class="card-body row g-3">
            <div class="col-md-4">
                <label class="form-label">Customer</label>
                <select name="customer_id" class="form-select" required>
                    <option value="">Select customer</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Invoice type</label>
                <select name="invoice_type" class="form-select">
                    @foreach(['tax_invoice' => 'GST Tax Invoice', 'non_gst' => 'Non-GST Invoice', 'bill_of_supply' => 'Bill of Supply', 'quotation' => 'Quotation', 'proforma' => 'Proforma Invoice', 'credit_note' => 'Credit Note', 'debit_note' => 'Debit Note', 'delivery_challan' => 'Delivery Challan'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('invoice_type', 'tax_invoice') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><label class="form-label">Invoice date</label><input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', date('Y-m-d')) }}" required></div>
            <div class="col-md-2"><label class="form-label">Due date</label><input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}"></div>
            <div class="col-md-2"><label class="form-label">Place of supply code</label><input name="place_of_supply_state_code" maxlength="2" class="form-control" value="{{ old('place_of_supply_state_code', request()->attributes->get('business')->state_code) }}" required></div>
            <div class="col-md-3"><label class="form-label">PO / reference number</label><input name="reference_number" class="form-control" value="{{ old('reference_number') }}"></div>
            <div class="col-md-3"><label class="form-label">PO date</label><input type="date" name="purchase_order_date" class="form-control" value="{{ old('purchase_order_date') }}"></div>
            <div class="col-md-6"><label class="form-label">Dispatch from (consignor)</label><input name="dispatch_from" class="form-control" value="{{ old('dispatch_from') }}"></div>
            <div class="col-md-3"><label class="form-label">Date of supply</label><input type="date" name="date_of_supply" class="form-control" value="{{ old('date_of_supply') }}"></div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between">
            <span>Items</span>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItem()">Add item</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table align-middle" id="items">
                <thead><tr><th>Product / Variant</th><th>Description</th><th>HSN/SAC</th><th>Qty</th><th>Unit</th><th>Rate</th><th>Discount</th><th>GST %</th><th></th></tr></thead>
                <tbody>
                    @foreach(old('items', [[]]) as $index => $item)
                        @php
                            $selectedProduct = $products->firstWhere('id', (int) ($item['product_id'] ?? 0));
                            $selectedVariantId = (string) ($item['variant_id'] ?? '');
                        @endphp
                        <tr>
                            <td style="min-width:190px">
                                <select name="items[{{ $index }}][product_id]" class="form-select" data-role="product">
                                    <option value="">Custom item</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" @selected((int) ($item['product_id'] ?? 0) === $product->id)>{{ $product->name }}</option>
                                    @endforeach
                                </select>
                                <select name="items[{{ $index }}][variant_id]" class="form-select mt-1" data-role="variant" data-selected="{{ $selectedVariantId }}" hidden>
                                    <option value="">Select variant</option>
                                    @if($selectedProduct)
                                        @foreach($selectedProduct->variants as $variant)
                                            <option value="{{ $variant->id }}" @selected($selectedVariantId === (string) $variant->id)>{{ $variant->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </td>
                            <td><input name="items[{{ $index }}][description]" class="form-control" value="{{ $item['description'] ?? '' }}" required></td>
                            <td><input name="items[{{ $index }}][hsn_sac]" class="form-control" list="hsn-suggestions" value="{{ $item['hsn_sac'] ?? '' }}"></td>
                            <td><input type="number" step="0.001" name="items[{{ $index }}][quantity]" class="form-control" value="{{ $item['quantity'] ?? 1 }}" required></td>
                            <td><input name="items[{{ $index }}][unit]" class="form-control" value="{{ $item['unit'] ?? 'pcs' }}" required></td>
                            <td><input type="number" step="0.01" name="items[{{ $index }}][rate]" class="form-control" value="{{ $item['rate'] ?? '' }}" required></td>
                            <td><input type="number" step="0.01" name="items[{{ $index }}][discount]" class="form-control" value="{{ $item['discount'] ?? 0 }}"></td>
                            <td><input type="number" step="0.01" name="items[{{ $index }}][gst_rate]" class="form-control" value="{{ $item['gst_rate'] ?? 18 }}" required></td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeItem(this)" aria-label="Remove item">&times;</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <datalist id="hsn-suggestions">
                @foreach($hsnSuggestions as $hsn)
                    <option value="{{ $hsn }}"></option>
                @endforeach
            </datalist>
        </div>
    </div>

    <div class="card mb-3 border-primary-subtle">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
            <span>Estimated invoice total</span>
            <span class="badge text-bg-light text-primary" id="tax-treatment">Enter items to calculate</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-6 col-md"><div class="small text-secondary">Subtotal</div><div class="fw-semibold" id="estimate-subtotal">₹ 0.00</div></div>
                <div class="col-6 col-md"><div class="small text-secondary">Discount</div><div class="fw-semibold" id="estimate-discount">₹ 0.00</div></div>
                <div class="col-6 col-md"><div class="small text-secondary">Taxable value</div><div class="fw-semibold" id="estimate-taxable">₹ 0.00</div></div>
                <div class="col-6 col-md" id="estimate-cgst-wrap"><div class="small text-secondary">CGST</div><div class="fw-semibold" id="estimate-cgst">₹ 0.00</div></div>
                <div class="col-6 col-md" id="estimate-sgst-wrap"><div class="small text-secondary">SGST</div><div class="fw-semibold" id="estimate-sgst">₹ 0.00</div></div>
                <div class="col-6 col-md d-none" id="estimate-igst-wrap"><div class="small text-secondary">IGST</div><div class="fw-semibold" id="estimate-igst">₹ 0.00</div></div>
                <div class="col-12 col-md-auto ms-md-auto"><div class="small text-secondary">Grand total (tentative)</div><div class="fs-4 fw-bold text-primary" id="estimate-grand-total" aria-live="polite">₹ 0.00</div></div>
            </div>
            <div class="small text-secondary mt-2">Estimate updates as you enter items. Final tax and totals are recalculated by the server when saved.</div>
        </div>
    </div>

    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <button class="btn btn-primary px-4">Create invoice</button>
</form>
<script>
let itemIndex = {{ count(old('items', [[]])) }};
const productCatalog = @js($productCatalog);
const productsById = Object.fromEntries(productCatalog.map((product) => [String(product.id), product]));
const businessStateCode = String(@js(request()->attributes->get('business')->state_code || ''));
const currencyFormatter = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });

function field(row, name) {
    return row.querySelector(`[name$="[${name}]"]`);
}

function updateProductRow(row, applyDefault) {
    const productId = row.querySelector('[data-role="product"]').value;
    const product = productsById[productId];
    const variantSelect = row.querySelector('[data-role="variant"]');
    const selectedVariantId = variantSelect.dataset.selected || '';

    variantSelect.innerHTML = '<option value="">Select variant</option>';
    if (!product) {
        variantSelect.hidden = true;
        variantSelect.required = false;
        variantSelect.dataset.selected = '';
        return;
    }

    product.variants.forEach((variant) => {
        const option = document.createElement('option');
        option.value = variant.id;
        option.textContent = variant.name;
        option.selected = String(variant.id) === selectedVariantId;
        variantSelect.appendChild(option);
    });

    variantSelect.hidden = product.variants.length === 0;
    variantSelect.required = product.variants.length > 0;

    if (applyDefault) {
        field(row, 'description').value = product.name;
        field(row, 'hsn_sac').value = product.hsn_sac || '';
        if (product.variants.length === 0) {
            field(row, 'unit').value = product.unit;
            field(row, 'rate').value = product.selling_price;
            field(row, 'gst_rate').value = product.gst_rate;
        }
    }

    if (variantSelect.value) {
        applyVariant(row, applyDefault);
    } else if (applyDefault && product.variants.length > 0) {
        field(row, 'unit').value = '';
        field(row, 'rate').value = '';
        field(row, 'gst_rate').value = '';
    }
}

function applyVariant(row, applyDefault) {
    const product = productsById[row.querySelector('[data-role="product"]').value];
    const variantId = row.querySelector('[data-role="variant"]').value;
    const variant = product?.variants.find((item) => String(item.id) === variantId);
    if (!variant) return;

    field(row, 'description').value = `${product.name} - ${variant.name}`;
    field(row, 'hsn_sac').value = product.hsn_sac || '';
    if (applyDefault) {
        field(row, 'unit').value = variant.unit;
        field(row, 'rate').value = variant.selling_price;
        field(row, 'gst_rate').value = variant.gst_rate ?? product.gst_rate;
    }
}

function updateEstimate() {
    let subtotal = 0;
    let discount = 0;
    let taxableValue = 0;
    let cgst = 0;
    let sgst = 0;
    let igst = 0;
    const placeOfSupply = String(document.querySelector('[name="place_of_supply_state_code"]').value || '');
    const taxJurisdictionKnown = businessStateCode !== '' && placeOfSupply !== '';
    const interState = taxJurisdictionKnown && businessStateCode !== placeOfSupply;

    document.querySelectorAll('#items tbody tr').forEach((row) => {
        const quantity = Math.max(0, Number(field(row, 'quantity').value) || 0);
        const rate = Math.max(0, Number(field(row, 'rate').value) || 0);
        const itemDiscount = Math.max(0, Number(field(row, 'discount').value) || 0);
        const gstRate = Math.max(0, Number(field(row, 'gst_rate').value) || 0);
        const lineSubtotal = quantity * rate;
        const taxable = Math.max(0, lineSubtotal - itemDiscount);
        const tax = taxable * gstRate / 100;

        subtotal += lineSubtotal;
        discount += itemDiscount;
        taxableValue += taxable;
        if (!taxJurisdictionKnown) {
            return;
        }
        if (interState) {
            igst += tax;
        } else {
            cgst += tax / 2;
            sgst += tax / 2;
        }
    });

    const grandTotal = Math.round((taxableValue + cgst + sgst + igst) * 100) / 100;
    const updateAmount = (id, value) => {
        document.getElementById(id).textContent = currencyFormatter.format(value);
    };

    updateAmount('estimate-subtotal', subtotal);
    updateAmount('estimate-discount', discount);
    updateAmount('estimate-taxable', taxableValue);
    updateAmount('estimate-cgst', cgst);
    updateAmount('estimate-sgst', sgst);
    updateAmount('estimate-igst', igst);
    updateAmount('estimate-grand-total', grandTotal);

    document.getElementById('estimate-cgst-wrap').classList.toggle('d-none', interState || !taxJurisdictionKnown);
    document.getElementById('estimate-sgst-wrap').classList.toggle('d-none', interState || !taxJurisdictionKnown);
    document.getElementById('estimate-igst-wrap').classList.toggle('d-none', !interState);
    document.getElementById('tax-treatment').textContent = !businessStateCode
        ? 'Set business state code'
        : (!placeOfSupply
            ? 'Enter place of supply'
            : (interState ? 'Inter-state · IGST' : 'Intra-state · CGST + SGST'));
}

document.querySelector('#items tbody').addEventListener('change', (event) => {
    const row = event.target.closest('tr');
    if (event.target.matches('[data-role="product"]')) {
        row.querySelector('[data-role="variant"]').dataset.selected = '';
        updateProductRow(row, true);
    } else if (event.target.matches('[data-role="variant"]')) {
        row.querySelector('[data-role="variant"]').dataset.selected = event.target.value;
        applyVariant(row, true);
    }
});

document.querySelector('#items tbody').addEventListener('input', updateEstimate);
document.querySelector('#items tbody').addEventListener('change', updateEstimate);
document.querySelector('[name="place_of_supply_state_code"]').addEventListener('input', updateEstimate);
document.querySelectorAll('#items tbody tr').forEach((row) => updateProductRow(row, false));
updateEstimate();

function addItem() {
    const tbody = document.querySelector('#items tbody');
    const row = tbody.querySelector('tr').cloneNode(true);
    row.querySelectorAll('input, select').forEach((element) => {
        element.name = element.name.replace(/items\[\d+\]/, `items[${itemIndex}]`);
        if (element.matches('[data-role="variant"]')) {
            element.innerHTML = '<option value="">Select variant</option>';
            element.hidden = true;
            element.required = false;
            element.dataset.selected = '';
            return;
        }
        if (element.tagName === 'SELECT') {
            element.selectedIndex = 0;
        } else if (element.type === 'number') {
            element.value = element.name.includes('[quantity]') ? '1' : (element.name.includes('[discount]') ? '0' : '');
        } else {
            element.value = '';
        }
    });
    tbody.appendChild(row);
    itemIndex++;
    updateEstimate();
}

function removeItem(button) {
    const rows = document.querySelectorAll('#items tbody tr');
    if (rows.length === 1) {
        rows[0].querySelectorAll('input').forEach((input) => {
            input.value = input.name.includes('[quantity]') ? '1' : '';
        });
        rows[0].querySelectorAll('select').forEach((select) => { select.selectedIndex = 0; });
        updateProductRow(rows[0], false);
        updateEstimate();
        return;
    }
    button.closest('tr').remove();
    updateEstimate();
}
</script>
@endsection
