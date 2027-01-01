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
                ? 'Sila kemas kini (upload atau ambil selfie) gambar profil anda dahulu. Gambar profil perlu diperbaharui setiap 6 bulan sebelum mengakses papan pemuka.'
                : 'Sila kemas kini gambar ahli keluarga anda yang belum dimuat naik atau telah melebihi tempoh 6 bulan sebelum mengakses papan pemuka.';

            return redirect()->route('profile.show')->with('photo_renewal_required', $reason);
        }

        return $next($request);
    }
}
