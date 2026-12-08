<?php
namespace Pterodactyl\Services\Raptor\Shop;
use InvalidArgumentException;
/** Pure integer pricing. No client-supplied total or resource value is trusted. */
final class UnitPricing
{
 public static function calculate(string $basis, int $minimum, int $maximum, int $step, mixed $units, int $unitPrice): array
 {
  if(!in_array($basis,['slots','ram'],true)||$minimum<1||$maximum<$minimum||$maximum>1000||$step<1||$step>1000||($maximum-$minimum)%$step!==0)
   throw new InvalidArgumentException('Invalid purchasing limits.');
  if(!(is_int($units)||(is_string($units)&&preg_match('/^[1-9][0-9]{0,3}$/D',$units))))throw new InvalidArgumentException('Choose a whole number of slots or GB.');
  $units=(int)$units;
  if($units<$minimum||$units>$maximum||($units-$minimum)%$step!==0)throw new InvalidArgumentException('The selected amount is outside the available range or step.');
  if($unitPrice<1||$unitPrice>99999999||$unitPrice*$units>999999999)throw new InvalidArgumentException('Invalid price or order value.');
  return ['units'=>$units,'amount'=>$unitPrice*$units,'memory'=>$basis==='ram'?$units*1024:null];
 }
}
