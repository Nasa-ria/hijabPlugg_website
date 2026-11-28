<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Security log: sign-ins, lockouts, admin changes, rejected webhooks.
 * Written to the "security" channel (stderr), so it shows in Railway's logs and
 * survives redeploys. Never logs passwords, tokens or full customer contact details.
 */
class Security
{
    public static function log(string $event, array $context = [], string $level = 'info'): void
    {
        $request = request();

        Log::channel('security')->log($level, $event, $context + [
            'ip' => $request?->ip(),
            'user_id' => $request?->user()?->id,
            'path' => $request ? '/' . ltrim($request->path(), '/') : null,
            'agent' => $request ? mb_substr((string) $request->userAgent(), 0, 160) : null,
        ]);
    }

    /** a***@gmail.com */
    public static function maskEmail(?string $email): ?string
    {
        if (! $email || ! str_contains($email, '@')) {
            return $email ? '***' : null;
        }

        [$name, $domain] = explode('@', strtolower(trim($email)), 2);

        return mb_substr($name, 0, 1) . '***@' . $domain;
    }

    /** Rate-limit key for sign-in attempts: per email and IP, so one person can't lock out another everywhere */
    public static function loginKey(string $prefix, Request $request): string
    {
        return $prefix . ':' . sha1(strtolower(trim((string) $request->input('email'))) . '|' . $request->ip());
    }
}
