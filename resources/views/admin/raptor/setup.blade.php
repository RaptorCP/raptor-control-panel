@extends('layouts.admin')
@section('title','Setup Wizard')
@section('content-header')<h1>Setup wizard<small>Check each layer before moving to the next.</small></h1>@endsection
@section('content')
<div class="raptor-banner"><span class="raptor-eyebrow">Ready for take-off</span><h2>Build on solid ground.</h2><p>Each step is checked again on the server. A later step stays locked until the preceding checks pass. This wizard validates your installation; it does not install services or change DNS.</p></div>
<div class="raptor-steps">
@foreach([1=>'Services',2=>'DNS & HTTPS',3=>'Wings'] as $number=>$label)
@if($number<=$maximum)<a class="{{ $step===$number?'current':'' }}" href="{{ route('admin.raptor.setup',['step'=>$number]) }}">{{ $number }} · {{ $label }}</a>@else<span>{{ $number }} · {{ $label }} · Locked</span>@endif
@endforeach
</div>
@if($step===2)
<div class="box"><div class="box-body">
<form method="POST" action="{{ route('admin.raptor.address') }}">@csrf
<div class="form-group"><label for="connection_mode">Connection mode</label><select id="connection_mode" name="mode" class="form-control">
@foreach(['direct'=>'Direct DNS', 'cloudflare'=>'Cloudflare proxy', 'reverse_proxy'=>'Other reverse proxy / load balancer'] as $value=>$label)
<option value="{{ $value }}" {{ old('mode',$connection['mode'])===$value?'selected':'' }}>{{ $label }}</option>
@endforeach
</select></div>
<div class="form-group"><label for="expected_ipv4">Expected VPS IPv4 address</label><input id="expected_ipv4" class="form-control" name="expected_ipv4" value="{{ old('expected_ipv4',$connection['ipv4']) }}" placeholder="203.0.113.10"></div>
<input type="hidden" name="expected_ipv6" value="{{ $connection['ipv6'] }}">
<p class="help-block">Enter your VPS IPv4 address. Additional DNS addresses do not block a matching address when HTTPS and certificate checks pass. Public proxy addresses do not need to equal the origin address after administrator confirmation.</p>
<label><input type="checkbox" name="proxy_confirmed" value="1" {{ old('proxy_confirmed')?'checked':'' }}> I confirm that this hostname uses the selected proxy, that its upstream routes to this Raptor installation, and that the proxy-to-origin connection is correctly secured.</label>
<p class="help-block">Required for proxy modes; ignored for Direct DNS. For Cloudflare use Full (strict) with a valid origin certificate. This is your attestation, not an automated check of the private proxy-to-origin connection. Every save in proxy mode requires confirmation. It applies only to the current APP_URL, mode and origin addresses; it cannot bypass missing DNS, an invalid certificate or a failed public HTTPS response.</p>
<button class="btn btn-primary">Save and validate connection</button>
</form></div></div>
@endif
<div class="box"><div class="box-body">@include('admin.raptor.checks', ['hideIpv6Advisory'=>true])</div><div class="box-footer">
@if($passed && $step<3)<a class="btn btn-success" href="{{ route('admin.raptor.setup',['step'=>$step+1]) }}">Continue to next step</a>@elseif($passed)<span class="raptor-badge ok">Ready</span> Required wizard checks passed at {{ now()->format('H:i:s T') }}. Test a disposable game server before production use.@else<p class="help-block">Resolve the checks above, then refresh. Red failures and results marked Required block progression. Amber advisory warnings do not block when the required checks pass.</p>@endif
<a class="btn btn-default" href="{{ route('admin.raptor.setup',['step'=>$step]) }}">Run checks again</a>
</div></div>
@endsection
