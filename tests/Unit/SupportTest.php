<?php

namespace Tests\Unit;

use App\Support\Money;
use App\Support\Phone;
use App\Support\Terbilang;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    public static function angka(): array
    {
        return [
            [0, 'nol'],
            [1, 'satu'],
            [11, 'sebelas'],
            [15, 'lima belas'],
            [100, 'seratus'],
            [110, 'seratus sepuluh'],
            [1000, 'seribu'],
            [10000, 'sepuluh ribu'],
            [59000, 'lima puluh sembilan ribu'],
            [96000, 'sembilan puluh enam ribu'],
            [111111, 'seratus sebelas ribu seratus sebelas'],
            [1250500, 'satu juta dua ratus lima puluh ribu lima ratus'],
            [2000000, 'dua juta'],
        ];
    }

    #[DataProvider('angka')]
    public function test_terbilang(int $n, string $kata): void
    {
        $this->assertSame($kata, Terbilang::make($n));
    }

    public function test_rupiah_menempel_dengan_titik_ribuan(): void
    {
        $this->assertSame('Rp10.000', Money::rupiah(10000));
        $this->assertSame('Rp1.250.000', Money::rupiah(1250000));
        $this->assertSame('Rp0', Money::rupiah(0));
        $this->assertSame('-Rp5.000', Money::rupiah(-5000));
    }

    public function test_normalisasi_nomor_hp(): void
    {
        $this->assertSame('6285292812328', Phone::normalize('0852-9281-2328'));
        $this->assertSame('6285292812328', Phone::normalize('+62 852 9281 2328'));
        $this->assertSame('6285292812328', Phone::normalize('85292812328'));
        $this->assertSame('6285292812328', Phone::normalize('6285292812328'));
        $this->assertNull(Phone::normalize('12345'));
        $this->assertNull(Phone::normalize('0212345678'));
        $this->assertNull(Phone::normalize(null));
        $this->assertSame('0852-9281-2328', Phone::display('6285292812328'));
    }
}
