<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Setting;
use App\Services\RajaOngkirService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RajaOngkirController extends Controller
{
    public function __construct(private readonly RajaOngkirService $rajaOngkir)
    {
    }

    /**
     * Search destinations (local index first, API fallback). Returns [] on failures to keep UI smooth.
     */
    public function searchDestinations(Request $request)
    {
        $validated = $request->validate([
            'term' => ['required', 'string', 'min:2', 'max:80', 'regex:/^[\pL\pN\s,.\-]+$/u'],
        ]);

        return response()->json($this->rajaOngkir->searchDestinations((string) $validated['term']));
    }

    /**
     * Calculate shipping cost and store selected quote in session for checkout validation.
     */
    public function cekOngkir(Request $request)
    {
        try {
            $request->validate([
                'courier' => 'required|string',
                'destination' => 'required|string',
                'weight' => 'required|integer',
                'cart_items' => 'nullable|string',
            ]);

            $origin = (string) config('rajaongkir.origin', 17549);
            $courier = strtolower(trim((string) $request->courier));

            // Calculate weight from user's cart (server-side) when available; fallback to request.
            $weight = max(1, (int) $request->weight);
            $user = $request->user() ?? Auth::user();
            $cartSignature = null;
            if ($user) {
                $cartQuery = Cart::where('user_id', $user->id)->with('product');
                $cartIds = array_filter(explode(',', (string) $request->input('cart_items', '')));
                if (! empty($cartIds)) {
                    $cartQuery->whereIn('id', $cartIds);
                }
                $cartItems = $cartQuery->get();
                if ($cartItems->isNotEmpty()) {
                    $weight = max(1, (int) $cartItems->sum(fn ($i) => ((int) ($i->product->weight ?? 0)) * ((int) $i->quantity)));
                    $cartSignature = sha1($cartItems->map(fn ($i) => $i->product_id.':'.$i->quantity)->sort()->implode('|'));
                }
            }

            $buildServices = function (array $services) use ($origin, $request, $weight, $courier, $cartSignature) {
                $normalized = [];
                foreach ($services as $service) {
                    $rawCost = (int) ($service['cost_raw'] ?? preg_replace('/\D/', '', (string) ($service['cost'] ?? 0)));
                    $normalized[] = [
                        'service' => $service['service'],
                        'description' => $service['description'] ?? '',
                        'cost' => number_format($rawCost, 0, ',', '.'),
                        'cost_raw' => $rawCost,
                        'etd' => $service['etd'] ?? '',
                    ];
                }
                session(['checkout_shipping_quote' => [
                    'origin' => $origin,
                    'destination' => (string) $request->destination,
                    'weight' => (int) $weight,
                    'courier' => $courier,
                    'cart_signature' => $cartSignature,
                    'services' => collect($normalized)->mapWithKeys(fn ($s) => [strtolower($s['service']) => $s])->all(),
                    'created_at' => now()->timestamp,
                ]]);

                return $normalized;
            };

            if (empty(config('rajaongkir.api_key'))) {
                $fallback = max(0, (int) Setting::getValue('default_shipping_fallback', 15000));
                $services = $buildServices([
                    ['service' => 'REG', 'description' => 'Layanan Reguler', 'cost_raw' => $fallback > 0 ? $fallback : 15000, 'etd' => '2-3 hari'],
                    ['service' => 'YES', 'description' => 'Yakin Esok Sampai', 'cost_raw' => $fallback > 0 ? $fallback + 10000 : 25000, 'etd' => '1 hari'],
                ]);

                return response()->json(['services' => $services]);
            }

            $result = $this->rajaOngkir->calculateCost((string) $request->destination, $weight, $courier);
            if (isset($result['error'])) {
                return response()->json([
                    'error' => $result['error'],
                    'message' => $result['message'] ?? 'Gagal menghitung ongkos kirim.',
                ], (int) ($result['status'] ?? 500));
            }

            $services = $buildServices($result['services'] ?? []);

            return response()->json(['services' => $services]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Validation failed', 'messages' => $e->errors()], 422);
        } catch (\Throwable $e) {
            Log::error('cekOngkir: '.$e->getMessage());

            return response()->json(['error' => 'Internal server error', 'message' => 'Terjadi kesalahan sistem saat mengecek ongkir.'], 500);
        }
    }
}
