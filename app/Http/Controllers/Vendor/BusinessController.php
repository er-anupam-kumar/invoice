<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessBankAccount;
use App\Models\Vendor;
use Illuminate\Validation\ValidationException;
use App\Services\Audit\AuditLogger;
use App\Services\Tenancy\BusinessContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public function index(Request $request, BusinessContext $context): View
    {
        $businesses = $context->accessibleBusinesses($request->user())->latest()->paginate(15);
        return view('vendor.businesses.index', compact('businesses'));
    }

    public function store(Request $request, AuditLogger $auditor, BusinessContext $context): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->vendor_id && ($user->hasRole('Vendor Owner') || $user->can('Manage business profile')), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:150'],
            'business_type' => ['nullable', 'string', 'max:100'],
            'gst_registration_type' => ['nullable', 'string', 'max:100'],
            'gstin' => ['nullable', 'string', 'size:15'],
            'pan' => ['nullable', 'string', 'size:10'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'state' => ['nullable', 'string', 'max:100'],
            'state_code' => ['nullable', 'string', 'size:2'],
            'pin_code' => ['nullable', 'string', 'max:10'],
            'invoice_prefix' => ['nullable', 'string', 'max:20'],
            'invoice_start_number' => ['required', 'integer', 'min:1'],
            'invoice_number_digits' => ['required', 'integer', 'between:1,12'],
            'bank_account_name' => ['nullable', 'required_with:bank_account_number,bank_name', 'string', 'max:150'],
            'bank_account_number' => ['nullable', 'required_with:bank_account_name,bank_name', 'string', 'max:50'],
            'bank_ifsc_code' => ['nullable', 'string', 'max:20'],
            'bank_name' => ['nullable', 'required_with:bank_account_name,bank_account_number', 'string', 'max:150'],
            'bank_branch_name' => ['nullable', 'string', 'max:150'],
        ]);

        $business = DB::transaction(function () use ($validated, $user): Business {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($user->vendor_id);
            $businessLimit = $vendor->currentSubscription()?->plan?->max_businesses;
            if ($businessLimit !== null && $vendor->businesses()->where('is_active', true)->count() >= $businessLimit) {
                throw ValidationException::withMessages([
                    'subscription' => "Your current plan allows up to {$businessLimit} active businesses.",
                ]);
            }

            $business = Business::create(array_merge(collect($validated)->except([
                'bank_account_name',
                'bank_account_number',
                'bank_ifsc_code',
                'bank_name',
                'bank_branch_name',
            ])->all(), [
                'vendor_id' => $user->vendor_id,
                'invoice_current_number' => 0,
            ]));

            if (! empty($validated['bank_name'])) {
                BusinessBankAccount::create([
                    'business_id' => $business->id,
                    'account_name' => $validated['bank_account_name'],
                    'account_number' => $validated['bank_account_number'],
                    'ifsc_code' => $validated['bank_ifsc_code'] ?? null,
                    'bank_name' => $validated['bank_name'],
                    'branch_name' => $validated['bank_branch_name'] ?? null,
                    'is_primary' => true,
                ]);
            }

            return $business;
        });

        $request->attributes->set('business', $business);
        $auditor->record($request, 'business.created', Business::class, $business->id, null, $business->only(['name', 'gstin']));
        $context->switchTo($user, $business->id);

        return redirect()->route('vendor.businesses.index')->with('success', 'Business created.');
    }

    public function switch(Request $request, Business $business, BusinessContext $context): RedirectResponse
    {
        $selected = $context->switchTo($request->user(), $business->id);
        abort_if(! $selected, 403);
        return back()->with('success', 'Business switched.');
    }
}
