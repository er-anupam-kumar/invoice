@extends('layouts.app')
@section('title', 'Record purchase')
@section('content')
@if($suppliers->isEmpty())
    <div class="alert alert-info">Add an active supplier before recording a purchase. <a href="{{ route('business.suppliers.index') }}">Manage suppliers</a>.</div>
@endif
<form method="POST" action="{{ route('business.purchases.store') }}">
    @csrf
    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Supplier bill details</div>
        <div class="card-body row g-3">
            <div class="col-md-5">
                <label class="form-label">Supplier</label>
                <select name="supplier_id" class="form-select" required>
                    <option value="">Select supplier</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Bill date</label>
                <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', date('Y-m-d')) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Supplier invoice / reference</label>
                <input name="reference" class="form-control" value="{{ old('reference') }}">
            </div>
        </div>
    </div>

    @if($products->isEmpty())
        <div class="alert alert-info">Add an active inventory product before recording a purchase. <a href="{{ route('business.products.index') }}">Manage products</a>.</div>
    @endif
    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
            <span>Bill items</span>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addPurchaseItem()">Add item</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table align-middle" id="purchase-items">
                <thead><tr><th>Product / variant</th><th>Qty</th><th>Purchase rate</th><th>GST %</th><th></th></tr></thead>
                <tbody>
                    @foreach(old('items', [[]]) as $index => $item)
                        <tr>
                            <td style="min-width:220px">
                                <select name="items[{{ $index }}][product_id]" class="form-select" data-role="product" required>
                                    <option value="">Select product</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" @selected((int) ($item['product_id'] ?? 0) === $product->id)>{{ $product->name }}</option>
                                    @endforeach
                                </select>
                                <select name="items[{{ $index }}][variant_id]" class="form-select mt-1" data-role="variant" data-selected="{{ $item['variant_id'] ?? '' }}" hidden>
                                    <option value="">Select variant</option>
                                </select>
                            </td>
                            <td><input type="number" step="0.001" min="0.001" name="items[{{ $index }}][quantity]" class="form-control" value="{{ $item['quantity'] ?? 1 }}" required></td>
                            <td><input type="number" step="0.01" min="0" name="items[{{ $index }}][rate]" class="form-control" value="{{ $item['rate'] ?? '' }}" required></td>
                            <td><input type="number" step="0.01" min="0" max="100" name="items[{{ $index }}][gst_rate]" class="form-control" value="{{ $item['gst_rate'] ?? '' }}" required></td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removePurchaseItem(this)" aria-label="Remove item">&times;</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body d-flex justify-content-end">
            <div class="text-end">
                <div class="text-secondary">Estimated bill total</div>
                <div class="fs-4 fw-bold text-primary" id="purchase-total" aria-live="polite">₹ 0.00</div>
            </div>
        </div>
    </div>
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    <button class="btn btn-primary" @disabled($suppliers->isEmpty() || $products->isEmpty())>Save purchase and add stock</button>
</form>

<script>
let purchaseItemIndex = {{ count(old('items', [[]])) }};
const purchaseCatalog = @js($productCatalog);
const purchaseProducts = Object.fromEntries(purchaseCatalog.map((product) => [String(product.id), product]));
const purchaseCurrency = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });

function purchaseField(row, name) {
    return row.querySelector(`[name$="[${name}]"]`);
}

function updatePurchaseProduct(row, applyDefault) {
    const product = purchaseProducts[row.querySelector('[data-role="product"]').value];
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
    if (variantSelect.value) {
        updatePurchaseVariant(row, applyDefault);
    } else if (applyDefault) {
        purchaseField(row, 'rate').value = product.variants.length === 0 ? product.purchase_price : '';
        purchaseField(row, 'gst_rate').value = product.variants.length === 0 ? product.gst_rate : '';
    }
}

function updatePurchaseVariant(row, applyDefault) {
    const product = purchaseProducts[row.querySelector('[data-role="product"]').value];
    const variantId = row.querySelector('[data-role="variant"]').value;
    const variant = product?.variants.find((item) => String(item.id) === variantId);
    if (!variant || !applyDefault) return;
    purchaseField(row, 'rate').value = variant.purchase_price;
    purchaseField(row, 'gst_rate').value = variant.gst_rate ?? product.gst_rate;
}

function updatePurchaseTotal() {
    let total = 0;
    document.querySelectorAll('#purchase-items tbody tr').forEach((row) => {
        const quantity = Number(purchaseField(row, 'quantity').value) || 0;
        const rate = Number(purchaseField(row, 'rate').value) || 0;
        const gstRate = Number(purchaseField(row, 'gst_rate').value) || 0;
        const taxable = Math.round(quantity * rate * 100) / 100;
        const tax = Math.round(taxable * gstRate / 100 * 100) / 100;
        total += taxable + tax;
    });
    document.getElementById('purchase-total').textContent = purchaseCurrency.format(Math.round(total * 100) / 100);
}

document.querySelector('#purchase-items tbody').addEventListener('change', (event) => {
    const row = event.target.closest('tr');
    if (event.target.matches('[data-role="product"]')) {
        row.querySelector('[data-role="variant"]').dataset.selected = '';
        updatePurchaseProduct(row, true);
    } else if (event.target.matches('[data-role="variant"]')) {
        row.querySelector('[data-role="variant"]').dataset.selected = event.target.value;
        updatePurchaseVariant(row, true);
    }
    updatePurchaseTotal();
});
document.querySelector('#purchase-items tbody').addEventListener('input', updatePurchaseTotal);
document.querySelectorAll('#purchase-items tbody tr').forEach((row) => updatePurchaseProduct(row, false));
updatePurchaseTotal();

function addPurchaseItem() {
    const tbody = document.querySelector('#purchase-items tbody');
    const row = tbody.querySelector('tr').cloneNode(true);
    row.querySelectorAll('input, select').forEach((element) => {
        element.name = element.name.replace(/items\[\d+\]/, `items[${purchaseItemIndex}]`);
        if (element.matches('[data-role="variant"]')) {
            element.innerHTML = '<option value="">Select variant</option>';
            element.hidden = true;
            element.required = false;
            element.dataset.selected = '';
        } else if (element.tagName === 'SELECT') {
            element.selectedIndex = 0;
        } else {
            element.value = element.name.includes('[quantity]') ? '1' : '';
        }
    });
    tbody.appendChild(row);
    purchaseItemIndex++;
    updatePurchaseTotal();
}

function removePurchaseItem(button) {
    const rows = document.querySelectorAll('#purchase-items tbody tr');
    if (rows.length === 1) {
        rows[0].querySelectorAll('select').forEach((select) => { select.selectedIndex = 0; });
        rows[0].querySelectorAll('input').forEach((input) => { input.value = input.name.includes('[quantity]') ? '1' : ''; });
        updatePurchaseProduct(rows[0], false);
    } else {
        button.closest('tr').remove();
    }
    updatePurchaseTotal();
}
</script>
@endsection
