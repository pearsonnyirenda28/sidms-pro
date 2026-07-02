<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class SessionSecurityMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            $sessionId = session()->getId();
            $userAgent = $request->userAgent();
            $ipAddress = $request->ip();

            $cacheKey = "session:security:{$user->id}:{$sessionId}";

            // Check if session data exists
            if (!Cache::has($cacheKey)) {
                Cache::put($cacheKey, [
                    'user_agent' => $userAgent,
                    'ip_address' => $ipAddress,
                    'created_at' => now(),
                ], 1440); // 24 hours

                // PERFORMANCE FIX: only log once per NEW session, not on every
                // single HTTP request. Logging unconditionally here previously
                // wrote one activity_log row per request for every logged-in
                // user, which does not scale ("ultra performance" requirement).
                activity('session')
                    ->causedBy($user)
                    ->withProperties([
                        'session_id' => $sessionId,
                        'ip_address' => $ipAddress,
                        'user_agent' => $userAgent,
                    ])
                    ->log('New session started');
            } else {
                $sessionData = Cache::get($cacheKey);

                // Detect session hijacking
                if ($sessionData['user_agent'] !== $userAgent) {
                    Auth::logout();
                    activity('security')
                        ->causedBy($user)
                        ->withProperties(['session_id' => $sessionId, 'ip_address' => $ipAddress])
                        ->log('Session terminated: user-agent mismatch (possible hijacking)');
                    return response('Session compromised - User Agent mismatch', 403);
                }

                // Detect IP change (optional - can be strict or lenient)
                if (config('app.strict_session_security') && $sessionData['ip_address'] !== $ipAddress) {
                    Auth::logout();
                    activity('security')
                        ->causedBy($user)
                        ->withProperties(['session_id' => $sessionId, 'ip_address' => $ipAddress])
                        ->log('Session terminated: IP address mismatch (possible hijacking)');
                    return response('Session compromised - IP address mismatch', 403);
                }
            }
        }

        return $next($request);
    }
}
