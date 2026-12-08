<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
use Illuminate\Validation\ValidationException;
/** Collects per-server FiveM values; never stores a customer's key in a shared product plan. */
final class FiveMSetup
{
 public static function licenseVariable(int $egg): ?string {
  $keys=DB::table('egg_variables')->where('egg_id',$egg)->whereIn('env_variable',['FIVEM_LICENSE','CFX_LICENSE'])->pluck('env_variable')->all();
  foreach(['FIVEM_LICENSE','CFX_LICENSE'] as $key)if(in_array($key,$keys,true))return $key;
  return null;
 }
 public static function supported(int $egg): bool {return self::licenseVariable($egg)!==null;}
 public static function txAdminSupported(int $egg): bool {
  return DB::table('egg_variables')->where('egg_id',$egg)->where('env_variable','TXADMIN_ENABLE')->exists();
 }
 public static function plan(int $egg,array $env): array {
  $key=self::licenseVariable($egg);if($key!==null)$env[$key]='';
  return $env;
 }
 public static function order(int $egg,string $encrypted,$input,int $index): string {
  if(!self::supported($egg))return $encrypted;
  $licenseVariable=self::licenseVariable($egg);if($licenseVariable===null)return $encrypted;
  $vars=DB::table('egg_variables')->where('egg_id',$egg)->whereIn('env_variable',[$licenseVariable,'TXADMIN_ENABLE'])->get()->keyBy('env_variable');
  $key=$input['cfx_license']??$input['fivem_license']??null;$rules=(string)($vars[$licenseVariable]->rules??'required|string|max:33');
  if(!is_string($key)||trim($key)===''||strlen($key)>256||preg_match('/[\x00-\x20\x7F]/',$key)||app('validator')->make(['value'=>$key],['value'=>$rules])->fails())
   throw ValidationException::withMessages(['game_details'=>'Server '.($index+1).': enter a valid Cfx.re license key.']);
  $env=json_decode(Crypt::decryptString($encrypted),true,512,JSON_THROW_ON_ERROR);
  // A unique environment snapshot is created for each order item/server.
  $env[$licenseVariable]=$key;
  if(isset($vars['TXADMIN_ENABLE'])){
   $enabled=$input['txadmin_enable']??null;
   if(!in_array((string)$enabled,['0','1'],true)||app('validator')->make(['value'=>(string)$enabled],['value'=>$vars['TXADMIN_ENABLE']->rules])->fails())
    throw ValidationException::withMessages(['game_details'=>'Server '.($index+1).': choose whether to enable txAdmin.']);
   $env['TXADMIN_ENABLE']=(string)$enabled;
  }
  return Crypt::encryptString(json_encode($env,JSON_THROW_ON_ERROR));
 }
}
