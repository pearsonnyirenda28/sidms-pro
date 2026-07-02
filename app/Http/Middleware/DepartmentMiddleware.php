<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class DepartmentMiddleware {
    public function handle(Request $request, Closure $next, ?string $code = null) {
        $user = auth()->user();
        if (!$user) return redirect()->route('login');
        if ($user->isSuperUser() || $user->hasRole(['executive_boss','auditor'])) return $next($request);
        if ($code) {
            if (strtolower($user->departmentModel?->code ?? '') !== strtolower($code))
                return $request->expectsJson()
                    ? response()->json(['message' => 'Department access denied.'], 403)
                    : abort(403, 'Department access denied.');
        }
        return $next($request);
    }
}
