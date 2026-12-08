<?php
namespace Pterodactyl\Services\Raptor;

/** Pure DNS policy. Proxy confirmation only relaxes origin-address matching. */
final class DnsPolicy
{
    public static function row(string $label, string $status, string $detail, bool $blocking = false): array
    {
        return compact('label', 'status', 'detail', 'blocking');
    }
    public static function normalize(string $ip): string
    {
        $binary = @inet_pton($ip);
        return $binary === false ? '' : inet_ntop($binary);
    }
    public static function proxyConfirmed(array $settings, string $url): bool
    {
        $confirmation = $settings['confirmation'] ?? [];
        return in_array($settings['mode'] ?? '', ['cloudflare', 'reverse_proxy'], true)
            && ($confirmation['url'] ?? null) === $url
            && ($confirmation['mode'] ?? null) === $settings['mode']
            && ($confirmation['ipv4'] ?? null) === ($settings['ipv4'] ?? '')
            && ($confirmation['ipv6'] ?? null) === ($settings['ipv6'] ?? '')
            && is_int($confirmation['admin_id'] ?? null) && $confirmation['admin_id'] > 0
            && is_int($confirmation['at'] ?? null) && $confirmation['at'] > 0;
    }
    public static function evaluate(array $v4, array $v6, array $settings, string $url, array $errors = []): array
    {
        $families = [4 => $v4, 6 => $v6];
        foreach ($families as $family => $ips) {
            $flag = $family === 4 ? FILTER_FLAG_IPV4 : FILTER_FLAG_IPV6;
            $families[$family] = array_values(array_unique(array_map(self::normalize(...), array_filter($ips, fn ($ip) => is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP, $flag)))));
        }
        $proxy = self::proxyConfirmed($settings, $url);
        $hasDns = count($families[4]) + count($families[6]) > 0;
        $rows = [self::row('DNS resolution', $hasDns ? 'ok' : 'error', $hasDns ? 'Public address records were returned for the panel hostname.' : 'No usable A or AAAA addresses were returned. Check authoritative DNS and resolver connectivity.', !$hasDns)];
        $configured = false;
        foreach ($families as $family => $ips) {
            $expected = $settings['ipv'.$family] ?? '';
            $label = $family === 4 ? 'IPv4 · A records' : 'IPv6 · AAAA records';
            $description = $ips ? implode(', ', $ips) : 'No records';
            if ($expected !== '') {
                $configured = true;
                if (!filter_var($expected, FILTER_VALIDATE_IP, $family === 4 ? FILTER_FLAG_IPV4 : FILTER_FLAG_IPV6)) {
                    $rows[] = self::row($label, 'error', 'The expected address has the wrong IP family. Save a valid address.', true);
                } elseif (in_array(self::normalize($expected), $ips, true)) {
                    $extra = count($ips) > 1;
                    $rows[] = self::row($label, $extra ? 'warning' : 'ok', $description.'. Expected address matches.'.($extra ? ' Additional addresses are not independently verified; review their routing.' : ''));
                } elseif ($proxy && $hasDns) {
                    $rows[] = self::row($label, 'warning', $description.'. Origin '.$expected.' is not advertised. Accepted under the administrator-confirmed proxy configuration; origin routing is an administrator attestation.');
                } else {
                    $rows[] = self::row($label, 'error', $description.'. Expected address '.$expected.' is missing. Correct DNS or select and confirm your proxy configuration.', true);
                }
            } else {
                $rows[] = self::row($label, $ips ? 'warning' : 'ok', $description.($ips ? '. No expected address is configured for this family. These additional addresses do not block a matching configured family; review routing.' : '. This IP family is not configured and is not required.'));
            }
            if (in_array($family, $errors, true)) $rows[] = self::row('IPv'.$family.' resolver', 'warning', 'A DNS lookup failed or its alias chain could not be completed. Review the resolver; required address matches are still enforced.');
        }
        if (!$configured) $rows[] = self::row('Expected origin address', 'error', 'Enter at least one expected IPv4 or IPv6 origin address.', true);
        if (($settings['mode'] ?? 'direct') !== 'direct') {
            $rows[] = self::row('Proxy confirmation', $proxy ? 'warning' : 'error', $proxy ? 'Confirmed by administrator #'.$settings['confirmation']['admin_id'].' at '.gmdate('Y-m-d H:i:s', $settings['confirmation']['at']).' UTC. HTTPS and certificate checks remain mandatory. Reconfirm after changing APP_URL, origin addresses or proxy mode.' : 'An administrator must explicitly confirm this proxy configuration for the current panel URL and origin addresses.', !$proxy);
        }
        return $rows;
    }
}
