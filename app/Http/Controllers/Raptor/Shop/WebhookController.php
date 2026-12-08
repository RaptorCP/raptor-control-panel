<?php
namespace Pterodactyl\Http\Controllers\Raptor\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Crypt};
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Raptor\Shop\{Gateway,Orders,Settings};
final class WebhookController extends Controller
{
    public function __invoke(Request $r,string $provider,string $mode,Gateway $gateway,Orders $orders,Settings $settings)
    {
        $event=$gateway->verify($provider,$mode,$r);$id=$event['id']??null;abort_unless(is_string($id)&&strlen($id)<=190,400);
        $type=$event['type']??$event['event_type']??'';
        DB::table('raptor_shop_webhooks')->insertOrIgnore(['provider'=>$provider,'mode'=>$mode,'event_id'=>$id,'event_type'=>$type,'payload_hash'=>hash('sha256',$r->getContent()),'payload'=>Crypt::encryptString($r->getContent()),'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);
        return DB::transaction(function()use($provider,$mode,$id,$type,$event,$gateway,$orders,$settings){
            $row=DB::table('raptor_shop_webhooks')->where(['provider'=>$provider,'mode'=>$mode,'event_id'=>$id])->lockForUpdate()->first();if($row->status==='processed')return response()->json(['received'=>true]);
            $receipt=$gateway->receipt($provider,$mode,$event);
            if($receipt)$orders->accept($receipt);
            // Refunds/disputes enter review rather than silently provisioning or deleting.
            if(str_contains(strtolower($type),'refund')||str_contains(strtolower($type),'dispute')||str_contains(strtolower($type),'revers')){
                $public=$gateway->riskOrder($provider,$mode,$event);
                if($public)DB::table('raptor_shop_orders')->where(['public_id'=>$public,'provider'=>$provider,'mode'=>$mode])->update(['review_hold_at'=>now(),'status'=>'review','updated_at'=>now()]);
                $settings->audit('payment.risk_event',$id,['provider'=>$provider,'type'=>$type]);
                DB::table('raptor_shop_webhooks')->where('id',$row->id)->update(['status'=>'review','updated_at'=>now()]);
                return response()->json(['received'=>true,'review'=>true]);
            }
            DB::table('raptor_shop_webhooks')->where('id',$row->id)->update(['status'=>'processed','processed_at'=>now(),'updated_at'=>now()]);
            return response()->json(['received'=>true]);
        },3);
    }
}
