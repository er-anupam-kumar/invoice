@extends('layouts.app')
@section('title', isset($invoice) ? 'Edit invoice' : 'Create invoice')
@push('styles')
<style>
    @media (min-width: 992px) {
        .invoice-page { height: calc(100vh - 112px); overflow: hidden; }
        .invoice-page > form { display: flex; flex-direction: column; height: 100%; gap: .5rem; }
        .invoice-page .card { margin-bottom: 0 !important; border-radius: .65rem; }
        .invoice-page .card-header { padding: .5rem .75rem; }
        .invoice-page .card-body { padding: .65rem .75rem; }
        .invoice-page .form-label { margin-bottom: .2rem; font-size: .82rem; }
        .invoice-page .invoice-details-grid { --bs-gutter-y: .45rem; }
        .invoice-page .invoice-table-wrap { min-height: 0; overflow: auto; }
        .invoice-page .invoice-items-card { display: flex; flex: 1 1 auto; flex-direction: column; min-height: 25vh; }
        .invoice-page .invoice-items-card .card-body { flex: 1 1 auto; overflow: auto; }
        .invoice-page #items { min-width: 1050px; margin-bottom: .5rem; }
        .invoice-page #items th, .invoice-page #items td { padding: .2rem; line-height: 1.1; }
        .invoice-page #items td { vertical-align: top; }
        .invoice-page #items .form-control, .invoice-page #items .form-select { height: 1.9rem; min-height: 1.9rem; padding: .15rem .4rem; font-size: .78rem; line-height: 1.1; }
        .invoice-page #items [data-role="product-suggestions"], .invoice-page #items [data-role="variant"] { margin-top: .15rem !important; }
        .invoice-page .invoice-estimate-card .card-body { padding: .45rem .75rem; }
        .invoice-page .invoice-footer-body { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
        .invoice-page .invoice-estimate-grid { display: flex; flex: 1 1 auto; flex-wrap: nowrap; align-items: center; gap: .75rem; min-width: 0; }
        .invoice-page .invoice-estimate-grid > .estimate-line { flex: 1 1 0; min-width: 70px; max-width: none; padding: 0; }
        .invoice-page .invoice-estimate-grid > .estimate-grand-total { flex: 0 0 auto; min-width: 130px; margin: 0 !important; padding: 0; border: 0; }
        .invoice-page .invoice-actions { flex: 0 0 auto; }
    }
    .invoice-customer-label { gap: .5rem; }
    .invoice-customer-actions { flex-wrap: wrap; }
    .invoice-items-card { min-height: 25vh; }
    .invoice-page #items .save-product-option { display: flex; align-items: center; gap: .2rem; margin: .15rem 0 0 !important; padding: 0; line-height: 1; }
    .invoice-page #items .save-product-option[hidden] { display: none !important; }
    .invoice-page #items .save-product-option .form-check-input { float: none; width: .7rem; height: .7rem; margin: 0; }
    .invoice-page #items .save-product-label { margin: 0; font-size: .58rem; line-height: 1; white-space: nowrap; }
    .autocomplete-suggestions {
        max-height: 15rem;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: .375rem;
        background: #fff;
        box-shadow: 0 .25rem .75rem rgba(0, 0, 0, .08);
    }
    .autocomplete-option {
        display: block;
        width: 100%;
        padding: .5rem .75rem;
        border: 0;
        border-bottom: 1px solid #f1f3f5;
        background: #fff;
        text-align: left;
    }
    .autocomplete-option:last-child { border-bottom: 0; }
    .autocomplete-option:hover,
    .autocomplete-option[aria-selected="true"] {
        background: #f1f5f9;
    }
    @media (max-width: 991.98px) {
        .invoice-footer-body { flex-direction: column; align-items: stretch; }
        .invoice-estimate-grid { display: flex; flex-wrap: wrap; }
        .invoice-table-wrap { overflow: visible !important; }
        #items { display: block; width: 100%; }
        #items thead { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        #items tbody { display: block; width: 100%; }
        #items tbody tr { display: block; padding: .75rem; margin-bottom: .875rem; border: 1px solid #dee2e6; border-radius: .75rem; background: #fff; }
        #items tbody td { display: grid; grid-template-columns: minmax(5.5rem, .75fr) minmax(0, 1.7fr); gap: .5rem; align-items: start; border: 0; padding: .4rem 0; min-width: 0 !important; }
        #items tbody td::before { content: attr(data-label); padding-top: .45rem; color: #6b7280; font-size: .75rem; font-weight: 600; }
        #items tbody td:first-child { display: block; }
        #items tbody td:first-child::before { display: block; padding: 0 0 .4rem; }
        #items tbody td:first-child select { width: 100%; }
        #items tbody td:last-child { display: flex; justify-content: space-between; align-items: center; margin-top: .4rem; padding-top: .65rem; border-top: 1px solid #e5e7eb; }
        #items tbody td:last-child::before { padding: 0; }
        .invoice-estimate-grid > .estimate-line { flex: 0 0 33.3333%; max-width: 33.3333%; }
        .invoice-estimate-grid > .estimate-grand-total { flex: 0 0 100%; max-width: 100%; margin-left: 0 !important; padding-top: .75rem; border-top: 1px solid #e5e7eb; }
    }
    @media (max-width: 575.98px) {
        .invoice-customer-label { align-items: flex-start !important; flex-direction: column; }
        .invoice-estimate-grid > .estimate-line { flex: 0 0 50%; max-width: 50%; }
        .invoice-submit { width: 100%; }
    }
</style>
@endpush
@section('content')
@php
    $invoice = $invoice ?? null;
    $editingInvoice = $invoice !== null;
    $newCustomerEnabled = ! $editingInvoice && old('new_customer_enabled') === '1';
    $selectedCustomerData = $selectedCustomer ? [
        'id' => $selectedCustomer->id,
        'name' => $selectedCustomer->name,
        'phone' => $selectedCustomer->phone,
    ] : null;
    $invoiceItems = old('items', $invoice?->items->map(fn ($item) => [
        'product_id' => $item->product_id,
        'variant_id' => $item->variant_id,
        'description' => $item->description,
        'hsn_sac' => $item->hsn_sac,
        'quantity' => $item->quantity,
        'unit' => $item->unit,
        'rate' => $item->rate,
        'discount' => $item->discount,
        'gst_rate' => $item->gst_rate,
    ])->all() ?? [[]]);
@endphp
<div class="invoice-page">
<form method="POST" action="{{ $editingInvoice ? route('business.invoices.update', $invoice) : route('business.invoices.store') }}">
    @csrf
    @if($editingInvoice) @method('PUT') @endif
    <div class="card mb-3 invoice-details-card">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
            <span>Invoice details</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#additional-invoice-details" aria-expanded="false" aria-controls="additional-invoice-details">
                Additional details <i class="bi bi-chevron-down ms-1" aria-hidden="true"></i>
            </button>
        </div>
        <div class="card-body row g-3 invoice-details-grid">
            <div class="col-12 col-sm-12 col-lg-4">
                <label class="form-label d-flex justify-content-between invoice-customer-label">
                    <span>Customer</span>
                    <span class="d-flex gap-2 invoice-customer-actions">
                        <button type="button" class="btn btn-link btn-sm p-0" id="toggle-new-customer" {{ $editingInvoice ? 'hidden' : '' }}>
                            {{ $newCustomerEnabled ? 'Choose existing customer' : 'Add new customer' }}
                        </button>
                    </span>
                </label>
                <input type="hidden" name="new_customer_enabled" id="new-customer-enabled" value="{{ $newCustomerEnabled ? '1' : '0' }}">
                <input type="hidden" name="customer_id" id="customer-id" value="{{ old('customer_id', $invoice?->customer_id) }}" {{ $newCustomerEnabled ? 'disabled' : '' }}>
                <div id="customer-search-panel" {{ $newCustomerEnabled ? 'hidden' : '' }}>
                    <input
                        type="search"
                        id="customer-search"
                        class="form-control"
                        value="{{ $selectedCustomer ? $selectedCustomer->name.($selectedCustomer->phone ? ' · '.$selectedCustomer->phone : '') : '' }}"
                        placeholder="Type a name or mobile number"
                        autocomplete="off"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-controls="customer-suggestions"
                        aria-expanded="false"
                        aria-label="Search by name or mobile number"
                        {{ $newCustomerEnabled ? 'disabled' : '' }}>
                    <div id="customer-suggestions" class="autocomplete-suggestions mt-1" role="listbox" hidden></div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="form-label">Invoice type</label>
                <select name="invoice_type" class="form-select" required>
                    @foreach(['tax_invoice' => 'GST Tax Invoice', 'non_gst' => 'Non-GST Invoice', 'bill_of_supply' => 'Bill of Supply', 'quotation' => 'Quotation', 'proforma' => 'Proforma Invoice', 'credit_note' => 'Credit Note', 'debit_note' => 'Debit Note', 'delivery_challan' => 'Delivery Challan'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('invoice_type', $invoice?->type ?? 'tax_invoice') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-2"><label class="form-label">Invoice date</label><input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', $invoice?->invoice_date?->format('Y-m-d') ?? date('Y-m-d')) }}" placeholder="YYYY-MM-DD" required></div>
            <div class="col-12 col-sm-6 col-lg-2"><label class="form-label">Due date</label><input type="date" name="due_date" class="form-control" value="{{ old('due_date', $invoice?->due_date?->format('Y-m-d')) }}" placeholder="YYYY-MM-DD"></div>
            <div class="col-12 col-sm-6 col-lg-2"><label class="form-label">Place of supply code</label><input name="place_of_supply_state_code" maxlength="2" class="form-control" value="{{ old('place_of_supply_state_code', $invoice?->place_of_supply ?? request()->attributes->get('business')->state_code) }}" placeholder="e.g. 10" required></div>
        </div>
        <div class="card-body pt-0" id="new-customer-fields" {{ $newCustomerEnabled ? '' : 'hidden' }}>
            <div class="row g-2">
                <div class="col-12 col-md-4 col-lg">
                    <label class="form-label">Customer name</label>
                    <input name="new_customer[name]" class="form-control" value="{{ old('new_customer.name') }}" placeholder="Enter customer name" {{ $newCustomerEnabled ? 'required' : 'disabled' }}>
                </div>
                <div class="col-12 col-md-4 col-lg">
                    <label class="form-label">Business name</label>
                    <input name="new_customer[business_name]" class="form-control" value="{{ old('new_customer.business_name') }}" placeholder="Enter business name (optional)" {{ $newCustomerEnabled ? '' : 'disabled' }}>
                </div>
                <div class="col-12 col-md-4 col-lg">
                    <label class="form-label">Phone</label>
                    <input name="new_customer[phone]" class="form-control" value="{{ old('new_customer.phone') }}" placeholder="Enter mobile number" data-role="new-customer-phone" {{ $newCustomerEnabled ? '' : 'disabled' }}>
                </div>
                <div class="col-12 col-md-4 col-lg">
                    <label class="form-label">Email</label>
                    <input type="email" name="new_customer[email]" class="form-control" value="{{ old('new_customer.email') }}" placeholder="name@example.com" {{ $newCustomerEnabled ? '' : 'disabled' }}>
                </div>
                <div class="col-12 col-md-4 col-lg">
                    <label class="form-label">GSTIN</label>
                    <input name="new_customer[gstin]" maxlength="15" class="form-control" value="{{ old('new_customer.gstin') }}" placeholder="15-character GSTIN" {{ $newCustomerEnabled ? '' : 'disabled' }}>
                </div>
                <div class="col-12">
                    <div class="alert alert-warning small mb-0" id="customer-phone-match" role="status" aria-live="polite" hidden>
                        <span data-role="customer-phone-match-message"></span>
                        <button type="button" class="btn btn-sm btn-link" data-role="use-existing-customer" hidden>Use existing customer</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="collapse" id="additional-invoice-details">
            <div class="card-body pt-0 row g-3 invoice-details-grid">
            <div class="col-12 col-sm-6 col-lg-3"><label class="form-label">PO / reference number</label><input name="reference_number" class="form-control" value="{{ old('reference_number', $invoice?->reference_number) }}" placeholder="Enter PO or reference number"></div>
            <div class="col-12 col-sm-6 col-lg-3"><label class="form-label">PO date</label><input type="date" name="purchase_order_date" class="form-control" value="{{ old('purchase_order_date', $invoice?->purchase_order_date?->format('Y-m-d')) }}" placeholder="YYYY-MM-DD"></div>
            <div class="col-12 col-sm-6 col-lg-6"><label class="form-label">Dispatch from (consignor)</label><input name="dispatch_from" class="form-control" value="{{ old('dispatch_from', $invoice?->dispatch_from) }}" placeholder="Enter dispatch address"></div>
            <div class="col-12 col-sm-6 col-lg-3"><label class="form-label">Date of supply</label><input type="date" name="date_of_supply" class="form-control" value="{{ old('date_of_supply', $invoice?->date_of_supply?->format('Y-m-d')) }}" placeholder="YYYY-MM-DD"></div>
            </div>
        </div>
    </div>

    <div class="card mb-3 invoice-items-card">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between">
            <span>Items</span>
        </div>
        <div class="card-body table-responsive invoice-table-wrap">
            <table class="table align-middle" id="items">
                <thead><tr><th>Product / Variant</th><th>Description</th><th>HSN/SAC</th><th>Qty</th><th>Unit</th><th>Rate</th><th>Discount</th><th>GST %</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($invoiceItems as $index => $item): ?>
                        <?php
                            $selectedProduct = $products->firstWhere('id', (int) ($item['product_id'] ?? 0));
                            $selectedVariantId = (string) ($item['variant_id'] ?? '');
                            $saveAsProduct = ! empty($item['save_as_product']);
                        ?>
                        <tr>
                            <td data-label="Product / Variant" style="min-width:190px">
                                <input
                                    type="search"
                                    id="product-search-{{ $index }}"
                                    class="form-control form-control-sm"
                                    data-role="product-search"
                                    value="{{ $selectedProduct ? $selectedProduct->name.($selectedProduct->sku ? ' · '.$selectedProduct->sku : '') : '' }}"
                                    aria-label="Search products by name, SKU or barcode"
                                    aria-autocomplete="list"
                                    aria-controls="product-suggestions-{{ $index }}"
                                    aria-expanded="false"
                                    role="combobox"
                                    placeholder="Search product, SKU or barcode"
                                    autocomplete="off">
                                <div id="product-suggestions-{{ $index }}" class="autocomplete-suggestions mt-1" data-role="product-suggestions" role="listbox" hidden></div>
                                <input type="hidden" name="items[{{ $index }}][product_id]" value="{{ $selectedProduct?->id }}" data-role="product-id">
                                <select name="items[{{ $index }}][variant_id]" class="form-select mt-1" data-role="variant" data-selected="{{ $selectedVariantId }}" hidden>
                                    <option value="">Select variant</option>
                                    @if($selectedProduct)
                                        @foreach($selectedProduct->variants as $variant)
                                            <option value="{{ $variant->id }}" @selected($selectedVariantId === (string) $variant->id)>{{ $variant->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                @unless($editingInvoice)
                                <label class="save-product-option" data-role="save-product-panel" {{ $selectedProduct ? 'hidden' : '' }}>
                                    <input type="checkbox" name="items[{{ $index }}][save_as_product]" value="1" class="form-check-input" data-role="save-product" {{ $saveAsProduct ? 'checked' : '' }} {{ $selectedProduct ? 'disabled' : '' }}>
                                    <span class="save-product-label">Save this item to products</span>
                                </label>
                                @endunless
                                <div class="alert alert-warning small mt-2 mb-0" data-role="duplicate-product-warning" hidden>
                                    <span data-role="duplicate-product-message"></span>
                                    <button type="button" class="btn btn-sm btn-link p-0 ms-1" data-role="use-existing-product">Select existing</button>
                                </div>
                            </td>
                            <td data-label="Description"><input name="items[{{ $index }}][description]" class="form-control" maxlength="255" value="{{ $item['description'] ?? '' }}" placeholder="Enter item description" data-role="description" required></td>
                            <td data-label="HSN/SAC"><input name="items[{{ $index }}][hsn_sac]" class="form-control" list="hsn-suggestions" value="{{ $item['hsn_sac'] ?? '' }}" placeholder="Enter HSN/SAC"></td>
                            <td data-label="Qty"><input type="number" step="0.001" min="0.001" name="items[{{ $index }}][quantity]" class="form-control" value="{{ $item['quantity'] ?? 1 }}" placeholder="Qty" required></td>
                            <td data-label="Unit"><input name="items[{{ $index }}][unit]" class="form-control" value="{{ $item['unit'] ?? 'pcs' }}" placeholder="Unit" required></td>
                            <td data-label="Rate"><input type="number" step="0.01" min="0" name="items[{{ $index }}][rate]" class="form-control" value="{{ $item['rate'] ?? '' }}" placeholder="Rate" required></td>
                            <td data-label="Discount"><input type="number" step="0.01" min="0" name="items[{{ $index }}][discount]" class="form-control" value="{{ $item['discount'] ?? 0 }}" placeholder="Discount"></td>
                            <td data-label="GST %"><input type="number" step="0.01" min="0" name="items[{{ $index }}][gst_rate]" class="form-control" value="{{ $item['gst_rate'] ?? 18 }}" placeholder="GST %" required></td>
                            <td data-label="Remove"><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeItem(this)" aria-label="Remove item">&times;</button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="button" class="btn btn-sm btn-outline-primary" id="add-item">Add item</button>
            <datalist id="hsn-suggestions">
                @foreach($hsnSuggestions as $hsn)
                    <option value="{{ $hsn }}"></option>
                @endforeach
            </datalist>
        </div>
    </div>

    <div class="card mb-3 border-primary-subtle invoice-estimate-card">
        <div class="card-body invoice-footer-body">
            <div class="invoice-estimate-grid">
                <div class="estimate-line"><div class="small text-secondary">Subtotal</div><div class="fw-semibold" id="estimate-subtotal">₹ 0.00</div></div>
                <div class="estimate-line"><div class="small text-secondary">Discount</div><div class="fw-semibold" id="estimate-discount">₹ 0.00</div></div>
                <div class="estimate-line"><div class="small text-secondary">Taxable value</div><div class="fw-semibold" id="estimate-taxable">₹ 0.00</div></div>
                <div class="estimate-line" id="estimate-cgst-wrap"><div class="small text-secondary">CGST</div><div class="fw-semibold" id="estimate-cgst">₹ 0.00</div></div>
                <div class="estimate-line" id="estimate-sgst-wrap"><div class="small text-secondary">SGST</div><div class="fw-semibold" id="estimate-sgst">₹ 0.00</div></div>
                <div class="estimate-line d-none" id="estimate-igst-wrap"><div class="small text-secondary">IGST</div><div class="fw-semibold" id="estimate-igst">₹ 0.00</div></div>
                <div class="estimate-grand-total"><div class="small text-secondary">Grand total (tentative)</div><div class="fs-5 fw-bold text-primary" id="estimate-grand-total" aria-live="polite">₹ 0.00</div></div>
            </div>
            <div class="d-flex justify-content-end gap-2 invoice-actions">
                <a class="btn btn-outline-secondary" href="{{ route('business.invoices.index') }}">Back</a>
                <button class="btn btn-primary px-4 invoice-submit">{{ $editingInvoice ? 'Save changes' : 'Create invoice' }}</button>
            </div>
        </div>
    </div>

    @if($errors->any())<div class="alert alert-danger mb-0">{{ $errors->first() }}</div>@endif
</form>
</div>
<script>
let itemIndex = {{ count($invoiceItems) }};
const selectedProductCatalog = @js($selectedProductCatalog);
const productsById = Object.fromEntries(selectedProductCatalog.map((product) => [String(product.id), product]));
const customersById = Object.create(null);
const initialCustomer = @js($selectedCustomerData);
if (initialCustomer) {
    customersById[String(initialCustomer.id)] = initialCustomer;
}
const productSearchUrl = @js(route('business.invoices.search.products'));
const customerSearchUrl = @js(route('business.invoices.search.customers'));
const customerPhoneMatchUrl = @js(route('business.invoices.customer-phone-match'));
const businessStateCode = String(@js(request()->attributes->get('business')->state_code ?? ''));
const currencyFormatter = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });

function field(row, name) {
    return row.querySelector(`[name$="[${name}]"]`);
}

function catalogText(value) {
    return String(value || '').trim().toLocaleLowerCase();
}

function createAutocomplete(input, list, config) {
    let matches = [];
    let activeIndex = -1;
    let searchTimeout = null;
    let requestController = null;
    let requestVersion = 0;

    function cancelSearch() {
        if (searchTimeout) {
            clearTimeout(searchTimeout);
            searchTimeout = null;
        }
        requestController?.abort();
        requestController = null;
    }

    function close() {
        requestVersion++;
        cancelSearch();
        list.hidden = true;
        list.replaceChildren();
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        matches = [];
        activeIndex = -1;
    }

    function setActiveOption(index) {
        activeIndex = index;
        const options = list.querySelectorAll('[role="option"]');
        options.forEach((option, optionIndex) => {
            option.setAttribute('aria-selected', optionIndex === activeIndex ? 'true' : 'false');
        });
        const activeOption = options[activeIndex];
        if (activeOption) {
            input.setAttribute('aria-activedescendant', activeOption.id);
            activeOption.scrollIntoView({ block: 'nearest' });
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    }

    function showStatus(message) {
        list.replaceChildren();
        const status = document.createElement('div');
        status.className = 'px-3 py-2 small text-secondary';
        status.setAttribute('role', 'status');
        status.textContent = message;
        list.appendChild(status);
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        input.removeAttribute('aria-activedescendant');
    }

    function renderResults(results) {
        matches = Array.isArray(results) ? results.slice(0, 8) : [];
        activeIndex = -1;
        list.replaceChildren();

        if (matches.length === 0) {
            showStatus(config.emptyMessage);
            config.onResults?.([]);
            return;
        }

        config.onResults?.(matches);
        matches.forEach((item, index) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.tabIndex = -1;
            option.id = `${list.id}-option-${index}`;
            option.className = 'autocomplete-option';
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');

            const label = document.createElement('span');
            label.className = 'd-block fw-semibold';
            label.textContent = config.getLabel(item);
            option.appendChild(label);

            const details = config.getDetails(item);
            if (details) {
                const detail = document.createElement('span');
                detail.className = 'd-block small text-secondary';
                detail.textContent = details;
                option.appendChild(detail);
            }

            option.addEventListener('pointerdown', (event) => event.preventDefault());
            option.addEventListener('click', () => {
                input.value = config.getLabel(item);
                close();
                config.onSelect(item);
            });
            list.appendChild(option);
        });

        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        input.removeAttribute('aria-activedescendant');
    }

    function render() {
        cancelSearch();
        const query = input.value.trim();
        const currentRequestVersion = ++requestVersion;
        matches = [];
        activeIndex = -1;
        input.removeAttribute('aria-activedescendant');

        if (!query) {
            close();
            return;
        }

        if (query.length < 2) {
            config.onResults?.([]);
            showStatus('Type at least 2 characters to search.');
            return;
        }

        showStatus('Searching...');
        searchTimeout = setTimeout(async () => {
            requestController = new AbortController();
            try {
                const response = await fetch(`${config.searchUrl}?q=${encodeURIComponent(query)}`, {
                    headers: { Accept: 'application/json' },
                    signal: requestController.signal,
                });
                if (!response.ok) {
                    throw new Error(`Autocomplete search failed with status ${response.status}.`);
                }

                const results = await response.json();
                if (currentRequestVersion === requestVersion) {
                    renderResults(results);
                }
            } catch (error) {
                if (error.name === 'AbortError' || currentRequestVersion !== requestVersion) {
                    return;
                }
                console.error('Autocomplete search failed.', error);
                config.onResults?.([]);
                showStatus(config.errorMessage);
            }
        }, 250);
    }

    input.addEventListener('focus', render);
    input.addEventListener('blur', close);
    input.addEventListener('input', () => {
        if (config.onInput) {
            config.onInput();
        }
        render();
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
            return;
        }
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (list.hidden) {
                render();
            }
            if (matches.length > 0) {
                event.preventDefault();
                const direction = event.key === 'ArrowDown' ? 1 : -1;
                const nextIndex = activeIndex < 0
                    ? (direction > 0 ? 0 : matches.length - 1)
                    : (activeIndex + direction + matches.length) % matches.length;
                setActiveOption((nextIndex + matches.length) % matches.length);
            }
            return;
        }
        if (event.key === 'Enter' && !list.hidden && matches.length > 0) {
            event.preventDefault();
            const item = matches[activeIndex >= 0 ? activeIndex : 0];
            input.value = config.getLabel(item);
            close();
            config.onSelect(item);
        }
    });
    return { close, render };
}

function productLabel(product) {
    return `${product.name}${product.sku ? ` · ${product.sku}` : ''}`;
}

const productSearchResultsByRow = new WeakMap();

function setupProductAutocomplete(row) {
    const input = row.querySelector('[data-role="product-search"]');
    const list = row.querySelector('[data-role="product-suggestions"]');
    return createAutocomplete(input, list, {
        searchUrl: productSearchUrl,
        getLabel: productLabel,
        getDetails: (product) => {
            const barcode = product.barcode ? `Barcode ${product.barcode}` : '';
            const variants = product.variants.length ? `Variants: ${product.variants.map((variant) => variant.name).join(', ')}` : '';
            return [barcode, variants].filter(Boolean).join(' · ');
        },
        emptyMessage: 'No products found. Search text will be used as the item description.',
        errorMessage: 'Product search failed. Please try again.',
        onResults: (products) => {
            productSearchResultsByRow.set(row, products);
            updateDuplicateProductWarning(row);
        },
        onInput: () => {
            productSearchResultsByRow.set(row, []);
            const productId = row.querySelector('[data-role="product-id"]');
            if (productId.value) {
                productId.value = '';
                row.querySelector('[data-role="variant"]').dataset.selected = '';
                updateProductRow(row, false);
            }
            const description = field(row, 'description');
            description.value = input.value.trim();
            description.dispatchEvent(new Event('input', { bubbles: true }));
            updateDuplicateProductWarning(row);
        },
        onSelect: (product) => {
            productsById[String(product.id)] = product;
            row.querySelector('[data-role="product-id"]').value = product.id;
            row.querySelector('[data-role="variant"]').dataset.selected = '';
            updateProductRow(row, true);
        },
    });
}

function findDuplicateProduct(row) {
    const saveProduct = row.querySelector('[data-role="save-product"]');
    if (row.querySelector('[data-role="product-id"]').value || !saveProduct?.checked) {
        return null;
    }

    const description = catalogText(field(row, 'description').value);
    return (productSearchResultsByRow.get(row) || []).find((product) => {
        const productNames = [
            product.name,
            ...product.variants.map((variant) => `${product.name} - ${variant.name}`),
        ].map(catalogText);

        return description && productNames.includes(description);
    }) || null;
}

function updateDuplicateProductWarning(row) {
    const warning = row.querySelector('[data-role="duplicate-product-warning"]');
    const duplicate = findDuplicateProduct(row);
    warning.hidden = !duplicate;
    if (duplicate) {
        warning.querySelector('[data-role="duplicate-product-message"]').textContent =
            `“${duplicate.name}” is already in your catalog.`;
        warning.querySelector('[data-role="use-existing-product"]').dataset.productId = duplicate.id;
    }
}

function updateCatalogFields(row) {
    const saveCheckbox = row.querySelector('[data-role="save-product"]');
    if (!saveCheckbox) {
        updateDuplicateProductWarning(row);
        return;
    }

    const productId = row.querySelector('[data-role="product-id"]').value;
    const isExistingProduct = Boolean(productsById[productId]);
    const savePanel = row.querySelector('[data-role="save-product-panel"]');
    const description = field(row, 'description');

    if (isExistingProduct) {
        saveCheckbox.checked = false;
    }

    savePanel.hidden = isExistingProduct;
    saveCheckbox.disabled = isExistingProduct;
    const canSave = !isExistingProduct && saveCheckbox.checked;
    description.maxLength = canSave ? 150 : 255;
    updateDuplicateProductWarning(row);
}

function updateProductRow(row, applyDefault) {
    const productId = row.querySelector('[data-role="product-id"]').value;
    const product = productsById[productId];
    const variantSelect = row.querySelector('[data-role="variant"]');
    const selectedVariantId = variantSelect.dataset.selected || '';

    variantSelect.innerHTML = '<option value="">Select variant</option>';
    if (!product) {
        variantSelect.innerHTML = '<option value="">Select variant</option>';
        variantSelect.hidden = true;
        variantSelect.required = false;
        variantSelect.dataset.selected = '';
        updateCatalogFields(row);
        updateEstimate();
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

    updateCatalogFields(row);
    updateEstimate();
}

function applyVariant(row, applyDefault) {
    const product = productsById[row.querySelector('[data-role="product-id"]').value];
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
}

document.querySelector('#items tbody').addEventListener('change', (event) => {
    const row = event.target.closest('tr');
    if (event.target.matches('[data-role="variant"]')) {
        row.querySelector('[data-role="variant"]').dataset.selected = event.target.value;
        applyVariant(row, true);
    } else if (event.target.matches('[data-role="save-product"]')) {
        updateCatalogFields(row);
    }
});

document.querySelector('#items tbody').addEventListener('input', (event) => {
    const row = event.target.closest('tr');
    if (row && event.target.matches('[data-role="description"]')) {
        updateCatalogFields(row);
    }
    if (row && event.target.matches('[name$="[quantity]"]')) {
        updateCatalogFields(row);
    }
    updateEstimate();
});
document.querySelector('#items tbody').addEventListener('click', (event) => {
    const useExistingButton = event.target.closest('[data-role="use-existing-product"]');
    if (!useExistingButton) {
        return;
    }

    const row = useExistingButton.closest('tr');
    const product = (productSearchResultsByRow.get(row) || [])
        .find((result) => String(result.id) === useExistingButton.dataset.productId)
        || productsById[useExistingButton.dataset.productId];
    if (!product) {
        return;
    }

    row.querySelector('[data-role="product-suggestions"]').hidden = true;
    row.querySelector('[data-role="product-search"]').setAttribute('aria-expanded', 'false');
    row.querySelector('[data-role="product-search"]').value = productLabel(product);
    row.querySelector('[data-role="product-id"]').value = product.id;
    row.querySelector('[data-role="variant"]').dataset.selected = '';
    updateProductRow(row, true);
});
document.querySelector('#items tbody').addEventListener('change', updateEstimate);
document.querySelector('[name="place_of_supply_state_code"]').addEventListener('input', updateEstimate);
document.querySelectorAll('#items tbody tr').forEach((row) => {
    setupProductAutocomplete(row);
    updateProductRow(row, false);
});
updateEstimate();

function addItem() {
    const tbody = document.querySelector('#items tbody');
    const row = tbody.querySelector('tr').cloneNode(true);
    row.querySelector('[data-role="product-search"]').id = `product-search-${itemIndex}`;
    row.querySelector('[data-role="product-suggestions"]').id = `product-suggestions-${itemIndex}`;
    row.querySelector('[data-role="product-search"]').setAttribute('aria-controls', `product-suggestions-${itemIndex}`);
    row.querySelector('[data-role="product-search"]').setAttribute('aria-expanded', 'false');
    row.querySelector('[data-role="product-search"]').removeAttribute('aria-activedescendant');
    row.querySelector('[data-role="product-suggestions"]').replaceChildren();
    row.querySelector('[data-role="product-suggestions"]').hidden = true;
    row.querySelectorAll('input, select').forEach((element) => {
        element.name = element.name.replace(/items\[\d+\]/, `items[${itemIndex}]`);
        if (element.matches('[data-role="variant"]')) {
            element.innerHTML = '<option value="">Select variant</option>';
            element.hidden = true;
            element.required = false;
            element.dataset.selected = '';
            return;
        }
        if (element.type === 'checkbox') {
            element.checked = false;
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
    setupProductAutocomplete(row);
    updateProductRow(row, false);
    itemIndex++;
    updateEstimate();
}

document.getElementById('add-item').addEventListener('click', addItem);

function removeItem(button) {
    const rows = document.querySelectorAll('#items tbody tr');
    if (rows.length === 1) {
        rows[0].querySelectorAll('input').forEach((input) => {
            if (input.type === 'checkbox') {
                input.checked = false;
                return;
            }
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

const customerId = document.getElementById('customer-id');
const newCustomerEnabled = document.getElementById('new-customer-enabled');
const newCustomerFields = document.getElementById('new-customer-fields');
const toggleNewCustomer = document.getElementById('toggle-new-customer');
const customerSearchPanel = document.getElementById('customer-search-panel');
const customerSearch = document.getElementById('customer-search');
const customerSuggestions = document.getElementById('customer-suggestions');
const customerPhoneMatch = document.getElementById('customer-phone-match');
const newCustomerPhone = newCustomerFields.querySelector('[data-role="new-customer-phone"]');

function customerLabel(customer) {
    return `${customer.name}${customer.phone ? ` · ${customer.phone}` : ''}`;
}

function rememberCustomer(customer) {
    Object.keys(customersById).forEach((customerId) => {
        delete customersById[customerId];
    });
    if (customer) {
        customersById[String(customer.id)] = customer;
    }
}

function normalizePhone(value) {
    let digits = String(value || '').replace(/\D/g, '');
    if (digits.length > 10 && digits.startsWith('91')) {
        digits = digits.slice(-10);
    } else if (digits.length === 11 && digits.startsWith('0')) {
        digits = digits.slice(1);
    }
    return digits;
}

const customerAutocomplete = createAutocomplete(customerSearch, customerSuggestions, {
    searchUrl: customerSearchUrl,
    getLabel: customerLabel,
    getDetails: () => '',
    emptyMessage: 'No matching customers. Try another name or mobile number.',
    errorMessage: 'Customer search failed. Please try again.',
    onInput: () => {
        const selectedCustomer = customersById[String(customerId.value)];
        if (!selectedCustomer || customerSearch.value !== customerLabel(selectedCustomer)) {
            customerId.value = '';
        }
        updateCustomerValidity();
    },
    onSelect: (customer) => {
        rememberCustomer(customer);
        customerId.value = customer.id;
        updateCustomerValidity();
    },
});

function updateCustomerValidity() {
    const isNewCustomer = newCustomerEnabled.value === '1';
    customerSearch.setCustomValidity(
        !isNewCustomer && !customerId.value
            ? 'Select a customer from the suggestions.'
            : '',
    );
}

let phoneMatchTimeout = null;
let phoneMatchController = null;
let phoneMatchRequestVersion = 0;

function updateCustomerPhoneMatch() {
    const isNewCustomer = newCustomerEnabled.value === '1';
    const normalizedPhone = normalizePhone(newCustomerPhone.value);
    const requestVersion = ++phoneMatchRequestVersion;
    const matchButton = customerPhoneMatch.querySelector('[data-role="use-existing-customer"]');

    if (phoneMatchTimeout) {
        clearTimeout(phoneMatchTimeout);
        phoneMatchTimeout = null;
    }
    phoneMatchController?.abort();
    phoneMatchController = null;
    if (isNewCustomer) {
        rememberCustomer(null);
    }

    if (!isNewCustomer || normalizedPhone.length < 7) {
        customerPhoneMatch.hidden = true;
        return;
    }

    customerPhoneMatch.hidden = true;
    phoneMatchTimeout = setTimeout(async () => {
        phoneMatchController = new AbortController();
        try {
            const response = await fetch(`${customerPhoneMatchUrl}?phone=${encodeURIComponent(newCustomerPhone.value.trim())}`, {
                headers: { Accept: 'application/json' },
                signal: phoneMatchController.signal,
            });
            if (!response.ok) {
                throw new Error(`Customer phone lookup failed with status ${response.status}.`);
            }

            const { customer: match } = await response.json();
            if (requestVersion !== phoneMatchRequestVersion) {
                return;
            }

            if (!match) {
                customerPhoneMatch.hidden = true;
                return;
            }

            rememberCustomer(match);
            customerPhoneMatch.querySelector('[data-role="customer-phone-match-message"]').textContent =
                `A customer with this mobile number is already saved: ${customerLabel(match)}.`;
            matchButton.dataset.customerId = match.id;
            matchButton.hidden = false;
            customerPhoneMatch.hidden = false;
        } catch (error) {
            if (error.name === 'AbortError' || requestVersion !== phoneMatchRequestVersion) {
                return;
            }
            console.error('Customer phone lookup failed.', error);
            customerPhoneMatch.querySelector('[data-role="customer-phone-match-message"]').textContent =
                'Could not check for an existing customer. Please try again.';
            matchButton.hidden = true;
            customerPhoneMatch.hidden = false;
        }
    }, 250);
}

function updateCustomerFields() {
    const isNewCustomer = newCustomerEnabled.value === '1';
    customerId.disabled = isNewCustomer;
    customerSearch.disabled = isNewCustomer;
    customerSearch.required = !isNewCustomer;
    customerSearchPanel.hidden = isNewCustomer;
    newCustomerFields.hidden = !isNewCustomer;
    newCustomerFields.querySelectorAll('input').forEach((input) => {
        input.disabled = !isNewCustomer;
        input.required = isNewCustomer && input.name === 'new_customer[name]';
    });
    toggleNewCustomer.textContent = isNewCustomer ? 'Choose existing customer' : 'Add new customer';
    updateCustomerValidity();
    updateCustomerPhoneMatch();
}

toggleNewCustomer.addEventListener('click', () => {
    const isNewCustomer = newCustomerEnabled.value !== '1';
    newCustomerEnabled.value = isNewCustomer ? '1' : '0';
    if (isNewCustomer) {
        customerId.value = '';
        customerAutocomplete.close();
    }
    updateCustomerFields();
});

newCustomerPhone.addEventListener('input', updateCustomerPhoneMatch);
customerPhoneMatch.querySelector('[data-role="use-existing-customer"]').addEventListener('click', (event) => {
    const match = customersById[event.currentTarget.dataset.customerId];
    if (!match) {
        return;
    }

    rememberCustomer(match);
    customerId.value = match.id;
    newCustomerEnabled.value = '0';
    customerSearch.value = customerLabel(match);
    customerAutocomplete.close();
    updateCustomerFields();
});

updateCustomerFields();
</script>
@endsection
