<?php

namespace App\Http\Controllers\Concerns;

use App\Support\Security;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Sign-in brute-force protection, shared by the customer and admin login forms.
 *  - 5 wrong passwords per email + IP per minute (then a wait, shown on the form)
 *  - 20 wrong passwords per IP per minute across all emails (stops password spraying)
 */
trait ThrottlesLogins
{
    private int $maxPerAccount = 5;

    private int $maxPerIp = 20;

    protected function ensureNotLockedOut(Request $request, string $prefix): void
    {
        $keys = [Security::loginKey($prefix, $request) => $this->maxPerAccount, "$prefix-ip:" . $request->ip() => $this->maxPerIp];

        foreach ($keys as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                event(new Lockout($request));
                $seconds = RateLimiter::availableIn($key);

                throw ValidationException::withMessages([
                    'email' => "Too many sign-in attempts. Please wait {$seconds} seconds and try again.",
                ]);
            }
        }
    }

    protected function recordFailedLogin(Request $request, string $prefix): void
    {
        RateLimiter::hit(Security::loginKey($prefix, $request), 60);
        RateLimiter::hit("$prefix-ip:" . $request->ip(), 60);
    }

    protected function clearLoginAttempts(Request $request, string $prefix): void
    {
        RateLimiter::clear(Security::loginKey($prefix, $request));
    }
}
