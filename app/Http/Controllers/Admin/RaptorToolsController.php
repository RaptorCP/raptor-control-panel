<?php
namespace Pterodactyl\Http\Controllers\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Raptor\Branding;
use Pterodactyl\Services\Raptor\NodeStorage;
use Pterodactyl\Extensions\Backups\BackupManager;
use Pterodactyl\Repositories\Eloquent\SettingsRepository;
final class RaptorToolsController extends Controller {
 public function branding(Branding $branding) {return view('admin.raptor.branding',['brand'=>$branding->get()]);}
 public function saveBranding(Request $r, Branding $branding, SettingsRepository $settings) {
  if ($r->input('designer')==='1') return app(\Pterodactyl\Services\Raptor\Designer::class)->save($r);
  $d=$r->validate(['secondary'=>['required','regex:/^#[0-9a-fA-F]{6}$/'],'accent'=>['required','regex:/^#[0-9a-fA-F]{6}$/'],'footer'=>['required','url:https','max:500'],'logo'=>['nullable','image','mimes:png,jpg,jpeg,webp','max:2048','dimensions:max_width=2048,max_height=2048'],'reset_logo'=>['nullable','boolean'],'banner'=>['nullable','image','mimes:png,jpg,jpeg,webp','max:4096','dimensions:max_width=4096,max_height=2048'],'reset_banner'=>['nullable','boolean']]);
  $url=parse_url($d['footer']);abort_if(isset($url['user'])||isset($url['pass']),422,'Footer URLs cannot include credentials.');
  $brand=$branding->get();$brand['accent']=$d['accent'];$brand['secondary']=$d['secondary'];$brand['footer']=$d['footer'];
  if ($r->boolean('reset_logo')) $brand['logo']='/raptor/emblem.png';
  if ($r->hasFile('logo')) {
   $image=imagecreatefromstring(file_get_contents($r->file('logo')->getRealPath()));abort_unless($image,422,'Cannot decode logo.');
   $dir=public_path('raptor/uploads');if (!is_dir($dir)) mkdir($dir,0755,true);
   $name=bin2hex(random_bytes(16)).'.png';imagesavealpha($image,true);$saved=imagepng($image,$dir.'/'.$name);imagedestroy($image);abort_unless($saved,422,'Could not save logo. Check disk space and upload directory permissions.');chmod($dir.'/'.$name,0644);$brand['logo']='/raptor/uploads/'.$name;
  }
  if ($r->boolean('reset_banner')) $brand['banner']='/raptor/control-panel-banner.webp';
  if ($r->hasFile('banner')) {
   $image=imagecreatefromstring(file_get_contents($r->file('banner')->getRealPath()));abort_unless($image,422,'Cannot decode banner.');
   $dir=public_path('raptor/uploads');if(!is_dir($dir))mkdir($dir,0755,true);
   $name=bin2hex(random_bytes(16)).'.webp';$saved=imagewebp($image,$dir.'/'.$name,90);imagedestroy($image);abort_unless($saved,422,'Could not save banner. Check upload permissions.');chmod($dir.'/'.$name,0644);$brand['banner']='/raptor/uploads/'.$name;
  }
  $settings->set('raptor:branding',json_encode($brand,JSON_THROW_ON_ERROR));return back()->with('raptor_notice','Branding saved. Refresh the client panel to see your changes.');
 }
 public function storage() {return view('admin.raptor.storage',['profiles'=>DB::table('raptor_storage_profiles')->select('id','name','created_at')->get(),'nodes'=>Node::all(),'bindings'=>DB::table('raptor_node_storage')->get()->keyBy('node_id')]);}
 public function saveStorage(Request $r, BackupManager $manager) {
  $d=$r->validate(['name'=>'required|string|max:100','bucket'=>'required|string|max:100','region'=>'required|string|max:100','endpoint'=>'nullable|url:https|max:500','key'=>'required|string|max:500','secret'=>'required|string|max:2000','path_style'=>'nullable|boolean']);
  if (!empty($d['endpoint'])) { $u=parse_url($d['endpoint']);abort_if(isset($u['user'])||isset($u['pass'])||isset($u['query'])||isset($u['fragment']),422,'Invalid S3 endpoint.'); }
  $config=['adapter'=>'s3','bucket'=>$d['bucket'],'region'=>$d['region'],'key'=>$d['key'],'secret'=>$d['secret'],'use_path_style_endpoint'=>$r->boolean('path_style'),'http'=>['connect_timeout'=>5,'timeout'=>20,'verify'=>true]];
  if (!empty($d['endpoint'])) $config['endpoint']=$d['endpoint'];
  $adapter=$manager->createS3Adapter($config);$client=$adapter->getClient();$key='raptor-connection-test/'.bin2hex(random_bytes(16));$value=bin2hex(random_bytes(32));
  try {try { $client->putObject(['Bucket'=>$config['bucket'],'Key'=>$key,'Body'=>$value]);$read=$client->getObject(['Bucket'=>$config['bucket'],'Key'=>$key]);if ((string)$read['Body']!==$value) throw new \RuntimeException('Read mismatch'); } finally { $client->deleteObject(['Bucket'=>$config['bucket'],'Key'=>$key]); } }
  catch (\Throwable) {return back()->with('raptor_notice','S3 test failed. Check endpoint, TLS and bucket read/write/delete permissions. No profile was saved. A failed cleanup may leave a tiny object under raptor-connection-test/.');}
  DB::table('raptor_storage_profiles')->insert(['name'=>$d['name'],'configuration'=>Crypt::encryptString(json_encode($config,JSON_THROW_ON_ERROR)),'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('raptor_notice','Storage profile passed read/write/delete testing and was saved. Assign it to a node below.');
 }
 public function assignStorage(Request $r) {
  $d=$r->validate(['node'=>'required|integer|exists:nodes,id','profile'=>['required','regex:/^(inherit|wings|[0-9]+)$/']]);
  if ($d['profile']==='inherit') DB::table('raptor_node_storage')->where('node_id',$d['node'])->delete();
  else { $id=$d['profile']==='wings'?null:(int)$d['profile'];if ($id!==null) abort_unless(DB::table('raptor_storage_profiles')->where('id',$id)->exists(),422);
   DB::table('raptor_node_storage')->updateOrInsert(['node_id'=>$d['node']],['driver'=>$id===null?'wings':'s3','profile_id'=>$id]); }
  return back()->with('raptor_notice','Node storage updated for future backups. Existing backups keep their original storage profile.');
 }
 public function explorer() {return view('admin.raptor.explorer');}
}
