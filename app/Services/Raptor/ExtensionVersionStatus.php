<?php
namespace Pterodactyl\Services\Raptor;
/** Uses Blueprint's existing metadata; displays current when no newer version is detected. */
final class ExtensionVersionStatus
{
    private static function value(mixed $value): ?string
    {
        if (is_int($value) || (is_float($value) && is_finite($value))) $value=(string)$value;
        if (!is_string($value) || strlen($value)>96) return null;
        $value=trim($value);
        return $value!=='' && !in_array(strtolower($value),['unknown','rolling','latest','::v'],true) ? $value : null;
    }
    private static function normal(string $value): string
    {
        $value=preg_replace('/^v(?=\d)/i','',$value);
        if (preg_match('/^\d+(?:\.\d+){0,3}(?:-(?:dev|alpha|beta|rc)(?:[.-]?\d+)?)?(?:\+[a-z0-9.-]+)?$/i',$value)) {
            $value=explode('+',strtolower($value),2)[0];
            $parts=explode('-',$value,2);
            $numbers=explode('.',$parts[0]);
            while(count($numbers)<3)$numbers[]='0';
            return implode('.',$numbers).(isset($parts[1])?'-'.$parts[1]:'');
        }
        return $value;
    }
    public static function compare(mixed $installed, mixed $metadata): array
    {
        $unknown=['state'=>'unknown','label'=>'Not verified','latest'=>null];
        $installed=self::value($installed);
        if (!$installed || !is_array($metadata)) return $unknown;
        $latest=self::value($metadata['latest_version']??null);
        $local=self::value($metadata['local_version']??null);
        if (!$latest) return $unknown;
        $a=self::normal($installed);$b=self::normal($latest);
        if ($a===$b) return ['state'=>'current','label'=>'Up to date','latest'=>$latest];
        $comparison=null;
        $numeric='/^\d+(?:\.\d+){2,3}(?:-(?:dev|alpha|beta|rc)(?:[.-]?\d+)?)?$/';
        if (preg_match($numeric,$a) && preg_match($numeric,$b)) $comparison=version_compare($a,$b);
        elseif (preg_match('/^beta-\d{4}-(?:0[1-9]|1[0-2])$/',$a) && preg_match('/^beta-\d{4}-(?:0[1-9]|1[0-2])$/',$b)) $comparison=strcmp($a,$b);
        if ($comparison!==null && $comparison<0) return ['state'=>'outdated','label'=>'Update available','latest'=>$latest];
        if ($comparison!==null && $comparison>0) return ['state'=>'current','label'=>'Up to date','latest'=>$latest];
        return $unknown;
    }
}
