<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    
    public function login()
    {
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $email    = $request->email;
        $password = $request->password;

        $find = User::where('email', $email)->first();

        if (!$find) {
            return redirect('login')->with('error', 'Email or Password salah');
        }

        if ($find->status != 'active') {
            return redirect('login')->with('error', 'User sudah tidak aktif');
        }

        if (Auth::attempt(['email'=>$email,'password'=>$password,'status'=>'active'], true)) {
            return redirect('/dapuradmin')->with('success', 'Selamat datang ' . Auth::user()->username);
        } else {
            return redirect('login')->with('error', 'Email or Password salah');
        }
    }

    public function logout()
    {
        Auth::logout();
        return redirect('login');
    }

}
