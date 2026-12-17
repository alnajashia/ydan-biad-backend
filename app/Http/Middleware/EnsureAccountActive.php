<?php

namespace App\Http\Middleware;

use App\Features\Users\Domain\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    /**
     * Handle an incoming request.
     *
     * Suspended or inactive accounts cannot use protected routes, even
     * with a still-valid access token — the check runs on every
     * authenticated request, so suspending a user mid-session rejects
     * his very next call. The machine-readable `code` lets frontends
     * log him out to the login screen with the Arabic message.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->status !== UserStatus::Active) {
            $suspended = $user !== null && $user->status === UserStatus::Suspended;

            return response()->json([
                'message' => __($suspended ? 'auth.account_suspended' : 'auth.account_not_active'),
                'code' => $suspended ? 'account_suspended' : 'account_not_active',
            ], 403);
        }

        return $next($request);
    }
}
