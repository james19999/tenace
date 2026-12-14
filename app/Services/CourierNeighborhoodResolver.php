<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Donne le quartier approximatif d'une position GPS (géocodage inverse OpenStreetMap / Nominatim).
 * Les positions sont arrondies à ~200 m et mises en cache, et le nombre d'appels par requête est limité
 * pour respecter la limite d'un appel par seconde du service.
 */
class CourierNeighborhoodResolver
{
    private int $lookupsLeft;

    public function __construct(int $maxLookupsPerRequest = 2)
    {
        $this->lookupsLeft = $maxLookupsPerRequest;
    }

    public function resolve(float $latitude, float $longitude): ?string
    {
        // Grille d'environ 200 m : un livreur qui bouge un peu garde le même résultat en cache.
        $lat = round($latitude * 500) / 500;
        $lng = round($longitude * 500) / 500;
        $cacheKey = 'courier-neighborhood:v1:'.$lat.','.$lng;

        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached === '' ? null : $cached;
        }

        if ($this->lookupsLeft <= 0) {
            return null;
        }
        $this->lookupsLeft--;

        try {
            $label = Cache::lock('delivery-geocode:nominatim:request-lock', 10)->block(4, function () use ($cacheKey, $lat, $lng) {
                if (($cached = Cache::get($cacheKey)) !== null) {
                    return $cached;
                }

                $lastRequestAt = (float) Cache::get('delivery-geocode:nominatim:last-request-at', 0);
                $wait = (int) max(0, (1 - (microtime(true) - $lastRequestAt)) * 1_000_000);
                if ($wait > 0) {
                    usleep($wait);
                }

                $response = Http::withUserAgent('TENACOS Courier Live Map ('.rtrim((string) config('app.url'), '/').')')
                    ->acceptJson()
                    ->timeout(5)
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'lat' => $lat,
                        'lon' => $lng,
                        'format' => 'jsonv2',
                        'zoom' => 16,
                        'addressdetails' => 1,
                        'accept-language' => 'fr',
                    ]);

                Cache::put('delivery-geocode:nominatim:last-request-at', microtime(true), now()->addMinute());

                if (! $response->successful()) {
                    throw new \RuntimeException('Statut '.$response->status());
                }

                $label = $this->label((array) ($response->json('address') ?? []));
                Cache::put($cacheKey, $label, now()->addDays(30));

                return $label;
            });
        } catch (\Throwable $exception) {
            Log::notice('Courier neighborhood lookup unavailable.', ['exception' => $exception::class]);

            return null;
        }

        return $label === '' ? null : $label;
    }

    private function label(array $address): string
    {
        $quarter = $address['neighbourhood'] ?? $address['quarter'] ?? $address['suburb']
            ?? $address['hamlet'] ?? $address['village'] ?? $address['city_district'] ?? null;
        $city = $address['city'] ?? $address['town'] ?? $address['municipality'] ?? $address['county'] ?? null;

        return collect([$quarter, $city !== $quarter ? $city : null])->filter()->implode(', ');
    }
}
