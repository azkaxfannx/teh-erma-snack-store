<?php

namespace App\Http\Controllers\Shop;

use App\Enums\ResellerApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\ResellerApplication;
use App\Notifications\AdminAlert;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ResellerController extends Controller
{
    public function show(): View
    {
        return view('shop.reseller');
    }

    public function store(Request $request): RedirectResponse
    {
        // honeypot: bot mengisi field tersembunyi, manusia tidak
        if (filled($request->input('website'))) {
            return redirect()->route('reseller')->with('status', 'Terima kasih, pendaftaranmu sudah kami terima.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'business_type' => ['nullable', 'string', 'max:60'],
            'sales_channel' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => 'Centang persetujuan supaya kami boleh menghubungimu lewat WhatsApp.',
        ], [
            'name' => 'nama', 'phone' => 'nomor WhatsApp', 'city' => 'kota', 'business_type' => 'jenis usaha',
            'sales_channel' => 'tempat jualan', 'message' => 'pesan',
        ]);

        $phone = Phone::normalize($data['phone']);
        if ($phone === null) {
            return back()->withInput()->withErrors(['phone' => 'Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.']);
        }

        $application = ResellerApplication::query()->create([
            ...collect($data)->except('consent')->all(),
            'phone' => $phone,
            'status' => ResellerApplicationStatus::New,
            'ip' => $request->ip(),
        ]);
        AdminAlert::resellerApplied($application);

        return redirect()->route('reseller')->with('status', 'Terima kasih, pendaftaranmu sudah kami terima. Admin akan menghubungimu lewat WhatsApp.');
    }
}
