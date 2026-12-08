<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Servers\VariableValidatorService;
final class EnvironmentDefaults
{
 public const AUTO='__RAPTOR_GENERATE_SERVER_PASSWORD__';
 private const PASSWORDS=['RCON_PASS','RCON_PASSWORD','SERVER_RCON_PASSWORD','ADMIN_PASS','ADMIN_PASSWORD','SERVER_ADMIN_PASSWORD'];
 public static function isLocalPassword(object $v): bool {
  $key=strtoupper((string)$v->env_variable);$name=strtolower((string)($v->name??''));$rules=strtolower((string)$v->rules);
  // A field called RCON can be a toggle, port or actual password. Never infer from the key alone.
  if(preg_match('/(?:^|\|)(?:boolean|integer|numeric|in:)/',$rules))return false;
  if(preg_match('/steam|spotify|beta|token|api.?key|account|masterserver|master server/',strtolower($key).' '.$name))return false;
  if(in_array($key,self::PASSWORDS,true))return true;
  if(preg_match('/password|passwd|passwort|passwod/',$name)&&preg_match('/rcon|admin|server|telnet|vnc|web|redis|mongo|superuser|fahcontrol|group/',$name))return true;
  if($key==='PASSWORD'&&isset($v->egg_id)&&in_array(strtolower((string)DB::table('eggs')->where('id',$v->egg_id)->value('name')),['code-server','yarr'],true))return true;
  return in_array($key,['SRV_PW','SRV_PW2','SRV_PW3','SRV_PW4','SRV_PWD','PGPASSWORD','OVERRIDE_PASSWORD','WEBPANEL_PASSWORD','MONGO_USER_PASS','FAH_PASSWORD'],true);
 }
 private static function valid($value,string $rules): bool {return !app('validator')->make(['value'=>$value],['value'=>$rules])->fails();}
 public static function prepare(int $egg,array $environment): array {
  foreach(DB::table('egg_variables')->where('egg_id',$egg)->get() as $v){
   $key=$v->env_variable;$present=array_key_exists($key,$environment);$value=$environment[$key]??null;
   if($present&&$value!==null&&$value!=='')continue;
   if(self::isLocalPassword($v)&&!self::valid($value,$v->rules)){
    // A marker is stored in the plan; real credentials are created only for an order.
    self::password($v->rules,$key);$environment[$key]=self::AUTO;
   }elseif(!$present||(!self::valid($value,$v->rules)&&self::valid($v->default_value,$v->rules))){
    $environment[$key]=$v->default_value;
   }
  }
  return $environment;
 }
 public static function resolve(int $egg,array $environment): array {
  $environment=self::prepare($egg,$environment);
  foreach(DB::table('egg_variables')->where('egg_id',$egg)->get() as $v){
   if(($environment[$v->env_variable]??null)!==self::AUTO)continue;
   if(!self::isLocalPassword($v))throw ValidationException::withMessages(['environment'=>'Automatic password marker is not supported for '.$v->env_variable]);
   $environment[$v->env_variable]=self::password($v->rules,$v->env_variable);
  }
  return $environment;
 }
 private static function password(string $rules,string $key): string {
  foreach([32,30,28,24,20,18,16,12,10,8,48,64] as $length){
   $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';$candidate='';for($i=0;$i<$length;$i++)$candidate.=$alphabet[random_int(0,strlen($alphabet)-1)];
   foreach([$candidate,substr(bin2hex(random_bytes($length)),0,$length)] as $value)
    if(self::valid($value,$rules))return $value;
  }
  throw ValidationException::withMessages(['environment'=>'Cannot generate a valid secure password for '.$key.'. Review this egg\'s rules.']);
 }
 public static function snapshot(int $egg,string $encrypted): string {
  $env=self::resolve($egg,json_decode(Crypt::decryptString($encrypted),true,512,JSON_THROW_ON_ERROR));
  app(VariableValidatorService::class)->setUserLevel(User::USER_LEVEL_ADMIN)->handle($egg,$env);
  return Crypt::encryptString(json_encode($env,JSON_THROW_ON_ERROR));
 }
}
