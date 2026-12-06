<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());
        $search = $request->string('search')->toString();

        $suppliers = Supplier::query()
            ->where('business_id', $business->id)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('gstin', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('business.suppliers.index', compact('suppliers'));
    }

    public function store(Request $request, AuditLogger $auditor): RedirectResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'gstin' => ['nullable', 'string', 'size:15'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'between:-999999999999,999999999999'],
        ]);
        $supplier = Supplier::create(array_merge($validated, [
            'vendor_id' => $business->vendor_id,
            'business_id' => $business->id,
            'is_active' => true,
        ]));

        $auditor->record($request, 'supplier.created', Supplier::class, $supplier->id, null, $supplier->only([
            'name', 'gstin', 'email', 'phone',
        ]));

        return redirect()->route('business.suppliers.index')->with('success', 'Supplier added.');
    }

    public function toggleStatus(Request $request, Supplier $supplier, AuditLogger $auditor): RedirectResponse
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 403);
        $this->authorizeManagement($request->user());
        abort_unless($supplier->business_id === $business->id, 404);

        $wasActive = $supplier->is_active;
        $supplier->update(['is_active' => ! $wasActive]);
        $auditor->record($request, 'supplier.status_changed', Supplier::class, $supplier->id, ['is_active' => $wasActive], ['is_active' => $supplier->is_active]);

        return back()->with('success', 'Supplier status updated.');
    }

    private function authorizeManagement(User $user): void
    {
        abort_unless(
            $user->vendor_id && ($user->hasRole('Vendor Owner') || $user->can('Manage suppliers')),
            403,
        );
    }
}
