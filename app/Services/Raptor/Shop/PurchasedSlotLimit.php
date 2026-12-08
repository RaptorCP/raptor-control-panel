<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Validation\ValidationException;
final class PurchasedSlotLimit
{
 public static function check(int $serverId,string $key,mixed $value): void {
  if(!Schema::hasTable('raptor_shop_order_items'))return;
  $snapshot=DB::table('raptor_shop_order_items')->where('server_id',$serverId)->value('product_snapshot');
  if(!$snapshot)return;
  $p=json_decode($snapshot,true);
  if(($p['purchase_basis']??null)==='slots'&&($p['slot_variable']??null)===$key&&(string)$value!==(string)$p['purchased_units'])
   throw ValidationException::withMessages(['value'=>'This player limit is part of your purchased plan. Contact support to change it.']);
 }
}
