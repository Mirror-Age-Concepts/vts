<?php

declare(strict_types=1);

namespace Vts\Services;

use Vts\Core\Database;

/**
 * Secure INEC source monitoring (backend-only).
 *
 * - HTTPS only, official domain allowlist, redirect validation per hop.
 * - DNS/IP validation blocks localhost/private/loopback/link-local/reserved.
 * - No automatic verification/approval/publication of voter statistics.
 * - Downloaded files are staged privately and archived via InecSourceArchive.
 */
final class InecSourceMonitorService
{
    public const ALLOWED_HOSTS = [
        'inecnigeria.org',
        'www.inecnigeria.org',
    ];

    private const MAX_REDIRECTS = 5;
    private const CONNECT_TIMEOUT = 10;
    private const TIMEOUT = 25;
    private const MAX_BYTES = 15 * 1024 * 1024; // 15 MB
    private const USER_AGENT = 'VTS-INEC-Monitor/1.0 (+official-source-check; aggregate-statistics-only)';

    /** @return array{ok:bool,host:string,normalized_url:string,ips:array<int,string>,error?:string} */
    public static function validateUrl(string $url, bool $allowHttp = false): array
    {
        $url = trim($url);
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return ['ok' => false, 'host' => '', 'normalized_url' => $url, 'ips' => [], 'error' => 'Invalid URL.'];
        }
        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme !== 'https' && !($allowHttp && $scheme === 'http')) {
            return ['ok' => false, 'host' => (string) $parts['host'], 'normalized_url' => $url, 'ips' => [], 'error' => 'Only HTTPS URLs are allowed.'];
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return ['ok' => false, 'host' => (string) $parts['host'], 'normalized_url' => $url, 'ips' => [], 'error' => 'URLs with credentials are not allowed.'];
        }
        $host = strtolower((string) $parts['host']);
        $host = rtrim($host, '.');
        if ($host === '' || !in_array($host, self::ALLOWED_HOSTS, true)) {
            return ['ok' => false, 'host' => $host, 'normalized_url' => $url, 'ips' => [], 'error' => 'Host is not in the official INEC allowlist.'];
        }
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if ((int) $port !== 443 && !($allowHttp && (int) $port === 80)) {
            return ['ok' => false, 'host' => $host, 'normalized_url' => $url, 'ips' => [], 'error' => 'Only port 443 is allowed.'];
        }
        $ips = self::resolveAndValidateIps($host);
        if ($ips['ok'] !== true) {
            return ['ok' => false, 'host' => $host, 'normalized_url' => $url, 'ips' => [], 'error' => $ips['error']];
        }
        $normalized = $scheme . '://' . $host . (isset($parts['port']) ? ':' . (int)$parts['port'] : '') . ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
        return ['ok' => true, 'host' => $host, 'normalized_url' => $normalized, 'ips' => $ips['ips']];
    }

    /** @return array{ok:bool,ips:array<int,string>,error?:string} */
    private static function resolveAndValidateIps(string $host): array
    {
        // Block obvious local names.
        $blocked = ['localhost', 'localhost.localdomain', 'ip6-localhost'];
        if (in_array($host, $blocked, true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return ['ok' => false, 'ips' => [], 'error' => 'Local/internal hostnames are blocked.'];
        }
        $records = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (!is_array($records) || $records === []) {
            // Fallback to gethostbynamel for A records.
            $a = @gethostbynamel($host);
            $records = is_array($a) ? array_map(static fn($ip) => ['ip' => $ip], $a) : [];
        }
        $ips = [];
        foreach ($records as $r) {
            $ip = $r['ip'] ?? $r['ipv6'] ?? null;
            if (is_string($ip) && $ip !== '') $ips[] = $ip;
        }
        $ips = array_values(array_unique($ips));
        if ($ips === []) {
            return ['ok' => false, 'ips' => [], 'error' => 'DNS resolution returned no IP addresses.'];
        }
        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip)) {
                return ['ok' => false, 'ips' => $ips, 'error' => 'DNS resolved to a blocked/non-public IP address.'];
            }
        }
        return ['ok' => true, 'ips' => $ips];
    }

    public static function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
        // Extra blocks for IPv4-mapped / special ranges.
        if (str_contains($ip, ':')) {
            $lower = strtolower($ip);
            if ($lower === '::1' || str_starts_with($lower, 'fc') || str_starts_with($lower, 'fd') || str_starts_with($lower, 'fe80')) {
                return false;
            }
        }
        return true;
    }

    /**
     * Perform a HEAD/GET connectivity test with redirect validation.
     * @return array<string,mixed>
     */
    public static function testConnection(string $url): array
    {
        $started = microtime(true);
        $result = [
            'ok' => false,
            'input_url' => $url,
            'final_url' => null,
            'http_status' => null,
            'content_type' => null,
            'content_length' => null,
            'etag' => null,
            'last_modified' => null,
            'redirects' => [],
            'dns' => [],
            'response_time_ms' => null,
            'allowlisted' => false,
            'suitable_for_inspection' => false,
            'error' => null,
        ];

        $current = $url;
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $v = self::validateUrl($current);
            $result['dns'] = $v['ips'];
            $result['allowlisted'] = $v['ok'];
            if (!$v['ok']) {
                $result['error'] = $v['error'] ?? 'URL validation failed.';
                $result['response_time_ms'] = (int) round((microtime(true) - $started) * 1000);
                return $result;
            }
            $resp = self::request($v['normalized_url'], 'HEAD');
            if (!$resp['ok'] && in_array((int)($resp['http_status'] ?? 0), [405, 403, 501], true)) {
                // Some servers reject HEAD; retry with a small GET.
                $resp = self::request($v['normalized_url'], 'GET', true);
            }
            $result['http_status'] = $resp['http_status'];
            $result['content_type'] = $resp['content_type'];
            $result['content_length'] = $resp['content_length'];
            $result['etag'] = $resp['etag'];
            $result['last_modified'] = $resp['last_modified'];
            $result['final_url'] = $v['normalized_url'];

            $status = (int) ($resp['http_status'] ?? 0);
            $location = $resp['location'] ?? null;
            if (in_array($status, [301, 302, 303, 307, 308], true) && $location) {
                $next = self::resolveRedirectUrl($v['normalized_url'], $location);
                $result['redirects'][] = ['status' => $status, 'from' => $v['normalized_url'], 'to' => $next];
                $current = $next;
                continue;
            }
            if (!$resp['ok']) {
                $result['error'] = $resp['error'] ?? 'Request failed.';
                $result['response_time_ms'] = (int) round((microtime(true) - $started) * 1000);
                return $result;
            }
            $result['ok'] = $status >= 200 && $status < 400;
            $result['suitable_for_inspection'] = $result['ok'] && self::isInspectableContentType((string) ($result['content_type'] ?? ''));
            $result['response_time_ms'] = (int) round((microtime(true) - $started) * 1000);
            return $result;
        }
        $result['error'] = 'Too many redirects.';
        $result['response_time_ms'] = (int) round((microtime(true) - $started) * 1000);
        return $result;
    }

    private static function isInspectableContentType(string $contentType): bool
    {
        $ct = strtolower(trim(explode(';', $contentType)[0]));
        if ($ct === '') return true; // unknown, but may be inspectable
        return str_contains($ct, 'html') || str_contains($ct, 'pdf') || str_contains($ct, 'csv') || str_contains($ct, 'json')
            || str_contains($ct, 'spreadsheet') || str_contains($ct, 'excel') || str_contains($ct, 'text/plain')
            || str_contains($ct, 'octet-stream');
    }

    private static function resolveRedirectUrl(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) return $location;
        $p = parse_url($base);
        $scheme = $p['scheme'] ?? 'https';
        $host = $p['host'] ?? '';
        $port = isset($p['port']) ? ':' . $p['port'] : '';
        if (str_starts_with($location, '//')) return $scheme . ':' . $location;
        if (str_starts_with($location, '/')) return $scheme . '://' . $host . $port . $location;
        $path = $p['path'] ?? '/';
        $dir = preg_replace('#/[^/]*$#', '/', $path);
        return $scheme . '://' . $host . $port . $dir . $location;
    }

    /** @return array<string,mixed> */
    private static function request(string $url, string $method = 'GET', bool $rangeSmall = false): array
    {
        $headers = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_NOBODY => $method === 'HEAD',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_USERAGENT => self::USER_AGENT,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_HTTPHEADER => $rangeSmall ? ['Range: bytes=0-32768'] : [],
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        if ($raw === false) {
            return ['ok' => false, 'http_status' => $status ?: null, 'error' => 'HTTP request failed: ' . $err, 'content_type' => null, 'content_length' => null, 'etag' => null, 'last_modified' => null, 'location' => null, 'body' => ''];
        }
        $rawStr = (string) $raw;
        $headerText = substr($rawStr, 0, $headerSize);
        $body = substr($rawStr, $headerSize);
        foreach (preg_split("/\r\n|\n|\r/", $headerText) as $line) {
            if (strpos($line, ':') !== false) {
                [$k, $v] = explode(':', $line, 2);
                $headers[strtolower(trim($k))] = trim($v);
            }
        }
        return [
            'ok' => $status >= 200 && $status < 400,
            'http_status' => $status ?: null,
            'error' => $status >= 400 ? ('HTTP ' . $status) : null,
            'content_type' => $headers['content-type'] ?? null,
            'content_length' => isset($headers['content-length']) ? (int) $headers['content-length'] : null,
            'etag' => $headers['etag'] ?? null,
            'last_modified' => $headers['last-modified'] ?? null,
            'location' => $headers['location'] ?? null,
            'body' => $body,
            'headers' => $headers,
        ];
    }

    /**
     * Fetch full body safely (size-limited) after URL validation and redirect checks.
     * @return array<string,mixed>
     */
    public static function fetch(string $url, array $options = []): array
    {
        $started = microtime(true);
        $maxBytes = (int) ($options['max_bytes'] ?? self::MAX_BYTES);
        $current = $url;
        $redirects = [];
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $v = self::validateUrl($current);
            if (!$v['ok']) {
                return ['ok' => false, 'error' => $v['error'] ?? 'URL validation failed.', 'final_url' => $current, 'redirects' => $redirects, 'dns' => $v['ips'], 'response_time_ms' => (int)round((microtime(true)-$started)*1000)];
            }
            $resp = self::requestSimple($v['normalized_url'], 'GET', false, $maxBytes);
            $status = (int) ($resp['http_status'] ?? 0);
            $location = $resp['location'] ?? null;
            if (in_array($status, [301, 302, 303, 307, 308], true) && $location) {
                $next = self::resolveRedirectUrl($v['normalized_url'], $location);
                $redirects[] = ['status' => $status, 'from' => $v['normalized_url'], 'to' => $next];
                $current = $next;
                continue;
            }
            $resp['final_url'] = $v['normalized_url'];
            $resp['redirects'] = $redirects;
            $resp['dns'] = $v['ips'];
            $resp['response_time_ms'] = (int) round((microtime(true) - $started) * 1000);
            if (($resp['content_length'] ?? 0) > $maxBytes) {
                $resp['ok'] = false;
                $resp['error'] = 'Response exceeds maximum allowed size.';
            }
            if (strlen((string)($resp['body'] ?? '')) > $maxBytes) {
                $resp['ok'] = false;
                $resp['body'] = '';
                $resp['error'] = 'Response exceeds maximum allowed size.';
            }
            return $resp;
        }
        return ['ok' => false, 'error' => 'Too many redirects.', 'final_url' => $current, 'redirects' => $redirects, 'response_time_ms' => (int)round((microtime(true)-$started)*1000)];
    }

        /** @return array<string,mixed> */
    public static function checkRegistrySource(int $registryId, ?int $userId = null, string $runType = 'manual'): array
    {
        $src = Database::fetch('SELECT * FROM inec_source_registry WHERE id = :id', ['id' => $registryId]);
        if (!$src) return ['ok' => false, 'error' => 'Registry source not found.'];
        $startedAt = date('Y-m-d H:i:s');
        $runId = (int) Database::insert('inec_sync_runs', [
            'registry_id' => $registryId,
            'source_id' => null,
            'election_year' => $src['election_year'] ?? null,
            'run_type' => $runType,
            'status' => 'started',
            'request_url' => $src['url'],
            'started_at' => $startedAt,
            'created_by' => $userId,
        ]);
        try {
            $resp = self::fetch((string)$src['url']);
            $body = (string)($resp['body'] ?? '');
            $checksum = $body !== '' ? hash('sha256', $body) : null;
            $status = ($resp['ok'] ?? false) ? 'success' : 'failed';
            $changed = true;
            if (($resp['ok'] ?? false) && $checksum !== null && !empty($src['last_checksum_sha256']) && hash_equals((string)$src['last_checksum_sha256'], $checksum)) {
                $status = 'no_change';
                $changed = false;
            }
            $candidates = [];
            $ct = strtolower((string)($resp['content_type'] ?? ''));
            if (($resp['ok'] ?? false) && str_contains($ct, 'html')) {
                $candidates = self::extractCandidateLinks($body, (string)($resp['final_url'] ?? $src['url']));
            }
            $meta = [
                'redirects' => $resp['redirects'] ?? [],
                'dns' => $resp['dns'] ?? [],
                'response_time_ms' => $resp['response_time_ms'] ?? null,
                'candidate_count' => count($candidates),
                'candidates' => array_slice($candidates, 0, 100),
                'changed' => $changed,
            ];
            Database::update('inec_source_registry', [
                'last_checked_at' => date('Y-m-d H:i:s'),
                'last_success_at' => ($resp['ok'] ?? false) ? date('Y-m-d H:i:s') : ($src['last_success_at'] ?? null),
                'last_http_status' => $resp['http_status'] ?? null,
                'last_etag' => $resp['etag'] ?? null,
                'last_modified' => $resp['last_modified'] ?? null,
                'last_checksum_sha256' => $checksum ?: ($src['last_checksum_sha256'] ?? null),
                'updated_at' => date('Y-m-d H:i:s'),
            ], 'id = :id', ['id' => $registryId]);
            Database::update('inec_sync_runs', [
                'status' => $status,
                'request_url' => $resp['final_url'] ?? $src['url'],
                'http_status' => $resp['http_status'] ?? null,
                'etag' => $resp['etag'] ?? null,
                'last_modified' => $resp['last_modified'] ?? null,
                'checksum_sha256' => $checksum,
                'file_size_bytes' => strlen($body),
                'finished_at' => date('Y-m-d H:i:s'),
                'error_message' => $resp['error'] ?? null,
                'metadata_json' => json_encode($meta, JSON_UNESCAPED_SLASHES),
            ], 'id = :id', ['id' => $runId]);
            return ['ok' => ($resp['ok'] ?? false), 'run_id' => $runId, 'status' => $status, 'changed' => $changed, 'http_status' => $resp['http_status'] ?? null, 'final_url' => $resp['final_url'] ?? $src['url'], 'candidates' => $candidates, 'error' => $resp['error'] ?? null, 'checksum_sha256' => $checksum, 'etag' => $resp['etag'] ?? null, 'last_modified' => $resp['last_modified'] ?? null];
        } catch (\Throwable $e) {
            Database::update('inec_sync_runs', [
                'status' => 'failed', 'finished_at' => date('Y-m-d H:i:s'), 'error_message' => $e->getMessage(),
            ], 'id = :id', ['id' => $runId]);
            return ['ok' => false, 'run_id' => $runId, 'status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /** @return array<string,mixed> */
    public static function downloadCandidateForRegistry(int $registryId, string $url, ?int $userId = null): array
    {
        $src = Database::fetch('SELECT * FROM inec_source_registry WHERE id = :id', ['id' => $registryId]);
        if (!$src) return ['ok' => false, 'error' => 'Registry source not found.'];
        $startedAt = date('Y-m-d H:i:s');
        $runId = (int) Database::insert('inec_sync_runs', [
            'registry_id' => $registryId,
            'election_year' => $src['election_year'] ?? null,
            'run_type' => 'manual',
            'status' => 'started',
            'request_url' => $url,
            'started_at' => $startedAt,
            'created_by' => $userId,
        ]);
        $dl = self::downloadToStaging($url, $userId);
        $status = ($dl['ok'] ?? false) ? 'preview_ready' : 'failed';
        Database::update('inec_sync_runs', [
            'status' => $status,
            'request_url' => $dl['final_url'] ?? $url,
            'http_status' => $dl['http_status'] ?? null,
            'etag' => $dl['etag'] ?? null,
            'last_modified' => $dl['last_modified'] ?? null,
            'checksum_sha256' => $dl['sha256'] ?? null,
            'archive_path' => isset($dl['archive']['stored_path']) ? basename((string)$dl['archive']['stored_path']) : null,
            'file_size_bytes' => $dl['size_bytes'] ?? null,
            'finished_at' => date('Y-m-d H:i:s'),
            'error_message' => $dl['error'] ?? null,
            'metadata_json' => json_encode(['download' => $dl, 'note' => 'Downloaded to private staging/archive. No automatic import/verification/publication performed.'], JSON_UNESCAPED_SLASHES),
        ], 'id = :id', ['id' => $runId]);
        if (($dl['ok'] ?? false)) {
            Database::update('inec_source_registry', [
                'last_checked_at' => date('Y-m-d H:i:s'),
                'last_success_at' => date('Y-m-d H:i:s'),
                'last_http_status' => $dl['http_status'] ?? null,
                'last_checksum_sha256' => $dl['sha256'] ?? null,
                'updated_at' => date('Y-m-d H:i:s'),
            ], 'id = :id', ['id' => $registryId]);
        }
        $dl['run_id'] = $runId;
        $dl['status'] = $status;
        return $dl;
    }

    public static function isAllowedDownloadUrl(string $url): array
    {
        $v = self::validateUrl($url);
        if (!$v['ok']) return $v;
        $path = strtolower((string)(parse_url($v['normalized_url'], PHP_URL_PATH) ?? ''));
        $ext = pathinfo($path, PATHINFO_EXTENSION);
        $allowed = ['pdf','csv','xlsx','json','xls'];
        if ($ext !== '' && !in_array($ext, $allowed, true)) {
            return ['ok' => false, 'host' => $v['host'], 'normalized_url' => $v['normalized_url'], 'ips' => $v['ips'], 'error' => 'File extension is not allowed.'];
        }
        return $v;
    }

    /** @return array<int,array<string,mixed>> */
    public static function extractCandidateLinks(string $html, string $baseUrl): array
    {
        $out = [];
        $seen = [];
        if (!preg_match_all('/<a\s[^>]*href\s*=\s*(["\"])(.*?)\1[^>]*>(.*?)<\/a>/is', $html, $m, PREG_SET_ORDER)) {
            // fallback
            preg_match_all('/href\s*=\s*(["\"])(.*?)\1/i', $html, $m2, PREG_SET_ORDER);
            foreach ($m2 as $x) $m[] = [0, $x[1], $x[2], ''];
        }
        foreach ($m as $match) {
            $href = html_entity_decode(trim($match[2] ?? ''), ENT_QUOTES | ENT_HTML5);
            $text = trim(strip_tags($match[3] ?? ''));
            if ($href === '' || str_starts_with($href, '#') || str_starts_with(strtolower($href), 'mailto:') || str_starts_with(strtolower($href), 'javascript:')) continue;
            $abs = self::resolveRedirectUrl($baseUrl, $href);
            $v = self::validateUrl($abs);
            if (!$v['ok']) continue;
            $norm = $v['normalized_url'];
            if (isset($seen[$norm])) continue;
            $seen[$norm] = true;
            $path = (string)(parse_url($norm, PHP_URL_PATH) ?? '');
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $kind = self::classifyCandidate($norm, $text);
            $out[] = [
                'url' => $norm,
                'text' => mb_substr($text, 0, 255),
                'extension' => $ext,
                'kind' => $kind['kind'],
                'is_download' => in_array($ext, ['pdf','csv','xlsx','xls','json'], true),
                'is_2027' => $kind['is_2027'],
                'is_voter_register_candidate' => $kind['is_voter_register_candidate'],
                'is_pvc_stats' => $kind['is_pvc_stats'],
            ];
        }
        return $out;
    }

    /** @return array{kind:string,is_2027:bool,is_voter_register_candidate:bool,is_pvc_stats:bool} */
    public static function classifyCandidate(string $url, string $text): array
    {
        $hay = strtolower($url . ' ' . $text);
        $is2027 = str_contains($hay, '2027') || str_contains($hay, 'final-register') || str_contains($hay, 'final_register');
        $isPvc = str_contains($hay, 'pvc') || str_contains($hay, 'permanent voter card');
        $isRegister = str_contains($hay, 'register') || str_contains($hay, 'registered voter') || str_contains($hay, 'voter statistics') || str_contains($hay, 'voter-stat');
        $kind = 'page';
        $ext = strtolower(pathinfo((string)parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (in_array($ext, ['pdf','csv','xlsx','xls','json'], true)) $kind = $ext;
        return [
            'kind' => $kind,
            'is_2027' => $is2027,
            'is_voter_register_candidate' => $isRegister && !$isPvc,
            'is_pvc_stats' => $isPvc,
        ];
    }

    public static function classifyBytes(string $bytes, string $filename, ?string $contentType = null): string
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $ct = strtolower(trim(explode(';', (string)$contentType)[0]));
        if (str_starts_with($bytes, "%PDF-")) return 'pdf';
        if (str_starts_with($bytes, "PK\x03\x04")) return ($ext === 'xlsx' || str_contains($ct, 'spreadsheet')) ? 'xlsx' : 'zip';
        $trim = ltrim($bytes);
        if ($trim !== '' && ($trim[0] === '{' || $trim[0] === '[')) return 'json';
        if ($ext === 'csv' || str_contains($ct, 'csv')) return 'csv';
        if ($ext === 'xlsx') return 'xlsx';
        if ($ext === 'json') return 'json';
        if ($ext === 'pdf') return 'pdf';
        return $ext ?: 'unknown';
    }

    public static function looksLikeIndividualVoterData(string $bytes, string $kind): bool
    {
        $sample = strtolower(substr($bytes, 0, 200000));
        if ($kind === 'json') {
            $flags = ['vin', 'voter_identification_number', 'date_of_birth', 'fingerprint', 'passport', 'phone_number', 'nin'];
            $hits = 0;
            foreach ($flags as $f) if (str_contains($sample, $f)) $hits++;
            return $hits >= 2;
        }
        if ($kind === 'csv') {
            $firstLine = strtolower(strtok($sample, "\n") ?: '');
            $flags = ['vin', 'date_of_birth', 'dob', 'phone', 'nin', 'finger', 'passport', 'surname', 'firstname'];
            $hits = 0;
            foreach ($flags as $f) if (str_contains($firstLine, $f)) $hits++;
            return $hits >= 3;
        }
        // PDFs are hard to inspect safely here; treat as aggregate candidate unless admin review says otherwise.
        return false;
    }

    /** @return array<string,mixed> */
    public static function downloadToStaging(string $url, ?int $userId = null): array
    {
        $v = self::isAllowedDownloadUrl($url);
        if (!$v['ok']) {
            return ['ok' => false, 'error' => $v['error'] ?? 'URL not allowed.'];
        }
        $resp = self::fetch($v['normalized_url'], ['max_bytes' => self::MAX_BYTES]);
        if (!($resp['ok'] ?? false)) {
            return ['ok' => false, 'error' => $resp['error'] ?? 'Download failed.', 'http_status' => $resp['http_status'] ?? null, 'final_url' => $resp['final_url'] ?? $v['normalized_url']];
        }
        $body = (string) ($resp['body'] ?? '');
        if ($body === '') {
            return ['ok' => false, 'error' => 'Downloaded file was empty.'];
        }
        $path = (string)(parse_url((string)$resp['final_url'], PHP_URL_PATH) ?? '');
        $name = basename($path) ?: ('inec-source-' . date('Ymd-His'));
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?: 'inec-source';
        $kind = self::classifyBytes($body, $name, $resp['content_type'] ?? null);
        if (!in_array($kind, ['pdf','csv','xlsx','json'], true)) {
            return ['ok' => false, 'error' => 'Unsupported or unsafe file type.', 'detected_kind' => $kind];
        }
        if (self::looksLikeIndividualVoterData($body, $kind)) {
            return ['ok' => false, 'error' => 'Rejected: file appears to contain individual voter/PII data.'];
        }
        $sha = hash('sha256', $body);
        $stageDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'inec-staging';
        if (!is_dir($stageDir) && !mkdir($stageDir, 0770, true) && !is_dir($stageDir)) {
            return ['ok' => false, 'error' => 'Could not create private staging directory.'];
        }
        $stagePath = $stageDir . DIRECTORY_SEPARATOR . $sha . '-' . $name;
        if (!is_file($stagePath)) {
            file_put_contents($stagePath, $body, LOCK_EX);
        }
        $archive = InecSourceArchive::store($body, $name, [
            'source_url' => $resp['final_url'],
            'downloaded_at' => date('c'),
            'http_status' => $resp['http_status'] ?? null,
            'content_type' => $resp['content_type'] ?? null,
            'downloaded_by' => $userId,
        ]);
        return [
            'ok' => true,
            'final_url' => $resp['final_url'],
            'http_status' => $resp['http_status'] ?? null,
            'content_type' => $resp['content_type'] ?? null,
            'etag' => $resp['etag'] ?? null,
            'last_modified' => $resp['last_modified'] ?? null,
            'sha256' => $sha,
            'size_bytes' => strlen($body),
            'original_filename' => $name,
            'detected_kind' => $kind,
            'staging_path' => $stagePath,
            'archive' => $archive,
        ];
    }
}