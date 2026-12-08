<?php
namespace Pterodactyl\Console\Commands\Raptor;
use Illuminate\Console\Command;
use Pterodactyl\Services\Raptor\Shop\{EggCatalogue,CataloguePricing};
final class ShopCatalogue extends Command
{
 protected $signature='raptor:shop:catalogue {--import : Import missing eggs hidden} {--market-prices : Apply GBP market floors and resource estimates to all plans} {--discount-periods : Keep monthly prices and recalculate longer periods}';
 protected $description='Import installed eggs and apply reviewed catalogue pricing; existing orders remain unchanged';
 public function handle(EggCatalogue $catalogue,CataloguePricing $pricing): int {
  if($this->option('import'))$this->info('Imported hidden plans: '.$catalogue->import(null));
  if($this->option('market-prices')||$this->option('discount-periods'))$this->info('Plans repriced: '.$pricing->apply(null,(bool)$this->option('market-prices')));
  if(!$this->option('import')&&!$this->option('market-prices')&&!$this->option('discount-periods'))$this->info('Installed eggs: '.count($catalogue->preview()).'. No changes; specify an action.');
  return 0;
 }
}
