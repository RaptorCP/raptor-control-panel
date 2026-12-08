<?php
namespace Pterodactyl\Jobs\Raptor;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Backups\DownloadLinkService;
use Pterodactyl\Services\Raptor\ReportStore;
use Pterodactyl\Services\Raptor\BackupIntegrityService;
use Pterodactyl\Services\Raptor\BackupVerificationCoordinator;
final class VerifyBackup implements ShouldQueue
{
    use Dispatchable, Queueable;
    public $tries=1;
    public $timeout=14460;
    public function __construct(public int $backupId, public int $userId, public string $token) {}
    public function handle(ReportStore $store, DownloadLinkService $links, BackupIntegrityService $verify, BackupVerificationCoordinator $coordinator): void
    {
        if (!$coordinator->markRunning($this->backupId,$this->token)) return;
        $stream=null;
        try {
            $backup=Backup::with('server.node')->findOrFail($this->backupId);$user=User::findOrFail($this->userId);
            if (!$user->root_admin || !$backup->is_successful || !$backup->completed_at || !$backup->server || $backup->bytes<1 || $backup->bytes>BackupIntegrityService::MAX_BYTES) throw new \RuntimeException();
            $url=$links->handle($backup,$user);
            $response=(new \GuzzleHttp\Client())->get($url,['stream'=>true,'timeout'=>14400,'read_timeout'=>60,'connect_timeout'=>15,'allow_redirects'=>false,'verify'=>true,'decode_content'=>false]);
            if ($response->getStatusCode()!==200) throw new \RuntimeException();
            $stream=$response->getBody();
            try { $result=$verify->verify($stream,(string)$backup->checksum,(int)$backup->bytes); }
            catch (\Pterodactyl\Services\Raptor\VerificationException $e) { $result=['status'=>'error','detail'=>$e->getMessage(),'at'=>time()]; }
            $result['checksum']=$backup->checksum;$coordinator->finish($this->backupId,$this->token,$result);
        } catch (\Throwable) { $coordinator->finish($this->backupId,$this->token,['status'=>'error','detail'=>'Verification could not finish. Check backup availability, Wings/storage connectivity and worker logs.','at'=>time()]); }
        finally { if ($stream) $stream->close(); $coordinator->release($this->backupId,$this->token); }
    }
    public function failed(?\Throwable $exception): void
    {
        $coordinator=app(BackupVerificationCoordinator::class);
        $coordinator->finish($this->backupId,$this->token,['status'=>'error','detail'=>'Worker stopped before verification completed.','at'=>time()]);
        $coordinator->release($this->backupId,$this->token);
    }
}
