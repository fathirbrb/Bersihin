<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Pemakaian: ->middleware('role:admin')
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->nonaktifkanJikaTidakAktif()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Akunmu dinonaktifkan karena tidak aktif 30 hari atau oleh admin.');
        }

        $user->catatAktivitas();

        if (!in_array($user->role, $roles, true)) {
            return match ($user->role) {
                'admin'     => redirect()->route('admin.beranda')
                                ->with('error', 'Kamu tidak punya akses ke halaman itu.'),
                'petugas'   => redirect()->route('petugas.dashboard')
                                ->with('error', 'Kamu tidak punya akses ke halaman itu.'),
                'pelanggan' => redirect()->route('pelanggan.beranda')
                                ->with('error', 'Kamu tidak punya akses ke halaman itu.'),
                default     => abort(403, 'Akses ditolak.'),
            };
        }

        return $next($request);
    }
}
