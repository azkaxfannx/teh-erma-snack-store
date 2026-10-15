<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\Shipping\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    /** Cari kelurahan atau kecamatan tujuan (dipakai checkout dan app). Hasil dicache 30 hari per kata kunci. */
    public function destinations(Request $request, ShippingService $shipping): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        return response()->json(['data' => mb_strlen($q) >= 3 ? $shipping->searchDestinations($q) : []]);
    }
}
