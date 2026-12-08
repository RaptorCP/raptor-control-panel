<?php
namespace Pterodactyl\Http\Controllers\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Raptor\AdminRoles;
final class RaptorRolesController {
 public function index(Request $r){abort_unless($r->user()?->root_admin,403);return view('admin.raptor.roles',['roles'=>DB::table('raptor_staff_roles')->orderBy('name')->get(),'users'=>User::query()->where('root_admin',false)->orderBy('username')->paginate(50),'assignments'=>DB::table('raptor_staff_assignments')->pluck('role_id','user_id'),'audit'=>DB::table('raptor_staff_audit')->orderByDesc('id')->limit(20)->get()]);}
 public function save(Request $r){
  abort_unless($r->user()?->root_admin,403);
  $d=$r->validate(['id'=>'nullable|integer|exists:raptor_staff_roles,id','name'=>'required|string|max:80','permissions'=>'nullable|array','permissions.*'=>'string']);
  $allowed=[];foreach(AdminRoles::SECTIONS as $key=>$label){$allowed[]=$key.':view';if(!in_array($key,AdminRoles::VIEW_ONLY,true))$allowed[]=$key.':manage';}
  $permissions=array_values(array_unique($d['permissions']??[]));abort_if(array_diff($permissions,$allowed),422,'Unknown permission.');
  foreach($permissions as $p)if(str_ends_with($p,':manage'))$permissions[]=str_replace(':manage',':view',$p);$permissions=array_values(array_unique($permissions));
  $r->validate(['name'=>['unique:raptor_staff_roles,name,'.($d['id']??'NULL')]]);
  DB::transaction(function()use($d,$permissions,$r){$row=['name'=>$d['name'],'permissions'=>json_encode($permissions),'updated_at'=>now()];if(!empty($d['id'])){DB::table('raptor_staff_roles')->where('id',$d['id'])->update($row);$id=$d['id'];}else{$id=DB::table('raptor_staff_roles')->insertGetId($row+['created_at'=>now()]);}DB::table('raptor_staff_audit')->insert(['actor_id'=>$r->user()->id,'action'=>'save_role','details'=>json_encode(['role'=>$id,'permissions'=>$permissions]),'created_at'=>now()]);});
  return back()->with('raptor_notice','Role saved. Permissions apply on the next request.');
 }
 public function assign(Request $r){abort_unless($r->user()?->root_admin,403);$d=$r->validate(['user_id'=>'required|integer|exists:users,id','role_id'=>'nullable|integer|exists:raptor_staff_roles,id']);
  DB::transaction(function()use($d,$r){$u=User::query()->lockForUpdate()->findOrFail($d['user_id']);abort_if($u->root_admin,422,'Main administrators retain full access and cannot receive a restricted role.');if(empty($d['role_id']))DB::table('raptor_staff_assignments')->where('user_id',$u->id)->delete();else DB::table('raptor_staff_assignments')->updateOrInsert(['user_id'=>$u->id],['role_id'=>$d['role_id']]);DB::table('raptor_staff_audit')->insert(['actor_id'=>$r->user()->id,'action'=>'assign_role','details'=>json_encode($d),'created_at'=>now()]);});return back()->with('raptor_notice','Staff access updated.');
 }
}
