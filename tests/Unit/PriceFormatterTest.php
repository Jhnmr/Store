<?php

namespace Tests\Unit;

use App\Models\Currency;
use App\Services\Currency\PriceFormatter;
use Tests\TestCase;

class PriceFormatterTest extends TestCase
{
    public function test_converts_and_rounds_to_currency_decimals(): void
    {
        $formatter = app(PriceFormatter::class);

        $nio = new Currency(['code' => 'NIO', 'symbol' => 'C$', 'decimals' => 2, 'rate' => 36.6243]);
        $crc = new Currency(['code' => 'CRC', 'symbol' => '₡', 'decimals' => 0, 'rate' => 503.37]);

        $this->assertSame(3662.43, $formatter->convert(100, $nio));
        $this->assertSame(10062.0, $formatter->convert(19.99, $crc));
        $this->assertSame('₡ 10,062', $formatter->formatIn(10062, $crc));
    }

    public function test_base_currency_is_not_converted(): void
    {
        $usd = new Currency(['code' => 'USD', 'symbol' => 'US$', 'decimals' => 2, 'rate' => 99]);

        $this->assertSame(19.99, app(PriceFormatter::class)->convert(19.99, $usd));
    }
}
