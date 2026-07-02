<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class AdminMiddleware {
    public function handle(Request $request, Closure $next) {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Admin access required.'], 403)
                : abort(403, 'Admin access required.');
        }
        return $next($request);
    }
}
