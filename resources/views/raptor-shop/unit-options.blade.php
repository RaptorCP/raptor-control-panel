@foreach($options[$product->id]??[] as $option)
<form method="post" action="/shop/basket" class="shop-unit-order" style="margin-top:18px;border-top:1px solid #535361;padding-top:14px">@csrf
<input type="hidden" name="option_id" value="{{ $option->id }}"><h3>Order by {{ $option->basis==='slots'?'player slots':'RAM' }}</h3>
<label>{{ $option->basis==='slots'?'Player slots':'RAM (GB)' }}<input name="units" type="number" min="{{ $option->minimum }}" max="{{ $option->maximum }}" step="{{ $option->step }}" value="{{ $option->minimum }}" required></label>
<p>{{ $option->minimum }}–{{ $option->maximum }} {{ $option->basis==='slots'?'slots':'GB' }}, in steps of {{ $option->step }}. @if($option->basis==='ram')Selected RAM replaces the package RAM shown above; 1 GB = 1024 MB.@else Package RAM, disk and CPU remain as shown above.@endif</p>
<label>Billing period<select name="months" required>@foreach(json_decode($option->prices,true) as $months=>$amount)<option value="{{ $months }}" data-unit-price="{{ $amount }}" data-currency="{{ $option->currency }}">{{ [1=>'Monthly',3=>'Every three months',12=>'Yearly'][$months] }} — {{ \Pterodactyl\Services\Raptor\Shop\Money::format($amount) }} {{ $option->currency }} per {{ $option->basis==='slots'?'slot':'GB' }}</option>@endforeach</select></label>
<p class="shop-unit-total" role="status" aria-live="polite">Price = selected amount × price per {{ $option->basis==='slots'?'slot':'GB' }}. Tax and discounts are shown in your basket.</p><button class="shop-button">Add to basket</button></form>
@endforeach
@once<script defer src="/raptor/shop-units.js?v=1"></script>@endonce
