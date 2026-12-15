<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak pengguna yang bukan admin (role = 'admin').
 * Permintaan AJAX / POST mendapat JSON 403 agar pesan tampil di SweetAlert;
 * halaman biasa mendapat halaman 403.
 */
class EnsureAdmin
{
    public const PESAN = 'Hanya admin yang dapat melakukan tindakan ini.';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isAdmin()) {
            return $next($request);
        }

        if ($request->expectsJson() || ! $request->isMethod('GET')) {
            return response()->json(['success' => false, 'message' => self::PESAN, 'messages' => self::PESAN], 403);
        }

        abort(403, self::PESAN);
    }
}
