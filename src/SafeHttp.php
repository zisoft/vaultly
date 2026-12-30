<?php

declare(strict_types=1);

namespace Vaultly;

/**
 * SSRF-guarded HTTP GET: http(s) only, host must resolve to public IPs only
 * (A and AAAA), redirects are followed manually and re-validated per hop.
 */
final class SafeHttp
{
    public static function isPublicHost(string $host): bool
    {
        $host = trim($host, '[]');
        if ($host === '') {
            return false;
        }
        // IP literals are checked directly.
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }
        $ips = gethostbynamel($host) ?: [];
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
        if ($ips === []) {
            return false;
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }
        return true;
    }

    /** GET with manual, re-validated redirects. Returns the body or null. */
    public static function get(string $url, int $maxBytes, string $accept): ?string
    {
        for ($hop = 0; $hop < 4; $hop++) {
            $parts = parse_url($url);
            if (!in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host']) || !self::isPublicHost($parts['host'])) {
                return null;
            }
            $ctx = stream_context_create(['http' => [
                'timeout' => 5, 'follow_location' => 0,
                'header' => "User-Agent: Mozilla/5.0\r\nAccept: {$accept}\r\n",
            ]]);
            $fp = @fopen($url, 'rb', false, $ctx);
            if ($fp === false) {
                return null;
            }
            $data = stream_get_contents($fp, $maxBytes + 1);
            fclose($fp);
            $headers = $http_response_header ?? [];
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
                $url = str_starts_with($location, 'http://') || str_starts_with($location, 'https://')
                    ? $location
                    : (string) parse_url($url, PHP_URL_SCHEME) . '://' . $parts['host']
                        . (str_starts_with($location, '/') ? $location : '/' . $location);
                continue;
            }
            return is_string($data) && $data !== '' && strlen($data) <= $maxBytes ? $data : null;
        }
        return null;
    }
}
