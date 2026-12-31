<?php

declare(strict_types=1);

namespace Vaultly;

/**
 * SSRF-guarded HTTP GET: http(s) only, the host is resolved once and every
 * address must be public, then the connection goes to the validated IP
 * directly (with the original host in the Host header and as TLS peer_name)
 * so a second DNS answer cannot redirect the request internally. Redirects
 * are followed manually and re-validated per hop.
 */
final class SafeHttp
{
    /** @return string[] public IPs for the host, IPv4 first; empty if any address is non-public or unresolvable */
    public static function resolvePublicIps(string $host): array
    {
        $host = trim($host, '[]');
        if ($host === '') {
            return [];
        }
        // IP literals are checked directly.
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
                ? [$host] : [];
        }
        $ips = [];
        foreach (gethostbynamel($host) ?: [] as $ip) {
            $ips[] = $ip;
        }
        // Fall back to direct DNS queries: gethostbynamel() can fail on some
        // host resolvers even when the host resolves fine.
        foreach (dns_get_record($host, DNS_A) ?: [] as $rec) {
            if (($rec['ip'] ?? '') !== '') {
                $ips[] = $rec['ip'];
            }
        }
        foreach (dns_get_record($host, DNS_AAAA) ?: [] as $rec) {
            if (($rec['ipv6'] ?? '') !== '') {
                $ips[] = $rec['ipv6'];
            }
        }
        $ips = array_values(array_unique($ips));
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return [];
            }
        }
        return $ips;
    }

    public static function isPublicHost(string $host): bool
    {
        return self::resolvePublicIps($host) !== [];
    }

    /** GET with manual, re-validated redirects. Returns the body or null. */
    public static function get(string $url, int $maxBytes, string $accept): ?string
    {
        for ($hop = 0; $hop < 4; $hop++) {
            $parts = parse_url($url);
            if (!in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
                return null;
            }
            $host = trim($parts['host'], '[]');
            $ips = self::resolvePublicIps($host);
            if ($ips === []) {
                return null;
            }
            $port = $parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80);
            $path = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
            $data = null;
            $headers = [];
            foreach ($ips as $ip) {
                $connectHost = str_contains($ip, ':') ? '[' . $ip . ']' : $ip;
                $ctx = stream_context_create([
                    'http' => [
                        'timeout' => 5, 'follow_location' => 0,
                        'header' => "Host: {$host}\r\nUser-Agent: Mozilla/5.0\r\nAccept: {$accept}\r\n",
                    ],
                    'ssl' => ['peer_name' => $host],
                ]);
                $fp = @fopen($parts['scheme'] . '://' . $connectHost . ':' . $port . $path, 'rb', false, $ctx);
                if ($fp === false) {
                    continue;
                }
                $data = stream_get_contents($fp, $maxBytes + 1);
                fclose($fp);
                $headers = $http_response_header ?? [];
                break;
            }
            if (!is_string($data)) {
                return null;
            }
            $status = 0;
            $location = null;
            foreach ($headers as $line) {
                if (preg_match('#^HTTP/\S+ (\d{3})#', $line, $m)) {
                    $status = (int) $m[1];
                } elseif (preg_match('#^Location:\s*(\S+)#i', $line, $m)) {
                    $location = trim($m[1]);
                }
            }
            if ($status >= 300 && $status < 400 && $location !== null) {
                $url = self::resolveRedirect($url, $location);
                continue;
            }
            return $data !== '' && strlen($data) <= $maxBytes ? $data : null;
        }
        return null;
    }

    /** Resolve a redirect Location against the URL that produced it. */
    private static function resolveRedirect(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }
        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'http';
        $authority = ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if (str_starts_with($location, '//')) {
            return $scheme . ':' . $location;
        }
        if (str_starts_with($location, '/')) {
            return "{$scheme}://{$authority}{$location}";
        }
        if (str_starts_with($location, '?')) {
            return "{$scheme}://{$authority}" . ($parts['path'] ?? '/') . $location;
        }
        $dir = preg_replace('#/[^/]*$#', '/', $parts['path'] ?? '/');
        return "{$scheme}://{$authority}{$dir}{$location}";
    }
}
