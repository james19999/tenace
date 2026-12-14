<?php

namespace App\Http\Controllers;

use App\Models\CourierLiveLocation;
use App\Models\CourierLocationPoint;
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

    /** Livreurs qui ont un trajet aujourd'hui (y compris ceux qui ne sont plus connectés). */
    public function history(Request $request): JsonResponse
    {
        $this->authorizeViewer($request);
        $since = now('Africa/Lome')->startOfDay()->utc();

        $summaries = CourierLocationPoint::query()
            ->where('recorded_at', '>=', $since)
            ->selectRaw('courier_id, COUNT(*) as points, MIN(recorded_at) as first_at, MAX(recorded_at) as last_at')
            ->groupBy('courier_id')
            ->get()
            ->keyBy('courier_id');

        $names = User::query()->whereIn('id', $summaries->keys())->pluck('name', 'id');
        $neighborhoods = new \App\Services\CourierNeighborhoodResolver();

        $couriers = $summaries->map(function ($summary) use ($names, $since, $neighborhoods): array {
            $trail = $this->trail((int) $summary->courier_id, $since);
            $first = $trail->first();
            $last = $trail->last();

            return [
                'id' => (int) $summary->courier_id,
                'name' => (string) ($names[$summary->courier_id] ?? 'Livreur #'.$summary->courier_id),
                'points' => (int) $summary->points,
                'first_at' => $first?->recorded_at?->toIso8601String(),
                'last_at' => $last?->recorded_at?->toIso8601String(),
                'distance_meters' => $this->trailDistance($trail),
                'start_place' => $first ? $neighborhoods->resolve($first->latitude, $first->longitude) : null,
                'end_place' => $last ? $neighborhoods->resolve($last->latitude, $last->longitude) : null,
            ];
        })->sortByDesc('last_at')->values();

        return response()->json(['couriers' => $couriers])->header('Cache-Control', 'no-store, private');
    }

    /** Trajet du jour d'un livreur, du départ à sa dernière position. */
    public function courierHistory(Request $request, User $courier): JsonResponse
    {
        $this->authorizeViewer($request);
        abort_unless($courier->user_type === User::ROLE_LIVREUR, 404);

        $trail = $this->trail((int) $courier->id, now('Africa/Lome')->startOfDay()->utc());

        return response()->json([
            'courier' => ['id' => (int) $courier->id, 'name' => $courier->name],
            'distance_meters' => $this->trailDistance($trail),
            'points' => $trail->map(fn (CourierLocationPoint $point): array => [
                'latitude' => $point->latitude,
                'longitude' => $point->longitude,
                'recorded_at' => $point->recorded_at?->toIso8601String(),
            ])->values(),
        ])->header('Cache-Control', 'no-store, private');
    }

    private function trail(int $courierId, \Carbon\CarbonInterface $since)
    {
        return CourierLocationPoint::query()
            ->where('courier_id', $courierId)
            ->where('recorded_at', '>=', $since)
            ->orderBy('recorded_at')
            ->get(['latitude', 'longitude', 'recorded_at']);
    }

    private function trailDistance($trail): int
    {
        $total = 0.0;
        $previous = null;
        foreach ($trail as $point) {
            if ($previous) {
                $latDelta = deg2rad($point->latitude - $previous->latitude);
                $lngDelta = deg2rad($point->longitude - $previous->longitude);
                $a = sin($latDelta / 2) ** 2 + cos(deg2rad($previous->latitude)) * cos(deg2rad($point->latitude)) * sin($lngDelta / 2) ** 2;
                $total += 2 * 6371000 * asin(min(1, sqrt($a)));
            }
            $previous = $point;
        }

        return (int) round($total);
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
