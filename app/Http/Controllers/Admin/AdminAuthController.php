<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ThrottlesLogins;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Security;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    use ThrottlesLogins;

    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $this->ensureNotLockedOut($request, 'admin-login');

        // Customers can't sign in here, and the reply must not reveal that their password was right:
        // only admin accounts are even tried, everyone else gets the same "invalid" message.
        $account = User::where('email', strtolower(trim((string) $request->input('email'))))->first();
        $isAdminAccount = $account && $account->role === 'admin';

        if ($isAdminAccount && Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $user = Auth::user();
            if (! $user->isAdmin()) {
                Auth::logout();
                Security::log('auth.admin_disabled', ['account' => Security::maskEmail($user->email)], 'warning');

                return back()->withErrors(['email' => 'This admin account has been turned off. Ask a super admin to turn it back on.']);
            }

            $this->clearLoginAttempts($request, 'admin-login');
            $request->session()->regenerate();

            return redirect()->route($user->must_change_password ? 'admin.password.edit' : ($user->adminHomeRoute() ?? 'admin.password.edit'));
        }

        $this->recordFailedLogin($request, 'admin-login');
        if (! $isAdminAccount) {
            // Auth::attempt wasn't called, so log the failed attempt here
            Security::log('auth.failed', ['account' => Security::maskEmail($request->input('email')), 'form' => 'admin', 'admin_account' => false], 'warning');
        }

        return back()->withErrors(['email' => 'Invalid admin credentials provided.'])->withInput($request->only('email'));
    }
}
