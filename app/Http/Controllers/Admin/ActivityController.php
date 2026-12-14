<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function __invoke(Request $request): View
    {
        $action = (string) $request->query('accion');

        return view('admin.activity.index', [
            'logs' => ActivityLog::query()
                ->with('user')
                ->when($action !== '', fn ($query) => $query->where('action', 'like', $action.'%'))
                ->latest('created_at')
                ->latest('id')
                ->paginate(50)
                ->withQueryString(),
            'actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action'),
            'action' => $action,
        ]);
    }
}
