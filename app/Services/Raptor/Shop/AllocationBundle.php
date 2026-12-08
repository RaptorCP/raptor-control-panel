<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
use Pterodactyl\Models\{Allocation,Node,Server};
/** Select existing allocations only. Creation claims the complete bundle atomically. */
final class AllocationBundle
{
 public static function variables(int $egg): array {
  return DB::table('egg_variables')->where('egg_id',$egg)->get()->filter(fn($v)=>preg_match('/(?:^|_)PORT(?:_|$)|PORT$/i',$v->env_variable))->all();
 }
 public static function select(int $egg,string $encrypted,int $node,bool $plan=false): ?array {
  $env=json_decode(Crypt::decryptString($encrypted),true,512,JSON_THROW_ON_ERROR);
  $variables=self::variables($egg);
  $free=Allocation::where('node_id',$node)->whereNull('server_id')->orderBy('port')->orderBy('id')->get();
  foreach($free as $primary){
   try{$resolved=$plan?AstroneerSetup::plan($egg,$env):AstroneerSetup::resolve($egg,$env,$primary);}catch(\Illuminate\Validation\ValidationException){continue;}
   $ids=[$primary->id];$ports=[$primary->port];$ok=true;
   foreach($variables as $variable){
    $key=$variable->env_variable;
    if(in_array(strtoupper($key),['SERVER_PORT','GAME_PORT','PORT'],true)){
     if(app('validator')->make(['v'=>(string)$primary->port],['v'=>$variable->rules])->fails()){$ok=false;break;}
     $resolved[$key]=(string)$primary->port;continue;
    }
    $chosen=null;
    foreach($free as $allocation){
     if($allocation->ip!==$primary->ip||in_array($allocation->port,$ports,true)||$allocation->port<1||$allocation->port>65535)continue;
     if(app('validator')->make(['v'=>(string)$allocation->port],['v'=>$variable->rules])->passes()){$chosen=$allocation;break;}
    }
    if(!$chosen){$ok=false;break;}
    $ids[]=$chosen->id;$ports[]=$chosen->port;$resolved[$key]=(string)$chosen->port;
   }
   if($ok){try{CustomerSteamCredentials::validatePlan($egg,EnvironmentDefaults::resolve($egg,$resolved));}catch(\Illuminate\Validation\ValidationException){continue;}}
   if($ok)return ['primary'=>$primary,'additional'=>array_slice($ids,1),'environment'=>$resolved];
  }
  return null;
 }
 public static function capacity(object $node,object $product): bool {
  return !$node->maintenance_mode && (int)$product->memory>0 && (int)$product->disk>0
   && (int)Server::where('node_id',$node->id)->sum('memory')+(int)$product->memory<=(int)$node->memory
   && (int)Server::where('node_id',$node->id)->sum('disk')+(int)$product->disk<=(int)$node->disk;
 }
 /** Called inside ServerCreationService's existing database transaction. */
 public static function lockForCreation(array $data): void {
  if(DB::transactionLevel()<1)throw new \LogicException('Allocation claiming requires a database transaction.');
  $node=Node::whereKey($data['node_id'])->lockForUpdate()->firstOrFail();
  if(!empty($data['_raptor_shop'])&&!self::capacity($node,(object)$data))throw new \RuntimeException('Node capacity changed before provisioning.');
  $ids=array_values(array_unique(array_map('intval',array_merge([$data['allocation_id']],$data['allocation_additional']??[]))));sort($ids);
  $rows=Allocation::whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();
  if($rows->count()!==count($ids))throw new \RuntimeException('An allocation is missing.');
  foreach($rows as $row)if($row->server_id!==null||(int)$row->node_id!==(int)$node->id)throw new \RuntimeException('An allocation is already assigned or belongs to another node.');
  if(!empty($data['_raptor_shop'])){
   $primary=$rows->firstWhere('id',(int)$data['allocation_id']);$ports=[];
   foreach($rows as $row){if($row->ip!==$primary->ip||in_array($row->port,$ports,true))throw new \RuntimeException('Shop allocations must have distinct ports on one IP.');$ports[]=$row->port;}
  }
 }
}
