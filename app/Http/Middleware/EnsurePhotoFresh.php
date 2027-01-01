<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePhotoFresh
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->needsPhotoRenewal()) {
            $reason = $user->ownPhotoExpired()
                ? 'Sila ambil selfie atau muat naik gambar profil anda dahulu. Semua peranan wajib mempunyai gambar terkini (sah 6 bulan) sebelum menggunakan fungsi sistem.'
                : 'Sila kemas kini gambar ahli keluarga anda yang belum dimuat naik atau telah melebihi tempoh 6 bulan sebelum menggunakan fungsi sistem.';

            return redirect()->route('profile.show')->with('photo_renewal_required', $reason);
        }

        return $next($request);
    }
}
