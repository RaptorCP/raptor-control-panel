<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
final class PackageReadiness
{
 public static function slotKey(int $egg): ?string {
  $e=DB::table('eggs')->find($egg);if(!$e)return null;
  $consumed=($e->startup??'').' '.($e->config_files??'').' '.($e->script_install??'');
  foreach(DB::table('egg_variables')->where('egg_id',$egg)->get() as $v){
   if(!in_array(strtoupper($v->env_variable),['MAX_PLAYERS','MAXPLAYERS','MAX_CLIENTS','MAX_CLIENT','MAX_SLOTS','SLOTS','MAX_CON'],true))continue;
   if(str_contains($consumed,$v->env_variable))return $v->env_variable;
  }return null;
 }
 public static function snapshot(array $p): array {
  if(!empty($p['purchase_basis']))return $p;
  if(preg_match('/\b(\d+)\s*(?:slots?|players?)\b/i',$p['name'],$m)){
   $key=self::slotKey((int)$p['egg_id']);
   if(!$key)throw new \RuntimeException('Package player limit needs review.');
   $env=json_decode(Crypt::decryptString($p['environment']),true,512,JSON_THROW_ON_ERROR);
   if((string)($env[$key]??'')!==(string)(int)$m[1])throw new \RuntimeException('Package player limit does not match its environment.');
   $p['purchase_basis']='slots';$p['slot_variable']=$key;$p['purchased_units']=(int)$m[1];
  }return $p;
 }
 public static function price(int $monthly,int $months): int {
  if($monthly<0)throw new \InvalidArgumentException('Negative monthly price.');
  return match($months){1=>$monthly,3=>intdiv($monthly*27+5,10),12=>intdiv($monthly*96+5,10),default=>throw new \InvalidArgumentException('Unsupported billing period.')};
 }
}
