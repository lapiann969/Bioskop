<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Menampilkan halaman login
    public function showLogin()
    {
        return view('auth.login');
    }

    // Memproses data login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        // Cek kecocokan email dan password
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Login berhasil
if (Auth::user()->role === 'admin') {
    return redirect('/admin/dashboard')
        ->with('toast', [
            'type' => 'success',
            'message' => 'Selamat datang Admin di TIX Bioskop! 🎬'
        ]);
}

// Login customer berhasil
return redirect('/beranda')
    ->with('toast', [
        'type' => 'success',
        'message' => 'Selamat datang kembali di TIX Bioskop! 🎬'
    ]);
}


        // Login gagal
        return back()
            ->withErrors([
                'email' => 'Email atau password salah.',
            ])
            ->with('toast', [
                'type' => 'error',
                'message' => 'Login gagal! Periksa kembali email dan password kamu.'
            ]);
    }

    // Memproses logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')
            ->with('toast', [
                'type' => 'success',
                'message' => 'Anda berhasil keluar. Sampai jumpa!'
            ]);
    }
}
