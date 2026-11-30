<?php

namespace App\Http\Controllers;

use App\Support\WestAfricaShippingCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeliveryLocationSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string', 'min:3', 'max:500'],
            'country_code' => ['nullable', 'string', 'size:2'],
        ]);

        $countryCode = strtoupper($data['country_code'] ?? 'TG');
        $country = WestAfricaShippingCatalog::countries()[$countryCode] ?? null;

        if ($country === null) {
            return response()->json(['message' => 'Choisis un pays de destination valide.'], 422);
        }

        $address = trim((string) preg_replace('/\s+/u', ' ', $data['address']));
        $cacheKey = 'delivery-geocode:v1:'.hash('sha256', mb_strtolower($countryCode.'|'.$address));
        $results = Cache::get($cacheKey);

        if ($results === null) {
            try {
                $results = Cache::lock('delivery-geocode:nominatim:request-lock', 20)->block(12, function () use ($cacheKey, $address, $countryCode, $country) {
                    if (($cached = Cache::get($cacheKey)) !== null) {
                        return $cached;
                    }

                    $lastRequestAt = (float) Cache::get('delivery-geocode:nominatim:last-request-at', 0);
                    $waitMicroseconds = (int) max(0, (1 - (microtime(true) - $lastRequestAt)) * 1_000_000);
                    if ($waitMicroseconds > 0) {
                        usleep($waitMicroseconds);
                    }

                    $response = Http::withUserAgent('TENACOS Delivery Address Search ('.rtrim((string) config('app.url'), '/').')')
                        ->acceptJson()
                        ->timeout(8)
                        ->get('https://nominatim.openstreetmap.org/search', [
                            'q' => $address.', '.$country['label'],
                            'countrycodes' => strtolower($countryCode),
                            'format' => 'jsonv2',
                            'addressdetails' => 1,
                            'limit' => 5,
                            'accept-language' => 'fr',
                        ]);

                    Cache::put('delivery-geocode:nominatim:last-request-at', microtime(true), now()->addMinute());

                    if (! $response->successful()) {
                        throw new \RuntimeException('Le service cartographique a répondu avec le statut '.$response->status());
                    }

                    $mappedResults = collect($response->json())->map(function (array $result) {
                        if (! isset($result['lat'], $result['lon'], $result['display_name'])) {
                            return null;
                        }

                        return [
                            'label' => (string) $result['display_name'],
                            'latitude' => (string) $result['lat'],
                            'longitude' => (string) $result['lon'],
                        ];
                    })->filter()->values()->all();

                    Cache::put($cacheKey, $mappedResults, now()->addDays(7));

                    return $mappedResults;
                });
            } catch (\Throwable $exception) {
                Log::notice('Delivery address geocoding unavailable.', ['exception' => $exception::class]);

                return response()->json([
                    'message' => 'La recherche cartographique est momentanément indisponible. Tu peux coller directement le lien Google Maps partagé par la cliente.',
                ], 503);
            }
        }

        return response()->json([
            'results' => collect($results)->map(fn (array $result) => $result + [
                'map_url' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($result['latitude'].','.$result['longitude']),
            ])->values(),
            'attribution' => '© OpenStreetMap contributors · Nominatim',
        ]);
    }
}
