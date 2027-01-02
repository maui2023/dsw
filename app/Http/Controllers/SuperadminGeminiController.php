<?php

namespace App\Http\Controllers;

use App\Services\GeminiPhotoVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SuperadminGeminiController extends Controller
{
    public function check(GeminiPhotoVerifier $gemini): RedirectResponse
    {
        return redirect()->route('dashboard')
            ->with('gemini_check', $gemini->testConnection());
    }

    public function testPhoto(Request $request, GeminiPhotoVerifier $gemini): RedirectResponse
    {
        $request->validate([
            'test_photo' => ['required', 'image', 'max:4096'],
        ], [
            'test_photo.required' => 'Sila pilih satu gambar untuk diuji.',
            'test_photo.image' => 'Fail mestilah gambar (JPG, PNG, WebP).',
            'test_photo.max' => 'Saiz gambar tidak boleh melebihi 4MB.',
        ]);

        if (! $gemini->isConfigured()) {
            return redirect()->route('dashboard')
                ->with('gemini_photo_test', [
                    'tested_at' => now()->format('d/m/Y H:i:s'),
                    'ok' => false,
                    'code' => 'not_configured',
                    'reason' => 'GEMINI_API_KEY belum ditetapkan dalam fail .env.',
                    'latency_ms' => null,
                    'details' => [],
                ]);
        }

        $result = $gemini->verifyUploadedFile($request->file('test_photo'), strict: true);

        return redirect()->route('dashboard')
            ->with('gemini_photo_test', [
                'tested_at' => now()->format('d/m/Y H:i:s'),
                'ok' => $result['ok'],
                'code' => $result['code'],
                'reason' => $result['reason'],
                'latency_ms' => $result['latency_ms'],
                'details' => $result['details'],
            ]);
    }
}
