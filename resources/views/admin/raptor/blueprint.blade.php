@extends('layouts.admin')
@section('title','Blueprint Compatibility')
@section('content-header')<h1>Blueprint compatibility<small>Review requirements before enabling an extension.</small></h1>@endsection
@section('content')

<style>
.raptor-blueprint-banner {
    display: flex !important;
    align-items: center;
    gap: 35px;
}

.raptor-blueprint-banner-logo {
    width: 120px;
    height: 120px;
    object-fit: contain;
    flex-shrink: 0;
}

.raptor-blueprint-banner-text {
    flex: 1;
    min-width: 0;
}

@media (max-width: 600px) {
    .raptor-blueprint-banner {
        flex-direction: column;
        align-items: flex-start;
        gap: 20px;
    }

    .raptor-blueprint-banner-logo {
        width: 85px;
        height: 85px;
    }
}
</style>

<div class="raptor-banner raptor-blueprint-banner">
    <img
        src="{{ asset('raptor/blueprint-emblem.svg') }}"
        alt="Blueprint"
        class="raptor-blueprint-banner-logo"
    >
    <div class="raptor-blueprint-banner-text">
        <span class="raptor-eyebrow">Extension intelligence</span><h2>Expand with confidence.</h2><p>Version badges use the same Blueprint cached metadata and comparison as the Addons page: green means no newer version detected, and orange means Update available. Framework targets are shown separately. Up to date does not certify runtime compatibility.</p></div></div>
<div class="box"><div class="box-body"><span class="raptor-badge {{ $installed?'ok':'unknown' }}">{{ $installed?'Detected':'Not installed' }}</span> Blueprint framework: <strong>{{ $version }}</strong><p class="help-block">@php $raptorRelease = json_decode(@file_get_contents(base_path('raptor-release.json')) ?: '{}', true); @endphp
{{ is_array($raptorRelease) ? ($raptorRelease['name'] ?? 'Raptor — version unavailable') : 'Raptor — version unavailable' }} · Upstream core {{ config('app.version') }}. Test console, file manager and extension pages after every extension update. Up to 200 extension directories are scanned.</p></div></div>

<style>
#raptor-blueprint-scroll {
    overflow-y: auto;
    overflow-x: hidden;
    scrollbar-width: thin;
    scrollbar-color: #2563eb transparent;
    padding-right: 8px;
}

#raptor-blueprint-scroll::-webkit-scrollbar {
    width: 8px;
}

#raptor-blueprint-scroll::-webkit-scrollbar-thumb {
    background: #2563eb;
    border-radius: 8px;
}

#raptor-blueprint-scroll > .box {
    margin-bottom: 12px;
}
</style>

<div class="box">
    <div class="box-body">
        <strong>Latest Compatibility Report</strong>
        <p class="help-block">
            {{ count($extensions) }} extensions listed.
            Scroll to view additional results.
        </p>
        <p class="help-block">
            Report generated: {{ now()->format('d/m/Y H:i:s') }}
        </p>
    </div>
</div>

<div id="raptor-blueprint-scroll">
@forelse($extensions as $extension)

<div class="box"><div class="box-body"><div class="raptor-check"><span class="raptor-badge {{ $extension['status'] }}">{{ $extension['label'] ?? 'Unverified' }}</span><div><strong>{{ $extension['name'] }} · {{ $extension['version'] }}</strong><p>Framework target: {{ $extension['target'] }}</p><p>{{ $extension['detail'] }}</p>@if($extension['latest'])<p>Publisher version: {{ $extension['latest'] }}</p>@endif<details><summary>Framework target details — {{ $extension['target_label'] }}</summary><p @if($extension['target_error'])class="text-danger"@endif>{{ $extension['target_detail'] }}</p></details></div></div></div></div>
@empty
<div class="box"><div class="box-body">No installed third-party extensions found. Install the matching Raptor Blueprint adapter before adding extensions. Do not overlay the original RC1 adapter on this update.</div></div>

@endforelse
</div>

<script>
(function () {
    function resizeBlueprintReport() {
        const list = document.getElementById('raptor-blueprint-scroll');
        if (!list) return;

        const cards = Array.from(list.children)
            .filter(element => element.classList.contains('box'));

        if (cards.length > 5) {
            list.style.maxHeight =
                (cards[5].offsetTop - cards[0].offsetTop) + 'px';
        } else {
            list.style.maxHeight = 'none';
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            resizeBlueprintReport
        );
    } else {
        resizeBlueprintReport();
    }

    window.addEventListener('resize', resizeBlueprintReport);

    document.addEventListener('toggle', function (event) {
        if (event.target.closest('#raptor-blueprint-scroll')) {
            resizeBlueprintReport();
        }
    }, true);
})();
</script>

@endsection
