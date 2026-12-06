<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\AmountInWords;
use App\Services\Billing\GstCalculator;
use App\Services\Billing\InvoiceNumberService;
use App\Services\Inventory\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->attributes->get('business');
        $invoices = Invoice::query()
            ->where('business_id', $business->id)
            ->with('items')
            ->latest('invoice_date')
            ->paginate(20);

        return view('billing.invoices.index', compact('invoices'));
    }

    public function create(Request $request): View
    {
        $business = $request->attributes->get('business');

        return view('billing.invoices.create', $this->invoiceFormData($business, $request));
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);

        $query = trim($request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ])['q']);

        if (Str::length($query) < 2) {
            throw ValidationException::withMessages([
                'q' => 'Enter at least 2 characters to search products.',
            ]);
        }

        $like = '%'.$query.'%';
        $products = Product::query()
            ->select(['id', 'name', 'sku', 'barcode', 'hsn_sac', 'unit', 'selling_price', 'gst_rate'])
            ->with(['variants' => fn (HasMany $variants) => $variants
                ->where('is_active', true)
                ->select(['id', 'product_id', 'name', 'sku', 'barcode', 'unit', 'selling_price', 'gst_rate'])])
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->where(function (Builder $products) use ($like): void {
                $products
                    ->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('barcode', 'like', $like)
                    ->orWhereHas('variants', function (Builder $variants) use ($like): void {
                        $variants
                            ->where('is_active', true)
                            ->where(function (Builder $variantSearch) use ($like): void {
                                $variantSearch
                                    ->where('name', 'like', $like)
                                    ->orWhere('sku', 'like', $like)
                                    ->orWhere('barcode', 'like', $like);
                            });
                    });
            })
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json($products->map(fn (Product $product): array => $this->productSearchResult($product))->values());
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);

        $query = trim($request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ])['q']);

        if (Str::length($query) < 2) {
            throw ValidationException::withMessages([
                'q' => 'Enter at least 2 characters to search customers.',
            ]);
        }

        $like = '%'.$query.'%';
        $phoneDigits = $this->normalizePhone($query);
        $customers = Customer::query()
            ->select(['id', 'name', 'business_name', 'phone', 'email'])
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->where(function (Builder $customers) use ($like, $phoneDigits): void {
                $customers
                    ->where('name', 'like', $like)
                    ->orWhere('business_name', 'like', $like)
                    ->orWhere('email', 'like', $like);

                if (Str::length($phoneDigits) >= 3) {
                    $customers->orWhereRaw($this->normalizedPhoneExpression().' LIKE ?', ['%'.$phoneDigits.'%']);
                }
            })
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json($customers->map(fn (Customer $customer): array => $this->customerSearchResult($customer))->values());
    }

    public function matchCustomerPhone(Request $request): JsonResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);

        $phone = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ])['phone'];
        $normalizedPhone = $this->normalizePhone($phone);

        if (Str::length($normalizedPhone) < 7) {
            return response()->json(null);
        }

        $customer = $this->customerPhoneQuery($normalizedPhone, $business->id)
            ->where('is_active', true)
            ->select(['id', 'name', 'phone'])
            ->first();

        return response()->json([
            'customer' => $customer ? $this->customerSearchResult($customer) : null,
        ]);
    }

    public function edit(Request $request, Invoice $invoice): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        abort_unless($invoice->business_id === $business->id, 404);
        abort_if($invoice->status !== 'issued' || (float) $invoice->amount_received > 0, 403, 'Only unpaid, issued invoices can be edited.');

        $invoice->load(['items.product', 'items.variant']);

        return view('billing.invoices.create', $this->invoiceFormData($business, $request, $invoice) + compact('invoice'));
    }

    /**
     * @return array{products: \Illuminate\Database\Eloquent\Collection, selectedCustomer: Customer|null, selectedProductCatalog: Collection, hsnSuggestions: Collection}
     */
    private function invoiceFormData(Business $business, Request $request, ?Invoice $invoice = null): array
    {
        $oldItems = $request->old('items', []);
        $oldProductIds = is_array($oldItems) ? collect($oldItems)->pluck('product_id') : collect();
        $invoiceProductIds = $invoice?->items?->pluck('product_id') ?? collect();
        $selectedProductIds = $oldProductIds->merge($invoiceProductIds)->filter()->unique()->values();
        $products = Product::with(['variants' => fn ($query) => $query->where('is_active', true)])
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->whereIn('id', $selectedProductIds)
            ->get();
        $selectedCustomerId = (int) $request->old('customer_id', $invoice?->customer_id);
        $selectedCustomer = $selectedCustomerId > 0
            ? Customer::query()
                ->where('business_id', $business->id)
                ->where('is_active', true)
                ->find($selectedCustomerId)
            : null;
        $selectedProductCatalog = $products
            ->map(fn (Product $product): array => $this->productSearchResult($product))
            ->values();
        $hsnSuggestions = Product::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->whereNotNull('hsn_sac')
            ->distinct()
            ->orderBy('hsn_sac')
            ->limit(100)
            ->pluck('hsn_sac');

        return compact('products', 'selectedCustomer', 'selectedProductCatalog', 'hsnSuggestions');
    }

    /**
     * @return array{id: int, name: string, sku: string|null, barcode: string|null, hsn_sac: string|null, unit: string, selling_price: string, gst_rate: string, variants: array<int, array{id: int, name: string, sku: string|null, barcode: string|null, unit: string, selling_price: string, gst_rate: string|null}>}
     */
    private function productSearchResult(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'hsn_sac' => $product->hsn_sac,
            'unit' => $product->unit,
            'selling_price' => $product->selling_price,
            'gst_rate' => $product->gst_rate,
            'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'name' => $variant->name,
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'unit' => $variant->unit,
                'selling_price' => $variant->selling_price,
                'gst_rate' => $variant->gst_rate,
            ])->all(),
        ];
    }

    /**
     * @return array{id: int, name: string, phone: string|null}
     */
    private function customerSearchResult(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
        ];
    }

    public function store(
        Request $request,
        GstCalculator $gstCalculator,
        InvoiceNumberService $numberService,
        StockService $stockService,
        AuditLogger $auditor,
    ): Response {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);

        $newCustomerEnabled = $request->boolean('new_customer_enabled');
        $validated = $request->validate([
            'new_customer_enabled' => ['nullable', 'boolean'],
            'customer_id' => [
                Rule::requiredIf(! $newCustomerEnabled),
                'nullable',
                'integer',
                Rule::exists('customers', 'id')
                    ->where('business_id', $business->id)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'new_customer' => [$newCustomerEnabled ? 'required' : 'nullable', 'array'],
            'new_customer.name' => [Rule::requiredIf($newCustomerEnabled), 'nullable', 'string', 'max:150'],
            'new_customer.business_name' => ['nullable', 'string', 'max:150'],
            'new_customer.gstin' => [
                'nullable',
                'string',
                'size:15',
                Rule::unique('customers', 'gstin')->where('business_id', $business->id),
            ],
            'new_customer.email' => ['nullable', 'email', 'max:255'],
            'new_customer.phone' => [
                'nullable',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail) use ($business): void {
                    if ($attribute === 'new_customer.phone' && \is_string($value) && $value !== '' && $this->customerPhoneExists($value, $business->id)) {
                        $fail('A customer with this mobile number already exists. Select the existing customer instead.');
                    }
                },
            ],
            'invoice_type' => ['required', 'string', 'max:30'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'place_of_supply_state_code' => ['required', 'string', 'size:2'],
            'reverse_charge' => ['nullable', 'boolean'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'purchase_order_date' => ['nullable', 'date'],
            'dispatch_from' => ['nullable', 'string', 'max:255'],
            'date_of_supply' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $business->id),
            ],
            'items.*.save_as_product' => ['nullable', 'boolean'],
            'items.*.variant_id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->where('business_id', $business->id),
            ],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.hsn_sac' => ['nullable', 'string', 'max:20'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit' => ['required', 'string', 'max:20'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.gst_rate' => ['required', 'numeric', 'min:0'],
        ]);

        $this->validateInlineProducts($validated['items'], $business->id);

        if ($business->state_code === null || $business->state_code === '') {
            throw ValidationException::withMessages([
                'place_of_supply_state_code' => 'Set the business state code before creating an invoice.',
            ]);
        }

        $calculation = $gstCalculator->calculate(
            $validated['items'],
            $business->state_code,
            $validated['place_of_supply_state_code'],
        );

        $newCustomerData = $validated['new_customer'] ?? [];
        $invoice = DB::transaction(function () use ($request, $business, $validated, $newCustomerEnabled, $newCustomerData, $calculation, $numberService, $stockService, $auditor) {
            if ($newCustomerEnabled) {
                $customer = Customer::create([
                    'vendor_id' => $business->vendor_id,
                    'business_id' => $business->id,
                    'name' => $newCustomerData['name'],
                    'business_name' => $newCustomerData['business_name'] ?? null,
                    'gstin' => $newCustomerData['gstin'] ?? null,
                    'email' => $newCustomerData['email'] ?? null,
                    'phone' => $newCustomerData['phone'] ?? null,
                    'is_active' => true,
                ]);

                $auditor->record($request, 'customer.created', Customer::class, $customer->id, null, $customer->only([
                    'name', 'business_name', 'gstin', 'email', 'phone',
                ]));
            } else {
                $customer = Customer::query()
                    ->whereKey($validated['customer_id'])
                    ->where('business_id', $business->id)
                    ->where('is_active', true)
                    ->firstOrFail();
            }

            $number = $numberService->next($business, CarbonImmutable::parse($validated['invoice_date']));

            $invoice = Invoice::create([
                'vendor_id' => $business->vendor_id,
                'business_id' => $business->id,
                'customer_id' => $customer->id,
                'number' => $number,
                'type' => $validated['invoice_type'],
                'status' => 'issued',
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'] ?? null,
                'place_of_supply' => $validated['place_of_supply_state_code'],
                'reverse_charge' => $request->boolean('reverse_charge'),
                'reference_number' => $validated['reference_number'] ?? null,
                'purchase_order_date' => $validated['purchase_order_date'] ?? null,
                'dispatch_from' => $validated['dispatch_from'] ?? null,
                'date_of_supply' => $validated['date_of_supply'] ?? null,
                'subtotal' => $calculation['subtotal'],
                'discount_total' => $calculation['discount'],
                'taxable_value' => $calculation['taxable'],
                'cgst_total' => $calculation['cgst'],
                'sgst_total' => $calculation['sgst'],
                'igst_total' => $calculation['igst'],
                'grand_total' => $calculation['grand_total'],
                'balance_due' => $calculation['grand_total'],
            ]);

            foreach ($validated['items'] as $loopIndex => $item) {
                $quantity = (float) $item['quantity'];
                $rate = (float) $item['rate'];
                $discount = (float) ($item['discount'] ?? 0);
                $gstRate = (float) $item['gst_rate'];
                $taxable = max(0, ($quantity * $rate) - $discount);
                $tax = $taxable * ($gstRate / 100);
                $product = null;
                $variant = null;

                if (! empty($item['product_id'])) {
                    $product = Product::whereKey($item['product_id'])
                        ->with(['variants' => fn ($query) => $query->where('is_active', true)])
                        ->where('business_id', $business->id)
                        ->firstOrFail();
                } elseif (! empty($item['save_as_product'])) {
                    $openingStock = 999999;
                    $product = Product::create([
                        'vendor_id' => $business->vendor_id,
                        'business_id' => $business->id,
                        'name' => $item['description'],
                        'sku' => null,
                        'hsn_sac' => $item['hsn_sac'] ?? null,
                        'type' => 'product',
                        'unit' => $item['unit'],
                        'purchase_price' => 0,
                        'selling_price' => $rate,
                        'gst_rate' => $gstRate,
                        'opening_stock' => $openingStock,
                        'current_stock' => $openingStock,
                        'minimum_stock' => 0,
                        'is_active' => true,
                    ]);

                    if ($openingStock > 0) {
                        StockMovement::create([
                            'vendor_id' => $business->vendor_id,
                            'business_id' => $business->id,
                            'product_id' => $product->id,
                            'quantity' => $openingStock,
                            'balance_after' => $openingStock,
                            'movement_type' => 'opening',
                            'reason' => 'Opening stock recorded while creating invoice product',
                            'created_by' => $request->user()->id,
                        ]);
                    }
                }

                if (! empty($item['variant_id'])) {
                    abort_if(! $product, 422, 'A variant must belong to a selected product.');
                    $variant = ProductVariant::whereKey($item['variant_id'])
                        ->where('product_id', $product->id)
                        ->where('business_id', $business->id)
                        ->where('is_active', true)
                        ->firstOrFail();
                } elseif ($product?->variants->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        "items.{$loopIndex}.variant_id" => 'Select a pack size for this product.',
                    ]);
                }

                $cgst = $business->state_code === $validated['place_of_supply_state_code'] ? $tax / 2 : 0;
                $sgst = $business->state_code === $validated['place_of_supply_state_code'] ? $tax / 2 : 0;
                $igst = $business->state_code === $validated['place_of_supply_state_code'] ? 0 : $tax;

                $invoice->items()->create([
                    'product_id' => $product?->id,
                    'variant_id' => $variant?->id,
                    'description' => $item['description'],
                    'hsn_sac' => $product?->hsn_sac ?: ($item['hsn_sac'] ?? null),
                    'quantity' => $quantity,
                    'unit' => $item['unit'],
                    'rate' => $rate,
                    'discount' => $discount,
                    'taxable_amount' => $taxable,
                    'gst_rate' => $gstRate,
                    'cgst' => $cgst,
                    'sgst' => $sgst,
                    'igst' => $igst,
                    'line_total' => $taxable + $tax,
                ]);

                if ($product?->type === 'product') {
                    $stockService->adjust(
                        $business,
                        $product,
                        (string) (-1 * $quantity),
                        'sale',
                        'Invoice '.$invoice->number,
                        Invoice::class,
                        $invoice->id,
                        $variant,
                    );
                }
            }

            return $invoice;
        });

        $auditor->record($request, 'invoice.created', Invoice::class, $invoice->id, null, $invoice->only(['number', 'grand_total', 'status']));

        return redirect()->route('business.invoices.index')->with('success', 'Invoice '.$invoice->number.' created.');
    }

    public function update(
        Request $request,
        Invoice $invoice,
        GstCalculator $gstCalculator,
        StockService $stockService,
        AuditLogger $auditor,
    ): Response {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        abort_unless($invoice->business_id === $business->id, 404);
        abort_if($invoice->status !== 'issued' || (float) $invoice->amount_received > 0, 403, 'Only unpaid, issued invoices can be edited.');
        $before = $invoice->only(['number', 'grand_total', 'status']);

        $validated = $request->validate([
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')
                    ->where('business_id', $business->id)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'invoice_type' => ['required', 'string', 'max:30'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'place_of_supply_state_code' => ['required', 'string', 'size:2'],
            'reverse_charge' => ['nullable', 'boolean'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'purchase_order_date' => ['nullable', 'date'],
            'dispatch_from' => ['nullable', 'string', 'max:255'],
            'date_of_supply' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $business->id),
            ],
            'items.*.variant_id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->where('business_id', $business->id),
            ],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.hsn_sac' => ['nullable', 'string', 'max:20'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit' => ['required', 'string', 'max:20'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.gst_rate' => ['required', 'numeric', 'min:0'],
        ]);

        if ($business->state_code === null || $business->state_code === '') {
            throw ValidationException::withMessages([
                'place_of_supply_state_code' => 'Set the business state code before updating an invoice.',
            ]);
        }

        $calculation = $gstCalculator->calculate(
            $validated['items'],
            $business->state_code,
            $validated['place_of_supply_state_code'],
        );

        DB::transaction(function () use ($request, $business, $invoice, $validated, $calculation, $stockService): void {
            $lockedInvoice = Invoice::query()
                ->where('business_id', $business->id)
                ->with(['items.variant'])
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($lockedInvoice->status !== 'issued' || (float) $lockedInvoice->amount_received > 0) {
                throw ValidationException::withMessages([
                    'invoice' => 'Only unpaid, issued invoices can be edited.',
                ]);
            }

            foreach ($lockedInvoice->items as $oldItem) {
                if (! $oldItem->product_id) {
                    continue;
                }

                $product = Product::query()->whereKey($oldItem->product_id)->where('business_id', $business->id)->firstOrFail();
                if ($product->type !== 'product') {
                    continue;
                }

                $stockService->adjust(
                    $business,
                    $product,
                    (string) $oldItem->quantity,
                    'adjustment',
                    'Reversing previous lines for invoice '.$lockedInvoice->number.' edit',
                    Invoice::class,
                    $lockedInvoice->id,
                    $oldItem->variant,
                );
            }

            $lockedInvoice->update([
                'customer_id' => $validated['customer_id'],
                'type' => $validated['invoice_type'],
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'] ?? null,
                'place_of_supply' => $validated['place_of_supply_state_code'],
                'reverse_charge' => $request->boolean('reverse_charge'),
                'reference_number' => $validated['reference_number'] ?? null,
                'purchase_order_date' => $validated['purchase_order_date'] ?? null,
                'dispatch_from' => $validated['dispatch_from'] ?? null,
                'date_of_supply' => $validated['date_of_supply'] ?? null,
                'subtotal' => $calculation['subtotal'],
                'discount_total' => $calculation['discount'],
                'taxable_value' => $calculation['taxable'],
                'cgst_total' => $calculation['cgst'],
                'sgst_total' => $calculation['sgst'],
                'igst_total' => $calculation['igst'],
                'round_off' => 0,
                'grand_total' => $calculation['grand_total'],
                'balance_due' => $calculation['grand_total'],
            ]);
            $lockedInvoice->items()->delete();

            foreach ($validated['items'] as $loopIndex => $item) {
                $product = null;
                $variant = null;
                if (! empty($item['product_id'])) {
                    $product = Product::query()
                        ->with(['variants' => fn ($query) => $query->where('is_active', true)])
                        ->where('business_id', $business->id)
                        ->findOrFail($item['product_id']);
                }

                if (! empty($item['variant_id'])) {
                    abort_if(! $product, 422, 'A variant must belong to a selected product.');
                    $variant = ProductVariant::query()
                        ->where('product_id', $product->id)
                        ->where('business_id', $business->id)
                        ->where('is_active', true)
                        ->findOrFail($item['variant_id']);
                } elseif ($product?->variants->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        "items.{$loopIndex}.variant_id" => 'Select a pack size for this product.',
                    ]);
                }

                $quantity = (float) $item['quantity'];
                $rate = (float) $item['rate'];
                $discount = (float) ($item['discount'] ?? 0);
                $gstRate = (float) $item['gst_rate'];
                $taxable = max(0, ($quantity * $rate) - $discount);
                $tax = $taxable * ($gstRate / 100);
                $isIntraState = $business->state_code === $validated['place_of_supply_state_code'];
                $lockedInvoice->items()->create([
                    'product_id' => $product?->id,
                    'variant_id' => $variant?->id,
                    'description' => $item['description'],
                    'hsn_sac' => $product?->hsn_sac ?: ($item['hsn_sac'] ?? null),
                    'quantity' => $quantity,
                    'unit' => $item['unit'],
                    'rate' => $rate,
                    'discount' => $discount,
                    'taxable_amount' => $taxable,
                    'gst_rate' => $gstRate,
                    'cgst' => $isIntraState ? $tax / 2 : 0,
                    'sgst' => $isIntraState ? $tax / 2 : 0,
                    'igst' => $isIntraState ? 0 : $tax,
                    'line_total' => $taxable + $tax,
                ]);

                if ($product?->type === 'product') {
                    $stockService->adjust(
                        $business,
                        $product,
                        (string) (-1 * $quantity),
                        'sale',
                        'Invoice '.$lockedInvoice->number,
                        Invoice::class,
                        $lockedInvoice->id,
                        $variant,
                    );
                }
            }
        });

        $invoice->refresh();
        $auditor->record($request, 'invoice.updated', Invoice::class, $invoice->id, $before, $invoice->only(['number', 'grand_total', 'status']));

        return redirect()->route('business.invoices.index')->with('success', 'Invoice '.$invoice->number.' updated.');
    }

    public function cancel(Request $request, Invoice $invoice, AuditLogger $auditor): RedirectResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        abort_unless($invoice->business_id === $business->id, 404);

        $previousStatus = DB::transaction(function () use ($business, $invoice): string {
            $lockedInvoice = Invoice::query()
                ->where('business_id', $business->id)
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($lockedInvoice->status === 'cancelled') {
                throw ValidationException::withMessages(['invoice' => 'This invoice is already cancelled.']);
            }

            $previousStatus = $lockedInvoice->status;
            $lockedInvoice->update(['status' => 'cancelled']);

            return $previousStatus;
        });

        $auditor->record($request, 'invoice.cancelled', Invoice::class, $invoice->id, ['status' => $previousStatus], ['status' => 'cancelled']);

        return redirect()->route('business.invoices.index')->with('success', 'Invoice '.$invoice->number.' cancelled.');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function validateInlineProducts(array $items, int $businessId): void
    {
        foreach ($items as $index => $item) {
            if (empty($item['save_as_product'])) {
                continue;
            }

            if (! empty($item['product_id'])) {
                throw ValidationException::withMessages([
                    "items.{$index}.save_as_product" => 'Choose an existing product or save a new one, not both.',
                ]);
            }

            if (Str::length($item['description']) > 150) {
                throw ValidationException::withMessages([
                    "items.{$index}.description" => 'Product names cannot exceed 150 characters.',
                ]);
            }

            if ($this->productNameExists($item['description'], $businessId)) {
                throw ValidationException::withMessages([
                    "items.{$index}.description" => 'This product already exists in your catalog. Select it from the product list, or edit it to add a variant.',
                ]);
            }
        }
    }

    private function customerPhoneExists(string $phone, int $businessId): bool
    {
        $normalizedPhone = $this->normalizePhone($phone);
        if (\strlen($normalizedPhone) < 7) {
            return false;
        }

        return $this->customerPhoneQuery($normalizedPhone, $businessId)->exists();
    }

    private function customerPhoneQuery(string $normalizedPhone, int $businessId): Builder
    {
        return Customer::query()
            ->where('business_id', $businessId)
            ->whereNotNull('phone')
            ->whereRaw(
                $this->normalizedPhoneExpression().' IN (?, ?, ?)',
                [$normalizedPhone, '91'.$normalizedPhone, '0'.$normalizedPhone],
            );
    }

    private function normalizedPhoneExpression(): string
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '(', ''), ')', ''), '.', '')";
    }

    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone ?? '') ?? '';

        if (\strlen($digits) > 10 && str_starts_with($digits, '91')) {
            return substr($digits, -10);
        }

        if (\strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }

        return $digits;
    }

    private function productNameExists(string $name, int $businessId): bool
    {
        return Product::query()
            ->where('business_id', $businessId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower(trim($name))])
            ->exists();
    }

    public function pdf(Request $request, Invoice $invoice)
    {
        $business = $request->attributes->get('business');
        abort_unless($invoice->business_id === $business->id, 403);
        $invoice->load(['items', 'business.bankAccounts', 'customer']);
        $amountInWords = app(AmountInWords::class)->convert($invoice->grand_total);

        $pdf = app('dompdf.wrapper')->loadView('billing.invoices.pdf', compact('invoice', 'business', 'amountInWords'));

        return $pdf->download($invoice->number.'.pdf');
    }
}
