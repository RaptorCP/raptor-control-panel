<?php
namespace Pterodactyl\Http\Controllers\Raptor\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Crypt};
use Illuminate\Validation\ValidationException;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\{Egg,User};
use Pterodactyl\Services\Servers\VariableValidatorService;
use Pterodactyl\Services\Raptor\Shop\{Settings,Money,UnitPricing,CataloguePricing};
final class OptionsController extends Controller
{
 public function edit(int $id) {
  $product=DB::table('raptor_shop_products')->find($id);abort_unless($product,404);
  $egg=Egg::with('variables')->findOrFail($product->egg_id);
  return view('admin.raptor-shop.options',['product'=>$product,'egg'=>$egg,'options'=>DB::table('raptor_shop_options')->where('product_id',$id)->get()->keyBy('basis'),'currency'=>app(Settings::class)->get('currency')]);
 }
 public function save(Request $r,int $id) {
  $product=DB::table('raptor_shop_products')->find($id);abort_unless($product,404);
  $d=$r->validate(['fixed_enabled'=>'required|boolean','options'=>'required|array:slots,ram','options.*'=>'array:enabled,minimum,maximum,step,slot_variable,prices','options.*.enabled'=>'required|boolean','options.*.minimum'=>'nullable|integer|min:1|max:1000','options.*.maximum'=>'nullable|integer|min:1|max:1000','options.*.step'=>'nullable|integer|min:1|max:1000','options.*.slot_variable'=>'nullable|string|max:100','options.*.prices'=>'nullable|array:1,3,12','options.*.prices.*'=>'nullable|string|max:12']);
  $egg=Egg::with('variables')->findOrFail($product->egg_id);$rows=[];
  foreach(['slots','ram'] as $basis){
   $input=$d['options'][$basis]??['enabled'=>false];$enabled=(bool)$input['enabled'];$prices=[];
   foreach([1,3,12] as $months){$value=$input['prices'][$months]??null;if($value!==null&&$value!==''){try{$prices[$months]=Money::parse($value);}catch(\InvalidArgumentException $e){throw ValidationException::withMessages(['options.'.$basis=>$e->getMessage()]);}}}
   if(isset($prices[1]))$prices=CataloguePricing::periods($prices[1]);
   if($enabled){
    if(!$prices)throw ValidationException::withMessages(['options.'.$basis=>'Enter at least one price per unit.']);
    try{foreach($prices as $price)UnitPricing::calculate($basis,(int)($input['minimum']??0),(int)($input['maximum']??0),(int)($input['step']??0),(int)($input['maximum']??0),$price);}
    catch(\InvalidArgumentException $e){throw ValidationException::withMessages(['options.'.$basis=>$e->getMessage()]);}
    if($basis==='slots'){
     $variable=$egg->variables->firstWhere('env_variable',$input['slot_variable']??'');
     if($variable&&\Pterodactyl\Services\Raptor\Shop\CustomerSteamCredentials::sensitive($variable->env_variable))throw ValidationException::withMessages(['options.slots'=>'Steam account fields cannot be used as a player limit.']);
     if(!$variable)throw ValidationException::withMessages(['options.slots'=>'Select the egg variable that controls the actual player limit.']);
     // Validate every selectable count, not only the endpoints: egg rules can use an enum.
     $env=\Pterodactyl\Services\Raptor\Shop\EnvironmentDefaults::resolve($product->egg_id,json_decode(Crypt::decryptString($product->environment),true,512,JSON_THROW_ON_ERROR));
     for($n=(int)$input['minimum'];$n<=(int)$input['maximum'];$n+=(int)$input['step']){
      $env[$variable->env_variable]=(string)$n;\Pterodactyl\Services\Raptor\Shop\CustomerSteamCredentials::validatePlan($egg->id,$env);
     }
    }
   }
   $rows[$basis]=['enabled'=>$enabled,'minimum'=>(int)($input['minimum']??1),'maximum'=>(int)($input['maximum']??1),'step'=>(int)($input['step']??1),'slot_variable'=>$basis==='slots'?($input['slot_variable']??null):null,'prices'=>json_encode($prices),'currency'=>app(Settings::class)->get('currency')];
  }
  if(!$d['fixed_enabled']&&!$rows['slots']['enabled']&&!$rows['ram']['enabled'])throw ValidationException::withMessages(['options'=>'Tick at least one ordering option.']);
  DB::transaction(function()use($id,$d,$rows,$r){
   DB::table('raptor_shop_products')->where('id',$id)->lockForUpdate()->first();
   DB::table('raptor_shop_products')->where('id',$id)->update(['fixed_enabled'=>(bool)$d['fixed_enabled'],'updated_at'=>now()]);
   foreach($rows as $basis=>$row)DB::table('raptor_shop_options')->updateOrInsert(['product_id'=>$id,'basis'=>$basis],$row+['created_at'=>now(),'updated_at'=>now()]);
   app(Settings::class)->audit('product.purchase_options',(string)$id,['fixed'=>(bool)$d['fixed_enabled'],'slots'=>$rows['slots']['enabled'],'ram'=>$rows['ram']['enabled']],$r->user()->id);
  },3);
  return back()->with('notice','Ordering options saved. Existing orders keep their purchased resources and recurring total.');
 }
}
