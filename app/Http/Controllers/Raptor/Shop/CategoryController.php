<?php
namespace Pterodactyl\Http\Controllers\Raptor\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Raptor\Shop\Settings;
final class CategoryController extends Controller
{
 public function destroy(Request $r,int $id){
  $d=$r->validate(['confirm'=>'accepted','move_to'=>'nullable|integer|different:category_id','category_id'=>'required|integer']);
  abort_unless((int)$d['category_id']===$id,422);
  DB::transaction(function()use($r,$id,$d){
   $target=isset($d['move_to'])?(int)$d['move_to']:null;
   $locked=DB::table('raptor_shop_categories')->whereIn('id',array_filter([$id,$target]))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
   abort_unless(isset($locked[$id]),404);
   $count=DB::table('raptor_shop_products')->where('category_id',$id)->count();
   if($target&&($target===$id||!isset($locked[$target])))throw ValidationException::withMessages(['move_to'=>'Choose a different existing category.']);
   if($count&&!$target)throw ValidationException::withMessages(['move_to'=>'This category contains plans. Choose where to move them before deleting.']);
   if($count)DB::table('raptor_shop_products')->where('category_id',$id)->update(['category_id'=>$target,'updated_at'=>now()]);
   DB::table('raptor_shop_categories')->where('id',$id)->delete();
   app(Settings::class)->audit('category.deleted',(string)$id,['name'=>$locked[$id]->name,'plans_moved'=>$count,'destination'=>$target],$r->user()->id);
  },3);
  return redirect('/admin/raptor/shop/categories')->with('notice','Category deleted. Plans and existing orders were preserved.');
 }
}
