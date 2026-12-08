<?php
namespace Pterodactyl\Http\Controllers\Raptor\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Crypt};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\{User,Egg,Node};
use Pterodactyl\Services\Servers\VariableValidatorService;
use Pterodactyl\Services\Raptor\Shop\{Settings,Wallet,Money,Orders};
final class AdminController extends Controller
{
    public function __construct(private Settings $settings,private Wallet $wallet){}
    public function index(Request $r,string $section='settings')
    {
        abort_unless(in_array($section,['settings','categories','products','coupons','payments','customers'],true),404);
        $data=['section'=>$section,'settings'=>array_map(fn($k)=>$this->settings->get($k),array_combine(array_keys(Settings::DEFAULTS),array_keys(Settings::DEFAULTS)))];
        if($section==='categories')$data['records']=DB::table('raptor_shop_categories')->orderBy('id')->get()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
        if($section==='products')$data+=['records'=>DB::table('raptor_shop_products')->orderBy('id')->get()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),'categories'=>DB::table('raptor_shop_categories')->orderBy('id')->get()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),'eggs'=>Egg::orderBy('name')->get(),'nodes'=>Node::orderBy('name')->get(),'prices'=>DB::table('raptor_shop_prices')->get()->groupBy('product_id')];
        if($section==='coupons')$data['records']=DB::table('raptor_shop_coupons')->orderByDesc('id')->get();
        if($section==='payments')$data+=['orders'=>DB::table('raptor_shop_orders')->orderByDesc('id')->paginate(20),'events'=>DB::table('raptor_shop_webhooks')->whereIn('status',['pending','review'])->orderByDesc('id')->limit(30)->get(),'income'=>DB::table('raptor_shop_cycles')->select('currency',DB::raw('SUM(amount) as total'))->groupBy('currency')->get()];
        if($section==='customers')$data+=['users'=>User::query()->when($r->query('q'),fn($q)=>$q->where(fn($q)=>$q->where('email','like','%'.$r->query('q').'%')->orWhere('username','like','%'.$r->query('q').'%')))->orderBy('id')->paginate(20),'wallets'=>DB::table('raptor_shop_wallets')->get()->groupBy('user_id'),'bans'=>DB::table('raptor_shop_bans')->whereNull('revoked_at')->orderByDesc('id')->limit(100)->get(),'ledger'=>DB::table('raptor_shop_wallet_entries')->orderByDesc('id')->limit(50)->get()];
        $edit=(int)$r->query('edit',0);
        if($edit&&in_array($section,['categories','products','coupons'],true)){
            $data['edit']=DB::table('raptor_shop_'.$section)->find($edit);abort_unless($data['edit'],404);
            if($section==='products'){$data['selectedNodes']=DB::table('raptor_shop_product_nodes')->where('product_id',$edit)->pluck('node_id')->all();$data['environment']=Crypt::decryptString($data['edit']->environment);}
        }
        return view('admin.raptor-shop.index',$data);
    }
    public function settings(Request $r)
    {
        $data=$r->validate(['enabled'=>'required|boolean','registration'=>'required|boolean','currency'=>'required|in:GBP,USD,EUR','mode'=>'required|in:sandbox,live','stripe_enabled'=>'required|boolean','paypal_enabled'=>'required|boolean','tax_percent'=>'required|regex:/^\d{1,3}(\.\d{1,2})?$/','delete_days'=>'required|integer|min:1|max:365','suspend_hours'=>'required|integer|min:0|max:720','terms'=>'required|string|max:20000','terms_version'=>'required|string|max:64','invoice_prefix'=>['present','nullable','string','max:24','regex:/^[A-Za-z0-9]+$/'],
    'invoice_separator'=>['present','nullable',Rule::in(['-','/','_',''])],
    'invoice_digits'=>'required|integer|min:4|max:12',
    'invoice_year'=>'required|boolean',
    'invoice_name'=>'required|string|max:150','invoice_address'=>'nullable|string|max:2000','invoice_tax_id'=>'nullable|string|max:100']);
        $data['invoice_prefix']=strtoupper($data['invoice_prefix']??'');
        $data['invoice_separator']=$data['invoice_separator']??'';
        $data['invoice_digits']=(int)$data['invoice_digits'];
        $data['invoice_year']=(bool)$data['invoice_year'];
        $tax=$this->amount($data['tax_percent']);abort_if($tax>10000,422,'Tax rate must be between 0 and 100 percent.');unset($data['tax_percent']);$data['tax_bps']=$tax;
        DB::transaction(function()use($r,$data){
            foreach($data as $key=>$value){if(in_array($key,['enabled','registration','stripe_enabled','paypal_enabled'],true))$value=(bool)$value;$this->settings->put($key,$value);}
            foreach(['stripe','paypal'] as $provider)foreach(['sandbox','live'] as $mode)foreach($provider==='stripe'?['secret','webhook']:['client','secret','webhook'] as $field){$key=$provider.'_'.$mode.'_'.$field;$value=$r->input($key);if(is_string($value)&&$value!==''){abort_if(strlen($value)>2000,422);$this->settings->put($key,trim($value));}}
            $this->settings->audit('settings.updated','shop',array_diff_key($data,['terms'=>true,'invoice_address'=>true]),$r->user()->id);
        });return back()->with('notice','Shop settings saved. Stored provider secrets are not displayed.');
    }
    private function amount(string $value): int
    {try{return Money::parse($value);}catch(\InvalidArgumentException $e){throw \Illuminate\Validation\ValidationException::withMessages(['amount'=>$e->getMessage()]);}}
    private function image(Request $r,?string $existing): ?string
    {
        if(!$r->hasFile('image'))return $existing;
        $r->validate(['image'=>'required|image|mimes:png,jpg,jpeg,webp|max:4096|dimensions:max_width=4096,max_height=4096']);
        $path=public_path('raptor/shop');if(!is_dir($path))mkdir($path,0755,true);
        $image=imagecreatefromstring(file_get_contents($r->file('image')->getRealPath()));if(!$image)abort(422,'Invalid image.');
        $name=Str::uuid().'.webp';if(!imagewebp($image,$path.'/'.$name,88))abort(500,'Image could not be saved. Check shop upload directory permissions.');imagedestroy($image);return '/raptor/shop/'.$name;
    }
    public function category(Request $r)
    {
        $d=$r->validate(['id'=>'nullable|integer|exists:raptor_shop_categories,id','name'=>'required|string|max:120','slug'=>['required','alpha_dash','max:120',Rule::unique('raptor_shop_categories')->ignore($r->input('id'))],'description'=>'nullable|string|max:3000','visible'=>'required|boolean','sort_order'=>'required|integer|min:0|max:9999']);$id=$d['id']??null;unset($d['id']);$old=$id?DB::table('raptor_shop_categories')->find($id):null;$d['image_path']=$this->image($r,$old?->image_path);$d['updated_at']=now();if($id)DB::table('raptor_shop_categories')->where('id',$id)->update($d);else DB::table('raptor_shop_categories')->insert($d+['created_at'=>now()]);return redirect('/admin/raptor/shop/categories')->with('notice','Category saved.');
    }
    public function saveCatalogueOrder(Request $r)
    {
        $categories=$r->is('admin/raptor/shop/categories/order');
        $rules=['items'=>'required|array|min:1|max:1000','items.*.id'=>'required|integer|distinct','items.*.position'=>'required|integer|min:0|max:9999'];
        if(!$categories)$rules['category_id']='required|integer|exists:raptor_shop_categories,id';
        $d=$r->validate($rules);
        $table=$categories?'raptor_shop_categories':'raptor_shop_products';
        DB::transaction(function()use($d,$table,$categories,$r){
            $query=DB::table($table);
            if(!$categories)$query->where('category_id',$d['category_id']);
            $existing=$query->lockForUpdate()->pluck('id')->map(fn($id)=>(int)$id)->sort()->values()->all();
            $submitted=collect($d['items'])->pluck('id')->map(fn($id)=>(int)$id)->sort()->values()->all();
            if($existing!==$submitted)throw \Illuminate\Validation\ValidationException::withMessages(['order'=>'The catalogue changed. Refresh this page before saving the order again.']);
            foreach($d['items'] as $item)DB::table($table)->where('id',$item['id'])->update(['sort_order'=>(int)$item['position'],'updated_at'=>now()]);
            $this->settings->audit('catalogue.order_updated',$categories?'categories':'category:'.$d['category_id'],['count'=>count($d['items'])],$r->user()->id);
        });
        return redirect('/admin/raptor/shop/products')->with('notice','Shop order saved. Lower numbers appear first; ties are sorted by name.');
    }
    public function bulkProducts(Request $r)
    {
        $data=$r->validate(['action'=>'required|in:hide,unhide,prices']);
        $action=$data['action'];
        $count=DB::transaction(function()use($r,$action){
            if($action==='prices'){
                if(!\Illuminate\Support\Facades\Schema::hasTable('raptor_catalog_import_map'))throw \Illuminate\Validation\ValidationException::withMessages(['shop'=>'No imported catalogue was found.']);
                $ids=DB::table('raptor_catalog_import_map')->where('source_table','games')->pluck('target_id');
                $count=DB::table('raptor_shop_prices')->whereIn('product_id',$ids)->where('months',1)->where('currency',$this->settings->get('currency'))->where('enabled',false)->update(['enabled'=>true,'updated_at'=>now()]);
            }else{
                $count=DB::table('raptor_shop_products')->where('visible',$action==='hide')->when($action==='unhide',fn($q)=>$q->where('setup_required',false))->update(['visible'=>$action==='unhide','updated_at'=>now()]);
            }
            $this->settings->audit('products.bulk_'.$action,'shop',['changed'=>$count],$r->user()->id);
            return $count;
        });
        $message=$action==='prices'?"Enabled {$count} imported monthly prices. Amounts unchanged. Review server settings before accepting orders.":"Updated visibility for {$count} plans. Prices and server settings unchanged. Plans awaiting setup stay hidden.";
        return redirect('/admin/raptor/shop/products')->with('notice',$message);
    }
    public function product(Request $r,VariableValidatorService $variables)
    {
        $d=$r->validate(['id'=>'nullable|integer|exists:raptor_shop_products,id','name'=>'required|string|max:120','slug'=>['required','alpha_dash','max:120',Rule::unique('raptor_shop_products')->ignore($r->input('id'))],'category_id'=>'required|integer|exists:raptor_shop_categories,id','description'=>'nullable|string|max:5000','visible'=>'required|boolean','egg_id'=>'required|integer|exists:eggs,id','node_ids'=>'required|array|min:1','node_ids.*'=>'integer|distinct|exists:nodes,id','docker_image'=>'nullable|string|max:255','startup'=>'nullable|string|max:3000','environment'=>'nullable|json','memory'=>'required|integer|min:64|max:1048576','swap'=>'required|integer|min:-1|max:1048576','disk'=>'required|integer|min:128|max:104857600','cpu'=>'required|integer|min:1|max:10000','io'=>'required|integer|min:10|max:1000','database_limit'=>'required|integer|min:0|max:100','backup_limit'=>'required|integer|min:0|max:100','allocation_limit'=>'required|integer|min:1|max:100','stock_limit'=>'nullable|integer|min:0|max:100000','per_user_limit'=>'nullable|integer|min:1|max:1000','price_1'=>'nullable|string','price_3'=>'nullable|string','price_12'=>'nullable|string']);
        $egg=Egg::with('variables')->findOrFail($d['egg_id']);$env=$egg->variables->pluck('default_value','env_variable')->all();$extra=json_decode($d['environment']??'{}',true,512,JSON_THROW_ON_ERROR);if(!is_array($extra))throw \Illuminate\Validation\ValidationException::withMessages(['environment'=>'Environment must be a JSON object.']);$env=\Pterodactyl\Services\Raptor\Shop\EnvironmentDefaults::prepare($egg->id,array_merge($env,$extra));$env=\Pterodactyl\Services\Raptor\Shop\CustomerSteamCredentials::plan($egg->id,$env);\Pterodactyl\Services\Raptor\Shop\CustomerSteamCredentials::validatePlan($egg->id,\Pterodactyl\Services\Raptor\Shop\EnvironmentDefaults::resolve($egg->id,$env));
        $images=array_values($egg->docker_images??[]);$d['docker_image']=$d['docker_image']??($images[0]??'');if(!in_array($d['docker_image'],$images,true))throw \Illuminate\Validation\ValidationException::withMessages(['docker_image'=>'Choose an image configured on the selected egg.']);$d['startup']=$d['startup']??$egg->startup;$d['environment']=Crypt::encryptString(json_encode($env));
        $id=$d['id']??null;$old=$id?DB::table('raptor_shop_products')->find($id):null;if($old&&(int)$old->egg_id!==(int)$d['egg_id']&&DB::table('raptor_shop_options')->where('product_id',$id)->where('basis','slots')->where('enabled',true)->exists())throw \Illuminate\Validation\ValidationException::withMessages(['egg_id'=>'Untick slot ordering before changing the egg, then review its player-limit variable.']);$d['image_path']=$this->image($r,$old?->image_path);$nodes=$d['node_ids'];$prices=[];foreach([1,3,12] as $months){$value=$d['price_'.$months]??null;$prices[$months]=$value===null?null:$this->amount($value);unset($d['price_'.$months]);}if(count(array_filter($prices,fn($v)=>$v!==null))===0&&!($id&&DB::table('raptor_shop_options')->where('product_id',$id)->where('enabled',true)->where('currency',$this->settings->get('currency'))->exists()))throw \Illuminate\Validation\ValidationException::withMessages(['price_1'=>'Set at least one billing price, or use Hide all / Unhide all to change visibility only.']);$d['setup_required']=false;unset($d['id'],$d['node_ids']);
        DB::transaction(function()use($id,$d,$nodes,$prices){if($id){DB::table('raptor_shop_products')->where('id',$id)->update($d+['updated_at'=>now()]);}else{$id=DB::table('raptor_shop_products')->insertGetId($d+['created_at'=>now(),'updated_at'=>now()]);}DB::table('raptor_shop_product_nodes')->where('product_id',$id)->delete();foreach($nodes as $node)DB::table('raptor_shop_product_nodes')->insert(['product_id'=>$id,'node_id'=>$node]);foreach($prices as $months=>$price)DB::table('raptor_shop_prices')->updateOrInsert(['product_id'=>$id,'months'=>$months,'currency'=>$this->settings->get('currency')],['amount'=>$price??0,'enabled'=>$price!==null,'created_at'=>now(),'updated_at'=>now()]);});return redirect('/admin/raptor/shop/products')->with('notice','Plan saved. Existing subscriptions keep their purchased price and resource snapshot.');
    }
    public function coupon(Request $r)
    {
        $d=$r->validate(['id'=>'nullable|integer|exists:raptor_shop_coupons,id','code'=>['required','regex:/^[A-Za-z0-9_-]{2,64}$/',Rule::unique('raptor_shop_coupons')->ignore($r->input('id'))],'kind'=>'required|in:fixed,percentage','value'=>'required|string','minimum_total'=>'required|string','maximum_uses'=>'nullable|integer|min:1','per_user_limit'=>'required|integer|min:1|max:1000','starts_at'=>'nullable|date','ends_at'=>'nullable|date|after:starts_at','enabled'=>'required|boolean']);$id=$d['id']??null;unset($d['id']);$d['code']=strtoupper($d['code']);$d['value']=$this->amount($d['value']);if($d['kind']==='percentage')abort_if($d['value']>10000,422);$d['minimum_total']=$this->amount($d['minimum_total']);$d['currency']=$this->settings->get('currency');$d['updated_at']=now();if($id)DB::table('raptor_shop_coupons')->where('id',$id)->update($d);else DB::table('raptor_shop_coupons')->insert($d+['created_at'=>now()]);return redirect('/admin/raptor/shop/coupons')->with('notice','Discount saved. Discounts apply to every renewal of orders placed with the code.');
    }
    public function credit(Request $r,int $user)
    {
        User::findOrFail($user);$r->validate(['amount'=>'required|string','direction'=>'required|in:add,remove','reason'=>'required|string|min:5|max:500','reference'=>'required|uuid']);$amount=$this->amount($r->input('amount'));abort_if($amount===0,422,'Enter an amount greater than zero.');$this->wallet->adjust($user,$this->settings->get('currency'),$r->input('direction')==='remove'?-$amount:$amount,'admin-'.$r->input('reference'),$r->input('reason'),$r->user()->id);return back()->with('notice','Credit adjustment recorded.');
    }
    public function ban(Request $r,int $user)
    {
        $target=User::findOrFail($user);abort_if($target->root_admin||$target->id===$r->user()->id,422,'Administrator accounts cannot be banned here.');$d=$r->validate(['reason'=>'required|string|min:5|max:500','expires_at'=>'nullable|date|after:now','ip_address'=>'nullable|ip']);abort_if(($d['ip_address']??null)===$r->ip(),422,'Do not ban your own current IP.');DB::table('raptor_shop_bans')->insert(['user_id'=>$user,'ip_address'=>$d['ip_address']??null,'reason'=>$d['reason'],'expires_at'=>$d['expires_at']??null,'actor_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);$this->settings->audit('user.banned',(string)$user,['expires_at'=>$d['expires_at']??null],$r->user()->id);return back()->with('notice','Ban recorded. New panel and API requests are blocked; shop servers are suspended by maintenance.');
    }
    public function unban(Request $r,int $id)
    {DB::table('raptor_shop_bans')->where('id',$id)->update(['revoked_at'=>now(),'updated_at'=>now()]);$this->settings->audit('ban.revoked',(string)$id,[],$r->user()->id);return back();}
    public function action(Request $r,int $id,Orders $orders)
    {
        $r->validate(['action'=>'required|in:hold,release,retry,cancel','reason'=>'required|string|min:5|max:500']);$o=DB::table('raptor_shop_orders')->find($id);abort_unless($o,404);
        if($r->input('action')==='cancel')$orders->cancel($o);
        elseif($r->input('action')==='retry'){abort_unless($o->paid_at&&!$o->deleted_at,422);DB::table('raptor_shop_order_items')->where('order_id',$id)->where('status','review')->update(['status'=>'pending']);}
        else DB::table('raptor_shop_orders')->where('id',$id)->update(['review_hold_at'=>$r->input('action')==='hold'?now():null,'status'=>$r->input('action')==='hold'?'review':($o->paid_at?'paid':'pending')]);
        $this->settings->audit('order.'.$r->input('action'),(string)$id,['reason'=>$r->input('reason')],$r->user()->id);return back()->with('notice','Action recorded; maintenance will synchronise the service.');
    }
}
