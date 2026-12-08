<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\DB;
/** Explicit draft pricing policy. Never rewrites orders or payment subscriptions. */
final class CataloguePricing
{
 public static function periods(int $monthly): array {return [1=>$monthly,3=>intdiv($monthly*270+50,100),12=>intdiv($monthly*960+50,100)];}
 public function apply(?int $actor=null,bool $monthly=false): int {
  $count=0;$currency=app(Settings::class)->get('currency');
  if($currency!=='GBP'&&$monthly)throw new \RuntimeException('Market pricing is GBP only. No prices changed.');
  $data=json_decode(file_get_contents(resource_path('raptor/egg-catalogue.json')),true,512,JSON_THROW_ON_ERROR);
  $groups=app(EggCatalogue::class);
  return DB::transaction(function()use($actor,$monthly,$currency,$data,$groups,&$count){
   foreach(DB::table('raptor_shop_products')->orderBy('id')->lockForUpdate()->get() as $p){
    $current=DB::table('raptor_shop_prices')->where('product_id',$p->id)->where('currency',$currency)->where('months',1)->first();
    if($monthly){
     $egg=\Pterodactyl\Models\Egg::find($p->egg_id);$group=$egg?$groups->group($egg->name):$p->name;
     $reference=$data['benchmarks'][$group]??null;
     // Starting package benchmarks are only a floor. Larger resource allocations scale independently.
     $amount=max($reference['amount']??0,300,(int)ceil($p->memory/1024)*150);
     $note='Pricing review 2026-12-05: '.($reference?'market starting-price floor '.Money::format($reference['amount']).' GBP/month ('.$reference['provider'].', '.$reference['url'].')':'no verified game-specific GBP benchmark; resource-based estimate').'; resource target £1.50/GB/month, £3 minimum. Monthly selling price '.Money::format($amount).' GBP. Three months 10% off; yearly 20% off. Review hardware, licences, support costs and tax. This is a suggested pricing policy, not a verified like-for-like quote.';
     DB::table('raptor_shop_products')->where('id',$p->id)->update(['import_notes'=>$note,'updated_at'=>now()]);
     $enabled=$current?(bool)$current->enabled:true;
    }else{
     if(!$current||!$current->enabled||(int)$current->amount<=0)continue;
     $amount=(int)$current->amount;$enabled=true;
    }
    foreach(self::periods($amount) as $months=>$price){
     DB::table('raptor_shop_prices')->updateOrInsert(['product_id'=>$p->id,'months'=>$months,'currency'=>$currency],['amount'=>$price,'enabled'=>$enabled,'created_at'=>now(),'updated_at'=>now()]);
    }
    $count++;
   }
   // Recalculate unit discounts from each existing unit monthly rate; never infer £/slot from a package price.
   foreach(DB::table('raptor_shop_options')->orderBy('id')->lockForUpdate()->get() as $option){$prices=json_decode($option->prices,true);if(!empty($prices[1]))DB::table('raptor_shop_options')->where('id',$option->id)->update(['prices'=>json_encode(self::periods((int)$prices[1])),'updated_at'=>now()]);}
   app(Settings::class)->audit($monthly?'catalogue.market_pricing':'catalogue.period_discounts','shop',['plans'=>$count,'quarterly_discount'=>10,'annual_discount'=>20],$actor);
   return $count;
  },3);
 }
}
