<?php

namespace App\Http\Controllers;

use App\Services\PhoneNormalizer;
use App\Services\WasaplaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SuperadminWasaplaController extends Controller
{
    public function check(WasaplaService $wasapla): RedirectResponse
    {
        $result = $wasapla->checkStatus();

        return redirect()->route('dashboard')
            ->with('wasapla_check', [
                'checked_at' => now()->format('d/m/Y H:i:s'),
                'success' => (bool) ($result['success'] ?? false),
                'demo' => (bool) ($result['demo'] ?? false),
                'http_code' => $result['http_code'] ?? null,
                'latency_ms' => $result['latency_ms'] ?? null,
                'status' => data_get($result, 'data.status'),
                'instance_id' => data_get($result, 'data.instance_id'),
                'domain' => data_get($result, 'data.domain'),
                'stats' => data_get($result, 'data.stats'),
                'error' => $result['error'] ?? null,
            ]);
    }

    public function testSend(Request $request, WasaplaService $wasapla): RedirectResponse
    {
        $validated = $request->validate([
            'test_phone' => ['required', 'string', 'max:32'],
            'test_message' => ['nullable', 'string', 'max:500'],
        ], [
            'test_phone.required' => 'Sila masukkan nombor WhatsApp penerima ujian.',
        ]);

        $cleanPhone = PhoneNormalizer::toE164($validated['test_phone']);
        if (! $cleanPhone) {
            return redirect()->route('dashboard')
                ->withInput($request->only('test_phone', 'test_message'))
                ->withErrors(['test_phone' => 'Format nombor telefon tidak sah. Contoh: 012-3456789']);
        }

        $message = trim((string) ($validated['test_message'] ?? ''));
        if ($message === '') {
            $message = "✅ *Ujian Sambungan Wasapla API v2.0*\n"
                .'Mesej ini dihantar daripada Dashboard Superadmin '
                .config('app.name', 'RKAT').' pada '.now()->format('d/m/Y H:i:s').'.';
        }

        $result = $wasapla->sendMessage($cleanPhone, $message);

        return redirect()->route('dashboard')
            ->with('wasapla_test_send', [
                'sent_at' => now()->format('d/m/Y H:i:s'),
                'phone_masked' => PhoneNormalizer::mask($cleanPhone),
                'sent' => (bool) ($result['sent'] ?? false),
                'demo' => (bool) ($result['demo'] ?? false),
                'http_code' => $result['http_code'] ?? null,
                'latency_ms' => $result['latency_ms'] ?? null,
                'error' => $result['error'] ?? null,
            ]);
    }
}
