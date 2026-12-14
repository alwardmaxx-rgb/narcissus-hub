<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'البريد أو كلمة المرور غير صحيحة.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        $user = $request->user();
        if ($user->hasPermission('admin.panel')) {
            return redirect()->intended(route('admin.dashboard'));
        }
        if ($user->hasPermission('orders.manage')) {
            return redirect()->route('admin.orders');
        }

        return redirect()->route('staff.tasks');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
