<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Notifications\PasswordMasihNip;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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

            // Peringatan (tidak memblokir) bila password masih sama dengan NIP
            $passwordMasihNip = $user->passwordMasihNip();
            if ($passwordMasihNip) {
                $user->unreadNotifications()->where('type', PasswordMasihNip::class)->delete();
                $user->notify(new PasswordMasihNip());
                $request->session()->flash('peringatan_password', true);
            }

            return response()->json([
                'OUT_STAT' => true,
                'MESSAGE' => 'Login berhasil!',
                'USER' => [
                    'name' => $user->nama,
                    'role' => $user->role,
                ],
                'PERINGATAN_PASSWORD' => $passwordMasihNip,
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