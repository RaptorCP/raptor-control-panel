<?php
namespace Pterodactyl\Http\Controllers\Admin;
use Illuminate\Http\Request;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Raptor\HealthService;
use Pterodactyl\Services\Raptor\ReportStore;
use Pterodactyl\Services\Raptor\BlueprintReportService;
use Pterodactyl\Services\Raptor\BackupIntegrityService;
use Pterodactyl\Jobs\Raptor\QueueProbe;
use Pterodactyl\Services\Raptor\BackupVerificationCoordinator;
use Pterodactyl\Repositories\Eloquent\SettingsRepository;
final class RaptorController extends Controller
{
    public function __construct(private HealthService $health, private ReportStore $reports) {}
    public function health()
    {
        return view('admin.raptor.health',['checks'=>array_merge($this->health->core(),$this->health->address(),$this->health->nodes())]);
    }
    public function probe()
    {
        if (in_array(config('queue.default'),['sync','null'],true)) return back()->with('raptor_notice','Select an asynchronous queue driver before testing pteroq.');
        try { QueueProbe::dispatch()->onQueue('standard');$notice='Probe queued. Refresh after a few seconds to check the heartbeat.'; }
        catch (\Throwable) { $notice='Could not dispatch the probe. Check Redis and queue settings.'; }
        return back()->with('raptor_notice',$notice);
    }
    public function blueprint(BlueprintReportService $service) { return view('admin.raptor.blueprint',$service->report()); }
    public function backups()
    {
        $backups=Backup::with('server')->latest()->get();$results=[];$drills=[];
        foreach ($backups as $backup) {
            $result=$this->reports->get('backup-'.$backup->id);
            
            if (isset($result['checksum']) && $result['checksum']!==$backup->checksum) $result=['status'=>'warning','detail'=>'Backup checksum changed; run verification again.'];
            $results[$backup->id]=$result;$drills[$backup->id]=$this->reports->get('drill-'.$backup->id);
        }
        return view('admin.raptor.backups',compact('backups','results','drills'));
    }
    public function verify(Request $request, int $backup)
    {
        $item=Backup::findOrFail($backup);
        if (!$item->is_successful || !$item->completed_at || $item->bytes<1 || $item->bytes>BackupIntegrityService::MAX_BYTES) return back()->with('raptor_notice','Select a completed successful backup with a valid recorded size.');
        if (in_array(config('queue.default'),['sync','null'],true)) return back()->with('raptor_notice','Enable the asynchronous queue worker before verifying backups.');
        try {
            $queued=app(BackupVerificationCoordinator::class)->queue($backup,(int)$request->user()->id);
            $notice=$queued?'Integrity check queued. Refresh this page shortly.':'A check is already queued or running. A stale check can be safely queued again.';
        } catch (\Throwable) { $this->reports->put('backup-'.$backup,['status'=>'error','at'=>time(),'detail'=>'Could not queue the check.']);$notice='Could not queue the check. Check the queue and cache services.'; }
        return back()->with('raptor_notice',$notice);
    }
    public function drill(Request $request, int $backup)
    {
        $item=Backup::findOrFail($backup);
        $data=$request->validate(['target_server'=>['required','integer','exists:servers,id'],'notes'=>['required','string','min:12','max:1000'],'confirmed'=>['accepted']]);
        if (!$item->is_successful || !$item->completed_at || (int)$data['target_server']===(int)$item->server_id) return back()->with('raptor_notice','Record a completed restore test on a different test server.');
        $target=Server::findOrFail($data['target_server']);
        $this->reports->put('drill-'.$backup,['at'=>time(),'by'=>$request->user()->username,'target'=>$target->name,'target_id'=>$target->id,'notes'=>$data['notes'],'checksum'=>$item->checksum]);
        return back()->with('raptor_notice','Manual restore-test attestation recorded. This does not perform or automatically verify a restore.');
    }
    public function setup(Request $request)
    {
        $core=$this->health->core();$address=$this->health->address();
        $maximum=HealthService::passed($core)?(HealthService::passed($address)?3:2):1;
        $step=max(1,min($maximum,(int)$request->query('step',1)));
        $checks=$step===1?$core:($step===2?$address:$this->health->nodes());
        return view('admin.raptor.setup',['step'=>$step,'maximum'=>$maximum,'checks'=>$checks,'passed'=>HealthService::passed($checks),'expectedIp'=>$this->health->expectedIp(),'connection'=>$this->health->connectionSettings()]);
    }
    public function saveAddress(Request $request, SettingsRepository $settings)
    {
        // Explicit root-admin check in addition to the route group's existing middleware.
        abort_unless($request->user()?->root_admin, 403);
        $data = $request->validate([
            'mode'=>['required', 'in:direct,cloudflare,reverse_proxy'],
            'expected_ipv4'=>['nullable', 'ipv4', 'required_without:expected_ipv6'],
            'expected_ipv6'=>['nullable', 'ipv6', 'required_without:expected_ipv4'],
            'proxy_confirmed'=>['required_unless:mode,direct', 'accepted_if:mode,cloudflare,reverse_proxy'],
        ]);
        $connection = ['mode'=>$data['mode'], 'ipv4'=>\Pterodactyl\Services\Raptor\DnsPolicy::normalize($data['expected_ipv4'] ?? ''), 'ipv6'=>\Pterodactyl\Services\Raptor\DnsPolicy::normalize($data['expected_ipv6'] ?? ''), 'confirmation'=>null];
        if ($data['mode'] !== 'direct') {
            $connection['confirmation'] = [
                'url'=>(string) config('app.url'), 'mode'=>$connection['mode'],
                'ipv4'=>$connection['ipv4'], 'ipv6'=>$connection['ipv6'],
                'admin_id'=>(int) $request->user()->id, 'at'=>time(),
            ];
        }
        $settings->set('raptor:connection', json_encode($connection, JSON_THROW_ON_ERROR));
        return redirect()->route('admin.raptor.setup',['step'=>2])->with('raptor_notice','Connection settings saved. DNS, HTTPS and certificate checks are rerun; confirmation never bypasses a failed HTTPS or certificate check.');
    }
}
