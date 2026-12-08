<?php
namespace Pterodactyl\Services\Raptor;
use Psr\Http\Message\StreamInterface;
final class BackupIntegrityService
{
    public const MAX_BYTES = PHP_INT_MAX;
    public function verify(StreamInterface $body, string $checksum, int $expected): array
    {
        if ($expected<1 || $expected>self::MAX_BYTES) throw new VerificationException('Backup has no valid recorded size.');
        if (!preg_match('/^(sha256|sha1|md5):([a-f0-9]+)$/iD',$checksum,$m) || strlen($m[2])!==['sha256'=>64,'sha1'=>40,'md5'=>32][strtolower($m[1])]) throw new VerificationException('Unsupported or malformed backup checksum.');
        $hash=hash_init(strtolower($m[1]));$bytes=0;$start=microtime(true);
        while (!$body->eof()) {
            if (microtime(true)-$start>14400) throw new VerificationException('Verification timed out.');
            $chunk=$body->read(1048576);
            if ($chunk==='' && !$body->eof()) throw new VerificationException('Backup stream stalled.');
            $bytes+=strlen($chunk);
            if ($bytes>$expected || $bytes>self::MAX_BYTES) throw new VerificationException('Downloaded backup size exceeds the recorded size.');
            hash_update($hash,$chunk);
        }
        if ($bytes!==$expected) throw new VerificationException('Downloaded backup is incomplete.');
        if (!hash_equals(strtolower($m[2]),hash_final($hash))) throw new VerificationException('Backup checksum mismatch.');
        return ['status'=>'ok','detail'=>'Downloaded bytes and checksum match the backup record. No files were restored.','at'=>time(),'bytes'=>$bytes];
    }
}
