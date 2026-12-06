<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->hasRole('Super Admin')) {
            return $next($request);
        }

        $vendor = $user->vendor;
        if (! $vendor || ! $vendor->subscriptions()->exists() || $vendor->currentSubscription()) {
            return $next($request);
        }

        return redirect()
            ->route('vendor.subscription.index')
            ->with('error', 'Your subscription has expired or is inactive. Please contact the platform administrator to restore access.');
    }
}
