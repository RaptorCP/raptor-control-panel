<?php
namespace Pterodactyl\Console\Commands\Raptor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Pterodactyl\Services\Raptor\Shop\Orders;
final class ShopMaintenance extends Command
{
    protected $signature='raptor:shop:maintain';
    protected $description='Reconcile hosting subscriptions, provision paid orders and process overdue services';
    public function handle(Orders $orders): int
    {if(!Schema::hasTable('raptor_shop_orders'))return 0;$orders->maintain();$this->info('Raptor Shop maintenance completed.');return 0;}
}
