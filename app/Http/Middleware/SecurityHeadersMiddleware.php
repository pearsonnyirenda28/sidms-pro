<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CIA Triad Security Headers Middleware.
 *
 * Confidentiality : strict CSP, no sniffing, no framing, referrer control
 * Integrity       : HSTS (production only), signed cookies, cache control
 * Availability    : no verbose server headers that help attackers fingerprint
 *
 * IMPORTANT: upgrade-insecure-requests is intentionally disabled in local/dev
 * environments because XAMPP runs on plain HTTP. It is only injected when
 * APP_ENV=production AND the request is already over HTTPS.
 */
class SecurityHeadersMiddleware
{
    private const DOCUMENT_ROUTES = ['ocr.show', 'ocr.download', 'documents.view'];

    public function handle(Request $request, Closure $next): Response
    {
        $response    = $next($request);
        $isDocument  = $this->isDocumentRoute($request);
        $isProduction = app()->environment('production');
        $inMeeting   = str_contains($request->path(), 'meetings/room');
        $isLocalDev  = app()->environment('local');

        // ── Build connect-src ────────────────────────────────────────────
        // Must include:
        //   - wss:/wss: for Reverb WebSocket (port 8080 in production)
        //   - ws://127.0.0.1:5173 for Vite HMR (dev only)
        //   - ws://localhost:5173  alias (some browsers use this form)
        $connectSrc = "'self' wss: ws:";
        if ($isLocalDev) {
            $connectSrc .= " ws://127.0.0.1:5173 ws://localhost:5173 http://127.0.0.1:5173 http://localhost:5173";
        }

        // ── Build script-src ─────────────────────────────────────────────
        // 'unsafe-inline' needed for Vite-injected inline scripts in dev.
        // Jitsi scripts must be explicitly allowed for the meeting room.
        $scriptSrc = "'self' 'unsafe-inline'";
        if ($inMeeting) {
            $scriptSrc .= " https://meet.jit.si https://8x8.vc";
        }
        if ($isLocalDev) {
            // Vite dev server injects scripts from these origins
            $scriptSrc .= " http://127.0.0.1:5173 http://localhost:5173";
        }

        // ── Build style-src ──────────────────────────────────────────────
        // Google Fonts stylesheet (googleapis.com) used by the PWA workbox
        // caching config. Without this the font CSS request is blocked.
        $styleSrc = "'self' 'unsafe-inline' https://fonts.googleapis.com";
        if ($isLocalDev) {
            $styleSrc .= " http://127.0.0.1:5173 http://localhost:5173";
        }

        // ── Build font-src ───────────────────────────────────────────────
        // Actual font binary files come from gstatic.com, not googleapis.com.
        $fontSrc = "'self' data: https://fonts.gstatic.com";

        // ── Build frame-src ──────────────────────────────────────────────
        // Only allow Jitsi iframes on the meeting room page.
        $frameSrc = $inMeeting
            ? "https://meet.jit.si https://8x8.vc"
            : "'none'";

        // ── Assemble full CSP ────────────────────────────────────────────
        $directives = [
            "default-src 'self'",
            "script-src {$scriptSrc}",
            "style-src {$styleSrc}",
            "font-src {$fontSrc}",
            "img-src 'self' data: blob:",
            "frame-src {$frameSrc}",
            "connect-src {$connectSrc}",
            "media-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            // block CSP print-src on document pages (belt-and-braces alongside JS block)
            $isDocument ? "print-src 'none'" : "print-src 'self'",
            // upgrade-insecure-requests ONLY in production over HTTPS
            // — never on localhost/XAMPP (it breaks all HTTP assets)
            ($isProduction && $request->isSecure()) ? "upgrade-insecure-requests" : "",
        ];

        $csp = implode('; ', array_filter($directives));
        $response->headers->set('Content-Security-Policy', $csp);

        // ── Standard hardening headers ───────────────────────────────────
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Permissions-Policy — camera/mic only open on meeting room page
        $response->headers->set('Permissions-Policy', implode(', ', [
            'camera=(' . ($inMeeting ? 'self' : '') . ')',
            'microphone=(' . ($inMeeting ? 'self' : '') . ')',
            'geolocation=()',
            'payment=()',
            'usb=()',
        ]));

        // Cache-control for sensitive pages
        if ($isDocument || str_contains($request->path(), 'super/')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        // Remove fingerprinting headers
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        // HSTS — production + real TLS only, never localhost
        if ($isProduction && $request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        return $response;
    }

    private function isDocumentRoute(Request $request): bool
    {
        foreach (self::DOCUMENT_ROUTES as $route) {
            if ($request->routeIs($route)) return true;
        }
        return str_contains($request->path(), 'ocr/')
            || str_contains($request->path(), 'document/');
    }
}
