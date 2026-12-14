<?php

namespace App\Http\Controllers;

use App\Models\CourierLiveLocation;
use App\Models\Orders\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourierLiveMapController extends Controller
{
    private const MAX_LOCATION_AGE_MINUTES = 3;

    public function index(Request $request): View
    {
        $this->authorizeViewer($request);

        return view('courier-live-map.index');
    }

    public function positions(Request $request): JsonResponse
    {
        $this->authorizeViewer($request);

        $cutoff = now()->subMinutes(self::MAX_LOCATION_AGE_MINUTES);
        // The table stores only the latest opted-in position per courier. Remove expired
        // points so a closed session does not leave a stale location in storage.
        CourierLiveLocation::query()->where('recorded_at', '<', $cutoff)->delete();

        $locations = CourierLiveLocation::query()
            ->with(['courier:id,name,user_type,active,courier_location_sharing_enabled_at,courier_location_sharing_consent_version'])
            ->where('recorded_at', '>=', $cutoff)
            ->get()
            ->filter(fn (CourierLiveLocation $location): bool => $location->courier
                && $location->courier->user_type === User::ROLE_LIVREUR
                && (bool) $location->courier->active
                && (int) $location->courier->courier_location_sharing_consent_version === 2
                && $location->courier->courier_location_sharing_enabled_at !== null);

        $courierIds = $locations->pluck('courier_id')->all();
        $activeOrders = Order::query()
            ->whereIn('user_id', $courierIds)
            ->where('status', 'ordered')
            ->where('status_order', true)
            ->where('take', true)
            ->where(function ($query): void {
                $query->where('delivery_waiting', false)->orWhereNull('delivery_waiting');
            })
            ->where(function ($query): void {
                $query->whereNull('date_order')->orWhereDate('date_order', '<=', today());
            })
            ->orderByDesc('assigned_at')
            ->get(['id', 'user_id', 'code', 'delivery_address', 'delivery_location_url', 'date_order', 'time', 'courier_departed_at'])
            ->groupBy(fn (Order $order): string => (string) $order->user_id)
            ->map(fn ($orders) => $orders->first());

        $neighborhoods = new \App\Services\CourierNeighborhoodResolver();
        $couriers = $locations->map(function (CourierLiveLocation $location) use ($activeOrders, $neighborhoods): array {
            $order = $activeOrders->get((string) $location->courier_id);
            $departed = $order && filled($order->courier_departed_at);

            return [
                'id' => (int) $location->courier_id,
                'name' => $location->courier->name,
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
                'accuracy_meters' => $location->accuracy_meters,
                'neighborhood' => $neighborhoods->resolve((float) $location->latitude, (float) $location->longitude),
                'recorded_at' => $location->recorded_at?->toIso8601String(),
                'age_seconds' => max(0, now()->diffInSeconds($location->recorded_at)),
                'status' => $order ? ($departed ? 'en_route' : 'assigned') : 'available',
                'order' => $order ? [
                    'code' => $order->code,
                    'address' => $order->delivery_address,
                    'location_url' => $order->delivery_location_url,
                ] : null,
            ];
        })->values();

        return response()->json([
            'couriers' => $couriers,
            'updated_at' => now()->toIso8601String(),
            'freshness_minutes' => self::MAX_LOCATION_AGE_MINUTES,
        ])->header('Cache-Control', 'no-store, private');
    }

    private function authorizeViewer(Request $request): void
    {
        abort_unless(in_array($request->user()?->user_type, [
            User::ROLE_ADMIN,
            User::ROLE_MANAGER,
            User::ROLE_SECRETARY,
        ], true), 403);
    }
}
