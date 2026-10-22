<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Support\Aplikasi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman "Lainnya": semua tautan informasi toko di satu daftar (cek pesanan, cara pesan, reseller, kontak, kebijakan).
 * Tujuan tab Lainnya di app belanja Android, yang tidak punya footer website untuk mencapai halaman-halaman itu dengan
 * cepat. Di browser ia tetap halaman biasa (noindex).
 */
class LainnyaController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('shop.lainnya', ['app' => Aplikasi::dari($request)]);
    }
}
