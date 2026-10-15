<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Buat atau perbarui akun panel. Password acak dicetak SEKALI ke layar dan tidak disimpan di file mana pun,
 * jadi tidak pernah ikut ke repo atau .env.
 */
#[Signature('toko:buat-pengguna {email} {name} {--role=owner : owner, admin, kasir, produksi} {--reset : buat password baru walau akun sudah ada}')]
#[Description('Buat akun pengguna panel atau kasir dengan password acak')]
class CreateOwner extends Command
{
    public function handle(): int
    {
        $role = UserRole::tryFrom((string) $this->option('role'));
        if (! $role) {
            $this->error('Role tidak dikenal. Pilih owner, admin, kasir, atau produksi.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->argument('email')));
        $user = User::query()->where('email', $email)->first();
        $password = null;

        if (! $user) {
            $password = Str::password(16, symbols: false);
            $user = User::query()->create([
                'email' => $email,
                'name' => (string) $this->argument('name'),
                'role' => $role,
                'is_active' => true,
                'password' => $password,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        } else {
            $user->forceFill(['name' => (string) $this->argument('name'), 'role' => $role, 'is_active' => true])->save();
            if ($this->option('reset')) {
                $password = Str::password(16, symbols: false);
                $user->forceFill(['password' => $password])->save();
            }
        }

        $this->info("Akun {$user->email} ({$role->getLabel()}) siap.");
        if ($password) {
            $this->line('Password (simpan sekarang, tidak ditampilkan lagi): '.$password);
        }

        return self::SUCCESS;
    }
}
