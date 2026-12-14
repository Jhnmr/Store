<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Currency\PriceFormatter;
use App\Services\Reports\SalesReport;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $report = SalesReport::fromInput($request->query('desde'), $request->query('hasta'));

        return view('admin.reports.index', $this->data($report));
    }

    public function pdf(Request $request, Settings $settings): Response
    {
        $report = SalesReport::fromInput($request->query('desde'), $request->query('hasta'));

        return Pdf::loadView('pdf.sales-report', $this->data($report) + ['storeName' => $settings->get('name')])
            ->setPaper('letter')
            ->download($this->filename($report, 'pdf'));
    }

    /** Hoja de cálculo con el resumen, los pedidos y los productos más vendidos. */
    public function excel(Request $request): StreamedResponse
    {
        $report = SalesReport::fromInput($request->query('desde'), $request->query('hasta'));
        $filename = $this->filename($report, 'xlsx');

        return response()->streamDownload(function () use ($report) {
            $bold = (new Style)->setFontBold();
            $writer = new Writer;
            $writer->openToFile('php://output');

            $writer->getCurrentSheet()->setName(mb_substr(__('Resumen'), 0, 31));
            $summary = $report->summary();
            $writer->addRows([
                self::row([__('Periodo'), $report->from->format('d/m/Y').' - '.$report->to->format('d/m/Y')], $bold),
                self::row([__('Pedidos'), $summary['orders']]),
                self::row([__('Ventas'), $summary['revenue']]),
                self::row([__('Cobrado'), $summary['collected']]),
                self::row([__('Ticket promedio'), $summary['average']]),
                self::row([__('Descuentos'), $summary['discounts']]),
                self::row([__('Envíos cobrados'), $summary['shipping']]),
                self::row([__('Pedidos cancelados'), $summary['cancelled']]),
                self::row([__('Montos en :currency', ['currency' => $this->baseCode()])]),
            ]);

            $writer->addNewSheetAndMakeItCurrent()->setName(mb_substr(__('Pedidos'), 0, 31));
            $writer->addRow(self::row([__('Pedido'), __('Fecha'), __('Cliente'), __('Correo'), __('País'), __('Estado'), __('Pago'), __('Forma de pago'), __('Cupón'), __('Subtotal'), __('Descuento'), __('Envío'), __('Impuesto'), __('Total')], $bold));
            foreach ($report->orderList() as $order) {
                $writer->addRow(self::row([
                    $order->reference,
                    $order->created_at->setTimezone($report->timezone)->format('Y-m-d H:i'),
                    $order->name, $order->email, $order->country_code,
                    $order->statusLabel(), $order->paymentStatusLabel(), (string) $order->payment_label, (string) $order->coupon_code,
                    (float) $order->subtotal, (float) $order->discount_amount, (float) $order->shipping_cost, (float) $order->tax_amount, (float) $order->total,
                ]));
            }

            $writer->addNewSheetAndMakeItCurrent()->setName(mb_substr(__('Productos'), 0, 31));
            $writer->addRow(self::row([__('Producto'), 'SKU', __('Unidades'), __('Ventas')], $bold));
            foreach ($report->topProducts(500) as $row) {
                $writer->addRow(self::row([$row->name, (string) $row->sku, $row->quantity, $row->revenue]));
            }

            $writer->close();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Fila de la hoja. El texto se escribe siempre como texto: un nombre que empiece con "="
     * no se convierte en fórmula (inyección de fórmulas en hojas de cálculo).
     *
     * @param  list<string|int|float|null>  $values
     */
    private static function row(array $values, ?Style $style = null): Row
    {
        return new Row(array_map(
            fn ($value) => is_int($value) || is_float($value) ? Cell::fromValue($value) : new StringCell((string) $value, null),
            $values,
        ), $style);
    }

    private function data(SalesReport $report): array
    {
        $daily = $report->daily();

        return [
            'report' => $report,
            'summary' => $report->summary(),
            'daily' => $daily,
            'maxDaily' => max(array_column($daily, 'revenue') ?: [0]),
            'topProducts' => $report->topProducts(),
            'byPayment' => $report->byPaymentMethod(),
            'byCountry' => $report->byCountry(),
            'baseCode' => $this->baseCode(),
            // Los reportes van en la moneda base, sin conversión.
            'money' => fn ($amount) => app(PriceFormatter::class)->display($amount, null),
        ];
    }

    private function baseCode(): string
    {
        return strtoupper((string) app(Settings::class)->get('base_currency', 'USD'));
    }

    private function filename(SalesReport $report, string $extension): string
    {
        return __('ventas').'-'.$report->from->format('Y-m-d').'-'.$report->to->format('Y-m-d').'.'.$extension;
    }
}
