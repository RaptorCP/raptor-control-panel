@foreach($checks as $check)
@continue(($hideIpv6Advisory ?? false) && str_starts_with($check['label'], 'IPv6') && !($check['blocking'] ?? true) && $check['status'] !== 'error')
<div class="raptor-check">
    <span class="raptor-badge {{ $check['status'] }}">{{ $check['status'] }}</span>
    <div><strong>{{ $check['label'] }}</strong> <small class="text-muted">{{ ($check['blocking'] ?? ($check['status'] !== 'ok')) ? 'Required — blocks progression' : ($check['status'] === 'warning' ? 'Advisory — does not block' : '') }}</small><p>{{ $check['detail'] }}</p></div>
</div>
@endforeach
