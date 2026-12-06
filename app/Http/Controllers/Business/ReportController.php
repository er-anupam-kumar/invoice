<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeView($request->user());
        [$startDate, $endDate] = $this->dateRange($request);

        return view('business.reports.index', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'metrics' => $this->metrics($business->id, $startDate, $endDate),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $user = $request->user();
        $this->authorizeView($user);
        abort_unless($user->hasRole('Vendor Owner') || $user->can('Export reports'), 403);
        [$startDate, $endDate] = $this->dateRange($request);
        $metrics = $this->metrics($business->id, $startDate, $endDate);

        return response()->streamDownload(function () use ($metrics, $startDate, $endDate): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Business report', $startDate->toDateString(), $endDate->toDateString()]);
            fputcsv($stream, ['Metric', 'Amount']);
            foreach ($metrics as $label => $value) {
                fputcsv($stream, [$label, $value]);
            }
            fclose($stream);
        }, 'business-report-'.$startDate->format('Ymd').'-'.$endDate->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function dateRange(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $endDate = isset($validated['to'])
            ? CarbonImmutable::parse($validated['to'])->startOfDay()
            : CarbonImmutable::today();
        $startDate = isset($validated['from'])
            ? CarbonImmutable::parse($validated['from'])->startOfDay()
            : $endDate->startOfMonth();

        if ($startDate->greaterThan($endDate)) {
            throw ValidationException::withMessages([
                'from' => 'The start date must be on or before the end date.',
            ]);
        }

        return [$startDate, $endDate];
    }

    /**
     * @return array<string, int|float>
     */
    private function metrics(int $businessId, CarbonImmutable $startDate, CarbonImmutable $endDate): array
    {
        $invoices = Invoice::query()
            ->where('business_id', $businessId)
            ->whereIn('status', ['issued', 'paid'])
            ->whereIn('type', ['tax_invoice', 'non_gst', 'bill_of_supply'])
            ->whereBetween('invoice_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('COUNT(*) as invoice_count, COALESCE(SUM(subtotal), 0) as sales_subtotal, COALESCE(SUM(discount_total), 0) as sales_discount, COALESCE(SUM(taxable_value), 0) as sales_taxable, COALESCE(SUM(cgst_total), 0) as cgst, COALESCE(SUM(sgst_total), 0) as sgst, COALESCE(SUM(igst_total), 0) as igst, COALESCE(SUM(grand_total), 0) as sales_total, COALESCE(SUM(amount_received), 0) as sales_received')
            ->first();

        $outstanding = Invoice::query()
            ->where('business_id', $businessId)
            ->where('status', 'issued')
            ->whereIn('type', ['tax_invoice', 'non_gst', 'bill_of_supply'])
            ->sum('balance_due');
        $purchases = Purchase::query()
            ->where('business_id', $businessId)
            ->where('status', 'received')
            ->whereBetween('purchase_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('COUNT(*) as purchase_count, COALESCE(SUM(subtotal), 0) as purchase_subtotal, COALESCE(SUM(tax_total), 0) as purchase_tax, COALESCE(SUM(grand_total), 0) as purchase_total')
            ->first();
        $expenses = Expense::query()
            ->where('business_id', $businessId)
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');
        $payments = Payment::query()
            ->where('business_id', $businessId)
            ->where('type', 'receipt')
            ->whereBetween('payment_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        return [
            'Invoices issued' => (int) $invoices->invoice_count,
            'Sales subtotal' => (float) $invoices->sales_subtotal,
            'Sales discounts' => (float) $invoices->sales_discount,
            'Taxable sales' => (float) $invoices->sales_taxable,
            'CGST collected' => (float) $invoices->cgst,
            'SGST collected' => (float) $invoices->sgst,
            'IGST collected' => (float) $invoices->igst,
            'Sales total' => (float) $invoices->sales_total,
            'Payments received' => (float) $payments,
            'Outstanding invoices' => (float) $outstanding,
            'Purchases recorded' => (int) $purchases->purchase_count,
            'Purchase subtotal' => (float) $purchases->purchase_subtotal,
            'Purchase tax' => (float) $purchases->purchase_tax,
            'Purchase total' => (float) $purchases->purchase_total,
            'Expenses' => (float) $expenses,
        ];
    }

    private function authorizeView(User $user): void
    {
        abort_unless(
            $user->vendor_id && ($user->hasRole('Vendor Owner') || $user->can('View reports')),
            403,
        );
    }
}
