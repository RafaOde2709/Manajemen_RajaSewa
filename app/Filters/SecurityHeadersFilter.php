<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class SecurityHeadersFilter implements FilterInterface
{
    /**
     * Exact SHA-256 hash of the 1-line sidebar-collapse bootstrap script in layouts/app.php.
     */
    private const SIDEBAR_SCRIPT_HASH = 'sha256-7ny7A94sxXmeHirEb/4SBBWnZeSrRSKUyhNzLtN3bLw=';

    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Under Apache, public/.htaccess already emits baseline headers & conditional HSTS via mod_headers
        if (! str_contains(PHP_SAPI, 'apache')) {
            $response->setHeader('X-Content-Type-Options', 'nosniff');
            $response->setHeader('X-Frame-Options', 'SAMEORIGIN');
            $response->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $response->setHeader('Cross-Origin-Opener-Policy', 'same-origin');

            $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
            $isHttps        = $forwardedProto === 'https'
                || (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);

            if ($isHttps) {
                $response->setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            }
        }

        $response->setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->setHeader('X-Robots-Tag', 'noindex, nofollow');

        // Enforce strict CSP in production without interfering with CI4 DebugToolbar during local dev
        if (ENVIRONMENT === 'production') {
            $csp = implode('; ', [
                "default-src 'self'",
                "script-src 'self' '" . self::SIDEBAR_SCRIPT_HASH . "'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data:",
                "font-src 'self'",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
            ]);

            $response->setHeader('Content-Security-Policy', $csp);
        }

        return $response;
    }
}
