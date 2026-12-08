<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
use Illuminate\Validation\ValidationException;
final class BeamMPSetup
{
 public static function supported(int $egg): bool {
  $name=DB::table('eggs')->where('id',$egg)->value('name');
  return is_string($name)&&str_contains(strtolower(str_replace(' ','',$name)),'beammp')&&DB::table('egg_variables')->where('egg_id',$egg)->where('env_variable','AUTHKEY')->exists();
 }
 public static function plan(int $egg,array $env): array {if(self::supported($egg))$env['AUTHKEY']='';return $env;}
 public static function order(int $egg,string $encrypted,$input,int $index): string {
  if(!self::supported($egg))return $encrypted;
  $value=is_array($input)?($input['beammp_key']??null):null;
  $rules=DB::table('egg_variables')->where('egg_id',$egg)->where('env_variable','AUTHKEY')->value('rules');
  if(!is_string($value)||trim($value)===''||strlen($value)>64||preg_match('/[\x00-\x20\x7F"\\\\]/',$value)||app('validator')->make(['value'=>$value],['value'=>$rules])->fails())throw ValidationException::withMessages(['game_details'=>'Server '.($index+1).': enter a valid BeamMP authentication key from Keymaster (up to 64 characters).']);
  $env=json_decode(Crypt::decryptString($encrypted),true,512,JSON_THROW_ON_ERROR);$env['AUTHKEY']=$value;
  return Crypt::encryptString(json_encode($env,JSON_THROW_ON_ERROR));
 }
}
