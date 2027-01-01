<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OtpChallenge;
use App\Models\Rkat;
use App\Models\Unit;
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

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $challenge = OtpChallenge::create([
            'unit_id' => $unit->id,
            'user_id' => $resident->id,
            'phone_e164' => $resident->phone_e164,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
            'ip_address' => $request->ip(),
        ]);

        $result = $wasapla->sendOtp($resident->phone_e164, $code, $unit->unit_code, $rkat->name);

        if (! $result['sent']) {
            return back()->withInput()->withErrors([
                'unit_code' => $result['error'] ?? 'Gagal menghantar OTP.',
            ]);
        }

        session([
            'otp_challenge_id' => $challenge->id,
            'otp_unit_code' => $unit->unit_code,
            'otp_rkat_name' => $rkat->name,
            'otp_masked_phone' => PhoneNormalizer::mask($resident->phone_e164),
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
        if (! $challengeId) {
            return redirect()->route('login')->withErrors([
                'unit_code' => 'Sesi OTP telah tamat. Sila minta kod baru.',
            ]);
        }

        $challenge = OtpChallenge::with('user')->find($challengeId);
        if (! $challenge || $challenge->verified_at !== null || $challenge->expires_at->isPast()) {
            return redirect()->route('login')->withErrors([
                'unit_code' => 'Kod OTP telah tamat tempoh atau tidak sah. Sila minta kod baru.',
            ]);
        }

        if ($challenge->attempts >= 5) {
            return redirect()->route('login')->withErrors([
                'unit_code' => 'Terlalu banyak percubaan salah. Sila minta kod OTP baharu.',
            ]);
        }

        if (! Hash::check($request->input('code'), $challenge->code_hash)) {
            $challenge->increment('attempts');
            return back()->withErrors([
                'code' => 'Kod OTP tidak tepat. Sila semak dan cuba lagi.',
            ]);
        }

        $challenge->update(['verified_at' => now()]);

        Auth::login($challenge->user, true);
        $request->session()->regenerate();
        $request->session()->forget([
            'otp_challenge_id',
            'otp_unit_code',
            'otp_rkat_name',
            'otp_masked_phone',
            'otp_demo_code',
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function staffLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials + ['is_active' => true], true)) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        return back()->withInput($request->only('email'))->withErrors([
            'email' => 'Emel atau kata laluan tidak sah.',
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
