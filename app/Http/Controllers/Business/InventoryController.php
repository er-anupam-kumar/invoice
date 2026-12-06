<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());

        $products = Product::query()
            ->where('business_id', $business->id)
            ->with('variants')
            ->orderBy('name')
            ->get();
        $movements = StockMovement::query()
            ->where('business_id', $business->id)
            ->with(['product', 'variant'])
            ->latest('id')
            ->paginate(25);

        return view('business.inventory.index', compact('products', 'movements'));
    }

    public function store(Request $request, StockService $stockService, AuditLogger $auditor): RedirectResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $user = $request->user();
        $this->authorizeManagement($user);

        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $business->id),
            ],
            'variant_id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->where('business_id', $business->id),
            ],
            'quantity_change' => ['required', 'numeric', 'decimal:0,3', 'not_in:0', 'between:-999999999.999,999999999.999'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $adjustment = DB::transaction(function () use ($validated, $business, $user, $stockService): StockAdjustment {
            $product = Product::query()
                ->where('business_id', $business->id)
                ->lockForUpdate()
                ->findOrFail($validated['product_id']);
            $variant = null;
            if (! empty($validated['variant_id'])) {
                $variant = ProductVariant::query()
                    ->where('business_id', $business->id)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->findOrFail($validated['variant_id']);
            } elseif ($product->variants()->exists()) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Select a variant for this product.',
                ]);
            }

            $currentStock = (float) ($variant?->current_stock ?? $product->current_stock);
            $quantityChange = (float) $validated['quantity_change'];
            $preventNegativeStock = (bool) data_get($business->settings, 'prevent_negative_stock', true);
            if ($preventNegativeStock && $currentStock + $quantityChange < 0) {
                throw ValidationException::withMessages([
                    'quantity_change' => 'This adjustment would make stock negative.',
                ]);
            }

            $adjustment = StockAdjustment::create([
                'vendor_id' => $business->vendor_id,
                'business_id' => $business->id,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'quantity_change' => $quantityChange,
                'reason' => $validated['reason'],
                'created_by' => $user->id,
            ]);

            $stockService->adjust(
                $business,
                $product,
                (string) $quantityChange,
                'adjustment',
                $validated['reason'],
                StockAdjustment::class,
                $adjustment->id,
                $variant,
            );

            return $adjustment;
        });

        $auditor->record($request, 'inventory.adjusted', StockAdjustment::class, $adjustment->id, null, [
            'product_id' => $validated['product_id'],
            'variant_id' => $validated['variant_id'] ?? null,
            'quantity_change' => $validated['quantity_change'],
            'reason' => $validated['reason'],
        ]);

        return redirect()->route('business.inventory.index')->with('success', 'Inventory adjusted.');
    }

    private function authorizeManagement(User $user): void
    {
        abort_unless(
            $user->vendor_id && ($user->hasRole('Vendor Owner') || $user->can('Manage inventory')),
            403,
        );
    }
}
