@extends('layouts.app')
@section('title','Products and Services')
@section('content')
<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Add product or service</div>
    <div class="card-body">
        <form method="POST" action="{{ route('business.products.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label">Product / service name</label>
                <input name="name" class="form-control" value="{{ old('name') }}" required>
                <div class="form-text">Search the catalog first. Add pack sizes as variants on an existing product.</div>
            </div>
            <div class="col-md-2">
                <label class="form-label">Type</label>
                <select name="type" id="product-type" class="form-select">
                    <option value="product" @selected(old('type', 'product') === 'product')>Product</option>
                    <option value="service" @selected(old('type') === 'service')>Service</option>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label">SKU</label><input name="sku" class="form-control" value="{{ old('sku') }}"></div>
            <div class="col-md-2"><label class="form-label">Barcode</label><input name="barcode" class="form-control" value="{{ old('barcode') }}"></div>
            <div class="col-md-2"><label class="form-label">HSN / SAC</label><input name="hsn_sac" class="form-control" value="{{ old('hsn_sac') }}"></div>
            <div class="col-md-2"><label class="form-label">Base unit</label><input name="unit" class="form-control" value="{{ old('unit', 'pcs') }}" placeholder="kg, pcs" required></div>
            <div class="col-md-2"><label class="form-label">Purchase price</label><input type="number" step="0.01" min="0" name="purchase_price" class="form-control" value="{{ old('purchase_price', 0) }}" required></div>
            <div class="col-md-2"><label class="form-label">Selling price</label><input type="number" step="0.01" min="0" name="selling_price" class="form-control" value="{{ old('selling_price', 0) }}" required></div>
            <div class="col-md-2"><label class="form-label">GST rate (%)</label><input type="number" step="0.01" min="0" max="100" name="gst_rate" class="form-control" value="{{ old('gst_rate', 0) }}" required></div>
            <div class="col-md-2 product-stock-input"><label class="form-label">Opening stock</label><input type="number" step="0.001" min="0" name="opening_stock" class="form-control" value="{{ old('opening_stock', 0) }}" required></div>
            <div class="col-md-2 product-stock-input"><label class="form-label">Minimum stock</label><input type="number" step="0.001" min="0" name="minimum_stock" class="form-control" value="{{ old('minimum_stock', 0) }}" required></div>
            <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control">{{ old('description') }}</textarea></div>

            <div class="col-12 d-flex align-items-center justify-content-between border-top pt-3 product-variants-section">
                <div>
                    <h6 class="mb-1">Pack sizes / variants (optional)</h6>
                    <div class="small text-secondary">Each pack size has its own price and stock, e.g. 500 g, 1 kg, or 5 kg. HSN and GST default from the product.</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addVariant()">Add variant</button>
            </div>
            <div class="col-12 product-variants-section">
                <div class="table-responsive">
                    <table class="table table-sm align-middle" id="variants-table">
                        <thead><tr><th>Variant name</th><th>SKU</th><th>Barcode</th><th>Unit</th><th>Buy price</th><th>Sell price</th><th>GST override %</th><th>Opening stock</th><th>Min stock</th><th></th></tr></thead>
                        <tbody>
                            @foreach(old('variants', []) as $index => $variant)
                                <tr>
                                    <td><input name="variants[{{ $index }}][name]" class="form-control" value="{{ $variant['name'] ?? '' }}" placeholder="500 g" required></td>
                                    <td><input name="variants[{{ $index }}][sku]" class="form-control" value="{{ $variant['sku'] ?? '' }}"></td>
                                    <td><input name="variants[{{ $index }}][barcode]" class="form-control" value="{{ $variant['barcode'] ?? '' }}"></td>
                                    <td><input name="variants[{{ $index }}][unit]" class="form-control" value="{{ $variant['unit'] ?? '' }}" placeholder="pack" required></td>
                                    <td><input type="number" step="0.01" min="0" name="variants[{{ $index }}][purchase_price]" class="form-control" value="{{ $variant['purchase_price'] ?? 0 }}" required></td>
                                    <td><input type="number" step="0.01" min="0" name="variants[{{ $index }}][selling_price]" class="form-control" value="{{ $variant['selling_price'] ?? 0 }}" required></td>
                                    <td><input type="number" step="0.01" min="0" max="100" name="variants[{{ $index }}][gst_rate]" class="form-control" value="{{ $variant['gst_rate'] ?? '' }}"></td>
                                    <td><input type="number" step="0.001" min="0" name="variants[{{ $index }}][opening_stock]" class="form-control" value="{{ $variant['opening_stock'] ?? 0 }}" required></td>
                                    <td><input type="number" step="0.001" min="0" name="variants[{{ $index }}][minimum_stock]" class="form-control" value="{{ $variant['minimum_stock'] ?? 0 }}" required></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()">×</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @if($errors->any())
                <div class="col-12"><div class="alert alert-danger mb-0">{{ $errors->first() }}</div></div>
            @endif
            <div class="col-12"><button class="btn btn-primary">Save product</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white">
        <form class="row g-2">
            <div class="col-md-5"><input name="search" class="form-control" value="{{ request('search') }}" placeholder="Search products, variants, SKU, barcode or HSN"></div>
            <div class="col-auto"><button class="btn btn-outline-primary">Search</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Product / service</th><th>HSN/SAC</th><th>SKU</th><th>Price</th><th>Stock / variants</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td><div class="fw-semibold">{{ $product->name }}</div><small class="text-secondary">{{ ucfirst($product->type) }}</small></td>
                        <td>{{ $product->hsn_sac ?: '-' }}</td>
                        <td>{{ $product->sku ?: '-' }}</td>
                        <td>₹ {{ number_format((float) $product->selling_price, 2) }}</td>
                        <td>
                            @if($product->variants->isNotEmpty())
                                @foreach($product->variants as $variant)
                                    <span class="badge text-bg-light border me-1">{{ $variant->name }}: {{ $variant->current_stock }} {{ $variant->unit }}</span>
                                @endforeach
                            @else
                                {{ $product->current_stock }} {{ $product->unit }}
                            @endif
                        </td>
                        <td><span class="badge text-bg-{{ $product->is_active ? 'success' : 'secondary' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            <a href="{{ route('business.products.edit', $product) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('business.products.status', $product) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-outline-{{ $product->is_active ? 'danger' : 'success' }}">{{ $product->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-secondary">No products or services yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $products->links() }}</div>
</div>

<script>
let variantIndex = {{ count(old('variants', [])) }};
function addVariant() {
    const body = document.querySelector('#variants-table tbody');
    const row = body.insertRow();
    const fields = [
        ['name', 'text', '', '500 g', true],
        ['sku', 'text', '', '', false],
        ['barcode', 'text', '', '', false],
        ['unit', 'text', '', 'pack', true],
        ['purchase_price', 'number', '0', '0', true, '0.01'],
        ['selling_price', 'number', '0', '0', true, '0.01'],
        ['gst_rate', 'number', '0', '', false, '0.01'],
        ['opening_stock', 'number', '0', '0', true, '0.001'],
        ['minimum_stock', 'number', '0', '0', true, '0.001'],
    ];
    fields.forEach(([name, type, min, value, required, step]) => {
        const cell = row.insertCell();
        const input = document.createElement('input');
        input.name = `variants[${variantIndex}][${name}]`;
        input.type = type;
        input.className = 'form-control';
        input.value = value;
        if (min) input.min = min;
        if (step) input.step = step;
        if (required) input.required = true;
        cell.appendChild(input);
    });
    const removeCell = row.insertCell();
    removeCell.innerHTML = '<button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'tr\').remove()">×</button>';
    variantIndex++;
    updateProductTypeFields();
}

function updateProductTypeFields() {
    const isService = document.querySelector('#product-type').value === 'service';
    const hasVariants = document.querySelectorAll('#variants-table tbody tr').length > 0;
    document.querySelectorAll('.product-stock-input').forEach((field) => {
        field.hidden = isService || hasVariants;
        field.querySelectorAll('input').forEach((input) => { input.disabled = isService || hasVariants; });
    });
    document.querySelectorAll('.product-variants-section').forEach((field) => {
        field.hidden = isService;
        field.querySelectorAll('input,button').forEach((input) => { input.disabled = isService; });
    });
}
document.querySelector('#product-type').addEventListener('change', updateProductTypeFields);
document.querySelector('#variants-table tbody').addEventListener('click', (event) => {
    if (event.target.closest('button')) {
        setTimeout(updateProductTypeFields);
    }
});
document.querySelector('#product-type').dispatchEvent(new Event('change'));
</script>
@endsection
