<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Servers\VariableValidatorService;
final class CustomerSteamCredentials
{
 public const KEYS=['STEAM_USER','STEAM_USERNAME','STEAM_PASS','STEAM_PASSWORD','STEAM_AUTH','STEAM_AUTH_CODE','AUTHKEY'];
 public static function sensitive(string $key): bool { return in_array(strtoupper($key),self::KEYS,true); }
 // Only eggs explicitly requiring an account password get customer checkout fields.
 public static function fields(int $egg): array {
  $vars=DB::table('egg_variables')->where('egg_id',$egg)->get()->keyBy('env_variable');
  $user=$vars->get('STEAM_USER')??$vars->get('STEAM_USERNAME');
  $pass=$vars->get('STEAM_PASS')??$vars->get('STEAM_PASSWORD');
  if(!$user||!$pass||!in_array('required',explode('|',$pass->rules),true))return [];
  $fields=['username'=>$user,'password'=>$pass];
  $auth=$vars->get('STEAM_AUTH')??$vars->get('STEAM_AUTH_CODE');
  if($auth)$fields['code']=$auth;
  return $fields;
 }
 public static function plan(int $egg,array $env): array {
  foreach(self::fields($egg) as $v)$env[$v->env_variable]='';
  return FiveMSetup::plan($egg,BeamMPSetup::plan($egg,AstroneerSetup::plan($egg,$env)));
 }
 public static function validatePlan(int $egg,array $env): void {
  $deferred=array_merge(array_map(fn($v)=>$v->env_variable,self::fields($egg)),AstroneerSetup::deferred($egg),BeamMPSetup::supported($egg)?['AUTHKEY']:[],array_filter([FiveMSetup::licenseVariable($egg)]));
  if(AstroneerSetup::supported($egg))$env=AstroneerSetup::plan($egg,$env);
  foreach(DB::table('egg_variables')->where('egg_id',$egg)->get() as $v){
   if(in_array($v->env_variable,$deferred,true))continue;
   if(app('validator')->make(['value'=>$env[$v->env_variable]??null],['value'=>$v->rules])->fails())
    throw ValidationException::withMessages(['environment'=>'Review the '.$v->name.' setting for this plan.']);
  }
 }
 public static function snapshot(int $egg,string $encrypted,$input,int $index): string {
  $fields=self::fields($egg);
  if(!$fields)return EnvironmentDefaults::snapshot($egg,$encrypted);
  if(!is_array($input))self::fail($index,'Enter the Steam details for this server.');
  $env=self::plan($egg,json_decode(Crypt::decryptString($encrypted),true,512,JSON_THROW_ON_ERROR));
  foreach($fields as $name=>$v){
   $value=$input[$name]??'';
   $required=$name!=='code'||in_array('required',explode('|',$v->rules),true);
   if(!is_string($value)||strlen($value)>256||preg_match('/[\x00-\x1F\x7F]/',$value)||str_starts_with($value,'+')||($required&&trim($value)===''))self::fail($index,'Enter a valid Steam '.$name.'.');
   if(app('validator')->make(['value'=>$value===''?null:$value],['value'=>$v->rules])->fails())self::fail($index,'The Steam '.$name.' does not meet this game’s requirements.');
   $env[$v->env_variable]=$value;
  }
  $env=EnvironmentDefaults::resolve($egg,$env);
  // Full egg validation still applies when creating a real server.
  try{app(VariableValidatorService::class)->setUserLevel(User::USER_LEVEL_ADMIN)->handle($egg,$env);}
  catch(ValidationException){self::fail($index,'Server settings need administrator review.');}
  return Crypt::encryptString(json_encode($env,JSON_THROW_ON_ERROR));
 }
 private static function fail(int $index,string $message): never {
  throw ValidationException::withMessages(['steam_credentials'=>'Server '.($index+1).': '.$message]);
 }
}
