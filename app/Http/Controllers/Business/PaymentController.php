<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());

        $payments = Payment::query()
            ->where('business_id', $business->id)
            ->where('type', 'receipt')
            ->with(['party', 'allocations.invoice'])
            ->latest('payment_date')
            ->latest('id')
            ->paginate(20);

        return view('business.payments.index', compact('payments'));
    }

    public function create(Request $request): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());

        $invoices = Invoice::query()
            ->where('business_id', $business->id)
            ->where('status', 'issued')
            ->where('balance_due', '>', 0)
            ->with('customer')
            ->orderBy('invoice_date')
            ->get();

        return view('business.payments.create', compact('invoices'));
    }

    public function store(Request $request, AuditLogger $auditor): RedirectResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());

        $validated = $request->validate([
            'invoice_id' => [
                'required',
                'integer',
                Rule::exists('invoices', 'id')->where('business_id', $business->id)->where('status', 'issued'),
            ],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'method' => ['required', Rule::in(['cash', 'bank_transfer', 'upi', 'cheque', 'card', 'other'])],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payment = DB::transaction(function () use ($business, $validated): Payment {
            $invoice = Invoice::query()
                ->where('business_id', $business->id)
                ->lockForUpdate()
                ->findOrFail($validated['invoice_id']);
            $amount = round((float) $validated['amount'], 2);
            $balanceDue = round((float) $invoice->balance_due, 2);

            if ($amount > $balanceDue) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment cannot exceed the invoice balance due.',
                ]);
            }

            $customer = Customer::query()
                ->where('business_id', $business->id)
                ->findOrFail($invoice->customer_id);
            $payment = Payment::create([
                'vendor_id' => $business->vendor_id,
                'business_id' => $business->id,
                'type' => 'receipt',
                'party_type' => Customer::class,
                'party_id' => $customer->id,
                'amount' => $amount,
                'payment_date' => $validated['payment_date'],
                'method' => $validated['method'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'invoice_id' => $invoice->id,
                'amount' => $amount,
            ]);

            $amountReceived = round((float) $invoice->amount_received + $amount, 2);
            $remainingBalance = max(0, round((float) $invoice->grand_total - $amountReceived, 2));
            $invoice->update([
                'amount_received' => $amountReceived,
                'balance_due' => $remainingBalance,
                'status' => $remainingBalance <= 0.0 ? 'paid' : 'issued',
            ]);

            return $payment;
        });

        $auditor->record($request, 'payment.received', Payment::class, $payment->id, null, $payment->only([
            'amount', 'payment_date', 'method', 'reference',
        ]));

        return redirect()->route('business.payments.index')->with('success', 'Payment recorded.');
    }

    private function authorizeManagement(User $user): void
    {
        abort_unless(
            $user->vendor_id && ($user->hasRole('Vendor Owner') || $user->can('Manage payments')),
            403,
        );
    }
}
