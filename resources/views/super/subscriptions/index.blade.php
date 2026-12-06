@extends('layouts.app')
@section('title', 'Plans and subscriptions')
@section('content')
<div class="row g-4 mb-4">
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Create subscription plan</div>
            <div class="card-body">
                <form method="POST" action="{{ route('super.subscription-plans.store') }}" class="row g-3">
                    @csrf
                    <div class="col-md-6"><label class="form-label">Plan name</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
                    <div class="col-md-6"><label class="form-label">Code</label><input name="code" class="form-control" value="{{ old('code') }}" required></div>
                    <div class="col-md-6"><label class="form-label">Monthly price</label><input type="number" step="0.01" min="0" name="monthly_price" class="form-control" value="{{ old('monthly_price', 0) }}" required></div>
                    <div class="col-md-6"><label class="form-label">Yearly price</label><input type="number" step="0.01" min="0" name="yearly_price" class="form-control" value="{{ old('yearly_price') }}"></div>
                    <div class="col-md-6"><label class="form-label">Maximum businesses</label><input type="number" min="1" name="max_businesses" class="form-control" value="{{ old('max_businesses') }}" placeholder="Unlimited"></div>
                    <div class="col-md-6"><label class="form-label">Maximum staff</label><input type="number" min="1" name="max_staff" class="form-control" value="{{ old('max_staff') }}" placeholder="Unlimited"></div>
                    <div class="col-12"><label class="form-label">Features (one per line)</label><textarea name="features" rows="3" class="form-control">{{ old('features') }}</textarea></div>
                    @if($errors->any())
                        <div class="col-12"><div class="alert alert-danger mb-0">{{ $errors->first() }}</div></div>
                    @endif
                    <div class="col-12"><button class="btn btn-primary">Create plan</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Assign or renew vendor plan</div>
            <div class="card-body">
                <form method="POST" action="{{ route('super.subscriptions.assign') }}" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label">Vendor</label>
                        <select name="vendor_id" class="form-select" required>
                            <option value="">Select vendor</option>
                            @foreach($vendors as $vendor)
                                <option value="{{ $vendor->id }}" @selected(old('vendor_id') == $vendor->id)>{{ $vendor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Plan</label>
                        <select name="subscription_plan_id" class="form-select" required>
                            <option value="">Select plan</option>
                            @foreach($plans->where('is_active', true) as $plan)
                                <option value="{{ $plan->id }}" @selected(old('subscription_plan_id') == $plan->id)>{{ $plan->name }} · ₹ {{ number_format((float) $plan->monthly_price, 2) }}/month</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            @foreach(['active' => 'Active', 'trialing' => 'Trialing', 'past_due' => 'Past due'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', 'active') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Starts</label><input type="date" name="starts_at" class="form-control" value="{{ old('starts_at', date('Y-m-d')) }}" required></div>
                    <div class="col-md-4"><label class="form-label">Ends (optional)</label><input type="date" name="ends_at" class="form-control" value="{{ old('ends_at') }}"></div>
                    <div class="col-12"><label class="form-label">Admin notes</label><textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea></div>
                    <div class="col-12"><button class="btn btn-primary" @disabled($vendors->isEmpty() || $plans->where('is_active', true)->isEmpty())>Assign plan</button></div>
                </form>
                <div class="small text-secondary mt-2">Assigning a plan cancels the vendor's current active, trialing, or past-due subscription. No payment gateway is connected.</div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Available plans</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Plan</th><th>Monthly</th><th>Yearly</th><th>Limits</th><th>Features</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($plans as $plan)
                    <tr>
                        <td><div class="fw-semibold">{{ $plan->name }}</div><small class="text-secondary">{{ $plan->code }}</small></td>
                        <td>₹ {{ number_format((float) $plan->monthly_price, 2) }}</td>
                        <td>{{ $plan->yearly_price === null ? '-' : '₹ '.number_format((float) $plan->yearly_price, 2) }}</td>
                        <td>{{ $plan->max_businesses ?? 'Unlimited' }} businesses<br>{{ $plan->max_staff ?? 'Unlimited' }} staff</td>
                        <td>{{ collect($plan->features)->join(', ') ?: '-' }}</td>
                        <td>{{ $plan->is_active ? 'Active' : 'Inactive' }}</td>
                        <td>
                            <form method="POST" action="{{ route('super.subscription-plans.status', $plan) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm btn-outline-{{ $plan->is_active ? 'danger' : 'success' }}">{{ $plan->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-secondary">No subscription plans configured.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Subscription history</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Vendor</th><th>Plan</th><th>Status</th><th>Starts</th><th>Ends</th><th>Notes</th></tr></thead>
            <tbody>
                @forelse($subscriptions as $subscription)
                    <tr>
                        <td>{{ $subscription->vendor->name }}</td>
                        <td>{{ $subscription->plan->name }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $subscription->status)) }}</td>
                        <td>{{ $subscription->starts_at->format('d M Y') }}</td>
                        <td>{{ $subscription->ends_at?->format('d M Y') ?? 'No expiry' }}</td>
                        <td>{{ $subscription->notes ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-secondary">No subscriptions assigned.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $subscriptions->links() }}</div>
</div>
@endsection
