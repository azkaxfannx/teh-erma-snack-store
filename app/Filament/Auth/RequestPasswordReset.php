<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Password;

/**
 * Lupa password panel admin. Bawaan Filament menampilkan "Tidak ada akun dengan alamat email itu" untuk email yang
 * tidak terdaftar, jadi orang bisa mengetes email mana yang punya akun (account enumeration). Di sini jawabannya sama
 * persis dengan email yang terdaftar. Sengaja di luar app/Filament/Pages supaya tidak ikut discoverPages panel.
 */
class RequestPasswordReset extends BaseRequestPasswordReset
{
    protected function getFailureNotification(string $status): ?Notification
    {
        if ($status === Password::INVALID_USER) {
            return $this->getSentNotification(Password::RESET_LINK_SENT);
        }

        return parent::getFailureNotification($status);
    }
}
