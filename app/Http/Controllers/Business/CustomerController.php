<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());
        $search = $request->string('search')->toString();
        $phoneSearch = $this->normalizePhone($search);
        if (\strlen($phoneSearch) < 3) {
            $phoneSearch = '';
        }

        $customers = Customer::query()
            ->where('business_id', $business->id)
            ->when($search !== '', function ($query) use ($search, $phoneSearch) {
                $query->where(function ($query) use ($search, $phoneSearch) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('business_name', 'like', "%{$search}%")
                        ->orWhere('gstin', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->when($phoneSearch !== '', function ($query) use ($phoneSearch): void {
                            $query->orWhereRaw(
                                "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '(', ''), ')', ''), '.', '') LIKE ?",
                                ["%{$phoneSearch}%"],
                            );
                        });
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('business.customers.index', compact('customers'));
    }

    public function store(Request $request, AuditLogger $auditor): RedirectResponse
    {
        $user = $request->user();
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($user);
        $validated = $this->validatedCustomer($request, $business->id);

        $customer = Customer::create(array_merge($validated, [
            'vendor_id' => $business->vendor_id,
            'business_id' => $business->id,
            'is_active' => true,
        ]));

        $auditor->record($request, 'customer.created', Customer::class, $customer->id, null, $customer->only([
            'name', 'business_name', 'gstin', 'email', 'phone',
        ]));

        return redirect()->route('business.customers.index')->with('success', 'Customer added.');
    }

    public function edit(Request $request, Customer $customer): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());
        abort_unless($customer->business_id === $business->id, 404);

        $customers = Customer::query()
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->paginate(20);

        return view('business.customers.index', compact('customers', 'customer'));
    }

    public function update(Request $request, Customer $customer, AuditLogger $auditor): RedirectResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());
        abort_unless($customer->business_id === $business->id, 404);
        $validated = $this->validatedCustomer($request, $business->id, $customer);
        $before = $customer->only(['name', 'business_name', 'gstin', 'email', 'phone', 'billing_address', 'shipping_address', 'state', 'state_code', 'opening_balance']);

        $customer->update($validated);

        $auditor->record($request, 'customer.updated', Customer::class, $customer->id, $before, $customer->only(array_keys($before)));

        return redirect()->route('business.customers.index')->with('success', 'Customer updated.');
    }

    public function toggleStatus(Request $request, Customer $customer, AuditLogger $auditor): RedirectResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());
        abort_unless($customer->business_id === $business->id, 404);

        $wasActive = $customer->is_active;
        $customer->update(['is_active' => ! $wasActive]);
        $auditor->record($request, 'customer.status_changed', Customer::class, $customer->id, ['is_active' => $wasActive], ['is_active' => $customer->is_active]);

        return back()->with('success', 'Customer status updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedCustomer(Request $request, int $businessId, ?Customer $customer = null): array
    {
        $gstinUnique = Rule::unique('customers', 'gstin')->where('business_id', $businessId);
        if ($customer) {
            $gstinUnique->ignore($customer);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'gstin' => [
                'nullable',
                'string',
                'size:15',
                $gstinUnique,
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail) use ($businessId, $customer): void {
                    if ($attribute !== 'phone' || ! \is_string($value) || $value === '') {
                        return;
                    }

                    $normalizedPhone = $this->normalizePhone($value);
                    if (\strlen($normalizedPhone) < 7) {
                        return;
                    }

                    $existingPhones = Customer::query()
                        ->where('business_id', $businessId)
                        ->whereNotNull('phone')
                        ->when($customer, fn ($query) => $query->where('id', '!=', $customer->id))
                        ->pluck('phone');

                    foreach ($existingPhones as $existingPhone) {
                        if (\is_string($existingPhone) && $this->normalizePhone($existingPhone) === $normalizedPhone) {
                            $fail('A customer with this mobile number already exists. Search by mobile number and edit the existing customer instead.');

                            return;
                        }
                    }
                },
            ],
            'billing_address' => ['nullable', 'string', 'max:1000'],
            'shipping_address' => ['nullable', 'string', 'max:1000'],
            'state' => ['nullable', 'string', 'max:100'],
            'state_code' => ['nullable', 'string', 'size:2'],
            'opening_balance' => ['nullable', 'numeric', 'between:-999999999999,999999999999'],
        ]);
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

    private function authorizeManagement(User $user): void
    {
        abort_unless(
            $user->vendor_id && ($user->hasRole('Vendor Owner') || $user->can('Manage customers')),
            403,
        );
    }
}
