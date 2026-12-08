<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\{Allocation,User};
use Pterodactyl\Services\Servers\VariableValidatorService;
final class AstroneerSetup
{
 public const AUTO='__RAPTOR_ALLOCATION_PUBLIC_IPV4__';
 public static function supported(int $egg): bool {
  $v=DB::table('egg_variables')->where('egg_id',$egg)->pluck('default_value','env_variable')->all();
  return ($v['SRCDS_APPID']??null)==='728470'&&array_key_exists('PUBLIC_IP',$v)&&array_key_exists('OWNER_NAME',$v)&&array_key_exists('OWNER_GUID',$v);
 }
 private static function publicIp($value): bool {
  if(!is_string($value))return false;
  return filter_var($value,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)!==false
   && !str_starts_with($value,'0.') && (int)explode('.',$value)[0]<224
   && !(preg_match('/^100\.(\d+)\./',$value,$m)&&((int)$m[1]>=64&&(int)$m[1]<=127));
 }
 public static function plan(int $egg,array $env): array {
  if(!self::supported($egg))return $env;
  $env['OWNER_NAME']='';$env['OWNER_GUID']='';
  if(trim((string)($env['PUBLIC_IP']??''))==='')$env['PUBLIC_IP']=self::AUTO;
  if($env['PUBLIC_IP']!==self::AUTO&&!self::publicIp($env['PUBLIC_IP']))self::fail('Set a valid public IPv4 address, or leave PUBLIC_IP blank for automatic allocation selection.');
  return $env;
 }
 public static function deferred(int $egg): array {return self::supported($egg)?['OWNER_NAME','OWNER_GUID']:[];}
 public static function order(int $egg,string $encrypted,$input,int $index): string {
  if(!self::supported($egg))return $encrypted;
  if(!is_array($input))self::fail('Server '.($index+1).': enter the Astroneer owner details.');
  $name=$input['owner_name']??null;$guid=$input['owner_guid']??null;
  if(!is_string($name)||trim($name)===''||mb_strlen($name)>64||preg_match('/[\x00-\x1F\x7F"\\\\]/u',$name))self::fail('Server '.($index+1).': enter an owner name of up to 64 characters, without quotes, backslashes or line breaks.');
  if(!is_string($guid)||!preg_match('/^[0-9]{17}$/D',$guid))self::fail('Server '.($index+1).': enter the owner’s 17-digit SteamID64.');
  $env=self::plan($egg,json_decode(Crypt::decryptString($encrypted),true,512,JSON_THROW_ON_ERROR));
  $env['OWNER_NAME']=$name;$env['OWNER_GUID']=$guid;
  return Crypt::encryptString(json_encode($env,JSON_THROW_ON_ERROR));
 }
 private static function address(array $env,object $a): ?string {
  $ip=$env['PUBLIC_IP']??'';
  if($ip!==self::AUTO&&self::publicIp($ip))return $ip;
  // Allocation aliases are display labels unless they contain a literal public IPv4.
  foreach([$a->ip_alias??null,$a->ip??null] as $candidate)if(self::publicIp($candidate))return $candidate;
  return null;
 }
 public static function allocation(int $egg,string $encrypted,int $node,bool $lock=false): ?Allocation {
  $query=Allocation::where('node_id',$node)->whereNull('server_id')->orderBy('id');
  if($lock)$query->lockForUpdate();
  if(!self::supported($egg))return $query->first();
  $env=json_decode(Crypt::decryptString($encrypted),true,512,JSON_THROW_ON_ERROR);
  foreach($query->get() as $a)if(self::address($env,$a)!==null)return $a;
  return null;
 }
 public static function resolve(int $egg,array $env,object $allocation): array {
  if(!self::supported($egg))return $env;
  $ip=self::address($env,$allocation);
  if($ip===null)self::fail('Astroneer needs a public IPv4 allocation, a public IPv4 allocation alias, or an explicit PUBLIC_IP override.');
  $env['PUBLIC_IP']=$ip;
  app(VariableValidatorService::class)->setUserLevel(User::USER_LEVEL_ADMIN)->handle($egg,$env);
  return $env;
 }
 private static function fail(string $message): never {throw ValidationException::withMessages(['game_details'=>$message]);}
}
