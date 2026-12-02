<?php

namespace App\Http\Controllers;

use App\Support\Opsi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function form()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    public function masuk(Request $request)
    {
        $kredensial = $request->validate(
            ['email' => ['required', 'email'], 'password' => ['required']],
            Opsi::PESAN,
            ['email' => 'Email', 'password' => 'Password']
        );

        if (Auth::attempt($kredensial)) {
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
