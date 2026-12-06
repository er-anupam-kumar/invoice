@extends('layouts.app')
@section('title', 'Inventory')
@section('content')
<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Current stock</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Product</th><th>SKU</th><th>Variant</th><th>On hand</th><th>Minimum</th></tr></thead>
            <tbody>
                @forelse($products as $product)
                    @if($product->variants->isNotEmpty())
                        @foreach($product->variants as $variant)
                            <tr>
                                <td>{{ $product->name }}</td>
                                <td>{{ $variant->sku ?: $product->sku ?: '-' }}</td>
                                <td>{{ $variant->name }}</td>
                                <td>{{ $variant->current_stock }} {{ $variant->unit }}</td>
                                <td>{{ $variant->minimum_stock }} {{ $variant->unit }}</td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td>{{ $product->name }}</td>
                            <td>{{ $product->sku ?: '-' }}</td>
                            <td>-</td>
                            <td>{{ $product->current_stock }} {{ $product->unit }}</td>
                            <td>{{ $product->minimum_stock }} {{ $product->unit }}</td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="5" class="text-center py-4 text-secondary">No products in this business.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Adjust stock</div>
    <div class="card-body">
        <form method="POST" action="{{ route('business.inventory.adjustments.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label">Product</label>
                <select name="product_id" id="adjustment-product" class="form-select" required>
                    <option value="">Select product</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Variant</label>
                <select name="variant_id" id="adjustment-variant" class="form-select" data-selected="{{ old('variant_id') }}" hidden>
                    <option value="">Select variant</option>
                    @foreach($products as $product)
                        @foreach($product->variants as $variant)
                            <option value="{{ $variant->id }}" data-product-id="{{ $product->id }}" @selected(old('variant_id') == $variant->id)>{{ $product->name }} - {{ $variant->name }}</option>
                        @endforeach
                    @endforeach
                </select>
                <div id="no-variant-help" class="form-text">Select a product.</div>
            </div>
            <div class="col-md-2">
                <label class="form-label">Quantity change</label>
                <input type="number" step="0.001" name="quantity_change" class="form-control" value="{{ old('quantity_change') }}" required>
                <div class="form-text">Use a negative value to remove stock.</div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Reason</label>
                <input name="reason" class="form-control" value="{{ old('reason') }}" required>
            </div>
            @if($errors->any())
                <div class="col-12"><div class="alert alert-danger mb-0">{{ $errors->first() }}</div></div>
            @endif
            <div class="col-12"><button class="btn btn-primary">Save adjustment</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Stock movement history</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Date</th><th>Product</th><th>Variant</th><th>Movement</th><th>Change</th><th>Balance</th><th>Reason</th></tr></thead>
            <tbody>
                @forelse($movements as $movement)
                    <tr>
                        <td>{{ $movement->created_at->format('d M Y H:i') }}</td>
                        <td>{{ $movement->product?->name ?? 'Product unavailable' }}</td>
                        <td>{{ $movement->variant?->name ?? '-' }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $movement->movement_type)) }}</td>
                        <td class="{{ (float) $movement->quantity < 0 ? 'text-danger' : 'text-success' }}">{{ $movement->quantity }}</td>
                        <td>{{ $movement->balance_after }}</td>
                        <td>{{ $movement->reason ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-secondary">No stock movements recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $movements->links() }}</div>
</div>

<script>
const adjustmentProduct = document.getElementById('adjustment-product');
const adjustmentVariant = document.getElementById('adjustment-variant');
const noVariantHelp = document.getElementById('no-variant-help');

function updateAdjustmentVariants() {
    const productId = adjustmentProduct.value;
    let activeVariantCount = 0;
    Array.from(adjustmentVariant.options).forEach((option) => {
        if (!option.value) return;
        const isCurrentProduct = option.dataset.productId === productId;
        option.hidden = !isCurrentProduct;
        option.disabled = !isCurrentProduct;
        if (isCurrentProduct) activeVariantCount++;
    });
    adjustmentVariant.hidden = activeVariantCount === 0;
    adjustmentVariant.required = activeVariantCount > 0;
    noVariantHelp.textContent = !productId
        ? 'Select a product.'
        : (activeVariantCount > 0 ? 'Select the variant to adjust.' : 'This product has no variants.');
    if (adjustmentVariant.value && adjustmentVariant.selectedOptions[0]?.dataset.productId !== productId) {
        adjustmentVariant.value = '';
    }
}

adjustmentProduct.addEventListener('change', updateAdjustmentVariants);
updateAdjustmentVariants();
</script>
@endsection
