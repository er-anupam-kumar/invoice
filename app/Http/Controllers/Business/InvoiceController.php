<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\GstCalculator;
use App\Services\Billing\InvoiceNumberService;
use App\Services\Inventory\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $customers = Customer::where('business_id', $business->id)->where('is_active', true)->get();
        $products = Product::with(['variants' => fn ($query) => $query->where('is_active', true)])
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->get();
        $productCatalog = $products->map(fn (Product $product): array => [
            'id' => $product->id,
            'name' => $product->name,
            'hsn_sac' => $product->hsn_sac,
            'unit' => $product->unit,
            'selling_price' => $product->selling_price,
            'gst_rate' => $product->gst_rate,
            'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'name' => $variant->name,
                'unit' => $variant->unit,
                'selling_price' => $variant->selling_price,
                'gst_rate' => $variant->gst_rate,
            ])->values(),
        ])->values();
        $hsnSuggestions = $products->pluck('hsn_sac')->filter()->unique()->values();

        return view('billing.invoices.create', compact('customers', 'products', 'productCatalog', 'hsnSuggestions'));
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

        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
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

        $customer = Customer::whereKey($validated['customer_id'])->where('business_id', $business->id)->firstOrFail();
        abort_unless($customer, 403);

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

        $invoice = DB::transaction(function () use ($request, $business, $validated, $customer, $calculation, $numberService, $stockService) {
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

                if (! empty($item['product_id'])) {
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

    public function pdf(Request $request, Invoice $invoice)
    {
        $business = $request->attributes->get('business');
        abort_unless($invoice->business_id === $business->id, 403);
        $invoice->load(['items', 'business.bankAccounts', 'customer']);
        $amountInWords = app(\App\Services\Billing\AmountInWords::class)->convert($invoice->grand_total);

        $pdf = app('dompdf.wrapper')->loadView('billing.invoices.pdf', compact('invoice', 'business', 'amountInWords'));
        return $pdf->download($invoice->number.'.pdf');
    }
}
