<?php

namespace Pterodactyl\Services\Raptor;

use Illuminate\Support\Facades\Cache;
use Pterodactyl\Jobs\Raptor\VerifyBackup;

/** Coordinates duplicate prevention and safe stale-job replacement for backup checks. */
final class BackupVerificationCoordinator
{
    public const LOCK_TTL = 43200;
    public const STALE_AFTER = 15000;

    public function __construct(private ReportStore $reports) {}

    public function queue(int $backupId, int $userId): bool
    {
        $reportKey = 'backup-' . $backupId;
        $lockKey = 'raptor-backup-' . $backupId;
        $guard = Cache::lock($lockKey . '-dispatch', 30);
        if (!$guard->get()) return false;

        $lock = null;
        try {
            $existing = $this->reports->get($reportKey);
            $active = in_array($existing['status'] ?? null, ['queued', 'running'], true);
            $stale = $active && (time() - (int) ($existing['at'] ?? 0)) >= self::STALE_AFTER;
            $lock = Cache::lock($lockKey, self::LOCK_TTL);

            if ($stale || !$active) {
                // Worker timeout is 14,460s; a report older than 15,000s is stale.
                // A terminal or missing report cannot represent a live verification.
                $lock->forceRelease();
                $lock = Cache::lock($lockKey, self::LOCK_TTL);
            }
            if (!$lock->get()) return false;

            // If cache state was lost, a recent report still prevents a duplicate.
            $existing = $this->reports->get($reportKey);
            $active = in_array($existing['status'] ?? null, ['queued', 'running'], true);
            if ($active && (time() - (int) ($existing['at'] ?? 0)) < self::STALE_AFTER) {
                $lock->release();
                return false;
            }

            $token = $lock->owner();
            $now = time();
            $this->reports->put($reportKey, ['status'=>'queued','at'=>$now,'queued_at'=>$now,'token'=>$token,'detail'=>'Waiting for the dedicated backup worker.']);
            try {
                VerifyBackup::dispatch($backupId, $userId, $token)
                    ->onConnection('raptor_backups')->onQueue('raptor-backups')->afterCommit();
            } catch (\Throwable $exception) {
                $this->finish($backupId, $token, ['status'=>'error','at'=>time(),'detail'=>'Could not queue the check. Check the queue and cache services.']);
                $this->release($backupId, $token);
                throw $exception;
            }
            return true;
        } finally {
            $guard->release();
        }
    }

    public function markRunning(int $backupId, string $token): bool
    {
        $report = $this->reports->get('backup-' . $backupId);
        if (($report['token'] ?? null) !== $token || ($report['status'] ?? null) !== 'queued') return false;
        $report['status'] = 'running';
        $report['at'] = $report['started_at'] = time();
        $report['detail'] = 'Backup bytes are being streamed to the verification worker.';
        $this->reports->put('backup-' . $backupId, $report);
        return true;
    }

    public function finish(int $backupId, string $token, array $result): void
    {
        $report = $this->reports->get('backup-' . $backupId);
        if (($report['token'] ?? null) !== $token) return;
        $result['token'] = $token;
        $this->reports->put('backup-' . $backupId, $result);
    }

    public function release(int $backupId, string $token): void
    {
        try { Cache::restoreLock('raptor-backup-' . $backupId, $token)->release(); }
        catch (\Throwable) { /* Lock expired or was safely replaced as stale. */ }
    }
}
