<?php
namespace Pterodactyl\Services\Raptor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Pterodactyl\Models\Node;
use Pterodactyl\Repositories\Eloquent\SettingsRepository;
use Pterodactyl\Repositories\Wings\DaemonConfigurationRepository;
class HealthService
{
    public function __construct(private ReportStore $store, private SettingsRepository $settings) {}
    public static function row(string $label, string $status, string $detail): array { return compact('label', 'status', 'detail'); }
    public static function passed(array $checks): bool { return count($checks) > 0 && count(array_filter($checks, fn ($r) => ($r['blocking'] ?? ($r['status'] !== 'ok')) || $r['status'] === 'error')) === 0; }
    public function core(): array
    {
        $r = [self::row('PHP runtime', version_compare(PHP_VERSION, '8.2', '>=') ? 'ok' : 'error', PHP_VERSION)];
        $missing = array_filter(['bcmath','curl','gd','mbstring','pdo_mysql','openssl','sodium','xml','zip','posix'], fn ($e) => !extension_loaded($e));
        $r[] = self::row('PHP extensions', $missing ? 'error' : 'ok', $missing ? 'Missing: '.implode(', ', $missing) : 'Required runtime extensions are loaded.');
        try { DB::select('SELECT 1'); $r[] = self::row('Database', 'ok', 'Authenticated database query succeeded.'); }
        catch (\Throwable) { $r[] = self::row('Database','error','Query failed. Check database credentials and service logs.'); }
        try { if (Redis::connection()->ping() === false) throw new \RuntimeException(); $r[] = self::row('Redis','ok','Redis responds to authenticated PING.'); }
        catch (\Throwable) { $r[] = self::row('Redis','error','Redis connection failed. Check the Redis service and panel configuration.'); }
        foreach (['scheduler','queue'] as $key) {
            $at = (int) ($this->store->get($key)['at'] ?? 0);
            $fresh = $at > 0 && abs(time() - $at) <= 180;
            $async = $key !== 'queue' || !in_array(config('queue.default'), ['sync','null'], true);
            $r[] = self::row(ucfirst($key).' heartbeat', $fresh && $async ? 'ok' : 'error', $fresh && $async ? 'Background heartbeat received within 3 minutes.' : 'No recent asynchronous heartbeat. Check the Raptor scheduler and Raptor Queue Worker in Basic Administration > Settings > Cron & Queue; allow 2 minutes after starting services.');
        }
        try {
            $this->store->put('storage-check', ['at'=>time()]);
            if (!is_writable(storage_path()) || !is_writable(base_path('bootstrap/cache'))) throw new \RuntimeException();
            $r[] = self::row('Writable storage','ok','Panel cache and diagnostic report storage are writable.');
        } catch (\Throwable) { $r[] = self::row('Writable storage','error','Check www-data permissions for storage and bootstrap/cache.'); }
        $free = @disk_free_space(storage_path()); $total = @disk_total_space(storage_path());
        $r[] = self::row('Panel disk space', $free === false || !$total ? 'unknown' : ($free >= 1073741824 && $free/$total >= .1 ? 'ok':'warning'), $free === false ? 'Disk capacity is unavailable.' : round($free/1073741824,2).' GiB free on the panel filesystem. Game-node disks are separate.');
        $safe = app()->environment('production') && !config('app.debug');
        $r[] = self::row('Production settings',$safe?'ok':'error',$safe?'Production environment; debug output disabled.':'Use APP_ENV=production and APP_DEBUG=false before exposing the panel.');
        return $r;
    }
    public function expectedIp(): string { try { return (string) $this->settings->get('raptor:expected_ip', ''); } catch (\Throwable) { return ''; } }
    public function connectionSettings(): array
    {
        try { $saved = json_decode((string) $this->settings->get('raptor:connection', ''), true); }
        catch (\Throwable) { $saved = null; }
        if (is_array($saved)) return array_merge(['mode'=>'direct','ipv4'=>'','ipv6'=>'','confirmation'=>null], $saved);
        $legacy = $this->expectedIp();
        return ['mode'=>'direct','ipv4'=>filter_var($legacy,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4) ? $legacy : '', 'ipv6'=>filter_var($legacy,FILTER_VALIDATE_IP,FILTER_FLAG_IPV6) ? $legacy : '', 'confirmation'=>null];
    }
    public static function dnsStatus(array $addresses, string $expected): string
    {
        if (!filter_var($expected, FILTER_VALIDATE_IP)) return 'unknown';
        $flag = str_contains($expected, ':') ? FILTER_FLAG_IPV6 : FILTER_FLAG_IPV4;
        $family = array_filter($addresses, fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP, $flag));
        if (!$family) return 'error';
        return in_array(DnsPolicy::normalize($expected), array_map(DnsPolicy::normalize(...), $family), true) ? 'ok' : 'error';
    }
    public function address(): array
    {
        $url = (string) config('app.url');
        if (!AddressProbe::validUrl($url)) return [DnsPolicy::row('Panel HTTPS address', 'error', 'Set APP_URL to a valid HTTPS panel URL without credentials or a fragment.', true)];
        $host = trim((string) parse_url($url, PHP_URL_HOST), '[]');
        $probe = app(AddressProbe::class);
        try { $dns = $probe->resolve($host); }
        catch (\Throwable) { $dns = ['v4'=>[], 'v6'=>[], 'errors'=>[4,6]]; }
        $rows = DnsPolicy::evaluate($dns['v4'], $dns['v6'], $this->connectionSettings(), $url, $dns['errors']);
        try { $transport = $probe->https($url); }
        catch (\Throwable) { $transport = ['verified'=>false]; }
        return array_merge($rows, AddressProbe::transportRows($url, $transport));
    }
    public function nodes(): array
    {
        try { $nodes=Node::query()->orderBy('id')->limit(6)->get(); } catch (\Throwable) { return [self::row('Wings nodes','error','Could not read configured nodes from the database.')]; } $r=[];
        foreach ($nodes->take(5) as $node) {
            try {
                $response=app(DaemonConfigurationRepository::class)->setNode($node)->getHttpClient()->get('/api/system',['timeout'=>4,'connect_timeout'=>2,'verify'=>true,'allow_redirects'=>false]);
                $data=json_decode((string)$response->getBody(),true);
                $ok=$response->getStatusCode()===200 && isset($data['version']);
                $r[]=self::row('Wings: '.$node->name,$ok?'ok':'warning',$ok?'Authenticated Wings API responded. Version '.substr((string)$data['version'],0,60):'Unexpected Wings response.');
            } catch (\Throwable) { $r[]=self::row('Wings: '.$node->name,'error','Authenticated API check failed. Check Wings, node address, TLS and firewall.'); }
        }
        if ($nodes->isEmpty()) $r[]=self::row('Wings nodes','unknown','No nodes configured. Create and configure a node before completing setup.');
        if ($nodes->count()>5) $r[]=self::row('Additional nodes','unknown','Only the first five nodes were checked to bound request time. Review additional nodes separately.');
        return $r;
    }
}
