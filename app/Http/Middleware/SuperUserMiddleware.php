<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class SuperUserMiddleware {
    public function handle(Request $request, Closure $next) {
        if (!auth()->check() || !auth()->user()->isSuperUser()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Super User access required.'], 403)
                : abort(403, 'Super User access required.');
        }
        return $next($request);
    }
}
