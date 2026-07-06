<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrderAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasValidSignature()) {
            return $next($request);
        }

        $token = (string) $request->query('access_token', '');
        $orderNumber = (string) $request->route('orderNumber');

        if ($token !== '' && Order::query()
            ->where('order_number', $orderNumber)
            ->where('access_token', $token)
            ->exists()) {
            return $next($request);
        }

        abort(403, 'Valid order access token or signature is required.');
    }
}
