<?php
declare(strict_types=1);

namespace App\Core;

final class Security
{
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token = null): bool
    {
        if (!self::isSameOrigin()) {
            return false;
        }
        $provided = $token ?? (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = (string)($_SESSION['csrf_token'] ?? '');
        if ($provided === '' || $expected === '') {
            return false;
        }
        return hash_equals($expected, $provided);
    }

    public static function isSameOrigin(): bool
    {
        $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origin === '') {
            return true;
        }
        $parsedHost = parse_url($origin, PHP_URL_HOST);
        $parsedPort = parse_url($origin, PHP_URL_PORT);
        if (!is_string($parsedHost) || $parsedHost === '') {
            return false;
        }
        $originHostPort = strtolower($parsedHost . ($parsedPort ? ':' . $parsedPort : ''));
        $rawExpected = (string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? '');
        $expected = strtolower(trim(explode(',', $rawExpected)[0]));
        return $expected !== '' && $originHostPort === $expected;
    }

    public static function safeRedirectPath(string $path): string
    {
        $trimmed = trim($path);
        if ($trimmed === '' || !str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return '/';
        }
        return $trimmed;
    }

    public static function isValidServerAddress(string $address): bool
    {
        $trimmed = trim($address);
        if ($trimmed === '' || strlen($trimmed) > 191) {
            return false;
        }
        if (filter_var($trimmed, FILTER_VALIDATE_IP) !== false) {
            return true;
        }
        return preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)+$/', $trimmed) === 1;
    }

    public static function isValidHttpUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    public static function isBlockedIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return true;
        }
        // Explicitly reject loopback/unspecified/link-local edge ranges
        if (str_starts_with($ip, '127.') || str_starts_with($ip, '169.254.') || str_starts_with($ip, '0.') || $ip === '::1' || $ip === '::') {
            return true;
        }
        return false;
    }

    /**
     * Resolve a hostname to a public IPv4/IPv6 address and block private/loopback targets (SSRF protection).
     */
    public static function resolvePublicHost(string $host): ?string
    {
        $clean = trim($host);
        if ($clean === '') {
            return null;
        }
        if (filter_var($clean, FILTER_VALIDATE_IP) !== false) {
            return self::isBlockedIp($clean) ? null : $clean;
        }
        $resolved = gethostbyname($clean);
        if ($resolved === $clean || filter_var($resolved, FILTER_VALIDATE_IP) === false) {
            return null;
        }
        return self::isBlockedIp($resolved) ? null : $resolved;
    }

    /**
     * Strip unsafe HTML tags & attributes for admin-authored SEO text / descriptions.
     */
    public static function safeHtml(string $html): string
    {
        $allowedTags = '<p><br><strong><b><em><i><ul><ol><li><h2><h3><h4><a><code><blockquote>';
        $stripped = strip_tags($html, $allowedTags);
        // Strip inline event handlers and javascript:/data: href attributes
        $stripped = (string)preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $stripped);
        $stripped = (string)preg_replace('/href\s*=\s*(?:"\s*(?:javascript|data):[^"]*"|\'\s*(?:javascript|data):[^\']*\')/i', 'href="#"', $stripped);
        return $stripped;
    }

    public static function slugify(string $raw): string
    {
        $text = mb_strtolower(trim($raw), 'UTF-8');
        $text = str_replace('.', '-', $text);
        $text = (string)preg_replace('/[^a-z0-9а-яё-]+/u', '-', $text);
        $text = (string)preg_replace('/-+/', '-', $text);
        return substr(trim($text, '-'), 0, 100);
    }

    public static function clientIp(): string
    {
        return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
