<?php

use App\Http\Controllers\Api\MidtransController;
use App\Http\Controllers\Api\RajaOngkirController;
use Illuminate\Support\Facades\Route;

/*
|----------------------------------------------------------------------
| API Routes
|----------------------------------------------------------------------
|
| Berikut adalah tempat untuk mendaftarkan route API untuk aplikasi Anda.
| Route ini akan dimuat oleh RouteServiceProvider dan semuanya akan
| diberi middleware "api". Gunakan untuk membuat API yang hebat!
|
*/

// Route untuk menghitung ongkos kirim dengan mengirimkan data ke RajaOngkir
Route::get('/search-destinations', [RajaOngkirController::class, 'searchDestinations'])->middleware('throttle:30,1');

// Route untuk menangani callback dari Midtrans (setelah pembayaran)
// Snap token dipindah ke route web auth (throttle + session auth) untuk mencegah abuse publik.
Route::post('/midtrans/callback', [MidtransController::class, 'handleMidtransCallback'])->middleware('throttle:60,1');
