<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function index()
    {
        return view('auth.login');
    }

    public function auth(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            $user = Auth::user();


            return response()->json([
                'OUT_STAT' => true,
                'MESSAGE' => 'Login berhasil!',
                'USER' => [
                    'name' => $user->nama,
                    'role' => $user->role,
                ],
            ]);
        }

        return response()->json([
            'OUT_STAT' => false,
            'MESSAGE' => 'Email atau password salah!',
        ], 401); // Direkomendasikan menambahkan HTTP status code 401 Unauthorized
    }

    public function logout(Request $request)
    {
        Auth::logout();

        // Hancurkan sesi
        $request->session()->invalidate();

        // Token CSRF baru
        $request->session()->regenerateToken();

        return response()->json([
            'OUT_STAT' => true,
            'MESSAGE' => 'Anda berhasil Log Out.',
        ]);
    }
}