<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\Vendor;
use App\Models\VendorSubscription;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $plans = SubscriptionPlan::query()->orderBy('monthly_price')->orderBy('name')->get();
        $vendors = Vendor::query()->where('status', 'active')->orderBy('name')->get();
        $subscriptions = VendorSubscription::query()
            ->with(['vendor', 'plan'])
            ->latest('starts_at')
            ->latest('id')
            ->paginate(20);

        return view('super.subscriptions.index', compact('plans', 'vendors', 'subscriptions'));
    }

    public function storePlan(Request $request, AuditLogger $auditor): RedirectResponse
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'alpha_dash', 'max:50', 'unique:subscription_plans,code'],
            'monthly_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'yearly_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'max_businesses' => ['nullable', 'integer', 'min:1'],
            'max_staff' => ['nullable', 'integer', 'min:1'],
            'features' => ['nullable', 'string', 'max:4000'],
        ]);
        $features = array_values(array_filter(array_map(
            'trim',
            preg_split('/\r\n|\r|\n/', $validated['features'] ?? '') ?: [],
        )));
        $plan = SubscriptionPlan::create([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'monthly_price' => $validated['monthly_price'],
            'yearly_price' => $validated['yearly_price'] ?? null,
            'max_businesses' => $validated['max_businesses'] ?? null,
            'max_staff' => $validated['max_staff'] ?? null,
            'features' => $features,
            'is_active' => true,
        ]);
        $auditor->record($request, 'subscription_plan.created', SubscriptionPlan::class, $plan->id, null, $plan->only([
            'name', 'code', 'monthly_price', 'yearly_price',
        ]));

        return redirect()->route('super.subscriptions.index')->with('success', 'Subscription plan created.');
    }

    public function togglePlan(Request $request, SubscriptionPlan $plan, AuditLogger $auditor): RedirectResponse
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $wasActive = $plan->is_active;
        $plan->update(['is_active' => ! $wasActive]);
        $auditor->record($request, 'subscription_plan.status_changed', SubscriptionPlan::class, $plan->id, ['is_active' => $wasActive], ['is_active' => $plan->is_active]);

        return back()->with('success', 'Subscription plan status updated.');
    }

    public function assign(Request $request, AuditLogger $auditor): RedirectResponse
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $validated = $request->validate([
            'vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('status', 'active')],
            'subscription_plan_id' => [
                'required',
                'integer',
                Rule::exists('subscription_plans', 'id')->where('is_active', true),
            ],
            'status' => ['required', Rule::in(['active', 'trialing', 'past_due'])],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $subscription = DB::transaction(function () use ($validated): VendorSubscription {
            VendorSubscription::query()
                ->where('vendor_id', $validated['vendor_id'])
                ->whereIn('status', ['active', 'trialing', 'past_due'])
                ->update([
                    'status' => 'cancelled',
                    'canceled_at' => now()->toDateString(),
                ]);

            return VendorSubscription::create([
                'vendor_id' => $validated['vendor_id'],
                'subscription_plan_id' => $validated['subscription_plan_id'],
                'status' => $validated['status'],
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'] ?? null,
                'trial_ends_at' => $validated['status'] === 'trialing' ? ($validated['ends_at'] ?? null) : null,
                'notes' => $validated['notes'] ?? null,
            ]);
        });
        $auditor->record($request, 'vendor.subscription_assigned', VendorSubscription::class, $subscription->id, null, $subscription->only([
            'vendor_id', 'subscription_plan_id', 'status', 'starts_at', 'ends_at',
        ]));

        return redirect()->route('super.subscriptions.index')->with('success', 'Vendor subscription updated.');
    }
}
