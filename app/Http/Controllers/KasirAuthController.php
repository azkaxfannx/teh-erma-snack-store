<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Penanda;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Login khusus layar kasir (peran kasir tidak boleh masuk panel ERP, jadi tidak lewat login Filament). */
class KasirAuthController extends Controller
{
    /** Aturan form login: dipakai validasi login() DAN penanda kolom di halaman (heuristic STANDAR U). */
    public static function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function form(Request $request): View|RedirectResponse
    {
        if ($request->user()?->canUseKasir()) {
            return redirect()->route('kasir');
        }

        return view('kasir.login', ['penanda' => Penanda::semua(self::rules())]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(self::rules(), [], ['email' => 'email', 'password' => 'password']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        $user = Auth::user();
        if (! $user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun ini sedang dinonaktifkan. Hubungi pemilik toko.']);
        }
        if (! $user->canUseKasir()) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun ini tidak punya akses kasir.']);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('kasir'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('kasir.login');
    }

    /** Struk 58 mm untuk dicetak dari browser tablet ke printer thermal. */
    public function receipt(Order $order): View
    {
        $order->load(['items', 'payments', 'creator']);

        return view('kasir.receipt', ['order' => $order]);
    }
}
