<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt,Cache};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
use Pterodactyl\Models\{User,Egg,Node,Allocation,Server};
use Pterodactyl\Services\Servers\{ServerCreationService,ServerDeletionService,SuspensionService};
final class Orders
{
    public function __construct(private Settings $settings,private Wallet $wallet,private Gateway $gateway){}
    private function fail(string $message): never {throw ValidationException::withMessages(['shop'=>$message]);}
    public function quote(array $basket,?string $code,int $user=0,bool $lock=false): array
    {
        if(!$basket||count($basket)>10)$this->fail('Choose between one and ten plans.');
        $items=[];$subtotal=0;$months=null;$currency=$this->settings->get('currency');
        foreach($basket as $entry){
            if(isset($entry['option_id'])){
                $selection=app(PurchaseOptions::class)->quote($entry,$currency,$lock);$product=$selection['product'];$price=$selection['price'];
            }else{
            $q=DB::table('raptor_shop_prices')->where('id',(int)$entry['price_id'])->where('enabled',true);
            $price=($lock?$q->lockForUpdate():$q)->first();
            if(!$price||$price->currency!==$currency)$this->fail('A selected price is no longer available.');
            $productQuery=DB::table('raptor_shop_products')->where('id',$price->product_id)->where('visible',true);
            $product=($lock?$productQuery->lockForUpdate():$productQuery)->first();
            if($product&&(!$product->fixed_enabled||$product->setup_required))$this->fail('This fixed package is unavailable or awaiting setup.');
            }
            if(!$product||!DB::table('raptor_shop_categories')->where('id',$product->category_id)->where('visible',true)->exists())$this->fail('A selected product is unavailable.');
            if($months!==null&&$months!==(int)$price->months)$this->fail('Use one billing period per basket. Place separate orders for different periods.');
            $months=(int)$price->months;if(!in_array($months,[1,3,12],true))$this->fail('Unsupported billing period.');
            $items[]=['product'=>$product,'price'=>$price];$subtotal+=(int)$price->amount;
        }
        $coupon=null;$discount=0;
        if($code){
            $q=DB::table('raptor_shop_coupons')->where('code',strtoupper(trim($code)))->where('enabled',true);$coupon=($lock?$q->lockForUpdate():$q)->first();
            if(!$coupon||($coupon->starts_at&&now()->lt($coupon->starts_at))||($coupon->ends_at&&now()->gte($coupon->ends_at))||(int)$coupon->minimum_total>$subtotal||($coupon->kind==='fixed'&&$coupon->currency!==$currency))$this->fail('This discount code is not valid for your basket.');
            $uses=DB::table('raptor_shop_coupon_uses')->where('coupon_id',$coupon->id)->whereIn('status',['reserved','redeemed']);
            if($coupon->maximum_uses!==null&&(clone $uses)->count()>=(int)$coupon->maximum_uses)$this->fail('This discount code has reached its limit.');
            if($user&&(clone $uses)->where('user_id',$user)->count()>=(int)$coupon->per_user_limit)$this->fail('You have already used this discount code.');
            $discount=Money::discount($subtotal,$coupon->kind,(int)$coupon->value);
        }
        return array_merge(Money::invoice($subtotal,$discount,(int)$this->settings->get('tax_bps')),compact('items','months','currency','coupon'));
    }
    public function checkout(int $user,array $basket,?string $coupon,string $provider,array $steamCredentials=[],array $gameDetails=[],?array $serverNames=null): object
    {
        if(!$this->settings->get('enabled'))$this->fail('The shop is closed.');
        if(!in_array($provider,['stripe','paypal','credit'],true))$this->fail('Invalid payment method.');
        if($provider!=='credit'&&!$this->settings->get($provider.'_enabled'))$this->fail('Payment method is disabled.');
        $order=DB::transaction(function()use($user,$basket,$coupon,$provider,$steamCredentials,$gameDetails,$serverNames){
            // Serialize each customer's checkout to enforce their limits.
            User::whereKey($user)->lockForUpdate()->firstOrFail();
            if(DB::table('raptor_shop_orders')->where('user_id',$user)->whereIn('status',['pending','payment_setup'])->count()>=3)$this->fail('You have three unfinished orders. Complete or cancel them first.');
            $q=$this->quote($basket,$coupon,$user,true);

            if ($serverNames !== null) {
                if (count($serverNames) !== count($q['items'])) {
                    $this->fail('Enter a server name for every server in your basket.');
                }

                foreach ($q['items'] as $index => $item) {
                    $name = $serverNames[$index] ?? null;

                    if (!is_string($name) || trim($name) === '' ||
                        mb_strlen(trim($name)) > 191 ||
                        preg_match('/[\\x00-\\x1F\\x7F]/u', $name)) {
                        $this->fail('Enter a valid server name between 1 and 191 characters for server '.($index+1).'.');
                    }

                    $serverNames[$index] = trim($name);
                }
            }

            if($provider!=='credit'&&$q['total']<100)$this->fail('Use account credit for totals below 1.00.');
            foreach($q['items'] as $item){
                $p=$item['product'];$existing=DB::table('raptor_shop_order_items')->where('product_id',$p->id)->whereNotIn('status',['deleted','cancelled'])->count();
                $inBasket=count(array_filter($q['items'],fn($i)=>$i['product']->id===$p->id));
                if($p->stock_limit!==null&&$existing+$inBasket>(int)$p->stock_limit)$this->fail('This plan is out of stock.');
                $mine=DB::table('raptor_shop_order_items as i')->join('raptor_shop_orders as o','o.id','=','i.order_id')->where('i.product_id',$p->id)->where('o.user_id',$user)->whereNotIn('i.status',['deleted','cancelled'])->count();
                if($p->per_user_limit!==null&&$mine+$inBasket>(int)$p->per_user_limit)$this->fail('Your purchase limit for this plan has been reached.');
                if(!$this->availableNode($p))$this->fail('No capacity is currently available for '.$p->name.'.');
            }
            $id=DB::table('raptor_shop_orders')->insertGetId(['public_id'=>(string)Str::uuid(),'user_id'=>$user,'status'=>'payment_setup','currency'=>$q['currency'],'subtotal'=>$q['subtotal'],'discount'=>$q['discount'],'tax'=>$q['tax'],'total'=>$q['total'],'months'=>$q['months'],'provider'=>$provider,'mode'=>$this->settings->get('mode'),'coupon_id'=>$q['coupon']->id??null,'billing_snapshot'=>json_encode(['name'=>$this->settings->get('invoice_name'),'address'=>$this->settings->get('invoice_address'),'tax_id'=>$this->settings->get('invoice_tax_id'),'customer_email'=>User::findOrFail($user)->email]),'terms_version'=>$this->settings->get('terms_version'),'terms_accepted_at'=>now(),'expires_at'=>now()->addHours(24),'created_at'=>now(),'updated_at'=>now()]);
            foreach($q['items'] as $index=>$item){$p=(array)$item['product'];$p=PackageReadiness::snapshot($p);$p['customer_server_name']=$serverNames[$index]??$p['name'];$env=CustomerSteamCredentials::snapshot((int)$p['egg_id'],BeamMPSetup::order((int)$p['egg_id'],FiveMSetup::order((int)$p['egg_id'],AstroneerSetup::order((int)$p['egg_id'],$p['environment'],$gameDetails[$index]??[],$index),$gameDetails[$index]??[],$index),$gameDetails[$index]??[],$index),$steamCredentials[$index]??[],$index);unset($p['environment']);$p['node_ids']=DB::table('raptor_shop_product_nodes')->where('product_id',$p['id'])->pluck('node_id')->all();DB::table('raptor_shop_order_items')->insert(['order_id'=>$id,'product_id'=>$p['id'],'months'=>$q['months'],'amount'=>$item['price']->amount,'product_snapshot'=>json_encode($p),'environment_snapshot'=>$env,'provision_key'=>'raptor-shop-'.Str::uuid(),'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);}
            if($q['coupon'])DB::table('raptor_shop_coupon_uses')->insert(['coupon_id'=>$q['coupon']->id,'user_id'=>$user,'order_id'=>$id,'status'=>'reserved','created_at'=>now(),'updated_at'=>now()]);
            return DB::table('raptor_shop_orders')->find($id);
        },3);
        try{
            if($provider==='credit'){
                $this->payCredit($order->id);
            }else{
                $result=$this->gateway->start($order);
                DB::table('raptor_shop_orders')->where('id',$order->id)->where('status','payment_setup')->update($result+['status'=>'pending','updated_at'=>now()]);
            }
        }catch(\Throwable $e){$this->settings->audit('checkout.setup_failed',(string)$order->id,['provider'=>$provider],$user);throw $e;}
        return DB::table('raptor_shop_orders')->find($order->id);
    }
    public function retryCheckout(object $order): object
    {
        if(!in_array($order->status,['payment_setup','pending'],true))return $order;
        if(now()->gte($order->expires_at))$this->fail('This checkout has expired. Place a new order after the previous one is closed.');
        if($order->provider==='credit'){$this->payCredit($order->id);return DB::table('raptor_shop_orders')->find($order->id);}
        if(!$order->approval_url){$result=$this->gateway->start($order);DB::table('raptor_shop_orders')->where('id',$order->id)->update($result+['status'=>'pending']);}
        return DB::table('raptor_shop_orders')->find($order->id);
    }
    public function accept(array $r): void
    {
        DB::transaction(function()use($r){
            $o=DB::table('raptor_shop_orders')->where('public_id',$r['order'])->lockForUpdate()->first();
            if(!$o||$o->provider!==$r['provider']||$o->mode!==$r['mode'])throw new \RuntimeException('Payment order mismatch.');
            if((int)$o->total!==$r['amount']||$o->currency!==$r['currency'])throw new \RuntimeException('Payment amount or currency mismatch.');
            if($o->subscription_id&&$o->subscription_id!==$r['subscription'])throw new \RuntimeException('Subscription mismatch.');
            if($o->deleted_at){$this->settings->audit('payment.after_deletion',(string)$o->id,['reference'=>$r['reference']]);DB::table('raptor_shop_orders')->where('id',$o->id)->update(['review_hold_at'=>now()]);$o->review_hold_at=now();}
            $key=['provider'=>$o->provider,'mode'=>$o->mode,'reference'=>$r['reference']];
            $existing=DB::table('raptor_shop_cycles')->where($key)->first();
            if($existing){if((int)$existing->order_id!==(int)$o->id)throw new \RuntimeException('Receipt already belongs to another order.');return;}
            $end=$r['period_end']??$r['sale_time']->addMonthsNoOverflow((int)$o->months);
            DB::table('raptor_shop_cycles')->insert($key+['order_id'=>$o->id,'currency'=>$o->currency,'amount'=>$o->total,'period_end'=>$end,'invoice_snapshot'=>json_encode(['invoice_format'=>$this->settings->invoiceFormat(),'seller'=>json_decode($o->billing_snapshot,true),'subtotal'=>$o->subtotal,'discount'=>$o->discount,'tax'=>$o->tax,'total'=>$o->total,'months'=>$o->months]),'created_at'=>now()]);
            $until=$o->paid_until&&CarbonImmutable::parse($o->paid_until)->gt($end)?$o->paid_until:$end;
            DB::table('raptor_shop_orders')->where('id',$o->id)->update(['subscription_id'=>$r['subscription'],'status'=>$o->deleted_at?'deleted':(($o->review_hold_at||($o->cancelled_at&&!$o->paid_at))?'review':'paid'),'review_hold_at'=>$o->review_hold_at??(($o->cancelled_at&&!$o->paid_at)?now():null),'paid_at'=>$o->paid_at??now(),'paid_until'=>$until,'updated_at'=>now()]);
            DB::table('raptor_shop_coupon_uses')->where('order_id',$o->id)->update(['status'=>'redeemed','updated_at'=>now()]);
        },3);
    }
    public function payCredit(int $id): void
    {
        DB::transaction(function()use($id){
            $o=DB::table('raptor_shop_orders')->where('id',$id)->lockForUpdate()->first();
            if(!$o||$o->provider!=='credit'||$o->cancelled_at||$o->deleted_at||$o->review_hold_at)return;
            if($o->paid_until&&now()->lt($o->paid_until))return;
            $start=$o->paid_until?CarbonImmutable::parse($o->paid_until):CarbonImmutable::now();
            // No back-billing for time spent suspended: restart the period when paid.
            if($start->lt(now()))$start=CarbonImmutable::now();
            $end=$start->addMonthsNoOverflow((int)$o->months);$reference='wallet-'.$id.'-'.($o->paid_until??'initial');
            if((int)$o->total>0)$this->wallet->adjust($o->user_id,$o->currency,-(int)$o->total,$reference,'Recurring Raptor hosting order '.$o->public_id);
            $this->accept(['order'=>$o->public_id,'provider'=>'credit','mode'=>$o->mode,'reference'=>$reference,'subscription'=>'wallet-'.$id,'currency'=>$o->currency,'amount'=>(int)$o->total,'period_end'=>$end]);
        },3);
    }
    private function availableNode(object $product): ?object
    {
        $nodes=DB::table('raptor_shop_product_nodes')->where('product_id',$product->id)->pluck('node_id');
        foreach(Node::whereIn('id',$nodes)->where('maintenance_mode',false)->get() as $node){
            $memory=(int)Server::where('node_id',$node->id)->sum('memory');$disk=(int)Server::where('node_id',$node->id)->sum('disk');
            if($memory+(int)$product->memory<=(int)$node->memory && $disk+(int)$product->disk<=(int)$node->disk && AllocationBundle::select((int)$product->egg_id,$product->environment,(int)$node->id,true)!==null)return $node;
        }return null;
    }
    public function provision(int $id): void
    {
        Cache::lock('raptor-shop-placement',120)->block(5,function()use($id){
            $o=DB::table('raptor_shop_orders')->find($id);if(!$o||$o->status!=='paid'||!$o->paid_until||now()->gte($o->paid_until)||$o->review_hold_at||$o->deleted_at)return;
            if($this->banned((int)$o->user_id))return;
            foreach(DB::table('raptor_shop_order_items')->where('order_id',$id)->where('status','pending')->get() as $item){
                try{
                    (function()use($item,$o){
                        if(!DB::table('raptor_shop_order_items')->where('id',$item->id)->where('status','pending')->update(['status'=>'provisioning','updated_at'=>now()]))return;
                        $item=DB::table('raptor_shop_order_items')->where('id',$item->id)->first();
                        $existing=Server::where('external_id',$item->provision_key)->first();
                        if($existing){DB::table('raptor_shop_order_items')->where('id',$item->id)->update(['server_id'=>$existing->id,'status'=>'review','updated_at'=>now()]);return;}
                        $p=json_decode($item->product_snapshot,true);$node=null;$allocation=null;
                        foreach($p['node_ids'] as $nid){
                            $candidate=Node::whereKey($nid)->first();if(!$candidate||$candidate->maintenance_mode)continue;
                            if(Server::where('node_id',$nid)->sum('memory')+$p['memory']>$candidate->memory||Server::where('node_id',$nid)->sum('disk')+$p['disk']>$candidate->disk)continue;
                            $bundle=AllocationBundle::select((int)$p['egg_id'],$item->environment_snapshot,(int)$nid);if($bundle){$node=$candidate;$allocation=$bundle['primary'];break;}
                        }
                        if(!$node)throw new \RuntimeException('No free node capacity/allocation.');
                        $egg=Egg::findOrFail($p['egg_id']);
                        $data=['external_id'=>$item->provision_key,'name'=>$p['customer_server_name']??$p['name'],'owner_id'=>$o->user_id,'node_id'=>$node->id,'allocation_id'=>$allocation->id,'allocation_additional'=>$bundle['additional'],'_raptor_shop'=>true,'egg_id'=>$egg->id,'nest_id'=>$egg->nest_id,'memory'=>$p['memory'],'swap'=>$p['swap'],'disk'=>$p['disk'],'cpu'=>$p['cpu'],'io'=>$p['io'],'database_limit'=>$p['database_limit'],'allocation_limit'=>max((int)$p['allocation_limit'],count($bundle['additional'])+1),'backup_limit'=>$p['backup_limit'],'image'=>$p['docker_image'],'startup'=>$p['startup'],'environment'=>$bundle['environment'],'start_on_completion'=>true,'skip_scripts'=>false];
                        DB::table('raptor_shop_order_items')->where('id',$item->id)->update(['status'=>'provisioning','updated_at'=>now()]);
                        $server=app(ServerCreationService::class)->handle($data);
                        DB::table('raptor_shop_order_items')->where('id',$item->id)->update(['server_id'=>$server->id,'status'=>'provisioned','paid_until'=>$o->paid_until,'updated_at'=>now()]);
                    })();
                }catch(\Throwable $e){
                    DB::table('raptor_shop_order_items')->where('id',$item->id)->update(['server_id'=>Server::where('external_id',$item->provision_key)->value('id'),'status'=>'review','updated_at'=>now()]);
                    $this->settings->audit('provision.review',(string)$item->id,['error_class'=>get_class($e)]);
                }
            }
        });
    }
    public function banned(int $user): bool
    {return DB::table('raptor_shop_bans')->where('user_id',$user)->whereNull('revoked_at')->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>',now()))->exists();}
    public function cancel(object $o): void
    {
        $this->gateway->cancel($o);
        DB::table('raptor_shop_orders')->where('id',$o->id)->update(['cancelled_at'=>now(),'updated_at'=>now()]);
        if(!$o->paid_at){DB::table('raptor_shop_orders')->where('id',$o->id)->update(['status'=>'cancelled']);DB::table('raptor_shop_order_items')->where('order_id',$o->id)->update(['status'=>'cancelled']);DB::table('raptor_shop_coupon_uses')->where('order_id',$o->id)->update(['status'=>'released']);}
    }
    public function maintain(): void
    {
        foreach(DB::table('raptor_shop_orders')->whereIn('status',['pending','payment_setup'])->whereNull('paid_at')->whereNull('cancelled_at')->where('expires_at','<',now())->get() as $expired){
            try{$this->cancel($expired);}catch(\Throwable $e){$this->settings->audit('checkout.expiry_review',(string)$expired->id,['error_class'=>get_class($e)]);}
        }
        DB::table('raptor_shop_order_items')->where('status','provisioning')->where('updated_at','<',now()->subMinutes(10))->update(['status'=>'review','updated_at'=>now()]);
        foreach(DB::table('raptor_shop_orders')->whereNull('deleted_at')->whereNotNull('paid_until')->orderBy('id')->cursor() as $o){
            Cache::lock('raptor-shop-order-'.$o->id,180)->get(function()use($o){
                try{
                    if(!$o->review_hold_at){
                        if($o->provider==='credit'){try{$this->payCredit($o->id);}catch(ValidationException){}}
                        elseif(now()->gte($o->paid_until)){foreach($this->gateway->recentReceipts($o) as $r)$this->accept($r);}
                    }
                    $o=DB::table('raptor_shop_orders')->find($o->id);
                    $overdue=now()->gte(CarbonImmutable::parse($o->paid_until)->addHours((int)$this->settings->get('suspend_hours')));
                    $banned=$this->banned($o->user_id);
                    foreach(DB::table('raptor_shop_order_items')->where('order_id',$o->id)->whereNotNull('server_id')->get() as $item){
                        $server=Server::find($item->server_id);if(!$server)continue;
                        if($overdue||$o->review_hold_at||$banned){
                            if(!$server->isSuspended()){
                                app(SuspensionService::class)->toggle($server,'suspend');
                                DB::table('raptor_shop_order_items')->where('id',$item->id)->update(['suspended_at'=>now()]);
                            }
                        }elseif($item->suspended_at){
                            app(SuspensionService::class)->toggle($server,'unsuspend');
                            DB::table('raptor_shop_order_items')->where('id',$item->id)->update(['suspended_at'=>null]);
                        }
                    }
                    if($overdue&&!$o->suspended_at)DB::table('raptor_shop_orders')->where('id',$o->id)->update(['suspended_at'=>now()]);
                    if(!$overdue&&!$o->review_hold_at&&!$banned){DB::table('raptor_shop_orders')->where('id',$o->id)->update(['suspended_at'=>null]);$this->provision($o->id);}
                    // Payment risk holds are reviewed by admins; they never cause automatic deletion.
                    if(!$overdue||$o->review_hold_at||!$o->suspended_at)return;
                    $deadline=CarbonImmutable::parse($o->suspended_at)->addDays((int)$this->settings->get('delete_days'));
                    if(now()->lt($deadline))return;
                    // Reconciliation above must succeed. Stop collection and check pending payments.
                    $this->gateway->terminate($o);
                    if($o->provider!=='credit'){
                        foreach($this->gateway->recentReceipts($o) as $receipt)$this->accept($receipt);
                    }
                    DB::transaction(function()use($o){
                        // Serialize the final decision against incoming payment receipt writes.
                        $fresh=DB::table('raptor_shop_orders')->where('id',$o->id)->lockForUpdate()->first();
                        if(!$fresh||$fresh->deleted_at||now()->lt($fresh->paid_until)||$fresh->review_hold_at)return;
                        foreach(DB::table('raptor_shop_order_items')->where('order_id',$o->id)->whereNotNull('server_id')->get() as $item){
                            $server=Server::find($item->server_id);
                            if($server)app(ServerDeletionService::class)->handle($server);
                            DB::table('raptor_shop_order_items')->where('id',$item->id)->update(['status'=>'deleted','updated_at'=>now()]);
                        }
                        DB::table('raptor_shop_orders')->where('id',$o->id)->update(['deleted_at'=>now(),'status'=>'deleted','cancelled_at'=>$fresh->cancelled_at??now(),'updated_at'=>now()]);
                        $this->settings->audit('order.deleted_overdue',(string)$o->id);
                    });

                }catch(\Throwable $e){$this->settings->audit('maintenance.blocked',(string)$o->id,['error_class'=>get_class($e)]);}
            });
        }
        foreach(DB::table('raptor_shop_orders')->where('status','paid')->whereNull('deleted_at')->pluck('id') as $id)$this->provision($id);
    }
}
