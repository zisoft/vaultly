<?php

declare(strict_types=1);

// Diagnose why a host's favicon fails to fetch. Usage: php scripts/check-favicon.php <host>
// Run it on the production host (same PHP as the web server) to see the
// exact step that fails: DNS, public-IP check, or the HTTP fetch itself.

$root = dirname(__DIR__);
require_once $root . '/src/SafeHttp.php';
require_once $root . '/src/FaviconFetcher.php';

use Vaultly\FaviconFetcher;
use Vaultly\SafeHttp;

$host = strtolower(trim((string) ($argv[1] ?? '')));
if ($host === '') {
    fwrite(STDERR, "Usage: php scripts/check-favicon.php <host>\n");
    exit(1);
}

echo "host: {$host}\n";
echo 'PHP: ' . PHP_VERSION . ' | OpenSSL: ' . (extension_loaded('openssl') ? 'yes' : 'NO') . "\n";
echo 'gethostbynamel: ' . json_encode(gethostbynamel($host) ?: []) . "\n";
echo 'dns_get_record A: ' . json_encode(array_column(dns_get_record($host, DNS_A) ?: [], 'ip')) . "\n";
echo 'dns_get_record AAAA: ' . json_encode(array_column(dns_get_record($host, DNS_AAAA) ?: [], 'ipv6')) . "\n";
echo 'isPublicHost: ' . var_export(SafeHttp::isPublicHost($host), true) . "\n";

foreach (['https', 'http'] as $scheme) {
    $url = "{$scheme}://{$host}/favicon.ico";
    $ctx = stream_context_create(['http' => ['timeout' => 5, 'follow_location' => 0, 'header' => "User-Agent: Mozilla/5.0\r\nAccept: image/*\r\n"]]);
    $fp = @fopen($url, 'rb', false, $ctx);
    if ($fp === false) {
        echo "{$url}: fopen FAILED (check TLS/CA bundle, network, or firewall)\n";
        continue;
    }
    $data = stream_get_contents($fp, 262145);
    fclose($fp);
    $status = 0;
    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('#^HTTP/\S+ (\d{3})#', $line, $m)) {
            $status = (int) $m[1];
        }
    }
    echo "{$url}: HTTP {$status}, " . strlen((string) $data) . " bytes\n";
}

$result = FaviconFetcher::fetch($host);
echo 'FaviconFetcher::fetch: ' . ($result === null ? 'null (would write .miss)' : $result['ext'] . ' (' . strlen($result['bytes']) . ' bytes)') . "\n";
