@extends('layouts.app')
@section('title', 'Edit product')
@section('content')
@php
    $variantRows = old('variants', $variantRows);
@endphp
<form method="POST" action="{{ route('business.products.update', $product) }}">
    @csrf
    @method('PATCH')
    <div class="card mb-4">
        <div class="card-header bg-white fw-semibold">Product details</div>
        <div class="card-body row g-3">
            <div class="col-md-4">
                <label class="form-label">Product / service name</label>
                <input name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Type</label>
                <input class="form-control" value="{{ ucfirst($product->type) }}" disabled>
                <div class="form-text">Product type cannot be changed after creation.</div>
            </div>
            <div class="col-md-2">
                <label class="form-label">SKU</label>
                <input name="sku" class="form-control" value="{{ old('sku', $product->sku) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Barcode</label>
                <input name="barcode" class="form-control" value="{{ old('barcode', $product->barcode) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">HSN / SAC</label>
                <input name="hsn_sac" class="form-control" value="{{ old('hsn_sac', $product->hsn_sac) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Base unit</label>
                <input name="unit" class="form-control" value="{{ old('unit', $product->unit) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Purchase price</label>
                <input type="number" step="0.01" min="0" name="purchase_price" class="form-control" value="{{ old('purchase_price', $product->purchase_price) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Selling price</label>
                <input type="number" step="0.01" min="0" name="selling_price" class="form-control" value="{{ old('selling_price', $product->selling_price) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">GST rate (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="gst_rate" class="form-control" value="{{ old('gst_rate', $product->gst_rate) }}" required>
            </div>
            <div class="col-md-12">
                <label class="form-label">Description</label>
                <textarea name="description" rows="2" class="form-control">{{ old('description', $product->description) }}</textarea>
            </div>
            <div class="col-12">
                <div class="alert alert-info mb-0">
                    Current stock is {{ $product->current_stock }} {{ $product->unit }} and is not changed here. Use inventory adjustments to change stock.
                </div>
            </div>
        </div>
    </div>

    @if($product->type === 'product')
        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>Variants</span>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addVariant()">Add variant</button>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-sm align-middle" id="variants-table">
                    <thead>
                        <tr><th>Name</th><th>SKU</th><th>Barcode</th><th>Unit</th><th>Buy price</th><th>Sell price</th><th>GST override</th><th>Stock</th><th>Min stock</th><th>Active</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($variantRows as $index => $variant)
                            @php
                                $existingVariant = !empty($variant['id'])
                                    ? $product->variants->firstWhere('id', (int) $variant['id'])
                                    : null;
                            @endphp
                            <tr>
                                <td>
                                    @if($existingVariant)
                                        <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $existingVariant->id }}">
                                    @endif
                                    <input name="variants[{{ $index }}][name]" class="form-control" value="{{ $variant['name'] ?? '' }}" required>
                                </td>
                                <td><input name="variants[{{ $index }}][sku]" class="form-control" value="{{ $variant['sku'] ?? '' }}"></td>
                                <td><input name="variants[{{ $index }}][barcode]" class="form-control" value="{{ $variant['barcode'] ?? '' }}"></td>
                                <td><input name="variants[{{ $index }}][unit]" class="form-control" value="{{ $variant['unit'] ?? '' }}" required></td>
                                <td><input type="number" step="0.01" min="0" name="variants[{{ $index }}][purchase_price]" class="form-control" value="{{ $variant['purchase_price'] ?? 0 }}" required></td>
                                <td><input type="number" step="0.01" min="0" name="variants[{{ $index }}][selling_price]" class="form-control" value="{{ $variant['selling_price'] ?? 0 }}" required></td>
                                <td><input type="number" step="0.01" min="0" max="100" name="variants[{{ $index }}][gst_rate]" class="form-control" value="{{ $variant['gst_rate'] ?? '' }}"></td>
                                <td>
                                    @if($existingVariant)
                                        {{ $existingVariant->current_stock }} {{ $existingVariant->unit }}
                                    @else
                                        <input type="number" step="0.001" min="0" name="variants[{{ $index }}][opening_stock]" class="form-control" value="{{ $variant['opening_stock'] ?? 0 }}" required aria-label="Opening stock for new variant">
                                    @endif
                                </td>
                                <td><input type="number" step="0.001" min="0" name="variants[{{ $index }}][minimum_stock]" class="form-control" value="{{ $variant['minimum_stock'] ?? 0 }}" required></td>
                                <td>
                                    <input type="hidden" name="variants[{{ $index }}][is_active]" value="0">
                                    <input type="checkbox" name="variants[{{ $index }}][is_active]" value="1" @checked((bool) ($variant['is_active'] ?? true)) aria-label="Variant active">
                                </td>
                                <td>
                                    @unless($existingVariant)
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()">Remove</button>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="small text-secondary">Existing variant stock is read-only here. New variants start with the opening stock entered above.</div>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    <div class="d-flex gap-2">
        <button class="btn btn-primary">Save changes</button>
        <a href="{{ route('business.products.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>

@if($product->type === 'product')
<script>
let variantIndex = {{ count($variantRows) }};

function addVariant() {
    const row = document.querySelector('#variants-table tbody').insertRow();
    const fields = [
        ['name', 'text', '', true],
        ['sku', 'text', '', false],
        ['barcode', 'text', '', false],
        ['unit', 'text', 'pack', true],
        ['purchase_price', 'number', '0', true, '0.01'],
        ['selling_price', 'number', '0', true, '0.01'],
        ['gst_rate', 'number', '', false, '0.01'],
        ['opening_stock', 'number', '0', true, '0.001'],
        ['minimum_stock', 'number', '0', true, '0.001'],
    ];

    fields.forEach(([name, type, value, required, step], fieldIndex) => {
        const cell = row.insertCell();
        const input = document.createElement('input');
        input.name = `variants[${variantIndex}][${name}]`;
        input.type = type;
        input.className = 'form-control';
        input.value = value;
        input.required = required;
        if (type === 'number') {
            input.min = '0';
            input.step = step || 'any';
        }
        if (name === 'opening_stock') {
            input.setAttribute('aria-label', 'Opening stock for new variant');
        }
        cell.appendChild(input);
    });

    const activeCell = row.insertCell();
    const inactiveValue = document.createElement('input');
    inactiveValue.type = 'hidden';
    inactiveValue.name = `variants[${variantIndex}][is_active]`;
    inactiveValue.value = '0';
    activeCell.appendChild(inactiveValue);
    const activeInput = document.createElement('input');
    activeInput.type = 'checkbox';
    activeInput.name = `variants[${variantIndex}][is_active]`;
    activeInput.value = '1';
    activeInput.checked = true;
    activeInput.setAttribute('aria-label', 'Variant active');
    activeCell.appendChild(activeInput);

    const removeCell = row.insertCell();
    const removeButton = document.createElement('button');
    removeButton.type = 'button';
    removeButton.className = 'btn btn-sm btn-outline-danger';
    removeButton.textContent = 'Remove';
    removeButton.addEventListener('click', () => row.remove());
    removeCell.appendChild(removeButton);
    variantIndex++;
}
</script>
@endif
@endsection
