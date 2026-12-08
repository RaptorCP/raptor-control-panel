<?php
namespace Pterodactyl\Http\Controllers\Raptor\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Raptor\EmailTemplates as T;
class EmailTemplateController extends Controller {
 public function index(Request $r){$key=$r->query('template','ServerInstalled');abort_unless(isset(T::TYPES[$key]),404);return view('admin.raptor-shop.email-templates',['key'=>$key,'types'=>T::TYPES,'design'=>T::get($key)]);}
 public function save(Request $r){$key=$r->input('template');abort_unless(is_string($key)&&isset(T::TYPES[$key]),404);
 if($r->input('operation')==='reset'){DB::table('raptor_email_templates')->where('key',$key)->delete();return back();}
 $v=$r->validate(['subject'=>'nullable|string|max:180','title'=>'required|string|max:180','intro'=>'nullable|string|max:10000','footer'=>'nullable|string|max:4000','button'=>'nullable|string|max:100','colour'=>'required|regex:/^#[0-9a-fA-F]{6}$/','background'=>'required|regex:/^#[0-9a-fA-F]{6}$/','banner'=>'nullable|url:https|max:2000','logo'=>'nullable|url:https|max:2000','banner_file'=>'nullable|image|mimes:png,jpg,jpeg,webp','logo_file'=>'nullable|image|mimes:png,jpg,jpeg,webp']);
 foreach(['banner','logo'] as $f){if($r->hasFile($f.'_file')){$file=$r->file($f.'_file');$name=bin2hex(random_bytes(20)).'.'.$file->guessExtension();$file->move(public_path('raptor/email-images'),$name);$v[$f]=url('raptor/email-images/'.$name);}unset($v[$f.'_file']);}
 $v=array_replace(T::defaults($key),array_map(fn($x)=>$x??'', $v));
 if($r->input('operation')==='test'){Mail::send('raptor-shop.email-template',['design'=>$v,'greeting'=>'Hello, administrator!','introLines'=>['This is a test preview. No customer event has occurred.'],'outroLines'=>[],'actionUrl'=>url('/'),'actionText'=>$v['button']?:'Open panel'],fn($m)=>$m->to($r->user()->email)->subject('[TEST] '.($v['subject']?:$v['title'])));return back()->with('notice','Test email sent to your account.');}
 DB::table('raptor_email_templates')->updateOrInsert(['key'=>$key],['settings'=>json_encode($v,JSON_THROW_ON_ERROR),'updated_at'=>now(),'created_at'=>now()]);return redirect('/admin/raptor/shop/email-templates?template='.urlencode($key))->with('notice','Template saved.');}
}
