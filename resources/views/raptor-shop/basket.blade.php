@extends('raptor-shop.layout')
@section('content')<h1>Your basket</h1>@if(!$quote)<p>Your basket is empty.</p><a class="shop-button" href="/shop">Browse servers</a>@else<div class="shop-columns"><section class="shop-card padded">@foreach($quote['items'] as $index=>$item)<div class="shop-basket-row"><div><strong>{{ $item['product']->name }}</strong>@if(isset($item['product']->purchased_units))<p>{{ $item['product']->purchased_units }} {{ $item['product']->purchase_basis==='slots'?'player slots':'GB RAM' }}</p>@endif<p>{{ $item['product']->memory }} MB RAM · {{ $item['product']->disk }} MB disk</p></div><span>{{ \Pterodactyl\Services\Raptor\Shop\Money::format($item['price']->amount) }} {{ $quote['currency'] }}</span><form method="post" action="/shop/basket/remove/{{ $index }}">@csrf<button class="shop-secondary">Remove</button></form></div>@endforeach<form class="shop-inline" method="post" action="/shop/basket/coupon">@csrf<label>Discount code<input name="code" maxlength="64" value="{{ session('raptor_coupon') }}"></label><button class="shop-secondary">Apply</button></form>@if(session('raptor_coupon'))<form method="post" action="/shop/basket/coupon">@csrf<input type="hidden" name="code" value=""><button class="shop-secondary">Remove discount</button></form>@endif<p>One billing period per basket. Applied discounts continue on this order's renewals.</p></section><aside class="shop-card padded"><h2>Order summary</h2><dl>@foreach(['subtotal'=>'Subtotal','discount'=>'Discount','tax'=>'Tax','total'=>'Total per billing period'] as $key=>$label)<div><dt>{{ $label }}</dt><dd>{{ \Pterodactyl\Services\Raptor\Shop\Money::format($quote[$key]) }} {{ $quote['currency'] }}</dd></div>@endforeach</dl><p>Overdue servers are suspended after {{ $suspendHours }} hours and permanently deleted {{ $deleteDays }} days after suspension.</p><p>Renews automatically every {{ $quote['months'] }} month(s). Cancel from your orders page before renewal.</p>@auth<p>Account credit: {{ \Pterodactyl\Services\Raptor\Shop\Money::format($credit) }} {{ $quote['currency'] }}</p><form method="post" action="/shop/checkout">@csrf

@foreach($quote['items'] as $nameIndex => $nameItem)
<fieldset class="shop-steam-fields" style="margin-bottom:18px;">
    <legend>
        Server {{ $nameIndex + 1 }}:
        {{ $nameItem['product']->name }}
    </legend>

    <label for="server-name-{{ $nameIndex }}">
        Server Name *
        <input
            id="server-name-{{ $nameIndex }}"
            name="server_names[{{ $nameIndex }}]"
            type="text"
            value="{{ old('server_names.'.$nameIndex) }}"
            placeholder="Enter your desired server name"
            maxlength="191"
            required
            autocomplete="off"
        >
    </label>

    @error('server_names.'.$nameIndex)
        <p style="color:#ef4444;">{{ $message }}</p>
    @enderror

    <p style="font-size:13px;opacity:0.8;">
        This name will appear in your game server control panel.
        You can change it after purchase.
    </p>
</fieldset>
@endforeach

@include('raptor-shop.astroneer-fields')
@include('raptor-shop.beammp-fields')
@include('raptor-shop.fivem-fields')
@foreach($quote['items'] as $steamIndex=>$steamItem)
@php($steamFields=\Pterodactyl\Services\Raptor\Shop\CustomerSteamCredentials::fields((int)$steamItem['product']->egg_id))
@if($steamFields)
<fieldset class="shop-steam-fields"><legend>Server {{ $steamIndex+1 }}: {{ $steamItem['product']->name }} — Steam account</legend>
<p>Enter the Steam account that owns this game. These details are used only for this server’s installation and updates. Hosting administrators can access server settings.</p>
<label for="steam-user-{{ $steamIndex }}">Steam username<input id="steam-user-{{ $steamIndex }}" name="steam_credentials[{{ $steamIndex }}][username]" type="text" required maxlength="256" autocomplete="off" autocapitalize="none" spellcheck="false"></label>
<label for="steam-password-{{ $steamIndex }}">Steam password<input id="steam-password-{{ $steamIndex }}" name="steam_credentials[{{ $steamIndex }}][password]" type="password" required maxlength="256" autocomplete="new-password"></label>
@if(isset($steamFields['code']))<label for="steam-code-{{ $steamIndex }}">Steam Guard code (if required)<input id="steam-code-{{ $steamIndex }}" name="steam_credentials[{{ $steamIndex }}][code]" type="password" maxlength="256" autocomplete="one-time-code" @required(in_array('required',explode('|',$steamFields['code']->rules),true))></label><p>Codes can expire before installation. If Steam rejects the code, a fresh code and reinstall may be needed. Entering these details does not verify your Steam login.</p>@endif
</fieldset>
@endif
@endforeach
<label>Payment method<select name="provider">@if($stripe)<option value="stripe">Stripe — recurring payment</option>@endif @if($paypal)<option value="paypal">PayPal — recurring payment</option>@endif<option value="credit" @disabled($credit<$quote['total'])>Account credit — automatic balance renewals</option></select></label><p>Credit purchases use your balance for each renewal. If it is insufficient, the server becomes overdue. Credit and provider payments are separate payment methods.</p><details><summary>Terms of service</summary><div class="shop-terms">{{ $terms }}</div></details><label class="shop-check"><input type="checkbox" name="terms" value="1" required>I accept the terms of service.</label><label class="shop-check"><input type="checkbox" name="recurring" value="1" required>I authorise recurring payments and understand overdue servers are suspended, then deleted after the published grace period.</label><button class="shop-button">Place order</button></form>@else<a class="shop-button" href="/shop/register">Create account to order</a><p>Already registered? <a href="/auth/login">Sign in</a>. Your basket stays here.</p>@endauth</aside></div>@endif @endsection
