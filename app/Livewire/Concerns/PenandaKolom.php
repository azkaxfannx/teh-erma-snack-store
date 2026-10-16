<?php

namespace App\Livewire\Concerns;

use App\Support\Penanda;

/**
 * Penanda kolom untuk komponen Livewire: dibaca dari rules() komponen itu sendiri pada state saat ini, jadi kolom
 * bersyarat (alamat hanya untuk dikirim kurir, penerima hanya kalau orang lain) berganti tanda bersama state-nya.
 */
trait PenandaKolom
{
    public function penanda(string $field): string
    {
        return Penanda::untuk($this->rules(), $field);
    }

    public function wajib(string $field): bool
    {
        return $this->penanda($field) === Penanda::WAJIB;
    }

    /**
     * Penanda kolom yang hanya TERLIHAT pada state tertentu (kolom penerima hanya tampil saat "penerimanya orang lain"
     * dicentang, yang diubah Alpine tanpa request): rules() yang sama dihitung pada state itu, lalu state dikembalikan.
     *
     * @param  array<string, mixed>  $state  properti => nilai saat kolom itu terlihat
     */
    public function penandaJika(string $field, array $state): string
    {
        $lama = [];
        foreach ($state as $prop => $value) {
            $lama[$prop] = $this->{$prop};
            $this->{$prop} = $value;
        }
        try {
            return Penanda::untuk($this->rules(), $field);
        } finally {
            foreach ($lama as $prop => $value) {
                $this->{$prop} = $value;
            }
        }
    }
}
