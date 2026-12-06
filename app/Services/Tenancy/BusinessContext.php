<?php

namespace App\Services\Tenancy;

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class BusinessContext
{
    public function resolve(User $user): ?Business
    {
        $businessId = session('active_business_id');
        if (! $businessId) {
            $business = $this->accessibleBusinesses($user)->first();
            if ($business) {
                session(['active_business_id' => $business->id]);
                return $business;
            }
            return null;
        }

        return $this->accessibleBusinesses($user)->whereKey($businessId)->first();
    }

    public function accessibleBusinesses(User $user): Builder
    {
        $query = Business::query()->where('is_active', true);

        if ($user->hasRole('Super Admin')) {
            return $query;
        }

        if ($user->hasRole('Vendor Owner') && $user->vendor_id) {
            return $query->where('vendor_id', $user->vendor_id);
        }

        return $query->whereHas('users', fn (Builder $q) => $q->whereKey($user->id));
    }

    public function switchTo(User $user, int $businessId): ?Business
    {
        $business = $this->accessibleBusinesses($user)->whereKey($businessId)->first();
        if ($business) {
            session(['active_business_id' => $business->id]);
        }
        return $business;
    }

    public function ensureOwnedBy(User $user, Business $business): bool
    {
        return $this->accessibleBusinesses($user)->whereKey($business->id)->exists();
    }
}
