<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Tenancy\BusinessContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BusinessContext $context): View
    {
        $user = $request->user();
        abort_unless($user->vendor_id || $user->hasRole('Super Admin'), 403);

        $business = $context->resolve($user);
        $businessId = $business?->id;

        $invoiceQuery = Invoice::query()->when($businessId, fn ($q) => $q->where('business_id', $businessId));

        return view('vendor.dashboard', [
            'business' => $business,
            'businesses' => $context->accessibleBusinesses($user)->get(),
            'totalBusinesses' => $context->accessibleBusinesses($user)->count(),
            'totalStaff' => $user->vendor_id ? User::where('vendor_id', $user->vendor_id)->count() : 0,
            'totalInvoices' => $invoiceQuery->count(),
            'pendingPayments' => (clone $invoiceQuery)->where('balance_due', '>', 0)->count(),
            'outstandingReceivable' => (clone $invoiceQuery)->sum('balance_due'),
        ]);
    }
}
