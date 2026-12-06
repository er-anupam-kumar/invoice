<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Invoice;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        abort_unless(auth()->user()->hasRole('Super Admin'), 403);

        return view('super.dashboard', [
            'totalVendors' => Vendor::count(),
            'activeVendors' => Vendor::where('status', 'active')->count(),
            'suspendedVendors' => Vendor::where('status', 'suspended')->count(),
            'totalBusinesses' => Business::count(),
            'totalUsers' => User::count(),
            'totalInvoices' => Invoice::count(),
            'recentVendors' => Vendor::latest()->limit(8)->get(),
        ]);
    }
}
