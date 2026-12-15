<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\OvertimeEntry;
use App\Support\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "Mis horas extra": cada persona del equipo registra las suyas y ve si se aprobaron. */
class OvertimeController extends Controller
{
    /** Días hacia atrás que se pueden registrar. */
    public const MAX_DAYS_BACK = 60;

    public function index(Request $request): View
    {
        $month = self::month($request);
        $entries = OvertimeEntry::query()
            ->with('reviewer')
            ->where('user_id', $request->user()->id)
            ->whereBetween('worked_on', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->orderByDesc('worked_on')->orderByDesc('id')
            ->get();

        return view('admin.overtime.index', [
            'entries' => $entries,
            'month' => $month,
            'totals' => [
                'approved' => (float) $entries->where('status', 'approved')->sum('hours'),
                'pending' => (float) $entries->where('status', 'pending')->sum('hours'),
            ],
            'today' => CarbonImmutable::now(Booking::timezone())->toDateString(),
            'earliest' => CarbonImmutable::now(Booking::timezone())->subDays(self::MAX_DAYS_BACK)->toDateString(),
        ]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $today = CarbonImmutable::now(Booking::timezone());
        $data = $request->validate([
            'worked_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today->toDateString(), 'after_or_equal:'.$today->subDays(self::MAX_DAYS_BACK)->toDateString()],
            'hours' => ['required', 'numeric', 'min:0.25', 'max:16', 'multiple_of:0.25'],
            'reason' => ['required', 'string', 'max:255'],
        ], [], [
            'worked_on' => __('fecha'),
            'hours' => __('horas'),
            'reason' => __('motivo'),
        ]);

        $entry = OvertimeEntry::query()->create($data + ['user_id' => $request->user()->id, 'status' => 'pending']);
        $logger->log('overtime.logged', "Horas extra registradas: {$entry->hoursLabel()} h el {$entry->worked_on->format('d/m/Y')}", $entry);

        return to_route('admin.overtime.index', ['mes' => $entry->worked_on->format('Y-m')])
            ->with('status', __('Horas registradas. Quedan por revisar.'));
    }

    public function destroy(Request $request, OvertimeEntry $entry): RedirectResponse
    {
        abort_unless($entry->user_id === $request->user()->id, 404);
        if ($entry->status !== 'pending') {
            return back()->withErrors(['entry' => __('Solo puedes borrar horas que todavía no se revisaron.')]);
        }
        $entry->delete();

        return back()->with('status', __('Registro borrado.'));
    }

    /** Mes pedido en ?mes=AAAA-MM (o el actual). */
    public static function month(Request $request): CarbonImmutable
    {
        $value = (string) $request->query('mes');
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $value, $match)) {
            return CarbonImmutable::create((int) $match[1], (int) $match[2], 1);
        }

        return CarbonImmutable::now(Booking::timezone())->startOfMonth();
    }
}
