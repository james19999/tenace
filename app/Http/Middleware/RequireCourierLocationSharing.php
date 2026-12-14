<?php

namespace App\Http\Middleware;

use App\Models\CourierLiveLocation;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCourierLocationSharing
{
    private const MAX_LOCATION_AGE_MINUTES = 3;

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('couriers.location_sharing_required')) {
            return $next($request);
        }

        $courier = $request->user();
        if (! $courier || $courier->user_type !== User::ROLE_LIVREUR || ! $courier->active) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if (in_array($routeName, [
            'courier.location.required',
            'courier.location.consent',
            'courier.location.update',
            'logout',
        ], true)) {
            return $next($request);
        }

        $locationIsFresh = (int) $courier->courier_location_sharing_consent_version === 2
            && $courier->courier_location_sharing_enabled_at !== null
            && (bool) $request->session()->get('courier_location_verified', false)
            && CourierLiveLocation::query()
                ->where('courier_id', $courier->id)
                ->where('recorded_at', '>=', now()->subMinutes(self::MAX_LOCATION_AGE_MINUTES))
                ->exists();

        if ($locationIsFresh) {
            return $next($request);
        }

        $request->session()->forget('courier_location_verified');
        if ($request->isMethod('GET') && $routeName !== 'courier.location.required') {
            $target = $request->getRequestUri();
            $request->session()->put(
                'courier_location_intended_url',
                str_starts_with($target, '/') && ! str_starts_with($target, '//') ? $target : route('Admin')
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Partage ta position pour accéder à ton espace livreur.',
                'location_required' => true,
                'redirect' => route('courier.location.required'),
            ], 423);
        }

        return redirect()->route('courier.location.required');
    }
}
