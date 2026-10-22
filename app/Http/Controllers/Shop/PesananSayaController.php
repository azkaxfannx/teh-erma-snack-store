<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Support\PesananSaya;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Halaman "Pesanan saya": pesanan yang pernah dibuat atau dibuka di browser ini (App\Support\PesananSaya). Juga tujuan
 * tab Pesanan di app belanja Android.
 */
class PesananSayaController extends Controller
{
    public function index(Request $request): View
    {
        $pesanan = PesananSaya::pesanan($request);
        $grup = [];
        foreach (PesananSaya::KELOMPOK as $kunci => [$label]) {
            $grup[$kunci] = [$label, $pesanan->filter(fn ($o) => PesananSaya::kelompok($o->status) === $kunci)->values()];
        }

        // Tab dari query; tanpa query, tab pertama yang berisi (pembeli yang semua pesanannya selesai tidak disambut
        // tab Berjalan yang kosong).
        $tab = (string) $request->query('tab', '');
        if (! array_key_exists($tab, $grup)) {
            $tab = collect($grup)->search(fn (array $g): bool => $g[1]->isNotEmpty()) ?: 'berjalan';
        }

        return view('shop.pesanan-saya', [
            'grup' => $grup,
            'tab' => $tab,
            'total' => $pesanan->count(),
        ]);
    }

    /** Membuang satu pesanan dari daftar browser ini. Pesanannya sendiri tidak tersentuh dan tetap bisa dicek. */
    public function lupakan(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:30']]);
        PesananSaya::lupakan($request, strtoupper(trim($data['code'])));

        return redirect()->route('orders.mine', array_filter(['tab' => $request->input('tab')]))
            ->with('pesanan_saya', 'Pesanan '.strtoupper(trim($data['code'])).' dihapus dari daftar di perangkat ini. Pesanannya sendiri tidak berubah.');
    }
}
