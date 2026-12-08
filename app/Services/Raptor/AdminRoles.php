<?php
namespace Pterodactyl\Services\Raptor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
final class AdminRoles {
 public const SECTIONS=['overview'=>'Overview','users'=>'Users (view only)','locations'=>'Locations','nodes'=>'Nodes','servers'=>'Servers','databases'=>'Database hosts','mounts'=>'Mounts','nests'=>'Habitats & eggs','branding'=>'Branding Studio','health'=>'Panel health','backup_checks'=>'Backup Checks','blueprint_report'=>'Blueprint Report','setup_wizard'=>'Setup Wizard','shop_categories'=>'Shop categories','shop_products'=>'Shop games & plans','shop_coupons'=>'Discount codes','shop_payments'=>'Payments (view only)'];
 public const VIEW_ONLY=['overview','users','health','backup_checks','blueprint_report','setup_wizard','shop_payments'];
 public function permissions($user):array {
  if(!$user||!Schema::hasTable('raptor_staff_assignments'))return [];
  $json=DB::table('raptor_staff_assignments as a')->join('raptor_staff_roles as r','r.id','=','a.role_id')->where('a.user_id',$user->id)->value('r.permissions');return $json?(json_decode($json,true)?:[]):[];
 }
 public function section(string $path):?string {
  $parts=explode('/',trim($path,'/'));if($parts[0]!=='admin')return null;
  if(count($parts)===1)return 'overview';
  if($parts[1]==='raptor'){
   if(($parts[2]??'')==='shop')return ['categories'=>'shop_categories','products'=>'shop_products','coupons'=>'shop_coupons','payments'=>'shop_payments'][$parts[3]??'']??null;
   return ['dashboard-summary'=>'overview','branding'=>'branding','health'=>'health','backups'=>'backup_checks','blueprint'=>'blueprint_report','setup'=>'setup_wizard'][$parts[2]??'']??null;
  }
  return array_key_exists($parts[1],self::SECTIONS)?$parts[1]:null;
 }
 public function allows(Request $r):bool {
  $user=$r->user();if(!$user)return false;if($user->root_admin)return true;
  $section=$this->section($r->path());if(!$section)return false;
  $read=in_array($r->method(),['GET','HEAD'],true);
  if(!$read&&in_array($section,self::VIEW_ONLY,true))return false;
  $p=$this->permissions($user);return in_array($section.':'.($read?'view':'manage'),$p,true);
 }
}
