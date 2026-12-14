<?php

namespace App\Http\Controllers;

use App\Models\CourierLiveLocation;
use App\Models\CourierLocationPoint;
use App\Models\CourierOrderTransfer;
use App\Models\CourierOrderCancellationRequest;
use App\Models\Orders\Order;
use App\Models\User;
use App\Notifications\CourierOrderTransferredNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class CourierOrderTransferController extends Controller
{
    private const LOCATION_FRESHNESS_MINUTES = 10;

    public function grantLocationConsent(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier->active, 403);
        $courier->courier_location_sharing_enabled_at = now();
        $courier->courier_location_sharing_consent_version = 2;
        $courier->save();
        $request->session()->put('courier_location_consent', true);
        $request->session()->put('courier_location_consent_version', 2);

        return response()->json(['message' => 'Ton autorisation est mémorisée sur ton compte.']);
    }

    public function updateLocation(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        $hasCurrentConsent = (int) $courier->courier_location_sharing_consent_version === 2
            && $courier->courier_location_sharing_enabled_at !== null;

        abort_unless($hasCurrentConsent,
            403, 'Active le partage de position depuis ton espace livreur.');

        // The consent belongs to the account, so a refreshed or restored login
        // session must not prevent location updates after the courier opted in.
        $request->session()->put('courier_location_consent', true);
        $request->session()->put('courier_location_consent_version', 2);

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        CourierLiveLocation::query()->updateOrCreate(
            ['courier_id' => $courier->id],
            [
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'accuracy_meters' => $data['accuracy'] ?? null,
                'consent_scope_version' => 2,
                'recorded_at' => now(),
            ]
        );
        $request->session()->put('courier_location_verified', true);
        $this->recordTrailPoint($courier, $data);

        return response()->json(['message' => 'Position actualisée.']);
    }

    /**
     * Ajoute un point au trajet du jour seulement si le livreur a bougé (> 25 m) ou toutes les 5 minutes,
     * pour garder un historique lisible sans enregistrer chaque envoi.
     */
    private function recordTrailPoint(User $courier, array $data): void
    {
        if (($data['accuracy'] ?? 0) > 1000) {
            return;
        }

        $last = CourierLocationPoint::query()
            ->where('courier_id', $courier->id)
            ->where('recorded_at', '>=', now('Africa/Lome')->startOfDay()->utc())
            ->latest('recorded_at')
            ->first();

        $moved = ! $last || $this->distanceMeters($last->latitude, $last->longitude, (float) $data['latitude'], (float) $data['longitude']) > 25;
        $stale = ! $last || $last->recorded_at->lt(now()->subMinutes(5));
        if (! $moved && ! $stale) {
            return;
        }

        CourierLocationPoint::query()->create([
            'courier_id' => $courier->id,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy_meters' => $data['accuracy'] ?? null,
            'recorded_at' => now(),
        ]);
    }

    public function forgetLocation(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        $request->session()->forget('courier_location_consent');
        $request->session()->forget('courier_location_consent_version');
        $courier->courier_location_sharing_enabled_at = null;
        $courier->courier_location_sharing_consent_version = 0;
        $courier->save();
        CourierLiveLocation::query()->where('courier_id', $courier->id)->delete();
        return response()->json(['message' => 'Le partage est arrêté et ton autorisation a été retirée.']);
    }

    public function options(Request $request, Order $order): JsonResponse
    {
        $courier = $this->courier($request);
        try {
            $this->ensureTransferable($order, $courier);
        } catch (HttpExceptionInterface $exception) {
            return response()->json(['message' => $exception->getMessage() ?: 'Cette commande ne peut plus être transférée.'], $exception->getStatusCode());
        }
        // Sans position GPS du client, on liste quand même les livreurs disponibles (sans distance).
        $destination = $this->coordinatesFromUrl($order->delivery_location_url);

        $countryCode = $this->orderCountryCode($order);
        $freshLocations = CourierLiveLocation::query()
            ->with('courier:id,name,user_type,active,country_code')
            ->where('recorded_at', '>=', now()->subMinutes(self::LOCATION_FRESHNESS_MINUTES))
            ->get();

        $candidates = $freshLocations
            ->filter(function (CourierLiveLocation $location) use ($courier, $countryCode, $order): bool {
                $candidate = $location->courier;
                return $candidate
                    && (int) $candidate->id !== (int) $courier->id
                    && $candidate->user_type === User::ROLE_LIVREUR
                    && (bool) $candidate->active
                    && $this->canDeliverCountry($candidate, $countryCode, (bool) $order->is_wholesale)
                    && ! $this->hasActiveDelivery($candidate->id)
                    && ! CourierOrderCancellationRequest::query()->where('courier_id', $candidate->id)->where('status', 'pending')->exists();
            })
            ->map(function (CourierLiveLocation $location) use ($destination): array {
                return [
                    'id' => (int) $location->courier_id,
                    'name' => $location->courier->name,
                    'distance_meters' => $destination
                        ? $this->distanceMeters($destination['lat'], $destination['lng'], $location->latitude, $location->longitude)
                        : null,
                    'accuracy_meters' => $location->accuracy_meters,
                    'updated_at' => $location->recorded_at?->toIso8601String(),
                ];
            })
            ->sortBy(fn (array $candidate) => $candidate['distance_meters'] ?? PHP_INT_MAX)
            ->take(10)
            ->values();

        return response()->json([
            'message' => $candidates->isEmpty()
                ? 'Aucun livreur disponible avec une position récente. Les livreurs doivent activer le partage de leur position et terminer leur livraison en cours.'
                : null,
            'has_destination' => (bool) $destination,
            'destination' => $order->delivery_address,
            'candidates' => $candidates,
        ]);
    }

    public function transfer(Request $request, Order $order): RedirectResponse
    {
        $courier = $this->courier($request);
        $data = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Précise pourquoi tu transfères cette commande.',
            'reason.min' => 'Le motif doit contenir au moins 3 caractères.',
        ]);

        try {
            $transfer = DB::transaction(function () use ($order, $courier, $data): CourierOrderTransfer {
            User::query()->whereKey($courier->id)->lockForUpdate()->firstOrFail();
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->ensureTransferable($lockedOrder, $courier);

            $destination = $this->coordinatesFromUrl($lockedOrder->delivery_location_url);

            $recipient = User::query()->whereKey($data['recipient_id'])
                ->where('user_type', User::ROLE_LIVREUR)->where('active', true)
                ->lockForUpdate()->first();
            abort_unless($recipient, 409, 'Ce livreur n’est plus disponible. Actualise la liste et choisis un autre livreur.');
            abort_unless($this->canDeliverCountry(
                $recipient,
                $this->orderCountryCode($lockedOrder),
                (bool) $lockedOrder->is_wholesale
            ), 409, 'Ce livreur ne peut pas prendre en charge cette destination.');
            abort_if($this->hasActiveDelivery($recipient->id), 409,
                'Ce livreur vient de prendre une autre commande. Choisis un autre livreur disponible.');
            abort_if(CourierOrderCancellationRequest::query()->where('courier_id', $recipient->id)->where('status', 'pending')->exists(), 409,
                'Ce livreur a une demande en attente de décision. Choisis un autre livreur disponible.');

            $location = CourierLiveLocation::query()->where('courier_id', $recipient->id)
                ->where('recorded_at', '>=', now()->subMinutes(self::LOCATION_FRESHNESS_MINUTES))
                ->lockForUpdate()->first();
            abort_unless($location, 409, 'La position de ce livreur n’est plus récente. Actualise la liste avant de transférer.');

            $distance = $destination
                ? $this->distanceMeters($destination['lat'], $destination['lng'], $location->latitude, $location->longitude)
                : null;
            $transfer = CourierOrderTransfer::query()->create([
                'order_id' => $lockedOrder->id,
                'from_courier_id' => $courier->id,
                'to_courier_id' => $recipient->id,
                'initiated_by' => $courier->id,
                'destination_latitude' => $destination['lat'] ?? null,
                'destination_longitude' => $destination['lng'] ?? null,
                'recipient_latitude' => $location->latitude,
                'recipient_longitude' => $location->longitude,
                'distance_meters' => $distance,
                'reason' => trim($data['reason']),
                'transferred_at' => now(),
            ]);

            $lockedOrder->user_id = $recipient->id;
            $lockedOrder->assigned_at = now();
            $lockedOrder->courier_departed_at = now();
            $lockedOrder->delivery_waiting = false;
            $lockedOrder->motif = null;
            $lockedOrder->status_order = true;
            $lockedOrder->take = true;
            $lockedOrder->save();

            return $transfer->load(['order', 'fromCourier', 'toCourier']);
            });
        } catch (HttpExceptionInterface $exception) {
            return back()->withErrors(['transfer' => $exception->getMessage() ?: 'Le transfert n’a pas pu être effectué. Actualise la page et réessaie.']);
        }

        try {
            $transfer->toCourier->notify(new CourierOrderTransferredNotification($transfer, true));
            $transfer->fromCourier->notify(new CourierOrderTransferredNotification($transfer, false));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()->route('authlivrable', $courier->id)
            ->with('success', 'Commande transférée à '.$transfer->toCourier->name.'. Le transfert est enregistré dans l’historique.');
    }

    private function courier(Request $request): User
    {
        $courier = $request->user();
        abort_unless($courier && $courier->user_type === User::ROLE_LIVREUR, 403);
        abort_unless((bool) $courier->active, 403, 'Ton compte livreur est temporairement désactivé.');
        return $courier;
    }

    private function ensureTransferable(Order $order, User $courier): void
    {
        abort_unless($order->status === 'ordered' && (int) $order->user_id === (int) $courier->id
            && (bool) $order->status_order && (bool) $order->take, 409,
            'Cette commande n’est plus en cours sous ta responsabilité. Actualise la page.');
        abort_if((bool) $order->delivery_waiting, 409, 'Une commande déjà mise en attente ne peut pas être transférée.');
        abort_if($order->partner_id || $order->public_tracking_token, 409,
            'Ce transfert concerne les commandes TENACE. Les commandes partenaires suivent leur circuit de remise habituel.');
        abort_if($order->date_order && \Illuminate\Support\Carbon::parse($order->date_order)->startOfDay()->isFuture(), 409,
            'Cette commande est planifiée pour une date ultérieure; le transfert sera possible le jour prévu.');
        abort_if(CourierOrderCancellationRequest::query()->where('order_id', $order->id)->where('status', 'pending')->exists(), 409,
            'Une demande de mise en attente ou d’annulation est déjà en cours pour cette commande.');
    }

    private function hasActiveDelivery(int $courierId): bool
    {
        return Order::query()->where('user_id', $courierId)->where('status', 'ordered')
            ->where(function ($query): void { $query->where('delivery_waiting', false)->orWhereNull('delivery_waiting'); })
            ->exists();
    }

    private function canDeliverCountry(User $courier, string $countryCode, bool $wholesale): bool
    {
        if ($wholesale && blank($courier->country_code)) return true;
        if (blank($courier->country_code)) return true;
        return strtoupper(trim((string) $courier->country_code)) === $countryCode;
    }

    private function orderCountryCode(Order $order): string
    {
        return strtoupper(trim((string) ($order->country_code ?: ($order->shipping_country ?: config('services.fedapay.country_code', 'TG')))));
    }

    private function coordinatesFromUrl(?string $url): ?array
    {
        if (! filled($url)) return null;
        $decoded = rawurldecode(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $coordinates = $this->extractCoordinates($decoded);
        if ($coordinates) return $coordinates;

        // Liens courts Google Maps (maps.app.goo.gl, goo.gl/maps) : on suit la redirection pour lire les coordonnées.
        if (preg_match('#^https?://(maps\.app\.goo\.gl|goo\.gl/maps)/#i', trim($decoded))) {
            $resolved = \Illuminate\Support\Facades\Cache::remember('maps-short-link:'.sha1($decoded), now()->addDays(30), function () use ($decoded): string {
                try {
                    $response = \Illuminate\Support\Facades\Http::timeout(5)->withOptions(['allow_redirects' => ['max' => 5, 'track_redirects' => true]])->get(trim($decoded));
                    $history = $response->headers()['X-Guzzle-Redirect-History'] ?? [];
                    return rawurldecode(implode(' ', $history).' '.(string) $response->effectiveUri());
                } catch (\Throwable $exception) {
                    return '';
                }
            });
            if (trim($resolved) !== '') return $this->extractCoordinates($resolved);
        }

        return null;
    }

    private function extractCoordinates(string $decoded): ?array
    {
        $patterns = [
            '/@(-?\d{1,2}\.\d+),\s*(-?\d{1,3}\.\d+)/',
            '/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/',
            '/(?:q|query|ll|center|destination)=(-?\d{1,2}\.\d+)[,\s]+(-?\d{1,3}\.\d+)/i',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $decoded, $matches)) {
                $lat = (float) $matches[1];
                $lng = (float) $matches[2];
                if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) return ['lat' => $lat, 'lng' => $lng];
            }
        }
        return null;
    }

    private function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadius = 6371000;
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);
        $a = sin($latDelta / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;
        return (int) round(2 * $earthRadius * asin(min(1, sqrt($a))));
    }
}
