<?php

namespace Pterodactyl\Services\Raptor;

use Illuminate\Support\Facades\DB;

/** Resolves the Simple Favicons extension setting for the client-facing layout. */
final class Favicon
{
    public static function url(): string
    {
        $fallback = '/raptor/emblem.png';

        try {
            $rows = DB::table('settings')
                ->whereIn('key', ['simplefavicons::status', 'simplefavicons::file_path'])
                ->get(['key', 'value'])
                ->keyBy('key');

            $decode = static function ($value): string {
                if (!is_string($value)) {
                    return '';
                }

                $decoded = @unserialize($value, ['allowed_classes' => false]);
                if ($decoded !== false || $value === 'b:0;') {
                    if (is_bool($decoded)) {
                        return $decoded ? 'true' : 'false';
                    }
                    if (is_scalar($decoded)) {
                        return (string) $decoded;
                    }
                }

                return $value;
            };

            $status = strtolower($decode($rows['simplefavicons::status']->value ?? ''));
            $path = trim($decode($rows['simplefavicons::file_path']->value ?? ''));
            if (!in_array($status, ['true', '1', 'enabled'], true) || $path === '') {
                return $fallback;
            }

            $isLocal = str_starts_with($path, '/') && !str_starts_with($path, '//') && !str_contains($path, '\\');
            $parts = parse_url($path);
            $isHttps = ($parts['scheme'] ?? '') === 'https'
                && !empty($parts['host'])
                && !isset($parts['user'])
                && !isset($parts['pass']);
            if (!$isLocal && !$isHttps) {
                return $fallback;
            }

            $revision = 0;
            $panelHost = parse_url(config('app.url'), PHP_URL_HOST);
            $sameHost = $isHttps && $panelHost
                && strcasecmp($parts['host'], $panelHost) === 0;

            if ($isLocal || $sameHost) {
                $localPath = public_path(ltrim((string) ($parts['path'] ?? ''), '/'));
                if (is_file($localPath)) {
                    $revision = max($revision, (int) filemtime($localPath), (int) filesize($localPath));
                }
            }

            $fragment = '';
            $fragmentPosition = strpos($path, '#');
            if ($fragmentPosition !== false) {
                $fragment = substr($path, $fragmentPosition);
                $path = substr($path, 0, $fragmentPosition);
            }
            $separator = str_contains($path, '?') ? '&' : '?';
            return $path . $separator . 'raptor_favicon_rev=' . rawurlencode(hash('sha256', $path . '|' . $revision)) . $fragment;
        } catch (\Throwable $exception) {
            report($exception);
            return $fallback;
        }
    }
}
