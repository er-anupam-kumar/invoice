<?php

namespace App\Http\Middleware;

use App\Services\Tenancy\BusinessContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        if ($user->hasRole('Super Admin')) {
            return $next($request);
        }

        $business = app(BusinessContext::class)->resolve($user);
        if (! $business) {
            abort(403, 'No authorized business is available.');
        }

        $request->attributes->set('business', $business);
        $request->attributes->set('business_id', $business->id);

        return $next($request);
    }
}
