@extends('layouts.app')
@section('title', 'Subscription')
@section('content')
@if($currentSubscription)
    <div class="card border-primary mb-4">
        <div class="card-header bg-white fw-semibold">Current plan</div>
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between gap-3">
                <div>
                    <h3 class="mb-1">{{ $currentSubscription->plan->name }}</h3>
                    <div class="text-secondary">{{ ucfirst($currentSubscription->status) }} · Starts {{ $currentSubscription->starts_at->format('d M Y') }}</div>
                </div>
                <div class="text-md-end">
                    <div class="fs-4 fw-bold">₹ {{ number_format((float) $currentSubscription->plan->monthly_price, 2) }} <small class="fs-6 fw-normal text-secondary">/ month</small></div>
                    <div class="text-secondary">Expires {{ $currentSubscription->ends_at?->format('d M Y') ?? 'without a set end date' }}</div>
                </div>
            </div>
            <hr>
            <div class="row g-3">
                <div class="col-md-4">Businesses: {{ $currentSubscription->plan->max_businesses ?? 'Unlimited' }}</div>
                <div class="col-md-4">Staff: {{ $currentSubscription->plan->max_staff ?? 'Unlimited' }}</div>
                <div class="col-md-12">
                    <div class="fw-semibold mb-1">Included features</div>
                    @forelse($currentSubscription->plan->features ?? [] as $feature)
                        <span class="badge text-bg-light border me-1">{{ $feature }}</span>
                    @empty
                        <span class="text-secondary">No feature list provided.</span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@else
    <div class="alert alert-warning">There is no current active subscription assigned to your vendor account. Contact the platform administrator.</div>
@endif

<div class="card">
    <div class="card-header bg-white fw-semibold">Subscription history</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Plan</th><th>Status</th><th>Starts</th><th>Ends</th></tr></thead>
            <tbody>
                @forelse($subscriptions as $subscription)
                    <tr>
                        <td>{{ $subscription->plan->name }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $subscription->status)) }}</td>
                        <td>{{ $subscription->starts_at->format('d M Y') }}</td>
                        <td>{{ $subscription->ends_at?->format('d M Y') ?? 'No expiry' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-4 text-secondary">No subscription history yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="small text-secondary mt-3">Plan assignment and billing are managed by the platform administrator. Online payments are not enabled.</div>
@endsection
