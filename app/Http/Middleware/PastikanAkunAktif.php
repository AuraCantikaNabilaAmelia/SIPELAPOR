<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Putuskan sesi pengguna yang dinonaktifkan admin saat sedang login.
 */
class PastikanAkunAktif
{
    public const PESAN = 'Akun Anda dinonaktifkan. Hubungi admin bila ini keliru.';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->is_aktif) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => self::PESAN]);
        }

        return $next($request);
    }
}
