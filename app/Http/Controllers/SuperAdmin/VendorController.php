<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $vendors = Vendor::query()
            ->when($request->search, fn ($q, $search) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('super.vendors.index', compact('vendors'));
    }

    public function store(Request $request, AuditLogger $auditor): RedirectResponse
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'owner_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:vendors,email'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:active,suspended,inactive'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'business_legal_name' => ['nullable', 'string', 'max:150'],
            'business_gstin' => ['nullable', 'string', 'size:15'],
            'business_state' => ['nullable', 'string', 'max:100'],
            'business_state_code' => ['nullable', 'string', 'size:2'],
            'business_address' => ['nullable', 'string', 'max:1000'],
        ]);

        $temporaryPassword = Str::random(16).'A1!';

        $vendor = DB::transaction(function () use ($validated, $temporaryPassword) {
            $vendor = Vendor::create(collect($validated)->only([
                'name',
                'owner_name',
                'email',
                'mobile',
                'address',
                'status',
            ])->all());
            $owner = User::create([
                'vendor_id' => $vendor->id,
                'name' => $validated['owner_name'],
                'email' => $validated['email'],
                'mobile' => $validated['mobile'] ?? null,
                'address' => $validated['address'] ?? null,
                'password' => Hash::make($temporaryPassword),
                'must_change_password' => true,
                'is_active' => $validated['status'] === 'active',
            ]);
            $owner->assignRole('Vendor Owner');
            Business::create([
                'vendor_id' => $vendor->id,
                'name' => ($validated['business_name'] ?? null) ?: $validated['name'],
                'legal_name' => $validated['business_legal_name'] ?? null,
                'gstin' => $validated['business_gstin'] ?? null,
                'state' => $validated['business_state'] ?? null,
                'state_code' => $validated['business_state_code'] ?? null,
                'address' => $validated['business_address'] ?? $validated['address'] ?? null,
            ]);

            return $vendor;
        });

        $auditor->record($request, 'vendor.created', Vendor::class, $vendor->id, null, ['email' => $vendor->email, 'status' => $vendor->status]);

        return redirect()->route('super.vendors.index')->with('temporary_password', $temporaryPassword);
    }

    public function updateStatus(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $validated = $request->validate(['status' => ['required', 'in:active,suspended,inactive']]);
        $before = ['status' => $vendor->status];
        $vendor->update($validated);
        $vendor->users()->update(['is_active' => $vendor->status === 'active']);
        app(AuditLogger::class)->record($request, 'vendor.status_changed', Vendor::class, $vendor->id, $before, $validated);

        return back()->with('success', 'Vendor status updated.');
    }
}
