<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
use Illuminate\Support\Str;
use Pterodactyl\Models\Egg;
final class EggCatalogue
{
 private array $data;
 public function __construct(){ $this->data=json_decode(file_get_contents(resource_path('raptor/egg-catalogue.json')),true,512,JSON_THROW_ON_ERROR); }
 public function group(string $name): string {return $this->data['aliases'][strtolower($name)]??$name;}
 public function preview(): array {
  $existing=DB::table('raptor_shop_products')->pluck('egg_id')->all();$rows=[];
  foreach(Egg::orderBy('name')->orderBy('id')->get() as $egg){$group=$this->group($egg->name);$rows[]=['egg'=>$egg,'group'=>$group,'exists'=>in_array($egg->id,$existing),'benchmark'=>$this->data['benchmarks'][$group]??null];}
  return $rows;
 }
 public function import(?int $actor): int {
  // Lock egg rows in a stable order, making concurrent scans idempotent.
  return DB::transaction(function()use($actor){
   $count=0;$categories=DB::table('raptor_shop_categories')->orderBy('id')->get();
   foreach(Egg::with('variables')->orderBy('id')->lockForUpdate()->get() as $egg){
    if(DB::table('raptor_shop_products')->where('egg_id',$egg->id)->exists())continue;
    $group=mb_substr($this->group($egg->name),0,120);
    $category=$categories->first(fn($c)=>$this->categoryKey($c->name)===$this->categoryKey($group));
    if(!$category){
     $cid=DB::table('raptor_shop_categories')->insertGetId(['image_path'=>$this->data['artwork'][$group]['image_path']??'/raptor/emblem.png','name'=>$group,'slug'=>$this->slug('raptor_shop_categories',$group),'visible'=>false,'sort_order'=>9999,'created_at'=>now(),'updated_at'=>now()]);
     $category=DB::table('raptor_shop_categories')->find($cid);$categories->push($category);
    }
    $images=array_values($egg->docker_images??[]);$env=$egg->variables->pluck('default_value','env_variable')->all();
    $reference=$this->data['benchmarks'][$group]??null;
    $notes='Imported hidden. Configure eligible nodes, resources, credentials, licences and pricing; then save the plan to complete setup. ARM64 and Windows/Wine eggs require a compatible node. ';
    $notes.=$reference?'Market reference: '.$reference['provider'].' from '.Money::format($reference['amount']).' GBP/month, checked '.$reference['checked'].'. Monthly price copied as a draft package price; 3-month total has 10% off and yearly total 20% off. Review resources, tax and terms before selling. This is not a slot/GB rate. Source: '.$reference['url']:'No verified game-specific GBP price in the bundled research. A £3/month placeholder-resource estimate is used, with 10% quarterly and 20% yearly discounts. Review resources and selling price before publishing.';
    $pid=DB::table('raptor_shop_products')->insertGetId(['image_path'=>$category->image_path??'/raptor/emblem.png','category_id'=>$category->id,'egg_id'=>$egg->id,'name'=>mb_substr($egg->name,0,120),'slug'=>$this->slug('raptor_shop_products',$egg->name.'-egg-'.$egg->id),'description'=>null,'visible'=>false,'fixed_enabled'=>true,'setup_required'=>true,'import_notes'=>$notes,'docker_image'=>$images[0]??'','startup'=>$egg->startup??'','environment'=>Crypt::encryptString(json_encode($env,JSON_THROW_ON_ERROR)),'memory'=>1024,'swap'=>0,'disk'=>10240,'cpu'=>100,'io'=>500,'database_limit'=>0,'backup_limit'=>0,'allocation_limit'=>1,'sort_order'=>9999,'created_at'=>now(),'updated_at'=>now()]);
    if(app(Settings::class)->get('currency')==='GBP'){
     foreach(CataloguePricing::periods(max($reference['amount']??0,300)) as $months=>$amount){
      DB::table('raptor_shop_prices')->insert(['product_id'=>$pid,'months'=>$months,'currency'=>'GBP','amount'=>$amount,'enabled'=>true,'created_at'=>now(),'updated_at'=>now()]);
     }
    }
    $count++;
   }
   app(Settings::class)->audit('catalogue.eggs_imported','shop',['new_hidden_plans'=>$count],$actor);
   return $count;
  },3);
 }
 private function categoryKey(string $name): string {return preg_replace('/\s+(?:servers?|hosting)$/i','',strtolower(trim($name)));}
 private function slug(string $table,string $name): string {
  $base=substr(Str::slug($name)?:'game',0,100);$slug=$base;$n=1;
  while(DB::table($table)->where('slug',$slug)->exists())$slug=$base.'-'.++$n;
  return $slug;
 }
}
