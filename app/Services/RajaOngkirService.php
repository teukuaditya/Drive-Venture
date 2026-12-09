<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RajaOngkirService
{
    private const DEST_URL = 'https://rajaongkir.komerce.id/api/v1/destination/domestic-destination';

    private const COST_URL = 'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost';

    /** Cache key for local destination index (saves API quota for autocomplete). */
    private const INDEX_KEY = 'rajaongkir.destination.index';

    /**
     * Known Cloudflare IP for RajaOngkir. Used via CURLOPT_RESOLVE to bypass
     * slow local DNS on WSL. Falls back to normal DNS on connection failure.
     */
    private const RESOLVE_IP = '104.26.4.205';

    /**
     * Seed destination index (verified IDs) so per-letter autocomplete still works
     * when API quota is exhausted/offline. Index grows automatically on successful lookups.
     */
    private const SEED = [
        ['id' => 1520,  'label' => 'JAKARTA SELATAN, DKI JAKARTA'],
        ['id' => 17473, 'label' => 'GROGOL, GROGOL PETAMBURAN, JAKARTA BARAT, DKI JAKARTA, 11450'],
        ['id' => 17474, 'label' => 'JELAMBAR, GROGOL PETAMBURAN, JAKARTA BARAT, DKI JAKARTA, 11460'],
        ['id' => 17475, 'label' => 'JELAMBAR BARU, GROGOL PETAMBURAN, JAKARTA BARAT, DKI JAKARTA, 11460'],
        ['id' => 17476, 'label' => 'TANJUNG DUREN SELATAN, GROGOL PETAMBURAN, JAKARTA BARAT, DKI JAKARTA, 11470'],
        ['id' => 17477, 'label' => 'TANJUNG DUREN UTARA, GROGOL PETAMBURAN, JAKARTA BARAT, DKI JAKARTA, 11470'],
        ['id' => 17150, 'label' => 'DEPOK, DEPOK, CIREBON, JAWA BARAT, 45155'],
        ['id' => 25986, 'label' => 'DEPOK, PANCORAN MAS, DEPOK, JAWA BARAT, 16431'],
    ];

    public function searchDestinations(string $term): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }

        $local = $this->prefixMatch($this->loadIndex(), $term);
        if (! empty($local)) {
            return array_slice($local, 0, 20);
        }

        if (empty(config('rajaongkir.api_key'))) {
            return [];
        }

        $cacheKey = 'rajaongkir.search.'.md5(mb_strtolower($term));
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return array_slice($cached, 0, 20);
        }

        try {
            $response = $this->send('get', self::DEST_URL, ['search' => $term, 'limit' => 20, 'offset' => 0]);

            if ($response->successful() && is_array($response->json('data'))) {
                $results = array_map(fn ($it) => [
                    'id' => $it['id'], 'label' => $it['label'], 'value' => $it['label'],
                ], $response->json('data'));

                Cache::put($cacheKey, $results, now()->addHours(12));
                $this->mergeIndex($results);

                return array_slice($results, 0, 20);
            }

            Cache::put($cacheKey, [], now()->addMinutes(10));
            Log::warning('RajaOngkir search non-200', ['status' => $response->status()]);

            return [];
        } catch (\Throwable $e) {
            Log::error('searchDestinations failed', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * @return array{services?:array<int,array{service:string,description:string,cost:string,cost_raw:int,etd:mixed}>,error?:string,message?:string,status?:int}
     */
    public function calculateCost(string $destination, int $weight, string $courier): array
    {
        $apiKey = config('rajaongkir.api_key');
        $origin = (string) config('rajaongkir.origin', 17549);
        $courier = strtolower(trim($courier));
        $weight = max(1, $weight);

        $cacheKey = 'rajaongkir.cost.'.md5(implode('|', [$origin, $destination, $weight, $courier]));
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return ['services' => $cached];
        }

        if (empty($apiKey)) {
            return ['services' => []];
        }

        $response = $this->send('post', self::COST_URL, [
            'origin' => $origin,
            'destination' => $destination,
            'weight' => $weight,
            'courier' => $courier,
        ], true);

        if (! $response->successful()) {
            Log::warning('RajaOngkir cekOngkir non-200', ['status' => $response->status()]);

            return [
                'error' => 'API request failed',
                'message' => $response->status() === 429
                    ? 'Kuota API RajaOngkir harian habis. Coba lagi besok atau pakai key dengan kuota lebih besar.'
                    : 'Gagal menghitung ongkos kirim.',
                'status' => 500,
            ];
        }

        $services = [];
        foreach ((array) $response->json('data') as $service) {
            $services[] = [
                'service' => $service['service'],
                'description' => $service['description'] ?? '',
                'cost' => number_format((int) $service['cost'], 0, ',', '.'),
                'cost_raw' => (int) $service['cost'],
                'etd' => $service['etd'] ?? '',
            ];
        }

        Cache::put($cacheKey, $services, now()->addHours(6));

        return ['services' => $services];
    }

    private function send(string $method, string $url, array $payload = [], bool $form = false)
    {
        $apiKey = config('rajaongkir.api_key');

        $make = function (array $curlOpts) use ($apiKey) {
            return Http::withOptions(['curl' => $curlOpts])
                ->withHeaders(['key' => $apiKey])
                ->timeout(25)
                ->connectTimeout(12);
        };

        $fast = [
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_RESOLVE => ['rajaongkir.komerce.id:443:'.self::RESOLVE_IP],
        ];
        $slow = [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4];

        try {
            $req = $make($fast);

            return $form ? $req->asForm()->post($url, $payload) : $req->get($url, $payload);
        } catch (ConnectionException $e) {
            Log::warning('RajaOngkir fast-resolve gagal, fallback DNS: '.$e->getMessage());
            $req = $make($slow);

            return $form ? $req->asForm()->post($url, $payload) : $req->get($url, $payload);
        }
    }

    /** @return array<int, array{id:mixed,label:string}> */
    private function loadIndex(): array
    {
        $index = Cache::get(self::INDEX_KEY);
        if (! is_array($index) || empty($index)) {
            $index = self::SEED;
            Cache::put(self::INDEX_KEY, $index, now()->addDays(7));
        }

        return $index;
    }

    private function mergeIndex(array $results): void
    {
        $index = $this->loadIndex();
        $seen = array_column($index, 'id');
        foreach ($results as $r) {
            if (! in_array($r['id'], $seen, true)) {
                $index[] = ['id' => $r['id'], 'label' => $r['label']];
                $seen[] = $r['id'];
            }
        }
        Cache::put(self::INDEX_KEY, $index, now()->addDays(7));
    }

    private function prefixMatch(array $index, string $term): array
    {
        $t = mb_strtolower(trim($term));
        $out = [];
        foreach ($index as $d) {
            $parts = array_map('trim', explode(',', $d['label']));
            $n = count($parts);
            $take = $n >= 5 ? 3 : max(1, $n - 1);
            for ($i = 0; $i < $take; $i++) {
                if (str_starts_with(mb_strtolower($parts[$i]), $t)) {
                    $out[] = ['id' => $d['id'], 'label' => $d['label'], 'value' => $d['label']];
                    break;
                }
            }
        }

        return $out;
    }
}
