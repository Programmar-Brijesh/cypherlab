<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CanonicalHostRedirect
{
    /**
     * Enforce canonical HTTPS and non-www host redirects using the configured
     * canonical host (never reflecting untrusted Host/X-Forwarded-Host input),
     * while preserving query strings and respecting Cloudflare SSL headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $host = strtolower($request->getHost());

        // Keep local development and test hosts unaffected.
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local')) {
            return $next($request);
        }

        $isProduction = app()->environment('production');
        $isKnownDomain = in_array($host, ['cypherlab.in', 'www.cypherlab.in'], true);

        if (!$isProduction && !$isKnownDomain) {
            return $next($request);
        }

        $canonicalHost = $this->resolveCanonicalHost();
        $isHttps = $this->isHttps($request);

        if ($host !== $canonicalHost || !$isHttps) {
            $requestUri = $request->getRequestUri() ?: '/';
            $targetUrl = 'https://' . $canonicalHost . $requestUri;

            return redirect()->away($targetUrl, 301);
        }

        return $next($request);
    }

    /**
     * Resolve the canonical host strictly from config('app.url'), falling back
     * to cypherlab.in if app.url is unset or points to a local address.
     */
    protected function resolveCanonicalHost(): string
    {
        $configuredHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        if (
            $configuredHost === ''
            || in_array($configuredHost, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($configuredHost, '.test')
            || str_ends_with($configuredHost, '.local')
        ) {
            return 'cypherlab.in';
        }

        return str_starts_with($configuredHost, 'www.')
            ? substr($configuredHost, 4)
            : $configuredHost;
    }

    /**
     * Determine if the incoming request arrived over HTTPS, accounting for
     * Cloudflare Flexible/Full SSL and standard reverse-proxy headers.
     */
    protected function isHttps(Request $request): bool
    {
        if ($request->isSecure()) {
            return true;
        }

        if (strtolower((string) $request->header('X-Forwarded-Proto')) === 'https') {
            return true;
        }

        $cfVisitor = $request->header('CF-Visitor');
        if (is_string($cfVisitor) && $cfVisitor !== '') {
            $decoded = json_decode($cfVisitor, true);
            if (is_array($decoded) && strtolower((string) ($decoded['scheme'] ?? '')) === 'https') {
                return true;
            }
        }

        return false;
    }
}
