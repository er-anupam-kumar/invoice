<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->attributes->get('business');
        $this->authorizeManagement($request->user());
        $search = $request->string('search')->toString();

        $products = Product::query()
            ->where('business_id', $business->id)
            ->with('variants')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('hsn_sac', 'like', "%{$search}%")
                        ->orWhereHas('variants', function ($variants) use ($search) {
                            $variants->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%")
                                ->orWhere('barcode', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('business.products.index', compact('products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $business = $request->attributes->get('business');
        $this->authorizeManagement($user);
        $hasVariants = is_array($request->input('variants')) && count($request->input('variants')) > 0;
        $stockRules = $request->input('type') === 'product' && ! $hasVariants
            ? ['required', 'numeric', 'min:0']
            : ['nullable', 'numeric', 'min:0'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['product', 'service'])],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->where('business_id', $business->id)],
            'barcode' => ['nullable', 'string', 'max:100'],
            'hsn_sac' => ['nullable', 'string', 'max:20'],
            'unit' => ['required', 'string', 'max:20'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'gst_rate' => ['required', 'numeric', 'between:0,100'],
            'opening_stock' => $stockRules,
            'minimum_stock' => $stockRules,
            'description' => ['nullable', 'string', 'max:2000'],
            'variants' => ['nullable', 'array'],
            'variants.*.name' => ['required', 'string', 'max:100'],
            'variants.*.sku' => [
                'nullable',
                'string',
                'max:100',
                'distinct',
                Rule::unique('product_variants', 'sku')->where('business_id', $business->id),
            ],
            'variants.*.barcode' => ['nullable', 'string', 'max:100'],
            'variants.*.unit' => ['required', 'string', 'max:20'],
            'variants.*.purchase_price' => ['required', 'numeric', 'min:0'],
            'variants.*.selling_price' => ['required', 'numeric', 'min:0'],
            'variants.*.gst_rate' => ['nullable', 'numeric', 'between:0,100'],
            'variants.*.opening_stock' => ['required', 'numeric', 'min:0'],
            'variants.*.minimum_stock' => ['required', 'numeric', 'min:0'],
        ]);

        if ($validated['type'] === 'service' && ! empty($validated['variants'])) {
            return back()
                ->withErrors(['variants' => 'Services cannot have inventory variants.'])
                ->withInput();
        }

        $product = DB::transaction(function () use ($validated, $business, $user): Product {
            $variants = $validated['variants'] ?? [];
            $product = Product::create([
                'vendor_id' => $business->vendor_id,
                'business_id' => $business->id,
                'name' => $validated['name'],
                'type' => $validated['type'],
                'sku' => $validated['sku'] ?? null,
                'barcode' => $validated['barcode'] ?? null,
                'hsn_sac' => $validated['hsn_sac'] ?? null,
                'unit' => $validated['unit'],
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'gst_rate' => $validated['gst_rate'],
                'opening_stock' => empty($variants) ? ($validated['opening_stock'] ?? 0) : 0,
                'current_stock' => empty($variants) ? ($validated['opening_stock'] ?? 0) : 0,
                'minimum_stock' => empty($variants) ? ($validated['minimum_stock'] ?? 0) : 0,
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            if ($variants) {
                foreach ($variants as $variantData) {
                    $variant = $product->variants()->create([
                        'vendor_id' => $business->vendor_id,
                        'business_id' => $business->id,
                        'name' => $variantData['name'],
                        'sku' => $variantData['sku'] ?? null,
                        'barcode' => $variantData['barcode'] ?? null,
                        'unit' => $variantData['unit'],
                        'purchase_price' => $variantData['purchase_price'],
                        'selling_price' => $variantData['selling_price'],
                        'gst_rate' => $variantData['gst_rate'] ?? null,
                        'opening_stock' => $variantData['opening_stock'],
                        'current_stock' => $variantData['opening_stock'],
                        'minimum_stock' => $variantData['minimum_stock'],
                        'is_active' => true,
                    ]);

                    if ((float) $variant->opening_stock > 0) {
                        StockMovement::create([
                            'vendor_id' => $business->vendor_id,
                            'business_id' => $business->id,
                            'product_id' => $product->id,
                            'variant_id' => $variant->id,
                            'quantity' => $variant->opening_stock,
                            'balance_after' => $variant->opening_stock,
                            'movement_type' => 'opening',
                            'reason' => 'Opening stock',
                            'created_by' => $user->id,
                        ]);
                    }
                }
            } elseif ((float) $product->opening_stock > 0) {
                StockMovement::create([
                    'vendor_id' => $business->vendor_id,
                    'business_id' => $business->id,
                    'product_id' => $product->id,
                    'quantity' => $product->opening_stock,
                    'balance_after' => $product->opening_stock,
                    'movement_type' => 'opening',
                    'reason' => 'Opening stock',
                    'created_by' => $user->id,
                ]);
            }

            return $product;
        });

        return redirect()->route('business.products.index')->with('success', "{$product->name} added to products.");
    }

    public function toggleStatus(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeManagement($request->user());
        $business = $request->attributes->get('business');
        abort_unless($product->business_id === $business->id, 404);
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', 'Product status updated.');
    }

    private function authorizeManagement(User $user): void
    {
        abort_unless(
            $user->vendor_id && ($user->hasRole('Vendor Owner') || $user->can('Manage products')),
            403,
        );
    }
}
