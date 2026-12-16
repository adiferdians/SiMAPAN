<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman HTML & respons JSON aplikasi tidak boleh disimpan browser/proxy.
 * Tanpa ini, browser biasa bisa terus menampilkan halaman lama setelah
 * server diperbarui (di mode incognito tampak benar karena cache-nya kosong).
 * File unduhan (DOCX/PDF/Excel) dibiarkan apa adanya.
 */
class NoCacheHalaman
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return $response;
        }

        $type = (string) $response->headers->get('Content-Type', 'text/html');
        if (str_contains($type, 'text/html') || str_contains($type, 'json')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Thu, 01 Jan 1970 00:00:00 GMT');
        }

        return $response;
    }
}
