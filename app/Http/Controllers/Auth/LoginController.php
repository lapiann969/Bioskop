<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    /**
     * Redirect setelah login berhasil.
     */
    protected $redirectTo = '/';

    /**
     * Middleware login.
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * Notifikasi setelah login berhasil.
     */
    protected function authenticated(Request $request, $user)
    {
        $request->session()->flash('toast', [
            'type' => 'success',
            'message' => 'Selamat datang kembali di TIX Bioskop! 🎬'
        ]);
    }

    /**
     * Logout pengguna.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login')->with('toast', [
            'type' => 'success',
            'message' => 'Anda berhasil keluar. Sampai jumpa!'
        ]);
    }
}
