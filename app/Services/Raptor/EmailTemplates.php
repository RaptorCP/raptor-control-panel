<?php
namespace Pterodactyl\Services\Raptor;
use Illuminate\Support\Facades\DB;
use Illuminate\Notifications\Messages\MailMessage;
final class EmailTemplates {
 public const TYPES=['ServerInstalled'=>'Server installed','AccountCreated'=>'Account created','SendPasswordReset'=>'Password reset','AddedToServer'=>'Subuser added','RemovedFromServer'=>'Subuser removed','MailTested'=>'Mail test'];
 public static function defaults(string $key): array {return ['subject'=>'','title'=>self::TYPES[$key],'intro'=>'','footer'=>'','banner'=>'','logo'=>'','colour'=>'#2563eb','background'=>'#f1f5f9','button'=>''];}
 public static function get(string $key): array {return array_replace(self::defaults($key),json_decode(DB::table('raptor_email_templates')->where('key',$key)->value('settings')??'{}',true)?:[]);}
 public static function apply(string $key,MailMessage $message): MailMessage {
  try {$s=self::get($key); if($s['subject']!=='')$message->subject($s['subject']); if($s['button']!=='' && $message->actionUrl)$message->action($s['button'],$message->actionUrl); return $message->view(['raptor-shop.email-template','vendor.notifications.email-plain'],array_merge($message->data(),['design'=>$s]));} catch(\Throwable $e){report($e);return $message;}
 }
}
