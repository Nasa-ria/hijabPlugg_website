<?php

namespace App\Http\Middleware;

use App\Support\Security;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Audit trail for the admin area: every change (anything but viewing) is written to the
 * security log with who did it, from where, what they changed and whether it worked.
 * Field names are logged, plus the values of a few key fields (price, stock, status);
 * never passwords or uploaded files.
 */
class AdminAudit
{
    /** Values worth seeing in an investigation (prices, stock, order/payment status, roles) */
    private const LOGGED_VALUES = ['price', 'sale_price', 'cost_price', 'stock_quantity', 'status', 'payment_status', 'role', 'is_active', 'is_super_admin'];

    private const HIDDEN = ['_token', '_method', 'password', 'password_confirmation', 'current_password'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe()) {
            $input = $request->except(self::HIDDEN);

            Security::log('admin.change', [
                'admin' => Security::maskEmail($request->user()?->email),
                'action' => $request->route()?->getName(),
                'method' => $request->method(),
                'target' => collect($request->route()?->parameters() ?? [])
                    ->map(fn ($value) => is_object($value) && method_exists($value, 'getKey') ? $value->getKey() : $value)
                    ->all(),
                'fields' => array_keys($input),
                'values' => collect($input)->only(self::LOGGED_VALUES)->filter(fn ($v) => is_scalar($v))->all(),
                'files' => array_keys($request->allFiles()),
                'status' => $response->getStatusCode(),
                // A redirect back with errors means nothing was saved
                'failed' => (bool) session('errors')?->any(),
            ]);
        }

        return $response;
    }
}
