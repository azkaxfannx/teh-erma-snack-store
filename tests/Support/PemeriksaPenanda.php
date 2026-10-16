<?php

namespace Tests\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Pemeriksa penanda kolom (heuristic STANDAR U) atas HTML yang DIRENDER, bukan atas source:
 * - tiap kolom terlihat di dalam form punya bintang (.tanda-wajib), "(opsional)", atau alasan tertulis tanpa penanda
 *   lewat data-penanda (bawaan = selalu bernilai, pilihan = centang biasa, filter = saringan, pintasan = jalan pintas);
 * - bintang selalu berpasangan dengan aria-required (atau required), "(opsional)" tidak pernah.
 * Kolom tersembunyi (aria-hidden, style display none dari state Alpine) dilewati; state lain dirender terpisah.
 */
final class PemeriksaPenanda
{
    public const ALASAN = ['bawaan', 'pilihan', 'filter', 'pintasan'];

    /**
     * @return list<array{kolom: ?string, id: ?string, tanda: string, aria: bool, alasan: ?string, label: string}>
     */
    public static function kolom(string $html): array
    {
        $dom = new DOMDocument;
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);
        $xp = new DOMXPath($dom);

        $hasil = [];
        $grupRadio = [];
        foreach ($xp->query('//form//input | //form//textarea | //form//select') as $el) {
            /** @var DOMElement $el */
            $type = strtolower($el->getAttribute('type'));
            if ($el->nodeName === 'input' && in_array($type, ['hidden', 'submit', 'button', 'reset', 'image'], true)) {
                continue;
            }
            if (self::tersembunyi($el)) {
                continue;
            }
            $alasan = $el->getAttribute('data-penanda') ?: null;

            if ($type === 'radio') {
                // satu grup radio = satu kolom: penandanya di legend fieldset, kuncinya di [data-kolom] grup
                $grup = self::leluhur($el, fn (DOMElement $e): bool => $e->hasAttribute('data-kolom') || $e->getAttribute('role') === 'radiogroup');
                $nama = $el->getAttribute('name') ?: spl_object_id($el);
                if (isset($grupRadio[$nama])) {
                    continue;
                }
                $grupRadio[$nama] = true;
                $fieldset = self::leluhur($el, fn (DOMElement $e): bool => $e->nodeName === 'fieldset');
                $legend = $fieldset ? $xp->query('./legend', $fieldset)->item(0) : null;
                $hasil[] = [
                    'kolom' => $grup?->getAttribute('data-kolom') ?: $nama,
                    'id' => $grup?->getAttribute('id') ?: null,
                    'tanda' => $legend instanceof DOMElement ? self::tanda($xp, $legend) : 'tanpa',
                    'aria' => $grup?->getAttribute('aria-required') === 'true',
                    'alasan' => $alasan,
                    'label' => $legend ? trim(preg_replace('/\s+/', ' ', $legend->textContent)) : '(radio tanpa legend)',
                ];

                continue;
            }

            $id = $el->getAttribute('id') ?: null;
            $label = $id ? $xp->query('//label[@for="'.$id.'"]')->item(0) : null;
            $label ??= self::leluhur($el, fn (DOMElement $e): bool => $e->nodeName === 'label');
            $hasil[] = [
                'kolom' => self::kunci($el),
                'id' => $id,
                'tanda' => $label instanceof DOMElement ? self::tanda($xp, $label) : 'tanpa',
                'aria' => $el->getAttribute('aria-required') === 'true' || $el->hasAttribute('required'),
                'alasan' => $alasan,
                'label' => $label ? trim(preg_replace('/\s+/', ' ', $label->textContent)) : '(tanpa label)',
            ];
        }

        return $hasil;
    }

    /**
     * @param  list<array{kolom: ?string, id: ?string, tanda: string, aria: bool, alasan: ?string, label: string}>  $kolom
     * @return list<string>
     */
    public static function masalah(array $kolom): array
    {
        $out = [];
        foreach ($kolom as $k) {
            $nama = ($k['kolom'] ?? '?').' ('.$k['label'].')';
            if ($k['alasan'] !== null) {
                if (! in_array($k['alasan'], self::ALASAN, true)) {
                    $out[] = "{$nama}: alasan tanpa penanda tidak dikenal: {$k['alasan']}";
                }
                if ($k['tanda'] !== 'tanpa') {
                    $out[] = "{$nama}: ber-data-penanda {$k['alasan']} tetapi labelnya bertanda {$k['tanda']}";
                }

                continue;
            }
            if ($k['tanda'] === 'tanpa') {
                $out[] = "{$nama}: tanpa penanda wajib maupun (opsional)";
            }
            if ($k['tanda'] === 'wajib' && ! $k['aria']) {
                $out[] = "{$nama}: bintang tanpa aria-required";
            }
            if ($k['tanda'] === 'opsional' && $k['aria']) {
                $out[] = "{$nama}: (opsional) tetapi aria-required";
            }
        }

        return $out;
    }

    /**
     * Kunci validasi kolom-kolom yang bertanda bintang dan terlihat.
     *
     * @param  list<array{kolom: ?string, tanda: string}>  $kolom
     * @return list<string>
     */
    public static function wajib(array $kolom): array
    {
        $kunci = array_values(array_unique(array_map(fn (array $k): string => (string) $k['kolom'], array_filter($kolom, fn (array $k): bool => $k['tanda'] === 'wajib'))));
        sort($kunci);

        return $kunci;
    }

    private static function tanda(DOMXPath $xp, DOMElement $label): string
    {
        if ($xp->query('.//*[contains(concat(" ", normalize-space(@class), " "), " tanda-wajib ")]', $label)->length > 0) {
            return 'wajib';
        }

        return str_contains($label->textContent, '(opsional)') ? 'opsional' : 'tanpa';
    }

    private static function kunci(DOMElement $el): ?string
    {
        if ($el->hasAttribute('data-kolom')) {
            return $el->getAttribute('data-kolom');
        }
        foreach ($el->attributes as $atr) {
            if (str_starts_with($atr->nodeName, 'wire:model')) {
                return $atr->nodeValue;
            }
        }

        return $el->getAttribute('name') ?: ($el->getAttribute('x-model') ?: null);
    }

    private static function tersembunyi(DOMElement $el): bool
    {
        for ($n = $el; $n instanceof DOMElement; $n = $n->parentNode) {
            if ($n->getAttribute('aria-hidden') === 'true') {
                return true;
            }
            if (preg_match('/display\s*:\s*none/i', $n->getAttribute('style'))) {
                return true;
            }
        }

        return false;
    }

    private static function leluhur(DOMElement $el, callable $cocok): ?DOMElement
    {
        for ($n = $el->parentNode; $n instanceof DOMElement; $n = $n->parentNode) {
            if ($cocok($n)) {
                return $n;
            }
        }

        return null;
    }
}
