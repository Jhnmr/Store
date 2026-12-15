<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OvertimeEntry;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Permissions;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Horas extra del equipo: aprobar o rechazar y ver el total del mes por persona. */
class OvertimeReviewController extends Controller
{
    public function index(Request $request): View
    {
        $month = OvertimeController::month($request);
        $status = array_key_exists((string) $request->query('estado'), OvertimeEntry::STATUSES) ? $request->query('estado') : null;
        $person = $request->integer('persona') ?: null;

        $entries = $this->query($month)
            ->with(['user', 'reviewer'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($person, fn ($query) => $query->where('user_id', $person))
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->orderByDesc('worked_on')->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.overtime.review', [
            'entries' => $entries,
            'month' => $month,
            'status' => $status,
            'person' => $person,
            'statuses' => OvertimeEntry::STATUSES,
            'summary' => $this->summary($month),
            'people' => User::query()->whereIn('id', OvertimeEntry::query()->select('user_id'))->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, OvertimeEntry $entry, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected,pending'],
            'review_note' => ['nullable', 'string', 'max:255', 'required_if:decision,rejected'],
        ]);

        // Nadie aprueba sus propias horas, salvo el administrador.
        if ($entry->user_id === $request->user()->id && ! $request->user()->hasRole(Permissions::ROLE_ADMIN)) {
            return back()->withErrors(['decision' => __('Otra persona debe revisar tus propias horas.')]);
        }

        $entry->update([
            'status' => $data['decision'],
            'review_note' => $data['review_note'] ?? null,
            'reviewed_by' => $data['decision'] === 'pending' ? null : $request->user()->id,
            'reviewed_at' => $data['decision'] === 'pending' ? null : now(),
        ]);
        $logger->log('overtime.reviewed', "Horas extra de {$entry->user->name} ({$entry->worked_on->format('d/m/Y')}): {$data['decision']}", $entry);

        return back()->with('status', match ($data['decision']) {
            'approved' => __('Horas aprobadas.'),
            'rejected' => __('Horas rechazadas.'),
            default => __('Vuelven a quedar por revisar.'),
        });
    }

    /** Hoja de cálculo del mes: detalle y total aprobado por persona. */
    public function excel(Request $request): StreamedResponse
    {
        $month = OvertimeController::month($request);
        $entries = $this->query($month)->with(['user', 'reviewer'])->orderBy('worked_on')->orderBy('id')->get();
        $summary = $this->summary($month);

        return response()->streamDownload(function () use ($entries, $summary, $month) {
            $bold = (new Style)->setFontBold();
            $writer = new Writer;
            $writer->openToFile('php://output');

            $writer->getCurrentSheet()->setName(mb_substr(__('Resumen'), 0, 31));
            $writer->addRow(self::row([__('Mes'), $month->format('m/Y')], $bold));
            $writer->addRow(self::row([__('Persona'), __('Horas aprobadas'), __('Horas por revisar'), __('Horas rechazadas')], $bold));
            foreach ($summary as $row) {
                $writer->addRow(self::row([$row['name'], $row['approved'], $row['pending'], $row['rejected']]));
            }

            $writer->addNewSheetAndMakeItCurrent()->setName(mb_substr(__('Detalle'), 0, 31));
            $writer->addRow(self::row([__('Fecha'), __('Persona'), __('Horas'), __('Motivo'), __('Estado'), __('Revisó'), __('Nota')], $bold));
            foreach ($entries as $entry) {
                $writer->addRow(self::row([
                    $entry->worked_on->format('Y-m-d'), (string) $entry->user?->name, (float) $entry->hours, $entry->reason,
                    $entry->statusLabel(), (string) $entry->reviewer?->name, (string) $entry->review_note,
                ]));
            }
            $writer->close();
        }, 'horas-extra-'.$month->format('Y-m').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** @return Builder<OvertimeEntry> */
    private function query(CarbonImmutable $month): Builder
    {
        return OvertimeEntry::query()->whereBetween('worked_on', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()]);
    }

    /** @return list<array{user_id: int, name: string, approved: float, pending: float, rejected: float}> */
    private function summary(CarbonImmutable $month): array
    {
        $rows = [];
        foreach ($this->query($month)->with('user:id,name')->get(['user_id', 'status', 'hours']) as $entry) {
            $rows[$entry->user_id] ??= ['user_id' => $entry->user_id, 'name' => (string) $entry->user?->name, 'approved' => 0.0, 'pending' => 0.0, 'rejected' => 0.0];
            $rows[$entry->user_id][$entry->status] += (float) $entry->hours;
        }
        usort($rows, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $rows;
    }

    private static function row(array $values, ?Style $style = null): Row
    {
        return new Row(array_map(
            fn ($value) => is_int($value) || is_float($value) ? Cell::fromValue($value) : new StringCell((string) $value, null),
            $values,
        ), $style);
    }
}
