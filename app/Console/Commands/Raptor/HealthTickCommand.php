<?php
namespace Pterodactyl\Console\Commands\Raptor;
use Illuminate\Console\Command;
use Pterodactyl\Jobs\Raptor\QueueProbe;
use Pterodactyl\Services\Raptor\ReportStore;
final class HealthTickCommand extends Command
{
    protected $signature = 'raptor:health-tick';
    protected $description = 'Record scheduler and asynchronous queue heartbeats for Raptor.';
    public function handle(ReportStore $store): int
    {
        $store->put('scheduler', ['at' => time()]);
        if (!in_array(config('queue.default'), ['sync', 'null'], true)) QueueProbe::dispatch()->onQueue('standard');
        return self::SUCCESS;
    }
}
