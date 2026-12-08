<?php
namespace Pterodactyl\Services\Raptor;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;

/** Bounded diagnostics against the configured APP_URL, never a submitted URL. */
class AddressProbe
{
    public function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) return ['v4' => str_contains($host, ':') ? [] : [$host], 'v6' => str_contains($host, ':') ? [$host] : [], 'errors' => []];
        $result = ['v4' => [], 'v6' => [], 'errors' => []];
        foreach ([4 => DNS_A, 6 => DNS_AAAA] as $family => $type) {
            $name = $host; $seen = [];
            for ($depth = 0; $depth < 6; ++$depth) {
                $name = strtolower(rtrim($name, '.'));
                if (isset($seen[$name])) { $result['errors'][] = $family; break; }
                $seen[$name] = true;
                $records = @dns_get_record($name, $type | DNS_CNAME);
                if ($records === false) { $result['errors'][] = $family; break; }
                $next = null;
                foreach ($records as $record) {
                    $ip = $record[$family === 4 ? 'ip' : 'ipv6'] ?? null;
                    if ($ip) $result['v'.$family][] = $ip;
                    if (($record['type'] ?? '') === 'CNAME') $next = $record['target'] ?? null;
                }
                if ($result['v'.$family] || !$next) break;
                $name = $next;
                if ($depth === 5) $result['errors'][] = $family;
            }
        }
        return $result;
    }
    public static function validUrl(string $url): bool
    {
        $p = parse_url($url);
        return is_array($p) && ($p['scheme'] ?? '') === 'https' && !empty($p['host']) && !isset($p['user']) && !isset($p['pass']) && !isset($p['fragment']) && !preg_match('/[\x00-\x20\x7f]/', $url);
    }
    public static function acceptableResponse(string $url, int $status, string $location): bool
    {
        if ($status >= 200 && $status < 300) return true;
        if (!in_array($status, [301,302,303,307,308], true) || $location === '') return false;
        try {
            $base = new Uri($url); $next = UriResolver::resolve($base, new Uri($location));
            return $next->getScheme() === 'https' && strtolower($next->getHost()) === strtolower($base->getHost()) && $next->getPort() === $base->getPort() && $next->getUserInfo() === '';
        } catch (\Throwable) { return false; }
    }
    public function https(string $url): array
    {
        $deadline = microtime(true) + 10; $seen = []; $expiry = null;
        for ($hop = 0; $hop < 4; ++$hop) {
            if (isset($seen[$url]) || microtime(true) >= $deadline) return ['verified'=>false, 'status'=>0, 'location'=>'', 'expires'=>null];
            $seen[$url] = true;
            $result = $this->request($url, max(1, (int) ceil($deadline - microtime(true))));
            if (!$result['verified']) return $result;
            if ($result['expires'] !== null) $expiry = $expiry === null ? $result['expires'] : min($expiry, $result['expires']);
            $result['expires'] = $expiry;
            if ($result['status'] < 300 || $result['status'] >= 400 || !self::acceptableResponse($url, $result['status'], $result['location'])) return $result;
            $url = (string) UriResolver::resolve(new Uri($url), new Uri($result['location']));
        }
        return ['verified'=>false, 'status'=>0, 'location'=>'', 'expires'=>null];
    }
    protected function request(string $url, int $timeout): array
    {
        if (!self::validUrl($url)) return ['verified' => false, 'status' => 0, 'location' => '', 'expires' => null];
        // GET handles sites that do not implement HEAD. Limit transferred body and time.
        $handle = curl_init($url); $bytes = 0; $limited = false; $location = '';
        try {
            curl_setopt_array($handle, [
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_CERTINFO => true, CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_PROXY => '',
                CURLOPT_CONNECTTIMEOUT => min(4, $timeout), CURLOPT_TIMEOUT => $timeout,
                CURLOPT_USERAGENT => 'Raptor-Setup-Check/0.2',
                CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$bytes, &$limited): int {
                    $bytes += strlen($chunk);
                    if ($bytes > 65536) { $limited = true; return 0; }
                    return strlen($chunk);
                },
                CURLOPT_HEADERFUNCTION => static function ($handle, string $header) use (&$location): int {
                    if (preg_match('/^HTTP\//i', $header)) $location = '';
                    if (stripos($header, 'Location:') === 0) $location = trim(substr($header, 9));
                    return strlen($header);
                },
            ]);
            curl_exec($handle);
            $error = curl_errno($handle); $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $verified = ($error === 0 || ($limited && $error === CURLE_WRITE_ERROR)) && $status > 0 && curl_getinfo($handle, CURLINFO_SSL_VERIFYRESULT) === 0;
            $certs = curl_getinfo($handle, CURLINFO_CERTINFO);
            $cert = isset($certs[0]['Cert']) ? openssl_x509_parse($certs[0]['Cert']) : false;
            return ['verified' => $verified, 'status' => $status, 'location' => $location, 'expires' => $cert['validTo_time_t'] ?? null];
        } finally { curl_close($handle); }
    }
    public static function transportRows(string $url, array $probe, ?int $now = null): array
    {
        $now ??= time();
        if (!($probe['verified'] ?? false)) return [DnsPolicy::row('HTTPS / TLS', 'error', 'A certificate-verified HTTPS request failed. Check DNS routing, hostname, certificate trust/expiry, firewall and reachability. Proxy confirmation cannot override this failure.', true)];
        $expiry = $probe['expires'] ?? null;
        if ($expiry !== null && $expiry <= $now) return [DnsPolicy::row('TLS certificate', 'error', 'The certificate has expired. Renew it before continuing.', true)];
        $near = $expiry !== null && $expiry - $now < 14 * 86400;
        $rows = [DnsPolicy::row('TLS certificate', $near ? 'warning' : 'ok', 'Certificate trust chain and hostname validated.'.($expiry ? ' Expires '.gmdate('Y-m-d H:i', $expiry).' UTC.' : ' Exact expiry information is unavailable from the TLS backend.').($near ? ' Renewal is due soon; it is still valid.' : ''))];
        $ok = self::acceptableResponse($url, (int) ($probe['status'] ?? 0), (string) ($probe['location'] ?? ''));
        $rows[] = DnsPolicy::row('HTTPS response', $ok ? 'ok' : 'error', 'HTTP '.($probe['status'] ?? 0).'. '.($ok ? 'Public endpoint responds over verified HTTPS. Safe same-origin HTTPS redirects are accepted.' : 'Expected a successful response or same-origin HTTPS redirect. Errors, challenge pages with error status, HTTP downgrades and cross-origin redirects block setup.'), !$ok);
        return $rows;
    }
}
