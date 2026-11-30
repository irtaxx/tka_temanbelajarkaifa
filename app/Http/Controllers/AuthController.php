<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [], ['username' => 'username', 'password' => 'password']);

        if (! Auth::attempt(['username' => $cred['username'], 'password' => $cred['password'], 'is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'Username atau password salah, atau akun tidak aktif.'])->onlyInput('username');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function editPassword()
    {
        return view('auth.password');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['current_password' => 'password lama', 'password' => 'password baru']);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        return redirect()->route('home')->with('ok', 'Password berhasil diganti.');
    }
}
