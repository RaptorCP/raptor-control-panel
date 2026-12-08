<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Carbon\CarbonImmutable;
final class Gateway
{
    public function __construct(private Settings $settings){}
    private function stripe(string $mode,string $method,string $path,array $data=[],?string $key=null): array
    {
        $request=Http::withToken($this->settings->credential('stripe',$mode,'secret'))->withHeaders(['Stripe-Version'=>'2024-06-20'])->timeout(25)->connectTimeout(8);
        if($key)$request=$request->withHeaders(['Idempotency-Key'=>$key]);
        $response=$method==='GET'?$request->get('https://api.stripe.com/v1/'.$path,$data):$request->asForm()->send($method,'https://api.stripe.com/v1/'.$path,['form_params'=>$data]);
        if(!$response->successful())throw new \RuntimeException('Stripe request failed; check provider settings and payment logs.');
        return $response->json();
    }
    private function paypal(string $mode,string $method,string $path,array $data=[],?string $key=null): array
    {
        $host=$mode==='live'?'https://api-m.paypal.com':'https://api-m.sandbox.paypal.com';
        $token=Http::withBasicAuth($this->settings->credential('paypal',$mode,'client'),$this->settings->credential('paypal',$mode,'secret'))->asForm()->timeout(20)->post($host.'/v1/oauth2/token',['grant_type'=>'client_credentials']);
        if(!$token->successful()||!$token->json('access_token'))throw new \RuntimeException('PayPal authentication failed.');
        $request=Http::withToken($token->json('access_token'))->acceptJson()->timeout(25)->connectTimeout(8);
        if($key)$request=$request->withHeaders(['PayPal-Request-Id'=>substr(hash('sha256',$key),0,38)]);
        $response=$method==='GET'?$request->get($host.$path,$data):$request->send($method,$host.$path,['json'=>$data]);
        if(!$response->successful())throw new \RuntimeException('PayPal request failed; check provider settings and payment logs.');
        return $response->json()??[];
    }
    public function start(object $order): array
    {
        $return=url('/shop/orders/'.$order->public_id);$total=(int)$order->total;
        if($total<100)throw new \RuntimeException('Provider subscriptions require a minimum total of 1.00; use account credit for lower totals.');
        if($order->provider==='stripe'){
            $s=$this->stripe($order->mode,'POST','checkout/sessions',[
                'mode'=>'subscription','client_reference_id'=>$order->public_id,'success_url'=>$return.'?returned=1','cancel_url'=>url('/shop/basket'),
                'subscription_data'=>['metadata'=>['raptor_order'=>$order->public_id]],
                'line_items'=>[['quantity'=>1,'price_data'=>['currency'=>strtolower($order->currency),'unit_amount'=>$total,'recurring'=>['interval'=>'month','interval_count'=>(int)$order->months],'product_data'=>['name'=>'Raptor Shop order '.$order->public_id]]]],
            ],'shop-checkout-'.$order->public_id);
            return ['approval_url'=>$s['url'],'subscription_id'=>null,'checkout_id'=>$s['id']];
        }
        $product=$this->paypal($order->mode,'POST','/v1/catalogs/products',['name'=>'Raptor Shop '.$order->public_id,'type'=>'SERVICE','category'=>'SOFTWARE'],'product-'.$order->public_id);
        $plan=$this->paypal($order->mode,'POST','/v1/billing/plans',[
            'product_id'=>$product['id'],'name'=>'Raptor recurring hosting','status'=>'ACTIVE',
            'billing_cycles'=>[['frequency'=>['interval_unit'=>'MONTH','interval_count'=>(int)$order->months],'tenure_type'=>'REGULAR','sequence'=>1,'total_cycles'=>0,'pricing_scheme'=>['fixed_price'=>['value'=>Money::format($total),'currency_code'=>$order->currency]]]],
            'payment_preferences'=>['auto_bill_outstanding'=>false,'payment_failure_threshold'=>1],
        ],'plan-'.$order->public_id);
        $s=$this->paypal($order->mode,'POST','/v1/billing/subscriptions',['plan_id'=>$plan['id'],'custom_id'=>$order->public_id,'application_context'=>['brand_name'=>'Raptor Shop','shipping_preference'=>'NO_SHIPPING','user_action'=>'SUBSCRIBE_NOW','return_url'=>$return.'?returned=1','cancel_url'=>url('/shop/basket')]],'subscription-'.$order->public_id);
        $approve=collect($s['links'])->firstWhere('rel','approve')['href']??null;
        if(!$approve)throw new \RuntimeException('PayPal did not return an approval URL.');
        return ['approval_url'=>$approve,'subscription_id'=>$s['id']];
    }
    public function verify(string $provider,string $mode,Request $request): array
    {
        if(!in_array($mode,['sandbox','live'],true)||strlen($request->getContent())>1048576)abort(400);
        if($provider==='stripe'){
            $sig=$request->header('Stripe-Signature','');preg_match('/(?:^|,)t=(\d+)(?:,|$)/',$sig,$t);preg_match_all('/(?:^|,)v1=([a-f0-9]{64})(?:,|$)/',$sig,$values);
            if(!isset($t[1])||abs(time()-(int)$t[1])>300)abort(400,'Invalid webhook timestamp.');
            $expected=hash_hmac('sha256',$t[1].'.'.$request->getContent(),$this->settings->credential('stripe',$mode,'webhook'));
            $valid=false;foreach($values[1] as $value)$valid=$valid||hash_equals($expected,$value);
            if(!$valid)abort(400,'Invalid webhook signature.');
            $event=json_decode($request->getContent(),true,512,JSON_THROW_ON_ERROR);
            if(($event['livemode']??null)!==($mode==='live'))abort(400,'Payment mode mismatch.');
            return $event;
        }
        if($provider!=='paypal')abort(404);
        $event=json_decode($request->getContent(),true,512,JSON_THROW_ON_ERROR);
        $verified=$this->paypal($mode,'POST','/v1/notifications/verify-webhook-signature',[
            'auth_algo'=>$request->header('PAYPAL-AUTH-ALGO'),'cert_url'=>$request->header('PAYPAL-CERT-URL'),
            'transmission_id'=>$request->header('PAYPAL-TRANSMISSION-ID'),'transmission_sig'=>$request->header('PAYPAL-TRANSMISSION-SIG'),'transmission_time'=>$request->header('PAYPAL-TRANSMISSION-TIME'),
            'webhook_id'=>$this->settings->credential('paypal',$mode,'webhook'),'webhook_event'=>$event]);
        if(($verified['verification_status']??'')!=='SUCCESS')abort(400,'Invalid webhook signature.');
        return $event;
    }
    public function receipt(string $provider,string $mode,array $event): ?array
    {
        if($provider==='stripe'){
            if(($event['type']??'')!=='invoice.paid')return null;
            $id=$event['data']['object']['id']??'';
            if(!preg_match('/^in_[A-Za-z0-9]+$/D',$id))throw new \RuntimeException('Invalid invoice identifier.');
            $invoice=$this->stripe($mode,'GET','invoices/'.$id);
            if(($invoice['status']??'')!=='paid'||!($invoice['paid']??false))return null;
            $sid=$invoice['subscription']??'';if(!is_string($sid)||!preg_match('/^sub_[A-Za-z0-9]+$/D',$sid))return null;
            $sub=$this->stripe($mode,'GET','subscriptions/'.$sid);
            $lines=$invoice['lines']['data']??[];
            if(count($lines)!==1||($lines[0]['type']??'')!=='subscription'||($lines[0]['proration']??true))throw new \RuntimeException('Unexpected subscription invoice; manual review required.');
            return ['order'=>$sub['metadata']['raptor_order']??'','subscription'=>$sid,'reference'=>$id,'amount'=>(int)$invoice['amount_paid'],'currency'=>strtoupper($invoice['currency']),'period_end'=>CarbonImmutable::createFromTimestampUTC((int)$lines[0]['period']['end']),'mode'=>$mode,'provider'=>$provider];
        }
        if(($event['event_type']??'')!=='PAYMENT.SALE.COMPLETED')return null;
        $sale=$event['resource'];$sid=$sale['billing_agreement_id']??'';
        if(!preg_match('/^I-[A-Z0-9]+$/D',$sid))return null;
        $sub=$this->paypal($mode,'GET','/v1/billing/subscriptions/'.$sid);
        // Use this sale's timestamp as its billing anchor, not an unrelated later webhook.
        return ['order'=>$sub['custom_id']??'','subscription'=>$sid,'reference'=>$sale['id'],'amount'=>Money::parse((string)$sale['amount']['total']),'currency'=>strtoupper($sale['amount']['currency']),'sale_time'=>CarbonImmutable::parse($sale['create_time']),'mode'=>$mode,'provider'=>$provider];
    }
    public function cancel(object $o): void
    {
        if(!$o->subscription_id){
            if($o->provider==='stripe'&&!empty($o->checkout_id)){
                $session=$this->stripe($o->mode,'GET','checkout/sessions/'.$o->checkout_id);
                if(($session['status']??'')==='open')$this->stripe($o->mode,'POST','checkout/sessions/'.$o->checkout_id.'/expire');
                elseif(!empty($session['subscription']))$this->stripe($o->mode,'DELETE','subscriptions/'.$session['subscription'],['invoice_now'=>'false','prorate'=>'false']);
            }elseif($o->provider!=='credit'&&$o->status==='payment_setup')throw new \RuntimeException('Payment setup outcome is unknown; administrator review required.');
            return;
        }
        if($o->provider==='stripe'){$sub=$this->stripe($o->mode,'GET','subscriptions/'.$o->subscription_id);if(($sub['status']??'')!=='canceled')$this->stripe($o->mode,'POST','subscriptions/'.$o->subscription_id,['cancel_at_period_end'=>'true'],'cancel-'.$o->public_id);}
        elseif($o->provider==='paypal'){$sub=$this->paypal($o->mode,'GET','/v1/billing/subscriptions/'.$o->subscription_id);if(!in_array($sub['status']??'',['CANCELLED','EXPIRED'],true))$this->paypal($o->mode,'POST','/v1/billing/subscriptions/'.$o->subscription_id.'/cancel',['reason'=>'Customer cancelled Raptor hosting']);}
    }
    /** Stop further collection and refuse cleanup while a payment can still settle. */
    public function terminate(object $o): void
    {
        if($o->provider==='credit')return;
        if(!$o->subscription_id)throw new \RuntimeException('Unlinked subscription needs review.');
        if($o->provider==='stripe'){
            $sub=$this->stripe($o->mode,'GET','subscriptions/'.$o->subscription_id);
            if(($sub['status']??'')!=='canceled')$this->stripe($o->mode,'DELETE','subscriptions/'.$o->subscription_id,['invoice_now'=>'false','prorate'=>'false']);
            $invoices=$this->stripe($o->mode,'GET','invoices',['subscription'=>$o->subscription_id,'limit'=>100]);
            if($invoices['has_more']??false)throw new \RuntimeException('Invoice history needs review before deletion.');
            foreach($invoices['data']??[] as $invoice){
                if(!in_array($invoice['status']??'',['open','draft'],true))continue;
                if($invoice['status']==='draft')throw new \RuntimeException('Draft invoice needs review before deletion.');
                if(!empty($invoice['payment_intent'])){
                    $intent=$this->stripe($o->mode,'GET','payment_intents/'.$invoice['payment_intent']);
                    if(in_array($intent['status']??'',['processing','succeeded','requires_capture'],true))throw new \RuntimeException('Payment is settling; deletion deferred.');
                }
                $void=$this->stripe($o->mode,'POST','invoices/'.$invoice['id'].'/void',[],'void-'.$invoice['id']);
                if(($void['status']??'')!=='void')throw new \RuntimeException('Invoice could not be closed.');
            }
        }else{
            $sub=$this->paypal($o->mode,'GET','/v1/billing/subscriptions/'.$o->subscription_id);
            if(!in_array($sub['status']??'',['CANCELLED','EXPIRED'],true))$this->paypal($o->mode,'POST','/v1/billing/subscriptions/'.$o->subscription_id.'/cancel',['reason'=>'Hosting expired after the configured grace period.']);
            $transactions=$this->paypal($o->mode,'GET','/v1/billing/subscriptions/'.$o->subscription_id.'/transactions',['start_time'=>now()->subDays(30)->utc()->format('Y-m-d\TH:i:s\Z'),'end_time'=>now()->utc()->format('Y-m-d\TH:i:s\Z')]);
            foreach($transactions['transactions']??[] as $sale)if(!in_array($sale['status']??'',['COMPLETED','REFUNDED','PARTIALLY_REFUNDED','DENIED','FAILED','REVERSED'],true))throw new \RuntimeException('Unsettled PayPal payment; deletion deferred.');
        }
    }
    /** Resolve a verified risk event to an existing invoice/subscription. */
    public function riskOrder(string $provider,string $mode,array $event): ?string
    {
        $type=strtolower($event['type']??$event['event_type']??'');
        if(!str_contains($type,'refund')&&!str_contains($type,'dispute')&&!str_contains($type,'revers'))return null;
        if($provider==='stripe'){
            $object=$event['data']['object']??[];
            $charge=$object['charge']??(($object['object']??'')==='charge'?($object['id']??null):null);
            if(!$charge)return null;
            $charge=$this->stripe($mode,'GET','charges/'.rawurlencode($charge));
            $invoice=$charge['invoice']??null;
            if(!$invoice)return null;
            $invoice=$this->stripe($mode,'GET','invoices/'.rawurlencode($invoice));
            $sid=$invoice['subscription']??null;if(!$sid)return null;
            $sub=$this->stripe($mode,'GET','subscriptions/'.rawurlencode($sid));
            return $sub['metadata']['raptor_order']??null;
        }
        $resource=$event['resource']??[];
        $sale=$resource['sale_id']??null;
        if(!$sale&&str_contains($type,'revers'))$sale=$resource['id']??null;
        if(!$sale)return null;
        $id=\Illuminate\Support\Facades\DB::table('raptor_shop_cycles')->where(['provider'=>$provider,'mode'=>$mode,'reference'=>$sale])->value('order_id');
        return $id?\Illuminate\Support\Facades\DB::table('raptor_shop_orders')->where('id',$id)->value('public_id'):null;
    }
    /** Reconcile recent provider receipts before any destructive overdue action. */
    public function recentReceipts(object $o): array
    {
        if(!$o->subscription_id)throw new \RuntimeException('Subscription is not linked; deletion blocked.');
        if($o->provider==='stripe'){
            $data=$this->stripe($o->mode,'GET','invoices',['subscription'=>$o->subscription_id,'status'=>'paid','limit'=>10]);$out=[];
            foreach($data['data'] as $inv){$r=$this->receipt('stripe',$o->mode,['type'=>'invoice.paid','data'=>['object'=>['id'=>$inv['id']]]]);if($r)$out[]=$r;}return $out;
        }
        $data=$this->paypal($o->mode,'GET','/v1/billing/subscriptions/'.$o->subscription_id.'/transactions',['start_time'=>now()->subDays(30)->utc()->format('Y-m-d\TH:i:s\Z'),'end_time'=>now()->utc()->format('Y-m-d\TH:i:s\Z')]);$out=[];
        foreach($data['transactions']??[] as $sale){if(($sale['status']??'')!=='COMPLETED')continue;$amount=$sale['amount_with_breakdown']['gross_amount'];$out[]=['order'=>$o->public_id,'subscription'=>$o->subscription_id,'reference'=>$sale['id'],'amount'=>Money::parse((string)$amount['value']),'currency'=>$amount['currency_code'],'sale_time'=>CarbonImmutable::parse($sale['time']),'provider'=>'paypal','mode'=>$o->mode];}return $out;
    }
}
