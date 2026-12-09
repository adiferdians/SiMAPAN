<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProfilController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = Auth::user()->load('cutiBerjalan');
        $cutiBerikut = $user->ketidakhadiran()->reorder('mulai')
            ->whereDate('mulai', '>', now()->toDateString())->first();

        return view('content.anggota.profil', compact('user', 'cutiBerikut'));
    }
}
