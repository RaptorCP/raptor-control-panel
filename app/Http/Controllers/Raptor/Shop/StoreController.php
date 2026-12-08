<?php
namespace Pterodactyl\Http\Controllers\Raptor\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Auth};
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Raptor\Shop\{Settings,Orders,Wallet};
use Pterodactyl\Services\Users\UserCreationService;
final class StoreController extends Controller
{
    public function __construct(private Settings $settings,private Orders $orders,private Wallet $wallet){}
    private function open(): void {abort_unless($this->settings->get('enabled'),503,'Raptor Shop is not open yet.');}
    public function index(Request $r)
    {
        if(!($r->isMethod('GET') && $r->path()==='shop' && $r->query('raptor_preview')==='1' && $r->user()?->root_admin))$this->open();$categories=DB::table('raptor_shop_categories')->where('visible',true)->orderBy('id')->get()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
        $products=DB::table('raptor_shop_products')->where('visible',true)->whereIn('category_id',$categories->pluck('id'))->when($r->query('category'),fn($q)=>$q->where('category_id',(int)$r->query('category')))->orderBy('id')->get();
        $productsByCategory = $products->groupBy('category_id');
        $products = $categories->flatMap(fn($category) => $productsByCategory->get($category->id, collect())->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values())->values();
        $prices=DB::table('raptor_shop_prices')->where('enabled',true)->where('currency',$this->settings->get('currency'))->get()->groupBy('product_id');
        $options=DB::table('raptor_shop_options')->where('enabled',true)->where('currency',$this->settings->get('currency'))->get()->groupBy('product_id');
        return view('raptor-shop.catalog',compact('categories','products','prices','options'));
    }
    public function categoryBySlug(Request $r,string $categorySlug)
    {
        $this->open();
        $category=DB::table('raptor_shop_categories')->where('slug',$categorySlug)->where('visible',true)->first();
        abort_unless($category,404);
        // The path takes precedence over any supplied category query parameter.
        $r->query->set('category',(string)$category->id);
        return $this->index($r);
    }
    public function basket(Request $r)
    {
        $this->open();$basket=$r->session()->get('raptor_basket',[]);$quote=null;
        if($basket){
            try{$quote=$this->orders->quote($basket,$r->session()->get('raptor_coupon'),(int)($r->user()?->id??0));}
            catch(\Illuminate\Validation\ValidationException $e){
                $r->session()->forget('raptor_coupon');
                try{$quote=$this->orders->quote($basket,null,(int)($r->user()?->id??0));}
                catch(\Illuminate\Validation\ValidationException){$r->session()->forget('raptor_basket');}
                $r->session()->flash('notice',implode(' ',array_merge(...array_values($e->errors()))));
            }
        }
        return view('raptor-shop.basket',['suspendHours'=>(int)$this->settings->get('suspend_hours'),'deleteDays'=>(int)$this->settings->get('delete_days'),'quote'=>$quote,'terms'=>$this->settings->get('terms'),'credit'=>$r->user()?$this->wallet->balance($r->user()->id,$this->settings->get('currency')):0,'stripe'=>$this->settings->get('stripe_enabled'),'paypal'=>$this->settings->get('paypal_enabled')]);
    }
    public function add(Request $r)
    {
        $this->open();$data=$r->validate(['price_id'=>'required_without:option_id|prohibits:option_id|integer|exists:raptor_shop_prices,id','option_id'=>'required_without:price_id|prohibits:price_id|integer|exists:raptor_shop_options,id','months'=>'required_with:option_id|integer|in:1,3,12','units'=>'required_with:option_id|integer|min:1|max:1000']);$basket=$r->session()->get('raptor_basket',[]);$basket[]=$data;$this->orders->quote($basket,null);$r->session()->put('raptor_basket',$basket);return redirect('/shop/basket');
    }
    public function remove(Request $r,int $index)
    {$basket=$r->session()->get('raptor_basket',[]);unset($basket[$index]);$r->session()->put('raptor_basket',array_values($basket));if(!$basket)$r->session()->forget('raptor_coupon');return redirect('/shop/basket');}
    public function coupon(Request $r)
    {$r->validate(['code'=>'nullable|string|max:64']);if(!$r->input('code'))$r->session()->forget('raptor_coupon');else{$this->orders->quote($r->session()->get('raptor_basket',[]),$r->input('code'),(int)($r->user()?->id??0));$r->session()->put('raptor_coupon',strtoupper(trim($r->input('code'))));}return redirect('/shop/basket');}
    public function registerForm(){ $this->open();abort_unless($this->settings->get('registration'),403);return view('raptor-shop.register',['terms'=>$this->settings->get('terms')]); }
    public function register(Request $r,UserCreationService $users)
    {
        $this->open();abort_unless($this->settings->get('registration'),403);
        $data=$r->validate(['email'=>'required|email|max:191|unique:users,email','username'=>'required|alpha_dash|min:3|max:32|unique:users,username','name_first'=>'required|string|max:80','name_last'=>'required|string|max:80','password'=>'required|string|min:12|max:128|confirmed','terms'=>'accepted','website'=>'nullable|size:0']);
        $user=$users->handle(array_intersect_key($data,array_flip(['email','username','name_first','name_last','password']))+['root_admin'=>false,'language'=>'en']);
        Auth::login($user);$r->session()->regenerate();return redirect('/shop/basket');
    }
    public function checkout(Request $r)
    {$gameDetails=$r->input('game_details',[]);$r->request->remove('game_details');if(!is_array($gameDetails))throw \Illuminate\Validation\ValidationException::withMessages(['game_details'=>'Enter the owner details for each server.']);$credentials=$r->input('steam_credentials',[]);$r->request->remove('steam_credentials');if(!is_array($credentials))throw \Illuminate\Validation\ValidationException::withMessages(['steam_credentials'=>'Enter the Steam details for each server.']);$this->open();$r->validate(['server_names'=>'required|array|min:1|max:10','server_names.*'=>'required|string|min:1|max:191','provider'=>'required|in:stripe,paypal,credit','terms'=>'accepted','recurring'=>'accepted']);$o=$this->orders->checkout($r->user()->id,$r->session()->get('raptor_basket',[]),$r->session()->get('raptor_coupon'),$r->input('provider'),$credentials,$gameDetails,$r->input('server_names'));$r->session()->forget(['raptor_basket','raptor_coupon']);$r->session()->put(
        'raptor_auto_redirect_'.$o->public_id,
        now()->addHours(24)->timestamp
    );
    return redirect('/shop/orders/'.$o->public_id);}
    public function orders(Request $r)
    {return view('raptor-shop.orders',['orders'=>DB::table('raptor_shop_orders')->where('user_id',$r->user()->id)->latest('id')->paginate(20),'credit'=>$this->wallet->balance($r->user()->id,$this->settings->get('currency')),'currency'=>$this->settings->get('currency')]);}
    private function owned(Request $r,string $id): object
    {$o=DB::table('raptor_shop_orders')->where('public_id',$id)->where('user_id',$r->user()->id)->first();abort_unless($o,404);return $o;}
    public function show(Request $r,string $id)
    {$o=$this->owned($r,$id);return view('raptor-shop.order',['order'=>$o,'items'=>DB::table('raptor_shop_order_items')->where('order_id',$o->id)->get(),'invoices'=>DB::table('raptor_shop_cycles')->where('order_id',$o->id)->orderByDesc('id')->get()]);}

    public function liveStatus(Request $r, string $id)
    {
        $order = $this->owned($r, $id);

        $items = DB::table('raptor_shop_order_items')
            ->where('order_id', $order->id)
            ->orderBy('id')
            ->get();

        $results = [];

        foreach ($items as $item) {
            $product = json_decode($item->product_snapshot, true) ?: [];

            $server = $item->server_id
                ? \Pterodactyl\Models\Server::where('id', $item->server_id)
                    ->where('owner_id', $order->user_id)->first()
                : null;

            $status = $item->status;
            $url = null;

            if ($server && $status === 'provisioned') {
                $status = match ($server->status) {
                    'installing' => 'installing',
                    'install_failed', 'reinstall_failed' => 'failed',
                    'suspended' => 'suspended',
                    'restoring_backup' => 'restoring',
                    null => 'installed',
                    default => 'preparing',
                };

                if ($status === 'installed') {
                    $url = '/server/'.$server->uuidShort;
                }
            } elseif ($status === 'provisioned') {
                $status = 'unavailable';
            }

            $results[] = [
                'id' => $item->id,
                'name' => $server?->name
                    ?? $product['customer_server_name']
                    ?? $product['name']
                    ?? 'Game server',
                'status' => $status,
                'url' => $url,
            ];
        }

        $ready = count($results) > 0
            && $order->status === 'paid'
            && !$order->deleted_at
            && !$order->review_hold_at
            && $order->paid_until
            && now()->lt($order->paid_until)
            && collect($results)->every(
                fn($item) => $item['status'] === 'installed'
            );

        $redirectKey = 'raptor_auto_redirect_'.$id;

        $autoRedirect = (int)$r->session()->get($redirectKey, 0)
            > now()->timestamp;

        return response()->json([
            'order_status' => $order->status,
            'paid_until' => $order->paid_until,
            'items' => $results,
            'ready' => $ready,
            'auto_redirect' => $autoRedirect,
            'redirect' => $ready
                ? (count($results) === 1 ? $results[0]['url'] : '/')
                : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function pay(Request $r,string $id)
    {$o=$this->orders->retryCheckout($this->owned($r,$id));if($o->approval_url&&in_array($o->status,['pending','payment_setup'],true))return redirect()->away($o->approval_url);return redirect('/shop/orders/'.$id);}
    public function cancel(Request $r,string $id)
    {$this->orders->cancel($this->owned($r,$id));return back()->with('notice','Renewal cancelled. Paid service remains available until its paid-through date.');}
    public function invoice(Request $r,int $id)
    {$invoice=DB::table('raptor_shop_cycles as c')->join('raptor_shop_orders as o','o.id','=','c.order_id')->where('c.id',$id)->where('o.user_id',$r->user()->id)->select('c.*','o.public_id')->first();abort_unless($invoice,404);return view('raptor-shop.invoice',compact('invoice'));}
}
