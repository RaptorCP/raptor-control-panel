<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\{Egg,User};
use Pterodactyl\Services\Servers\VariableValidatorService;
final class PurchaseOptions
{
 public function quote(array $entry,string $currency,bool $lock): array
 {
  $query=DB::table('raptor_shop_options')->where('id',$entry['option_id'])->where('enabled',true)->where('currency',$currency);
  $option=($lock?$query->lockForUpdate():$query)->first();
  if(!$option) $this->fail('This purchase option is no longer available.');
  $q=DB::table('raptor_shop_products')->where('id',$option->product_id)->where('visible',true)->where('setup_required',false);
  $product=($lock?$q->lockForUpdate():$q)->first();
  if(!$product)$this->fail('This plan is unavailable or awaiting setup.');
  $months=filter_var($entry['months']??null,FILTER_VALIDATE_INT);
  $prices=json_decode($option->prices,true,512,JSON_THROW_ON_ERROR);
  if(!in_array($months,[1,3,12],true)||!isset($prices[$months]))$this->fail('Choose an available billing period.');
  try{$calculated=UnitPricing::calculate($option->basis,(int)$option->minimum,(int)$option->maximum,(int)$option->step,$entry['units']??null,(int)$prices[$months]);}
  catch(\InvalidArgumentException $e){$this->fail($e->getMessage());}
  $product->purchase_basis=$option->basis;$product->purchased_units=$calculated['units'];$product->unit_price=(int)$prices[$months];
  if($option->basis==='ram')$product->memory=$calculated['memory'];
  else {
   $env=EnvironmentDefaults::resolve($product->egg_id,json_decode(Crypt::decryptString($product->environment),true,512,JSON_THROW_ON_ERROR));
   $variable=Egg::findOrFail($product->egg_id)->variables()->where('env_variable',$option->slot_variable)->first();
   if($variable&&CustomerSteamCredentials::sensitive($variable->env_variable))$this->fail('Steam account fields cannot be used as a player limit.');
   if(!$variable)$this->fail('The player-limit setting needs administrator review.');
   $env[$option->slot_variable]=(string)$calculated['units'];
   CustomerSteamCredentials::validatePlan($product->egg_id,$env);
   $product->environment=Crypt::encryptString(json_encode($env,JSON_THROW_ON_ERROR));
   $product->slot_variable=$option->slot_variable;
  }
  return ['product'=>$product,'price'=>(object)['amount'=>$calculated['amount'],'months'=>$months,'currency'=>$currency]];
 }
 private function fail(string $message): never {throw ValidationException::withMessages(['shop'=>$message]);}
}
