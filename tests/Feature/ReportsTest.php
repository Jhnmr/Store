<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Support\Permissions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;
use ZipArchive;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    private function order(string $createdAt, float $total, string $status = 'pending', string $payment = 'unpaid', string $name = 'Ana'): Order
    {
        static $n = 0;
        $n++;
        $order = Order::query()->create([
            'reference' => 'PED-TEST'.$n, 'status' => $status, 'payment_status' => $payment, 'payment_label' => 'Transferencia',
            'name' => $name, 'email' => "c{$n}@example.com", 'phone' => '8888', 'locale' => 'es', 'country_code' => 'NI',
            'currency_code' => 'NIO', 'exchange_rate' => 36.6, 'shipping_method' => 'pickup', 'shipping_label' => 'Retiro',
            'subtotal' => $total, 'discount_amount' => 0, 'shipping_cost' => 0, 'tax_rate' => 0, 'tax_amount' => 0, 'tax_included' => false,
            'total' => $total, 'weight_grams' => 0,
        ]);
        $order->forceFill(['created_at' => Carbon::parse($createdAt, 'America/Managua')->utc()])->save();
        $order->items()->create(['name' => 'Camisa', 'sku' => 'CAM-1', 'unit_price' => $total, 'quantity' => 1, 'line_total' => $total, 'weight_grams' => 0]);

        return $order;
    }

    public function test_report_counts_sales_in_store_timezone_and_skips_cancelled(): void
    {
        $this->order('2026-12-01 10:00', 40, 'paid', 'paid');
        $this->order('2026-12-01 23:30', 20); // en UTC ya es 2 de diciembre: cuenta el 1 en Managua
        $this->order('2026-12-03 09:00', 100, 'cancelled');
        $this->order('2026-11-30 12:00', 999);

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create());
        $response = $this->get('/admin/reportes?desde=2026-12-01&hasta=2026-12-03')->assertOk();

        $summary = $response->viewData('summary');
        $this->assertSame(2, $summary['orders']);
        $this->assertSame(60.0, $summary['revenue']);
        $this->assertSame(40.0, $summary['collected']);
        $this->assertSame(30.0, $summary['average']);
        $this->assertSame(1, $summary['cancelled']);

        $daily = $response->viewData('daily');
        $this->assertCount(3, $daily);
        $this->assertSame(['date' => '2026-12-01', 'orders' => 2, 'revenue' => 60.0], $daily[0]);
        $this->assertSame(0, $daily[2]['orders']);

        $this->assertSame(2, $response->viewData('topProducts')->first()->quantity);
    }

    public function test_pdf_and_excel_downloads(): void
    {
        $this->order('2026-12-01 10:00', 40, 'paid', 'paid', '=HYPERLINK("http://example.com","x")');
        $this->actingAs(User::factory()->withRole(Permissions::ROLE_ADMIN)->create());

        $this->get('/admin/reportes/pdf?desde=2026-12-01&hasta=2026-12-02')
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $response = $this->get('/admin/reportes/excel?desde=2026-12-01&hasta=2026-12-02')->assertOk();
        $this->assertStringContainsString('ventas-2026-12-01-2026-12-02.xlsx', $response->headers->get('Content-Disposition'));

        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, $response->streamedContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        unlink($file);

        $this->assertStringContainsString('PED-TEST', $sheet);
        // El nombre que parece fórmula queda como texto.
        $this->assertStringNotContainsString('<f>', $sheet);
    }

    public function test_bad_dates_fall_back_and_editors_cannot_see_reports(): void
    {
        $this->actingAs(User::factory()->withRole(Permissions::ROLE_ADMIN)->create());
        $this->get('/admin/reportes?desde=hola&hasta=2026-13-45')->assertOk();
        $response = $this->get('/admin/reportes?desde=2020-01-01&hasta=2026-12-31')->assertOk();
        $this->assertLessThanOrEqual(367, count($response->viewData('daily')));

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EDITOR)->create());
        $this->get('/admin/reportes')->assertForbidden();
        $this->get('/admin/reportes/excel')->assertForbidden();
    }

    public function test_dashboard_shows_pending_work_by_permission(): void
    {
        $this->order('2026-12-01 10:00', 40, 'pending', 'under_review');

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create());
        $this->get('/admin')->assertOk()->assertSee('Comprobantes por revisar')->assertSee('Ventas (30 días)')->assertDontSee('Reseñas por revisar');

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EDITOR)->create());
        $this->get('/admin')->assertOk()->assertSee('Reseñas por revisar')->assertDontSee('Ventas (30 días)');
    }
}
