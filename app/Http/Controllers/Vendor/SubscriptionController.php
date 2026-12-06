<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorSubscription;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $request->user()->vendor;
        abort_unless($vendor, 403);

        $subscriptions = VendorSubscription::query()
            ->where('vendor_id', $vendor->id)
            ->with('plan')
            ->latest('starts_at')
            ->latest('id')
            ->get();
        $currentSubscription = $vendor->currentSubscription();

        return view('vendor.subscription.index', compact('subscriptions', 'currentSubscription'));
    }
}
