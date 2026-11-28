<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ThrottlesLogins;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ThrottlesLogins;

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $this->ensureNotLockedOut($request, 'login');

        if (Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $this->clearLoginAttempts($request, 'login');
            $request->session()->regenerate();

            $user = Auth::user();
            if ($user->role === 'admin') {
                Auth::logout();
                return back()->withErrors(['email' => 'Admin users must sign in via the admin login.']);
            }

            return redirect()->intended(route('products.index'));
        }

        $this->recordFailedLogin($request, 'login');

        return back()->withErrors(['email' => 'Invalid credentials provided.'])->withInput($request->only('email'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'customer',
            'is_active' => true,
        ]);

        Auth::login($user);

        return redirect()->route('products.index')->with('success', 'Account created successfully.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'You have been logged out.');
    }
}
