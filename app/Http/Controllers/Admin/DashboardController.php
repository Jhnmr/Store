<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Language;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'customers' => User::role(Permissions::ROLE_CUSTOMER)->count(),
                'staff' => User::query()
                    ->whereHas('roles', fn ($query) => $query->where('name', '!=', Permissions::ROLE_CUSTOMER))
                    ->count(),
                'countries' => Country::query()->where('active', true)->count(),
                'languages' => Language::query()->where('active', true)->count(),
            ],
            'currencies' => Currency::query()->orderBy('code')->get(),
            'activity' => $request->user()->can(Permissions::ACTIVITY_VIEW)
                ? ActivityLog::query()->with('user')->latest('created_at')->limit(10)->get()
                : collect(),
        ]);
    }
}
