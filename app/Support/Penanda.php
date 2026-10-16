<?php

namespace App\Support;

/**
 * Penanda kolom form (heuristic STANDAR U): "wajib" (bintang) atau "opsional" diturunkan dari aturan validasi yang SAMA
 * dengan yang menahan submit, jadi tanda di layar tidak pernah berselisih dengan validasinya. Aturan bersyarat ditulis
 * sebagai ekspresi yang dihitung dari state ('required' atau 'nullable'), bukan required_if dan sejenisnya, supaya
 * tandanya ikut berganti bersama state.
 */
final class Penanda
{
    public const WAJIB = 'wajib';

    public const OPSIONAL = 'opsional';

    /** Kolom yang selalu punya nilai (pilihan bernilai bawaan, angka awal): tanpa tanda apa pun. */
    public const BAWAAN = 'bawaan';

    /** @param array<string, mixed> $rules */
    public static function untuk(array $rules, string $field): string
    {
        if (! array_key_exists($field, $rules)) {
            throw new \InvalidArgumentException("Kolom {$field} tidak punya aturan validasi, jadi penandanya tidak bisa diturunkan.");
        }
        $list = is_string($rules[$field]) ? explode('|', $rules[$field]) : (array) $rules[$field];
        foreach ($list as $rule) {
            if (! is_string($rule)) {
                continue;
            }
            $name = strtolower(explode(':', $rule, 2)[0]);
            if (in_array($name, ['required', 'accepted'], true)) {
                return self::WAJIB;
            }
            if (str_starts_with($name, 'required_') || str_starts_with($name, 'accepted_')) {
                throw new \InvalidArgumentException("Kolom {$field} memakai {$name}: tulis syaratnya sebagai ekspresi 'required' atau 'nullable' yang dihitung dari state.");
            }
        }

        return self::OPSIONAL;
    }

    /**
     * Nama kolom di pesan error ("Kolom nomor WhatsApp wajib diisi.") dari label yang sama dengan yang tampil di layar:
     * huruf pertama saja yang dikecilkan, supaya nama merek seperti WhatsApp tetap utuh.
     *
     * @param  array<string, array{0: string, 1: string}>  $kolom  field => [label, id elemen]
     * @return array<string, string>
     */
    public static function atribut(array $kolom): array
    {
        return array_map(fn (array $k): string => mb_strtolower(mb_substr($k[0], 0, 1)).mb_substr($k[0], 1), $kolom);
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array<string, string> kolom => wajib atau opsional
     */
    public static function semua(array $rules): array
    {
        $out = [];
        foreach (array_keys($rules) as $field) {
            $out[$field] = self::untuk($rules, $field);
        }

        return $out;
    }
}
