<?php

namespace App\Http\Middleware;

use App\Models\AdminToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        if (! $bearer) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $hashed = hash('sha256', $bearer);

        $tokenRecord = AdminToken::with('user')
            ->where('token', $hashed)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();

        if (! $tokenRecord || ! $tokenRecord->user) {
            return response()->json(['message' => 'Invalid or expired token.'], 401);
        }

        $tokenRecord->forceFill(['last_used_at' => now()])->save();

        $request->setUserResolver(fn () => $tokenRecord->user);
        $request->attributes->set('admin_token', $tokenRecord);

        return $next($request);
    }
}
