<?php
namespace Pterodactyl\Jobs\Raptor;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Pterodactyl\Services\Raptor\ReportStore;
final class QueueProbe implements ShouldQueue
{
    use Dispatchable, Queueable;
    public $tries = 1;
    public $timeout = 10;
    public function handle(ReportStore $store): void { $store->put('queue', ['at' => time()]); }
}
