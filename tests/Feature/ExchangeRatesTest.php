<?php

namespace Tests\Feature;

use App\Models\Currency;
use Database\Seeders\LocalizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExchangeRatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LocalizationSeeder::class);
    }

    public function test_command_updates_automatic_currencies(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'rates' => ['USD' => 1, 'NIO' => 36.8, 'CRC' => 498.25],
            ]),
        ]);

        $this->artisan('rates:update')->assertSuccessful();

        $this->assertSame('36.800000', Currency::where('code', 'NIO')->value('rate'));
        $this->assertSame('498.250000', Currency::where('code', 'CRC')->value('rate'));
        $this->assertSame('open.er-api.com', Currency::where('code', 'NIO')->value('rate_source'));
    }

    public function test_manual_rate_is_not_overwritten(): void
    {
        Currency::where('code', 'NIO')->firstOrFail()->setManualRate('37.10');

        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'rates' => ['NIO' => 36.8, 'CRC' => 498.25],
            ]),
        ]);

        $this->artisan('rates:update')->assertSuccessful();

        $nio = Currency::where('code', 'NIO')->firstOrFail();
        $this->assertSame('37.100000', $nio->rate);
        $this->assertSame('manual', $nio->rate_source);
        $this->assertFalse($nio->auto_update);
    }

    public function test_provider_failure_keeps_previous_rates(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response(['result' => 'error'], 500)]);

        $this->artisan('rates:update')->assertFailed();

        $this->assertSame('36.624300', Currency::where('code', 'NIO')->value('rate'));
    }

    public function test_seeder_does_not_overwrite_existing_rates(): void
    {
        Currency::where('code', 'NIO')->firstOrFail()->setManualRate('40');

        $this->seed(LocalizationSeeder::class);

        $this->assertSame('40.000000', Currency::where('code', 'NIO')->value('rate'));
    }
}
