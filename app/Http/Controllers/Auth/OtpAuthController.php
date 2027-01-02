<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginLog;
use App\Models\OtpChallenge;
use App\Models\Rkat;
use App\Models\Unit;
use App\Models\User;
use App\Services\PhoneNormalizer;
use App\Services\WasaplaOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class OtpAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $rkats = Rkat::where('is_active', true)->orderBy('id')->get();

        return view('auth.login', compact('rkats'));
    }

    public function requestOtp(Request $request, WasaplaOtpService $wasapla): RedirectResponse
    {
        $validated = $request->validate([
            'rkat_id' => ['required', 'integer', 'exists:rkats,id'],
            'unit_code' => ['required', 'string', 'max:32'],
        ], [
            'unit_code.required' => 'Sila masukkan No. Rumah anda (contoh: J-10-6).',
        ]);

        $unitCode = strtoupper(preg_replace('/\s+/', '', trim($validated['unit_code'])));
        $rkat = Rkat::findOrFail($validated['rkat_id']);

        $rateKey = 'otp-request:' . $request->ip() . ':' . $rkat->id . ':' . $unitCode;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return back()->withInput()->withErrors([
                'unit_code' => "Terlalu banyak percubaan. Sila cuba lagi dalam {$seconds} saat.",
            ]);
        }
        RateLimiter::hit($rateKey, 60);

        $unit = Unit::whereHas('block', fn ($q) => $q->where('rkat_id', $rkat->id))
            ->where('unit_code', $unitCode)
            ->with(['block', 'currentOccupancy.user'])
            ->first();

        if (! $unit) {
            return back()->withInput()->withErrors([
                'unit_code' => "No. Rumah {$unitCode} tidak dijumpai dalam {$rkat->name}.",
            ]);
        }

        $resident = $unit->currentOccupancy?->user;
        if ($unit->status === 'vacant' || ! $resident || ! $resident->phone_e164) {
            return back()->withInput()->withErrors([
                'unit_code' => "Unit {$unitCode} berstatus RUMAH KOSONG atau tiada nombor WhatsApp berdaftar. Sila hubungi Pengurus Blok / Admin.",
            ]);
        }

        // Had maksimum 3 permintaan OTP sehari bagi setiap pengguna (mengikut hari Malaysia)
        if ($resident->otpRequestsUsedToday() >= User::DAILY_OTP_LIMIT) {
            LoginLog::record(
                $request,
                'otp_blocked_daily_limit',
                $resident,
                'resident',
                $unit->unit_code,
                $resident->phone_e164,
                $unit->block_id,
                'Mencapai had maksimum ' . User::DAILY_OTP_LIMIT . ' OTP sehari',
                $rkat->id
            );

            return back()->withInput()->withErrors([
                'unit_code' => 'Had maksimum permintaan OTP (' . User::DAILY_OTP_LIMIT . ' kali sehari) telah dicapai untuk unit ini. Sila cuba semula esok.',
            ]);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $challenge = OtpChallenge::create([
            'unit_id' => $unit->id,
            'user_id' => $resident->id,
            'phone_e164' => $resident->phone_e164,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
            'ip_address' => $request->ip(),
        ]);

        LoginLog::record(
            $request,
            'otp_requested',
            $resident,
            'resident',
            $unit->unit_code,
            $resident->phone_e164,
            $unit->block_id,
            'Permintaan OTP penghuni (' . $resident->otpRequestsUsedToday() . '/' . User::DAILY_OTP_LIMIT . ' hari ini)',
            $rkat->id
        );

        $result = $wasapla->sendOtp($resident->phone_e164, $code, $unit->unit_code, $rkat->name);

        if (! $result['sent']) {
            return back()->withInput()->withErrors([
                'unit_code' => $result['error'] ?? 'Gagal menghantar OTP.',
            ]);
        }

        session([
            'otp_challenge_id' => $challenge->id,
            'otp_login_type' => 'resident',
            'otp_unit_code' => $unit->unit_code,
            'otp_rkat_name' => $rkat->name,
            'otp_masked_phone' => PhoneNormalizer::mask($resident->phone_e164),
            'otp_demo_code' => $result['demo'] ? $result['demo_code'] : null,
        ]);

        return redirect()->route('login.verify');
    }

    public function requestStaffOtp(Request $request, WasaplaOtpService $wasapla): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
        ], [
            'phone.required' => 'Sila masukkan No. Telefon berdaftar (contoh: 01125287869 atau 60182405894).',
        ]);

        $phoneE164 = PhoneNormalizer::toE164($validated['phone']);
        if (! $phoneE164) {
            return back()->withInput()->withErrors([
                'phone' => 'Format nombor telefon tidak sah. Sila semak semula.',
            ]);
        }

        $rateKey = 'otp-staff-request:' . $request->ip() . ':' . $phoneE164;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return back()->withInput()->withErrors([
                'phone' => "Terlalu banyak percubaan. Sila cuba lagi dalam {$seconds} saat.",
            ]);
        }
        RateLimiter::hit($rateKey, 60);

        $staff = User::with('rkat')
            ->whereIn('role', ['superadmin', 'admin', 'manager'])
            ->where('is_active', true)
            ->where('phone_e164', $phoneE164)
            ->first();

        if (! $staff) {
            return back()->withInput()->withErrors([
                'phone' => 'No. Telefon ini tidak berdaftar sebagai akaun aktif Pengurus, Admin atau Superadmin.',
            ]);
        }

        $roleLabel = match ($staff->role) {
            'superadmin' => 'SUPERADMIN',
            'admin' => 'ADMIN',
            'manager' => 'PENGURUS',
            default => strtoupper($staff->role),
        };
        $contextName = $staff->isSuperadmin()
            ? 'Portal RKAT'
            : ($staff->rkat?->name ?? 'Portal RKAT');

        // Had maksimum 3 permintaan OTP sehari bagi setiap staf (mengikut hari Malaysia)
        if ($staff->otpRequestsUsedToday() >= User::DAILY_OTP_LIMIT) {
            LoginLog::record(
                $request,
                'otp_blocked_daily_limit',
                $staff,
                'staff',
                $roleLabel,
                $staff->phone_e164,
                null,
                'Mencapai had maksimum ' . User::DAILY_OTP_LIMIT . ' OTP sehari',
                $staff->rkat_id
            );

            return back()->withInput()->withErrors([
                'phone' => 'Had maksimum permintaan OTP (' . User::DAILY_OTP_LIMIT . ' kali sehari) telah dicapai untuk akaun ini. Sila cuba semula esok.',
            ]);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $challenge = OtpChallenge::create([
            'unit_id' => null,
            'user_id' => $staff->id,
            'phone_e164' => $staff->phone_e164,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
            'ip_address' => $request->ip(),
        ]);

        LoginLog::record(
            $request,
            'otp_requested',
            $staff,
            'staff',
            $roleLabel,
            $staff->phone_e164,
            null,
            'Permintaan OTP staf (' . $staff->otpRequestsUsedToday() . '/' . User::DAILY_OTP_LIMIT . ' hari ini)',
            $staff->rkat_id
        );

        $result = $wasapla->sendOtp($staff->phone_e164, $code, $roleLabel, $contextName);

        if (! $result['sent']) {
            return back()->withInput()->withErrors([
                'phone' => $result['error'] ?? 'Gagal menghantar OTP.',
            ]);
        }

        session([
            'otp_challenge_id' => $challenge->id,
            'otp_login_type' => 'staff',
            'otp_unit_code' => $roleLabel,
            'otp_rkat_name' => $contextName,
            'otp_masked_phone' => PhoneNormalizer::mask($staff->phone_e164),
            'otp_demo_code' => $result['demo'] ? $result['demo_code'] : null,
        ]);

        return redirect()->route('login.verify');
    }

    public function showVerify(): View|RedirectResponse
    {
        if (! session('otp_challenge_id')) {
            return redirect()->route('login');
        }

        return view('auth.verify-otp', [
            'loginType' => session('otp_login_type', 'resident'),
            'unitCode' => session('otp_unit_code'),
            'rkatName' => session('otp_rkat_name'),
            'maskedPhone' => session('otp_masked_phone'),
            'demoCode' => session('otp_demo_code'),
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Sila masukkan kod OTP 6-digit.',
            'code.digits' => 'Kod OTP mestilah 6 digit nombor.',
        ]);

        $challengeId = session('otp_challenge_id');
        $loginType = session('otp_login_type', 'resident');
        $errorKey = $loginType === 'staff' ? 'phone' : 'unit_code';

        if (! $challengeId) {
            return redirect()->route('login')->withErrors([
                $errorKey => 'Sesi OTP telah tamat. Sila minta kod baru.',
            ]);
        }

        $challenge = OtpChallenge::with('user')->find($challengeId);
        if (! $challenge || $challenge->verified_at !== null || $challenge->expires_at->isPast()) {
            return redirect()->route('login')->withErrors([
                $errorKey => 'Kod OTP telah tamat tempoh atau tidak sah. Sila minta kod baru.',
            ]);
        }

        if ($challenge->attempts >= 5) {
            return redirect()->route('login')->withErrors([
                $errorKey => 'Terlalu banyak percubaan salah. Sila minta kod OTP baharu.',
            ]);
        }

        if (! Hash::check($request->input('code'), $challenge->code_hash)) {
            $challenge->increment('attempts');
            LoginLog::record(
                $request,
                'otp_failed',
                $challenge->user,
                $loginType,
                session('otp_unit_code'),
                $challenge->phone_e164,
                $challenge->user?->currentOccupancy?->unit?->block_id,
                'Kod OTP salah (percubaan ' . $challenge->fresh()->attempts . '/5)'
            );
            return back()->withErrors([
                'code' => 'Kod OTP tidak tepat. Sila semak dan cuba lagi.',
            ]);
        }

        if (! $challenge->user || ! $challenge->user->is_active) {
            $challenge->update(['verified_at' => now()]);
            $request->session()->forget([
                'otp_challenge_id',
                'otp_login_type',
                'otp_unit_code',
                'otp_rkat_name',
                'otp_masked_phone',
                'otp_demo_code',
            ]);
            return redirect()->route('login')->withErrors([
                $errorKey => 'Akaun ini tidak aktif. Sila hubungi pentadbir sistem.',
            ]);
        }

        $challenge->update(['verified_at' => now()]);
        $challenge->user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        LoginLog::record(
            $request,
            'login_success',
            $challenge->user,
            $loginType,
            session('otp_unit_code'),
            $challenge->phone_e164,
            $challenge->user->currentOccupancy?->unit?->block_id,
            'Log masuk berjaya melalui OTP WhatsApp'
        );

        Auth::login($challenge->user, true);
        $request->session()->regenerate();
        $request->session()->forget([
            'otp_challenge_id',
            'otp_login_type',
            'otp_unit_code',
            'otp_rkat_name',
            'otp_masked_phone',
            'otp_demo_code',
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            LoginLog::record(
                $request,
                'logout',
                $user,
                $user->isStaff() ? 'staff' : 'resident',
                $user->currentOccupancy?->unit?->unit_code ?? strtoupper($user->role),
                $user->phone_e164,
                $user->currentOccupancy?->unit?->block_id,
                'Pengguna log keluar'
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
