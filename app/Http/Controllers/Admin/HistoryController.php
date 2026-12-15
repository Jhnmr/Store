<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Revision;
use App\Services\History\RevisionRecorder;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Historial de versiones de un producto, página, grupo de ajustes... y "volver a esta versión". */
class HistoryController extends Controller
{
    /** Pantalla de edición de cada área, para el botón "Volver". */
    private const EDIT_ROUTES = [
        'product' => 'admin.products.edit', 'category' => 'admin.categories.edit', 'page' => 'admin.pages.edit',
        'location' => 'admin.locations.edit', 'coupon' => 'admin.coupons.edit', 'settings' => 'admin.settings.edit',
        'theme' => 'admin.theme.edit', 'payments' => 'admin.payments.edit', 'layout' => 'admin.editor.index',
        'template' => 'admin.templates.index',
        'carts' => 'admin.carts.index', 'backups' => 'admin.backups.index',
    ];

    public function index(Request $request, RevisionRecorder $history, string $area, ?int $id = null): View
    {
        abort_unless($history->canManage($request->user(), $area), isset(RevisionRecorder::AREAS[$area]) ? 403 : 404);
        $class = RevisionRecorder::AREAS[$area][0];
        $subject = null;
        if ($class !== null) {
            $subject = $class::query()->findOrFail($id);
        } else {
            abort_unless($id === null, 404);
        }

        $revisions = Revision::query()->with('user')->where('area', $area)->where('subject_id', $subject?->getKey())
            ->orderByDesc('id')->paginate(20);

        return view('admin.history.index', [
            'area' => $area,
            'subject' => $subject,
            'title' => $this->title($area, $subject),
            'revisions' => $revisions,
            'history' => $history,
            'back' => route(self::EDIT_ROUTES[$area], $subject ? [$subject] : []),
        ]);
    }

    public function restore(Request $request, Revision $revision, RevisionRecorder $history, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($history->canManage($request->user(), $revision->area), 403);
        $subject = $history->subject($revision);
        if (RevisionRecorder::AREAS[$revision->area][0] !== null && $subject === null) {
            return back()->withErrors(['revision' => __('Ya no existe; no se puede volver a esta versión.')]);
        }

        $skipped = $history->restore($revision);
        $logger->log('history.restored', 'Se volvió a una versión anterior: '.$this->title($revision->area, $subject), $subject, ['revision' => $revision->id]);

        $message = __('Listo: volvimos a la versión del :date.', ['date' => $revision->created_at->setTimezone(Booking::timezone())->format('d/m/Y H:i')]);
        if ($skipped !== []) {
            $message .= ' '.__('No se cambió: :fields (ya lo usa otro registro o ya no existe).', ['fields' => implode(', ', array_map([RevisionRecorder::class, 'label'], $skipped))]);
        }

        $target = $request->input('volver') === 'historial'
            ? route('admin.history.index', array_filter(['area' => $revision->area, 'id' => $revision->subject_id]))
            : route(self::EDIT_ROUTES[$revision->area], $subject ? [$subject] : []);

        return redirect($target)->with('status', $message);
    }

    private function title(string $area, ?Model $subject): string
    {
        $name = __(RevisionRecorder::AREAS[$area][2]);
        if ($subject === null) {
            return $name;
        }
        $label = match ($area) {
            'product', 'category' => $subject->translate('name'),
            'page' => $subject->translate('title'),
            'coupon' => (string) $subject->getAttribute('code'),
            default => (string) $subject->getAttribute('name'),
        };

        return $name.': '.$label;
    }
}
