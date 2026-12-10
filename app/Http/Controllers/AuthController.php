<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $request->validate(['password' => 'required|string']);

        if (! hash_equals((string) config('app.admin_password'), $request->input('password'))) {
            return back()->withErrors(['password' => 'รหัสผ่านไม่ถูกต้อง']);
        }

        $request->session()->regenerate();
        $request->session()->put('admin_ok', true);

        return redirect()->route('slides.index');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('admin_ok');
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
