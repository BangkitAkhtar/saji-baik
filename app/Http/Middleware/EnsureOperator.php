<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOperator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user?->canManage(), 403);

        $record = $request->route('meal') ?? $request->route('order');
        if ($record && ! $user->is_admin) {
            abort_unless((int) $record->outlet_id === $user->managed_outlet_id, 404);
        }

        return $next($request);
    }
}
