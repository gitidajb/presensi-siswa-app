<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LembagaSekolah;
use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use App\Services\Ppdb\ApplicantServices;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{

    protected $service;

    public function __construct()
    {
        $this->service = new ApplicantServices();
    }

    public function login()
    {
        $data = $this->service->registrationContext();
        return view('auth.login', $data);
    }

    public function authenticate(Request $request)
    {
        $request->validate([
            'email'    => 'required|string',   // boleh email atau username
            'password' => 'required|string',
        ]);

        $login    = trim($request->email);
        $password = $request->password;

        // Utamakan cocok email, baru username
        $find = User::where('email', $login)->first()
            ?? User::where('username', $login)->first();

        if (!$find) {
            return redirect()->route('login')->with('error', 'Email/Username atau Password salah');
        }

        if ($find->status != 'active') {
            return redirect()->route('login')->with('error', $find->name . ' sudah tidak aktif');
        }

        // Pakai id user yang ditemukan, bukan input mentah, supaya username juga bisa
        if (Auth::attempt(['id' => $find->id, 'password' => $password, 'status' => 'active'], true)) {
            $request->session()->regenerate();

            $lembaga = SchoolInstitution::where('id', $find->school_institution_id)->first();
            session(['lembaga' => $lembaga]);

            return redirect('/dapuradmin')->with('success', 'Selamat datang ' . Auth::user()->name);
        }

        return redirect()->route('login')->with('error', 'Email/Username atau Password salah');
    }

    public function logout()
    {
        Auth::logout();
        return redirect()->route('login');
    }
}
