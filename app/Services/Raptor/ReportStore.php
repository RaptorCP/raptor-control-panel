<?php
namespace Pterodactyl\Services\Raptor;
final class ReportStore
{
    private function path(string $key): string
    {
        if (!preg_match('/^[a-z0-9-]+$/D', $key)) throw new \InvalidArgumentException('Invalid report name.');
        return storage_path('framework/raptor/' . $key . '.json');
    }
    public function get(string $key): ?array
    {
        $path = $this->path($key);
        if (!is_readable($path)) return null;
        $result = json_decode(file_get_contents($path), true);
        return is_array($result) ? $result : null;
    }
    public function put(string $key, array $value): void
    {
        $path = $this->path($key); $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) throw new \RuntimeException('Report directory unavailable.');
        $temp = tempnam($dir, '.report-');
        if ($temp === false) throw new \RuntimeException('Report storage unavailable.');
        try {
            if (file_put_contents($temp, json_encode($value, JSON_THROW_ON_ERROR), LOCK_EX) === false) throw new \RuntimeException('Report write failed.');
            chmod($temp, 0640);
            if (!rename($temp, $path)) throw new \RuntimeException('Report save failed.');
        } finally { if (file_exists($temp)) unlink($temp); }
    }
}
