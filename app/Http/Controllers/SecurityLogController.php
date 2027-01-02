<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use App\Models\Rkat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecurityLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['superadmin', 'admin'], true), 403, 'Hanya Superadmin dan Admin sahaja boleh mengakses Log Keselamatan.');

        $tab = $request->input('tab') === 'last_login' ? 'last_login' : 'logs';
        $eventFilter = (string) $request->input('event', 'all');
        $typeFilter = in_array($request->input('type'), ['resident', 'staff'], true) ? $request->input('type') : 'all';
        $search = trim((string) $request->input('q', ''));
        $selectedRkatId = $user->isSuperadmin() && $request->filled('rkat_id')
            ? (int) $request->input('rkat_id')
            : ($user->isSuperadmin() ? null : (int) $user->rkat_id);

        $rkats = $user->isSuperadmin() ? Rkat::orderBy('name')->get() : collect();
        $dayStartUtc = now('Asia/Kuala_Lumpur')->startOfDay()->utc();

        $kpiBase = fn () => LoginLog::where('created_at', '>=', $dayStartUtc)
            ->when($selectedRkatId !== null, fn ($q) => $q->where('rkat_id', $selectedRkatId));

        $stats = [
            'logins_today' => $kpiBase()->where('event', 'login_success')->count(),
            'otp_today' => $kpiBase()->where('event', 'otp_requested')->count(),
            'blocked_today' => $kpiBase()->where('event', 'otp_blocked_daily_limit')->count(),
            'failed_today' => $kpiBase()->where('event', 'otp_failed')->count(),
        ];

        $logs = LoginLog::with(['user:id,name,role', 'rkat:id,name', 'block:id,name'])
            ->when($selectedRkatId !== null, fn ($q) => $q->where('rkat_id', $selectedRkatId))
            ->when($eventFilter !== 'all', fn ($q) => $q->where('event', $eventFilter))
            ->when($typeFilter !== 'all', fn ($q) => $q->where('login_type', $typeFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('identifier', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhere('phone_masked', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30, ['*'], 'log_page')
            ->withQueryString();

        $usersLastLogin = User::with(['rkat:id,name', 'currentOccupancy.unit:id,unit_code'])
            ->when($selectedRkatId !== null, fn ($q) => $q->where('rkat_id', $selectedRkatId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone_e164', 'like', "%{$search}%")
                        ->orWhere('last_login_ip', 'like', "%{$search}%")
                        ->orWhereHas('currentOccupancy.unit', fn ($uq) => $uq->where('unit_code', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw('CASE WHEN last_login_at IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('last_login_at')
            ->orderBy('name')
            ->paginate(30, ['id', 'rkat_id', 'role', 'name', 'phone_e164', 'last_login_at', 'last_login_ip', 'is_active'], 'user_page')
            ->withQueryString();

        return view('security.logs', compact(
            'user',
            'tab',
            'rkats',
            'selectedRkatId',
            'eventFilter',
            'typeFilter',
            'search',
            'stats',
            'logs',
            'usersLastLogin'
        ));
    }
}
