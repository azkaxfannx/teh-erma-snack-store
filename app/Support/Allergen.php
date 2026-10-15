<?php

namespace App\Support;

final class Allergen
{
    /** @var array<string, string> */
    public const array OPTIONS = [
        'gluten' => 'Gandum (gluten)',
        'telur' => 'Telur',
        'susu' => 'Susu',
        'kacang' => 'Kacang tanah',
        'kedelai' => 'Kedelai',
        'ikan' => 'Ikan',
        'udang' => 'Udang dan kerang',
        'wijen' => 'Wijen',
    ];
}
