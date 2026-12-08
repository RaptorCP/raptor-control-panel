<?php
namespace Pterodactyl\Services\Raptor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
final class Settings
{
    public const DEFAULTS=['enabled'=>false,'registration'=>false,'currency'=>'GBP','mode'=>'sandbox','stripe_enabled'=>false,'paypal_enabled'=>false,'tax_bps'=>0,'delete_days'=>7,'suspend_hours'=>24,'terms'=>'','terms_version'=>'1','invoice_prefix'=>'RAP','invoice_separator'=>'-','invoice_digits'=>8,'invoice_year'=>false,'invoice_name'=>'Raptor Shop','invoice_address'=>'','invoice_tax_id'=>''];
    public function get(string $key, mixed $default=null): mixed
    {
        $v=DB::table('raptor_shop_settings')->where('key',$key)->value('value');
        return $v===null ? (self::DEFAULTS[$key]??$default) : json_decode(Crypt::decryptString($v),true,512,JSON_THROW_ON_ERROR);
    }
    public function put(string $key,mixed $value): void
    {
        DB::table('raptor_shop_settings')->updateOrInsert(['key'=>$key],['value'=>Crypt::encryptString(json_encode($value,JSON_THROW_ON_ERROR)),'updated_at'=>now(),'created_at'=>now()]);
    }

    public function invoiceFormat(): array
    {
        return [
            'prefix' => (string)$this->get('invoice_prefix'),
            'separator' => (string)$this->get('invoice_separator'),
            'digits' => (int)$this->get('invoice_digits'),
            'year' => (bool)$this->get('invoice_year'),
        ];
    }

    public static function invoiceNumber(object $invoice): string
    {
        $snapshot = json_decode($invoice->invoice_snapshot, true) ?: [];

        $format = $snapshot['invoice_format'] ?? [
            'prefix' => 'RAP',
            'separator' => '-',
            'digits' => 8,
            'year' => false,
        ];

        $parts = [];

        if ($format['prefix'] !== '') {
            $parts[] = $format['prefix'];
        }

        if ($format['year']) {
            $parts[] = \Carbon\Carbon::parse(
                $invoice->created_at
            )->format('Y');
        }

        $parts[] = str_pad(
            (string)$invoice->id,
            max(4, min(12, (int)$format['digits'])),
            '0',
            STR_PAD_LEFT
        );

        return implode($format['separator'], $parts);
    }

    public function credential(string $provider,string $mode,string $field): string
    {
        $v=$this->get($provider.'_'.$mode.'_'.$field,'');
        if(!is_string($v)||$v==='')throw new \RuntimeException('Payment provider configuration is incomplete.');
        return $v;
    }
    public function audit(string $event,string $subject,array $details=[],?int $actor=null): void
    {
        DB::table('raptor_shop_audit')->insert(['actor_id'=>$actor,'event'=>$event,'subject'=>$subject,'details'=>json_encode($details,JSON_THROW_ON_ERROR),'created_at'=>now()]);
    }
}
