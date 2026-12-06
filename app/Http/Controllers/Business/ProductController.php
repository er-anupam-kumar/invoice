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
use Illuminate\Support\Str;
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
            'name' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail) use ($business): void {
                    if ($attribute === 'name' && \is_string($value) && $this->productNameExists($value, $business->id)) {
                        $fail('A product or service with this name already exists. Search the catalog and edit it to add variants instead of creating a duplicate.');
                    }
                },
            ],
            'type' => ['required', Rule::in(['product', 'service'])],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->where('business_id', $business->id)],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->where('business_id', $business->id)],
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
            'variants.*.barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('product_variants', 'barcode')->where('business_id', $business->id),
            ],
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

    public function edit(Request $request, Product $product): View
    {
        $business = $request->attributes->get('business');
        $this->authorizeManagement($request->user());
        abort_unless($product->business_id === $business->id, 404);
        $product->load('variants');
        $variantRows = $product->variants->map(fn (ProductVariant $variant): array => [
            'id' => $variant->id,
            'name' => $variant->name,
            'sku' => $variant->sku,
            'barcode' => $variant->barcode,
            'unit' => $variant->unit,
            'purchase_price' => $variant->purchase_price,
            'selling_price' => $variant->selling_price,
            'gst_rate' => $variant->gst_rate,
            'minimum_stock' => $variant->minimum_stock,
            'is_active' => $variant->is_active,
        ])->all();

        return view('business.products.edit', compact('product', 'variantRows'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $business = $request->attributes->get('business');
        $this->authorizeManagement($user);
        abort_unless($product->business_id === $business->id, 404);

        $variantRules = [
            'variants' => ['nullable', 'array'],
        ];

        foreach ((array) $request->input('variants', []) as $index => $variantData) {
            $variantData = is_array($variantData) ? $variantData : [];
            $variantId = filter_var($variantData['id'] ?? null, FILTER_VALIDATE_INT);
            if ($variantId === false || $variantId < 1) {
                $variantId = null;
            }

            $variantSkuRule = Rule::unique('product_variants', 'sku')->where('business_id', $business->id);
            $variantBarcodeRule = Rule::unique('product_variants', 'barcode')->where('business_id', $business->id);
            if ($variantId !== null) {
                $variantSkuRule->ignore($variantId);
                $variantBarcodeRule->ignore($variantId);
            }

            $variantRules["variants.{$index}.id"] = [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')
                    ->where('business_id', $business->id)
                    ->where('product_id', $product->id)
                    ->whereNull('deleted_at'),
            ];
            $variantRules["variants.{$index}.name"] = ['required', 'string', 'max:100'];
            $variantRules["variants.{$index}.sku"] = ['nullable', 'string', 'max:100', 'distinct', $variantSkuRule];
            $variantRules["variants.{$index}.barcode"] = ['nullable', 'string', 'max:100', $variantBarcodeRule];
            $variantRules["variants.{$index}.unit"] = ['required', 'string', 'max:20'];
            $variantRules["variants.{$index}.purchase_price"] = ['required', 'numeric', 'min:0'];
            $variantRules["variants.{$index}.selling_price"] = ['required', 'numeric', 'min:0'];
            $variantRules["variants.{$index}.gst_rate"] = ['nullable', 'numeric', 'between:0,100'];
            $variantRules["variants.{$index}.minimum_stock"] = ['required', 'numeric', 'min:0'];
            $variantRules["variants.{$index}.is_active"] = ['required', 'boolean'];
            $variantRules["variants.{$index}.opening_stock"] = $variantId === null
                ? ['required', 'numeric', 'min:0']
                : ['nullable', 'numeric', 'min:0'];
        }

        $validated = $request->validate(array_merge([
            'name' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail) use ($business, $product): void {
                    if ($attribute === 'name' && \is_string($value) && $this->productNameExists($value, $business->id, $product)) {
                        $fail('A product or service with this name already exists. Search the catalog and edit it to add variants instead of creating a duplicate.');
                    }
                },
            ],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->where('business_id', $business->id)->ignore($product),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')->where('business_id', $business->id)->ignore($product),
            ],
            'hsn_sac' => ['nullable', 'string', 'max:20'],
            'unit' => ['required', 'string', 'max:20'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'gst_rate' => ['required', 'numeric', 'between:0,100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], $variantRules));

        if ($product->type === 'service' && ! empty($validated['variants'])) {
            return back()
                ->withErrors(['variants' => 'Services cannot have inventory variants.'])
                ->withInput();
        }

        DB::transaction(function () use ($validated, $business, $product, $user): void {
            $product->update([
                'name' => $validated['name'],
                'sku' => $validated['sku'] ?? null,
                'barcode' => $validated['barcode'] ?? null,
                'hsn_sac' => $validated['hsn_sac'] ?? null,
                'unit' => $validated['unit'],
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'gst_rate' => $validated['gst_rate'],
                'description' => $validated['description'] ?? null,
            ]);

            foreach ($validated['variants'] ?? [] as $variantData) {
                $variantAttributes = [
                    'name' => $variantData['name'],
                    'sku' => $variantData['sku'] ?? null,
                    'barcode' => $variantData['barcode'] ?? null,
                    'unit' => $variantData['unit'],
                    'purchase_price' => $variantData['purchase_price'],
                    'selling_price' => $variantData['selling_price'],
                    'gst_rate' => $variantData['gst_rate'] ?? null,
                    'minimum_stock' => $variantData['minimum_stock'],
                    'is_active' => $variantData['is_active'],
                ];

                if (! empty($variantData['id'])) {
                    $product->variants()
                        ->where('business_id', $business->id)
                        ->whereKey($variantData['id'])
                        ->firstOrFail()
                        ->update($variantAttributes);

                    continue;
                }

                $openingStock = $variantData['opening_stock'];
                $variant = $product->variants()->create($variantAttributes + [
                    'vendor_id' => $business->vendor_id,
                    'business_id' => $business->id,
                    'opening_stock' => $openingStock,
                    'current_stock' => $openingStock,
                ]);

                if ((float) $openingStock > 0) {
                    StockMovement::create([
                        'vendor_id' => $business->vendor_id,
                        'business_id' => $business->id,
                        'product_id' => $product->id,
                        'variant_id' => $variant->id,
                        'quantity' => $openingStock,
                        'balance_after' => $openingStock,
                        'movement_type' => 'opening',
                        'reason' => 'Opening stock',
                        'created_by' => $user->id,
                    ]);
                }
            }
        });

        return redirect()->route('business.products.index')->with('success', "{$product->name} updated.");
    }

    private function productNameExists(string $name, int $businessId, ?Product $except = null): bool
    {
        return Product::query()
            ->where('business_id', $businessId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower(trim($name))])
            ->when($except, fn ($query) => $query->where('id', '!=', $except->id))
            ->exists();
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
