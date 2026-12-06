<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());

        $purchases = Purchase::query()
            ->where('business_id', $business->id)
            ->with('supplier')
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(20);

        return view('business.purchases.index', compact('purchases'));
    }

    public function create(Request $request): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());

        $suppliers = Supplier::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $products = Product::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->where('type', 'product')
            ->with('variants')
            ->orderBy('name')
            ->get();
        $productCatalog = $products->map(fn (Product $product): array => [
            'id' => $product->id,
            'name' => $product->name,
            'unit' => $product->unit,
            'purchase_price' => $product->purchase_price,
            'gst_rate' => $product->gst_rate,
            'variants' => $product->variants->where('is_active', true)->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'name' => $variant->name,
                'unit' => $variant->unit,
                'purchase_price' => $variant->purchase_price,
                'gst_rate' => $variant->gst_rate,
            ])->values(),
        ])->values();

        return view('business.purchases.create', compact('suppliers', 'products', 'productCatalog'));
    }

    public function store(
        Request $request,
        StockService $stockService,
        AuditLogger $auditor,
    ): RedirectResponse {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());

        $validated = $request->validate([
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')->where('business_id', $business->id)->where('is_active', true),
            ],
            'purchase_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $business->id)->where('type', 'product')->where('is_active', true),
            ],
            'items.*.variant_id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->where('business_id', $business->id)->where('is_active', true),
            ],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.gst_rate' => ['required', 'numeric', 'between:0,100'],
        ]);

        $supplier = Supplier::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->findOrFail($validated['supplier_id']);

        $lineData = [];
        $subtotal = 0.0;
        $taxTotal = 0.0;
        foreach ($validated['items'] as $index => $item) {
            $product = Product::query()
                ->where('business_id', $business->id)
                ->where('type', 'product')
                ->with('variants')
                ->findOrFail($item['product_id']);
            $variant = null;

            if (! empty($item['variant_id'])) {
                $variant = ProductVariant::query()
                    ->where('business_id', $business->id)
                    ->where('product_id', $product->id)
                    ->where('is_active', true)
                    ->findOrFail($item['variant_id']);
            } elseif ($product->variants->isNotEmpty()) {
                throw ValidationException::withMessages([
                    "items.{$index}.variant_id" => 'Select a variant for this product.',
                ]);
            }

            $quantity = (float) $item['quantity'];
            $rate = (float) $item['rate'];
            $gstRate = (float) $item['gst_rate'];
            $taxable = round($quantity * $rate, 2);
            $tax = round($taxable * $gstRate / 100, 2);
            $subtotal += $taxable;
            $taxTotal += $tax;
            $lineData[] = [
                'product' => $product,
                'variant' => $variant,
                'description' => $product->name.($variant ? ' - '.$variant->name : ''),
                'quantity' => $quantity,
                'rate' => $rate,
                'gst_rate' => $gstRate,
                'taxable_amount' => $taxable,
                'line_total' => $taxable + $tax,
            ];
        }

        $purchase = DB::transaction(function () use ($business, $supplier, $validated, $lineData, $subtotal, $taxTotal, $stockService): Purchase {
            $lockedBusiness = Business::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();
            $nextNumber = (int) Purchase::withTrashed()
                ->where('business_id', $business->id)
                ->max('id') + 1;
            $purchase = Purchase::create([
                'vendor_id' => $business->vendor_id,
                'business_id' => $business->id,
                'supplier_id' => $supplier->id,
                'number' => 'PUR-'.$lockedBusiness->id.'-'.str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT),
                'reference' => $validated['reference'] ?? null,
                'purchase_date' => CarbonImmutable::parse($validated['purchase_date']),
                'status' => 'received',
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'grand_total' => round($subtotal + $taxTotal, 2),
                'amount_paid' => 0,
            ]);

            foreach ($lineData as $line) {
                $purchase->items()->create([
                    'product_id' => $line['product']->id,
                    'variant_id' => $line['variant']?->id,
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'rate' => $line['rate'],
                    'gst_rate' => $line['gst_rate'],
                    'taxable_amount' => $line['taxable_amount'],
                    'line_total' => $line['line_total'],
                ]);

                $stockService->adjust(
                    $business,
                    $line['product'],
                    (string) $line['quantity'],
                    'purchase',
                    'Purchase '.$purchase->number,
                    Purchase::class,
                    $purchase->id,
                    $line['variant'],
                );
            }

            return $purchase;
        });

        $auditor->record($request, 'purchase.received', Purchase::class, $purchase->id, null, $purchase->only([
            'number', 'supplier_id', 'grand_total', 'status',
        ]));

        return redirect()->route('business.purchases.index')->with('success', 'Purchase '.$purchase->number.' recorded.');
    }

    private function authorizeManagement(User $user): void
    {
        abort_unless(
            $user->vendor_id && ($user->hasRole('Vendor Owner') || $user->can('Manage purchases')),
            403,
        );
    }
}
