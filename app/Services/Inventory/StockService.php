<?php

namespace App\Services\Inventory;

use App\Models\Business;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function adjust(
        Business $business,
        Product $product,
        string $quantity,
        string $movementType,
        ?string $reason = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?ProductVariant $variant = null,
    ): void {
        DB::transaction(function () use ($business, $product, $quantity, $movementType, $reason, $referenceType, $referenceId, $variant) {
            $lockedProduct = Product::query()->whereKey($product->id)->where('business_id', $business->id)->lockForUpdate()->firstOrFail();
            $lockedVariant = $variant
                ? ProductVariant::query()
                    ->whereKey($variant->id)
                    ->where('product_id', $lockedProduct->id)
                    ->where('business_id', $business->id)
                    ->lockForUpdate()
                    ->firstOrFail()
                : null;
            $currentStock = $lockedVariant?->current_stock ?? $lockedProduct->current_stock;
            $newBalance = round((float) $currentStock + (float) $quantity, 3);

            $preventNegative = (bool) data_get($business->settings, 'prevent_negative_stock', true);
            if ($preventNegative && $movementType !== 'sale' && $newBalance < 0) {
                throw new \RuntimeException('Insufficient stock. Negative stock is disabled.');
            }

            if ($lockedVariant) {
                $lockedVariant->update(['current_stock' => $newBalance]);
            } else {
                $lockedProduct->update(['current_stock' => $newBalance]);
            }

            StockMovement::create([
                'vendor_id' => $business->vendor_id,
                'business_id' => $business->id,
                'product_id' => $lockedProduct->id,
                'variant_id' => $lockedVariant?->id,
                'quantity' => $quantity,
                'balance_after' => $newBalance,
                'movement_type' => $movementType,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'reason' => $reason,
                'created_by' => auth()->id(),
            ]);
        });
    }
}
