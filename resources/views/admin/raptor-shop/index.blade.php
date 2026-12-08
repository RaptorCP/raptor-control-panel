@extends('layouts.admin')
@section('title','Raptor Shop')
@section('content-header')<h1>Raptor Shop <small>{{ ucfirst($section) }}</small></h1>@endsection
@section('content')
<style>.shop-admin-nav{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:24px}.shop-admin-nav a{padding:10px 16px;border:1px solid #4e426a;border-radius:10px;background:#25253d;color:#ffd0a6}.shop-admin-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:22px}.shop-admin-field{display:block;margin:12px 0;font-weight:500}.shop-admin-field input,.shop-admin-field select,.shop-admin-field textarea{display:block;width:100%;margin-top:6px;padding:10px;color:#edf0fb;background:#101a2d;border:1px solid #50607a;border-radius:7px}.shop-admin-card{padding:20px;background:#172236;border:1px solid #38455e;border-radius:14px;margin-bottom:22px;min-width:0}.shop-admin-card h3{margin-top:0}.shop-admin-card table{width:100%}.shop-admin-card th,.shop-admin-card td{padding:12px;border-bottom:1px solid #3c465c;vertical-align:top}.shop-admin-scroll{overflow-x:auto}.shop-admin-image{width:64px;height:48px;object-fit:cover}.shop-admin-card pre{white-space:pre-wrap}.shop-admin-muted{color:#b7c4dc}.shop-admin-card .btn{margin-top:10px}/* Raptor ban control */
.raptor-ban-toggle{display:inline-flex;align-items:center;justify-content:center;margin-top:12px;padding:12px 18px;border:1px solid #ff8a24;border-radius:8px;background:#ff8a24;color:#111;cursor:pointer;font-weight:600;list-style:none}
.raptor-ban-toggle::-webkit-details-marker{display:none}
.raptor-ban-toggle:hover{background:#ffa34d}
.raptor-ban-toggle:focus-visible{outline:2px solid #ffd0a6;outline-offset:3px}
</style>
<nav class="shop-admin-nav">@foreach(['settings'=>'Settings','categories'=>'Categories','products'=>'Games & plans','coupons'=>'Discount codes','payments'=>'Payments & orders','customers'=>'Customers & credit'] as $key=>$name)<a href="/admin/raptor/shop/{{ $key }}">{{ $name }}</a>@endforeach<a href="/shop" target="_blank" rel="noopener">Public shop ↗</a></nav>
@if(session('notice'))<div class="alert alert-info">{{ session('notice') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>Plan could not be saved:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if($section==='settings')
<form method="post" action="/admin/raptor/shop/settings">@csrf<div class="shop-admin-grid"><section class="shop-admin-card"><h3>Shop & billing</h3>@foreach(['enabled'=>'Shop open','registration'=>'Public registration','stripe_enabled'=>'Stripe enabled','paypal_enabled'=>'PayPal enabled'] as $key=>$label)@include('admin.raptor-shop.field',['name'=>$key,'label'=>$label,'type'=>'select','value'=>$settings[$key],'options'=>[0=>'Disabled',1=>'Enabled']])@endforeach @include('admin.raptor-shop.field',['name'=>'currency','label'=>'Currency','type'=>'select','value'=>$settings['currency'],'options'=>['GBP'=>'GBP','USD'=>'USD','EUR'=>'EUR']]) @include('admin.raptor-shop.field',['name'=>'mode','label'=>'Payment environment','type'=>'select','value'=>$settings['mode'],'options'=>['sandbox'=>'Sandbox / Stripe test','live'=>'Live']]) @include('admin.raptor-shop.field',['name'=>'tax_percent','label'=>'Tax percentage (exclusive)','value'=>\Pterodactyl\Services\Raptor\Shop\Money::format((int)$settings['tax_bps'])])<p class="shop-admin-muted">Prices are locked when an order is placed. Existing subscriptions keep their currency and purchased price. Test payments never become live orders automatically.</p></section>
<section class="shop-admin-card"><h3>Overdue services</h3>@include('admin.raptor-shop.field',['name'=>'suspend_hours','label'=>'Hours after paid-through date before suspension','type'=>'number','min'=>0,'value'=>$settings['suspend_hours']]) @include('admin.raptor-shop.field',['name'=>'delete_days','label'=>'Days after suspension before permanent deletion','type'=>'number','min'=>1,'value'=>$settings['delete_days']])<p>Deletion is permanent. Provider reconciliation must succeed first. Payment disputes and review holds require administrator review and do not trigger automatic deletion.</p><h3>Invoice details</h3>@foreach(['invoice_name'=>'Seller name','invoice_address'=>'Seller address','invoice_tax_id'=>'Tax/VAT reference'] as $key=>$label)@include('admin.raptor-shop.field',['name'=>$key,'label'=>$label,'value'=>$settings[$key]])@endforeach
<h3 style="margin-top:25px;">Invoice Numbering</h3>

@include('admin.raptor-shop.field',[
    'name'=>'invoice_prefix',
    'label'=>'Invoice prefix (e.g. RAPTOR)',
    'value'=>$settings['invoice_prefix']
])

@include('admin.raptor-shop.field',[
    'name'=>'invoice_separator',
    'label'=>'Invoice separator',
    'type'=>'select',
    'value'=>$settings['invoice_separator'],
    'options'=>[
        '-'=>'Hyphen (-)',
        '/'=>'Forward slash (/)',
        '_'=>'Underscore (_)',
        ''=>'No separator'
    ]
])

@include('admin.raptor-shop.field',[
    'name'=>'invoice_digits',
    'label'=>'Invoice number length',
    'type'=>'select',
    'value'=>$settings['invoice_digits'],
    'options'=>array_combine(range(4,12),range(4,12))
])

@include('admin.raptor-shop.field',[
    'name'=>'invoice_year',
    'label'=>'Include invoice year',
    'type'=>'select',
    'value'=>$settings['invoice_year']?1:0,
    'options'=>[0=>'Disabled',1=>'Enabled']
])

<div style="padding:18px;margin-top:18px;border:1px solid #16a34a;
border-radius:10px;background:#10251c;">
    <p style="color:#b7c4dc;margin-bottom:8px;">
        Live Invoice Preview
    </p>
    <strong id="raptor-invoice-preview"
        style="font-size:23px;color:#4ade80;overflow-wrap:anywhere;">
    </strong>
</div>

<p class="shop-admin-muted" style="margin-top:12px;">
    Changes apply to newly issued invoices only.
    Existing invoice references remain unchanged.
    The invoice sequence is never reset.
</p>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const prefix = document.querySelector('[name="invoice_prefix"]');
    const separator = document.querySelector('[name="invoice_separator"]');
    const digits = document.querySelector('[name="invoice_digits"]');
    const year = document.querySelector('[name="invoice_year"]');
    const preview = document.getElementById('raptor-invoice-preview');

    if (!prefix || !separator || !digits || !year || !preview) return;

    function updateInvoicePreview() {
        const parts = [];
        const cleanPrefix = prefix.value.trim().toUpperCase();

        if (cleanPrefix) parts.push(cleanPrefix);

        if (year.value === '1') {
            parts.push(String(new Date().getFullYear()));
        }

        parts.push('5'.padStart(Number(digits.value) || 8, '0'));

        preview.textContent = parts.join(separator.value);
    }

    [prefix, separator, digits, year].forEach(field => {
        field.addEventListener('input', updateInvoicePreview);
        field.addEventListener('change', updateInvoicePreview);
    });

    updateInvoicePreview();
});
</script>
</section>
<section class="shop-admin-card"><h3>Terms of service</h3>@include('admin.raptor-shop.field',['name'=>'terms_version','label'=>'Terms version','value'=>$settings['terms_version']]) @include('admin.raptor-shop.field',['name'=>'terms','label'=>'Terms text (including recurring billing, cancellation and deletion policy)','type'=>'textarea','rows'=>14,'value'=>$settings['terms']])</section></div><div class="shop-admin-grid">@foreach(['stripe'=>'Stripe','paypal'=>'PayPal'] as $provider=>$title)@foreach(['sandbox'=>'Sandbox / test','live'=>'Live'] as $mode=>$label)<section class="shop-admin-card"><h3>{{ $title }} · {{ $label }}</h3><p>Leave blank to keep stored credentials. Secrets are encrypted and never displayed.</p>@foreach($provider==='stripe'?['secret'=>'Secret API key','webhook'=>'Webhook signing secret']:['client'=>'Client ID','secret'=>'Client secret','webhook'=>'Webhook ID'] as $field=>$fieldLabel)@include('admin.raptor-shop.field',['name'=>$provider.'_'.$mode.'_'.$field,'label'=>$fieldLabel,'type'=>'password'])@endforeach<p>Webhook URL:</p><code>{{ url('/shop/hooks/'.$provider.'/'.$mode) }}</code></section>@endforeach @endforeach</div><button class="btn btn-primary">Save shop settings</button></form>
@elseif($section==='categories')
<div class="shop-admin-grid"><section class="shop-admin-card"><h3>Categories</h3>@foreach($records as $record)<p>@if($record->image_path)<img class="shop-admin-image" src="{{ $record->image_path }}" alt="">@endif <a href="?edit={{ $record->id }}">{{ $record->name }}</a> · {{ $record->visible?'Visible':'Hidden' }}</p>@endforeach</section><section class="shop-admin-card"><h3>{{ isset($edit)?'Edit':'Create' }} category</h3><form method="post" enctype="multipart/form-data" action="/admin/raptor/shop/categories">@csrf<input type="hidden" name="id" value="{{ $edit->id??'' }}">@foreach(['name'=>'Name','slug'=>'Short URL slug','description'=>'Description'] as $key=>$label)@include('admin.raptor-shop.field',['name'=>$key,'label'=>$label,'value'=>$edit->$key??''])@endforeach @include('admin.raptor-shop.field',['name'=>'visible','label'=>'Visibility','type'=>'select','value'=>$edit->visible??0,'options'=>[0=>'Hidden',1=>'Visible']]) <input type="hidden" name="sort_order" value="{{ $edit->sort_order??0 }}"><p>Categories are automatically sorted alphabetically.</p><label>Category image (PNG, JPEG or WebP, up to 4 MB)<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label><button class="btn btn-primary">Save category</button></form>
@if(isset($edit))<hr><details><summary>Delete this category</summary><form method="post" action="/admin/raptor/shop/categories/{{ $edit->id }}/delete">@csrf<input type="hidden" name="category_id" value="{{ $edit->id }}"><p>Plans must be moved to another category first. Orders and servers are retained. Moving visible plans into a visible category makes them appear there.</p><label class="shop-admin-field">Move any plans into<select name="move_to"><option value="">Choose a destination (required if there are plans)</option>@foreach($records as $destination)@if($destination->id!==$edit->id)<option value="{{ $destination->id }}">{{ $destination->name }}</option>@endif @endforeach</select></label><label><input type="checkbox" name="confirm" value="1" required>Delete {{ $edit->name }} after moving its plans</label><br><button class="btn btn-danger">Delete category</button></form></details>@endif</section></div>
@elseif($section==='products')
<div class="shop-admin-card"><h3>Games & plans</h3><form method="post" action="/admin/raptor/shop/products/bulk" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:12px">@csrf
<button type="submit" name="action" value="hide" class="btn btn-default">Hide all</button>
<button type="submit" name="action" value="unhide" class="btn btn-primary">Unhide all</button>
<button type="submit" name="action" value="prices" class="btn btn-default">Enable imported monthly prices</button>
</form><p class="shop-admin-muted">Visibility controls apply to all plans. The price button enables saved imported monthly prices without changing amounts. Imported 30-day periods become calendar months. Categories keep their own visibility. Review required server settings before accepting orders.</p><a class="btn btn-default" href="/admin/raptor/shop/import">Scan & import installed eggs</a>@if(!isset($edit))@include('admin.raptor-shop.ordering')@endif</div><form id="raptor-plan-editor" tabindex="-1" style="scroll-margin-top:90px" method="post" enctype="multipart/form-data" action="/admin/raptor/shop/products">@csrf<input type="hidden" name="id" value="{{ $edit->id??'' }}"><div class="shop-admin-grid"><section class="shop-admin-card"><h3>@if(isset($edit))Editing: {{ $edit->name }} @else New plan @endif</h3>@if(isset($edit))<p><a class="btn btn-primary" href="/admin/raptor/shop/products/{{ $edit->id }}/options">Ordering options: fixed / slots / RAM</a></p>@if($edit->import_notes)<p>{{ $edit->import_notes }}</p>@endif @if($edit->setup_required)<p><strong>Setup required — hidden until deployment and pricing are reviewed and this plan is saved.</strong></p>@endif @endif @foreach(['name'=>'Name','slug'=>'Short URL slug','description'=>'Description'] as $key=>$label)@include('admin.raptor-shop.field',['name'=>$key,'label'=>$label,'value'=>$edit->$key??''])@endforeach @include('admin.raptor-shop.field',['name'=>'category_id','label'=>'Category','type'=>'select','options'=>$categories->pluck('name','id')->all(),'value'=>$edit->category_id??'']) @include('admin.raptor-shop.field',['name'=>'visible','label'=>'Visibility','type'=>'select','options'=>[0=>'Hidden',1=>'Visible'],'value'=>$edit->visible??0])<label>Plan image<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label></section><section class="shop-admin-card"><h3>Recurring prices · {{ $settings['currency'] }}</h3><p>Enter the full price for each billing period. Leave a period blank to disable it.</p>@foreach([1=>'Monthly',3=>'Every three months',12=>'Yearly'] as $months=>$label)@php($price=isset($edit)?collect($prices[$edit->id]??[])->firstWhere('months',$months):null)@include('admin.raptor-shop.field',['name'=>'price_'.$months,'label'=>$label,'value'=>$price&&$price->enabled?\Pterodactyl\Services\Raptor\Shop\Money::format($price->amount):''])@endforeach @include('admin.raptor-shop.field',['name'=>'stock_limit','label'=>'Total plan limit (blank = no product limit)','type'=>'number','value'=>$edit->stock_limit??'']) @include('admin.raptor-shop.field',['name'=>'per_user_limit','label'=>'Per-customer limit (blank = unlimited)','type'=>'number','value'=>$edit->per_user_limit??''])</section><section class="shop-admin-card"><h3>Resources & limits</h3>@foreach(['memory'=>['RAM (MB)',1024],'swap'=>['Swap (MB; -1 unlimited)',0],'disk'=>['Disk (MB)',10240],'cpu'=>['CPU (%)',100],'io'=>['IO weight',500],'database_limit'=>['Databases',1],'backup_limit'=>['Backups',1],'allocation_limit'=>['Allocations',1]] as $key=>$field)@include('admin.raptor-shop.field',['name'=>$key,'label'=>$field[0],'type'=>'number','value'=>$edit->$key??$field[1]])@endforeach</section><section class="shop-admin-card"><h3>Deployment</h3>@include('admin.raptor-shop.field',['name'=>'egg_id','label'=>'Egg / game template','type'=>'select','options'=>$eggs->pluck('name','id')->all(),'value'=>$edit->egg_id??''])<label class="shop-admin-field">Eligible nodes<select name="node_ids[]" multiple size="6" required>@foreach($nodes as $node)<option value="{{ $node->id }}" @selected(in_array($node->id,$selectedNodes??[]))>{{ $node->name }}</option>@endforeach</select></label><p>Hold Ctrl to select several nodes. Capacity and free allocations are checked again during provisioning.</p>@include('admin.raptor-shop.field',['name'=>'docker_image','label'=>'Docker image (blank uses first egg image)','value'=>$edit->docker_image??'']) @include('admin.raptor-shop.field',['name'=>'startup','label'=>'Startup command (blank uses egg default)','value'=>$edit->startup??'']) <p>Games requiring a Steam account collect the customer’s username, password and supported Guard code at checkout, separately for each server. Leave Steam account overrides blank here. BeamMP collects a separate authentication key at checkout for each server; leave AUTHKEY blank in the plan. Astroneer collects its owner name and SteamID64 at checkout; leave PUBLIC_IP blank to use the selected allocation’s public IPv4 address. For NAT nodes, set a public IPv4 allocation alias or an explicit PUBLIC_IP override. Other required deployment settings must still be configured.</p>@include('admin.raptor-shop.field',['name'=>'environment','label'=>'Egg variable overrides (JSON; stored encrypted)','type'=>'textarea','value'=>$environment??'{}'])</section></div><button class="btn btn-primary">Save plan</button></form>@if(isset($edit))<section class="shop-admin-card">@include('admin.raptor-shop.ordering')</section>@endif
@elseif($section==='coupons')
<div class="shop-admin-grid"><section class="shop-admin-card"><h3>Discount codes</h3>@foreach($records as $record)<p><a href="?edit={{ $record->id }}">{{ $record->code }}</a> · {{ $record->kind }} · {{ $record->enabled?'Enabled':'Disabled' }}</p>@endforeach</section><section class="shop-admin-card"><h3>{{ isset($edit)?'Edit':'Create' }} discount</h3><form method="post" action="/admin/raptor/shop/coupons">@csrf<input type="hidden" name="id" value="{{ $edit->id??'' }}">@include('admin.raptor-shop.field',['name'=>'code','label'=>'Code','value'=>$edit->code??'']) @include('admin.raptor-shop.field',['name'=>'kind','label'=>'Type','type'=>'select','options'=>['percentage'=>'Percentage','fixed'=>'Fixed amount'],'value'=>$edit->kind??'percentage']) @include('admin.raptor-shop.field',['name'=>'value','label'=>'Percentage or currency amount','value'=>isset($edit)?\Pterodactyl\Services\Raptor\Shop\Money::format($edit->value):'10.00']) @include('admin.raptor-shop.field',['name'=>'minimum_total','label'=>'Minimum basket amount','value'=>isset($edit)?\Pterodactyl\Services\Raptor\Shop\Money::format($edit->minimum_total):'0.00']) @foreach(['maximum_uses'=>'Maximum total uses (blank = unlimited)','per_user_limit'=>'Uses per customer'] as $key=>$label)@include('admin.raptor-shop.field',['name'=>$key,'label'=>$label,'type'=>'number','value'=>$edit->$key??($key==='per_user_limit'?1:'')])@endforeach @foreach(['starts_at'=>'Starts at','ends_at'=>'Expires at'] as $key=>$label)@include('admin.raptor-shop.field',['name'=>$key,'label'=>$label,'type'=>'datetime-local','value'=>isset($edit)&&$edit->$key?\Carbon\Carbon::parse($edit->$key)->format('Y-m-d\TH:i'):''])@endforeach @include('admin.raptor-shop.field',['name'=>'enabled','label'=>'Status','type'=>'select','options'=>[0=>'Disabled',1=>'Enabled'],'value'=>$edit->enabled??0])<p>Disabling a code prevents new uses; it does not change already-agreed recurring prices.</p><button class="btn btn-primary">Save discount</button></form></section></div>
@elseif($section==='payments')
<div class="shop-admin-grid">@foreach($income as $row)<section class="shop-admin-card"><h3>Recorded payments</h3><strong>{{ \Pterodactyl\Services\Raptor\Shop\Money::format((int)$row->total) }} {{ $row->currency }}</strong><p>Gross recorded amount; refunds require separate reconciliation.</p></section>@endforeach</div><section class="shop-admin-card shop-admin-scroll"><h3>Orders</h3><table><thead><tr><th>Order / customer</th><th>Amount / provider</th><th>Status / paid through</th><th>Admin action</th></tr></thead><tbody>@foreach($orders as $order)<tr><td>#{{ $order->id }} · user {{ $order->user_id }}</td><td>{{ \Pterodactyl\Services\Raptor\Shop\Money::format($order->total) }} {{ $order->currency }}<br>{{ $order->provider }} / {{ $order->mode }}</td><td>{{ $order->status }}<br>{{ $order->paid_until??'Not paid' }}</td><td><form method="post" action="/admin/raptor/shop/orders/{{ $order->id }}/action">@csrf<select name="action"><option value="hold">Hold / suspend</option><option value="release">Release review hold</option><option value="retry">Retry provisioning after review</option><option value="cancel">Cancel renewal</option></select><input name="reason" required minlength="5" placeholder="Audit reason"><button class="btn btn-default btn-sm">Apply</button></form></td></tr>@endforeach</tbody></table>{{ $orders->links() }}</section><section class="shop-admin-card"><h3>Webhook review queue</h3>@forelse($events as $event)<p>{{ $event->provider }} · {{ $event->mode }} · {{ $event->event_type }} · {{ $event->event_id }} · {{ $event->status }}</p>@empty<p>No outstanding events.</p>@endforelse<p>Refunds and disputes are reviewed in the provider dashboard. Put the associated order on hold while resolving a payment issue.</p></section>
@elseif($section==='customers')
<form method="get" class="shop-admin-nav"><input name="q" value="{{ request('q') }}" placeholder="Email or username"><button class="btn btn-default">Find customer</button></form><div class="shop-admin-grid">@foreach($users as $user)<section class="shop-admin-card"><h3>{{ $user->username }} · #{{ $user->id }}</h3><p>{{ $user->email }}</p>@foreach($wallets[$user->id]??[] as $wallet)<p>Credit: {{ \Pterodactyl\Services\Raptor\Shop\Money::format($wallet->balance) }} {{ $wallet->currency }}</p>@endforeach<form method="post" action="/admin/raptor/shop/customers/{{ $user->id }}/credit">@csrf<input type="hidden" name="reference" value="{{ \Illuminate\Support\Str::uuid() }}">@include('admin.raptor-shop.field',['name'=>'direction','label'=>'Credit adjustment','type'=>'select','options'=>['add'=>'Add credit','remove'=>'Remove credit']]) @include('admin.raptor-shop.field',['name'=>'amount','label'=>'Amount · '.$settings['currency']]) @include('admin.raptor-shop.field',['name'=>'reason','label'=>'Required audit reason'])<button class="btn btn-primary">Record credit adjustment</button></form>@if(!$user->root_admin)<details><summary class="raptor-ban-toggle">Ban customer / IP</summary><form method="post" action="/admin/raptor/shop/customers/{{ $user->id }}/ban">@csrf @include('admin.raptor-shop.field',['name'=>'reason','label'=>'Reason']) @include('admin.raptor-shop.field',['name'=>'expires_at','label'=>'Expiry (blank = permanent)','type'=>'datetime-local']) @include('admin.raptor-shop.field',['name'=>'ip_address','label'=>'Optional exact IP to ban'])<button class="btn btn-danger">Ban customer</button></form></details>@endif</section>@endforeach</div>{{ $users->links() }}<section class="shop-admin-card"><h3>Active ban records</h3>@foreach($bans as $ban)<form method="post" action="/admin/raptor/shop/bans/{{ $ban->id }}/revoke">@csrf<p>User {{ $ban->user_id }} · {{ $ban->ip_address }} · {{ $ban->reason }} · expires {{ $ban->expires_at??'never' }} <button class="btn btn-default btn-sm">Unban</button></p></form>@endforeach</section><section class="shop-admin-card shop-admin-scroll"><h3>Recent credit ledger</h3><table><tr><th>Time</th><th>Wallet</th><th>Change</th><th>Balance after</th><th>Reason / administrator</th></tr>@foreach($ledger as $entry)<tr><td>{{ $entry->created_at }}</td><td>{{ $entry->wallet_id }}</td><td>{{ \Pterodactyl\Services\Raptor\Shop\Money::format($entry->amount) }}</td><td>{{ \Pterodactyl\Services\Raptor\Shop\Money::format($entry->balance_after) }}</td><td>{{ $entry->reason }} · {{ $entry->actor_id??'system' }}</td></tr>@endforeach</table></section>
@endif
@endsection
