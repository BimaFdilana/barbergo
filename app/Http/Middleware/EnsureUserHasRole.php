<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi rute pada peran tertentu.
 *
 * Dipakai sebagai `role:owner` atau `role:customer,owner` di definisi rute.
 * Pengguna yang salah peran dialihkan ke berandanya sendiri, bukan diberi 403,
 * supaya tidak terasa seperti jalan buntu.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('masuk');
        }

        if (! in_array($user->role, $roles, true)) {
            return redirect()->to($user->urlBeranda())
                ->with('peringatan', 'Halaman itu bukan untuk akun kamu.');
        }

        return $next($request);
    }
}
