<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
final class Wallet
{
    public function balance(int $user,string $currency): int
    {return (int)(DB::table('raptor_shop_wallets')->where(['user_id'=>$user,'currency'=>$currency])->value('balance')??0);}
    public function adjust(int $user,string $currency,int $amount,string $key,string $reason,?int $actor=null): int
    {
        if($amount===0 || abs($amount)>9999999999 || trim($reason)==='')throw new \InvalidArgumentException('A valid amount and reason are required.');
        return DB::transaction(function()use($user,$currency,$amount,$key,$reason,$actor){
            DB::table('raptor_shop_wallets')->insertOrIgnore(['user_id'=>$user,'currency'=>$currency,'balance'=>0,'created_at'=>now(),'updated_at'=>now()]);
            $w=DB::table('raptor_shop_wallets')->where(['user_id'=>$user,'currency'=>$currency])->lockForUpdate()->first();
            $prior=DB::table('raptor_shop_wallet_entries')->where('idempotency_key',$key)->first();
            if($prior){if((int)$prior->wallet_id!==(int)$w->id||(int)$prior->amount!==$amount)throw new \RuntimeException('Adjustment reference conflict.');return (int)$prior->balance_after;}
            $balance=(int)$w->balance+$amount;
            if($balance<0)throw ValidationException::withMessages(['credit'=>'Insufficient account credit.']);
            DB::table('raptor_shop_wallets')->where('id',$w->id)->update(['balance'=>$balance,'updated_at'=>now()]);
            DB::table('raptor_shop_wallet_entries')->insert(['wallet_id'=>$w->id,'amount'=>$amount,'balance_after'=>$balance,'idempotency_key'=>$key,'actor_id'=>$actor,'reason'=>$reason,'created_at'=>now()]);
            return $balance;
        },3);
    }
}
