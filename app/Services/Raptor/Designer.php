<?php
namespace Pterodactyl\Services\Raptor;
use Illuminate\Http\Request;
use Pterodactyl\Repositories\Eloquent\SettingsRepository;
final class Designer {
 public const DEFAULTS=['brand_header_color'=>'#ffac57','brand_slogan_color'=>'#aaaaaa','menu_background'=>'#172135','menu_text'=>'#dce3f4','menu_active'=>'#493020','menu_opacity'=>100,'brand_header'=>'RAPTOR','brand_slogan'=>'POWER. PERFORMANCE. CONTROL.','accent'=>'#ff8a24','secondary'=>'#ffac57','background'=>'#090909','surface'=>'#191919','text'=>'#f4f4f4','muted'=>'#aaaaaa','sidebar'=>'#101010','border'=>'#383838','radius'=>12,'width'=>230,'density'=>'comfortable','pattern'=>'none','banner_visible'=>true,'announcement'=>'','shop_button_label'=>'Raptor Shop','link_label'=>'','link_url'=>'','background_image'=>''];
 public function profiles():array {
  $saved=json_decode(app(SettingsRepository::class)->get('raptor:designer','{}'),true)?:[];
  $legacy=json_decode(app(SettingsRepository::class)->get('raptor:branding','{}'),true)?:[];
  $defaults=self::DEFAULTS+['logo'=>$legacy['logo']??'/raptor/emblem.png','banner'=>$legacy['banner']??'/raptor/control-panel-banner.webp','footer'=>$legacy['footer']??'https://www.raptorcp.dev/'];
  foreach(['admin','client','shop','login'] as $scope){
   // New scopes start from the previous client appearance, then save independently.
   $values=$saved[$scope]??(in_array($scope,['shop','login'],true)?($saved['client']??[]):[]);
   $out[$scope]=array_intersect_key($values,$defaults)+$defaults;
  }
  $shopName=trim((string)($saved['_shop_button_label']??$saved['client']['shop_button_label']??$saved['login']['shop_button_label']??'Raptor Shop'))?:'Raptor Shop';
  foreach($out as &$appearance)$appearance['shop_button_label']=$shopName;unset($appearance);
  return $out;
 }
 public function scope(Request $r): string {
  if($r->is('admin','admin/*'))return 'admin';
  if($r->is('shop','shop/*'))return 'shop';
  if($r->is('auth','auth/*'))return 'login';
  return 'client';
 }
 public function save(Request $r){
  $rules=['menu_opacity'=>'sometimes|integer|min:0|max:100','brand_header'=>'nullable|string|max:60','brand_slogan'=>'nullable|string|max:160','scope'=>'required|in:admin,client,shop,login','radius'=>'required|integer|min:0|max:28','width'=>'required|integer|min:210|max:300','density'=>'required|in:comfortable,compact','pattern'=>'required|in:none,dots,grid','banner_visible'=>'required|boolean','announcement'=>'nullable|string','shop_button_label'=>'nullable|string|max:40','link_label'=>'nullable|string|max:40','link_url'=>'nullable|url:https|max:500','footer'=>'required|url:https|max:500'];
  foreach(['accent','secondary','background','surface','text','muted','sidebar','border'] as $key)$rules[$key]=['required','regex:/^#[0-9a-fA-F]{6}$/'];
  foreach(['logo','banner','background_image'] as $key){$rules[$key]=['nullable','image','mimes:png,jpg,jpeg,webp','max:4096','dimensions:max_width=4096,max_height=4096'];$rules['reset_'.$key]='nullable|boolean';}
  foreach(['brand_header_color','brand_slogan_color','menu_background','menu_text','menu_active'] as $key)$rules[$key]=['sometimes','regex:/^#[0-9a-fA-F]{6}$/'];
  $d=$r->validate($rules);foreach(['footer','link_url'] as $key){$u=parse_url($d[$key]??'');abort_if(isset($u['user'])||isset($u['pass']),422,'URLs cannot contain credentials.');}
  $profiles=$this->profiles();$scope=$d['scope'];$profile=$profiles[$scope];
  foreach(array_keys($rules) as $key)if(array_key_exists($key,$profile)&&!in_array($key,['logo','banner','background_image']))$profile[$key]=$d[$key]??'';
  $profile['brand_header']=trim((string)($d['brand_header']??$profiles[$scope]['brand_header']))?:'RAPTOR';
  $profile['brand_slogan']=$r->exists('brand_slogan')?trim((string)($d['brand_slogan']??'')):$profiles[$scope]['brand_slogan'];
  foreach(['brand_header_color','brand_slogan_color','menu_background','menu_text','menu_active','menu_opacity'] as $key)$profile[$key]=$d[$key]??$profiles[$scope][$key];
  $profile['banner_visible']=$r->boolean('banner_visible');
  foreach(['logo'=>'/raptor/emblem.png','banner'=>'/raptor/control-panel-banner.webp','background_image'=>''] as $key=>$default){
   if($r->boolean('reset_'.$key))$profile[$key]=$default;
   if($r->hasFile($key)){
    $im=imagecreatefromstring(file_get_contents($r->file($key)->getRealPath()));abort_unless($im,422,'Image could not be decoded.');
    $dir=public_path('raptor/uploads');if(!is_dir($dir))mkdir($dir,0755,true);
    $name=bin2hex(random_bytes(16)).'.png';imagesavealpha($im,true);$ok=imagepng($im,$dir.'/'.$name);imagedestroy($im);abort_unless($ok,422,'Image could not be saved.');chmod($dir.'/'.$name,0644);$profile[$key]='/raptor/uploads/'.$name;
   }
  }
  $profiles[$scope]=$profile;
  $shopName=trim((string)($d['shop_button_label']??$profile['shop_button_label']??'Raptor Shop'))?:'Raptor Shop';
  foreach($profiles as &$appearance)$appearance['shop_button_label']=$shopName;unset($appearance);
  $profiles['_shop_button_label']=$shopName;
  app(SettingsRepository::class)->set('raptor:designer',json_encode($profiles,JSON_THROW_ON_ERROR));
  return redirect('/admin/raptor/branding?scope='.$scope)->with('raptor_notice',ucfirst($scope).' appearance saved. Refresh other open tabs to apply it.');
 }
}
