@extends('layouts.admin')
@section('title','Command Centre')
@section('content-header')<h1>Command centre<small>Your infrastructure, at your fingertips.</small></h1>@endsection
@section('content')
<div class="raptor-banner"><span class="raptor-eyebrow">Raptor Panel · Administration</span><h2>Power your next adventure.</h2><p>Manage your fleet, check recovery readiness and keep your installation in shape. Your control centre starts here.</p></div>
<div class="raptor-grid raptor-live-grid">

    <a class="raptor-tile raptor-live-tile"
       href="{{ route('admin.raptor.health') }}">
        <div class="raptor-live-heading">
            <i class="fa fa-heartbeat"
               style="color:#4ade80!important"></i>
            <h3>Panel Health</h3>
        </div>
        <p>Monitor your panel infrastructure.</p>
        <div class="raptor-live-rows"
             id="raptor-live-health">
            Loading information...
        </div>
        <div class="raptor-live-footer">
            View Panel Health
            <i class="fa fa-arrow-right"></i>
        </div>
    </a>
    

    <a class="raptor-tile raptor-live-tile"
       href="{{ route('admin.raptor.backups') }}">
        <div class="raptor-live-heading">
            <i class="fa fa-shield"
               style="color:#fbbf24!important"></i>
            <h3>Recovery Readiness</h3>
        </div>
        <p>Monitor backup integrity and recovery.</p>
        <div class="raptor-live-rows"
             id="raptor-live-backups">
            Loading information...
        </div>
        <div class="raptor-live-footer">
            View Recovery Readiness
            <i class="fa fa-arrow-right"></i>
        </div>
    </a>
    

    <a class="raptor-tile raptor-live-tile"
       href="{{ route('admin.raptor.blueprint') }}">
        <div class="raptor-live-heading">
            <i class="fa fa-puzzle-piece"
               style="color:#c4b5fd!important"></i>
            <h3>Blueprint Report</h3>
        </div>
        <p>Monitor your installed extensions.</p>
        <div class="raptor-live-rows"
             id="raptor-live-blueprint">
            Loading information...
        </div>
        <div class="raptor-live-footer">
            View Blueprint Report
            <i class="fa fa-arrow-right"></i>
        </div>
    </a>
    

    <a class="raptor-tile raptor-live-tile"
       href="{{ route('admin.raptor.setup') }}">
        <div class="raptor-live-heading">
            <i class="fa fa-rocket"
               style="color:#fb923c!important"></i>
            <h3>Setup Wizard</h3>
        </div>
        <p>Monitor installation readiness.</p>
        <div class="raptor-live-rows"
             id="raptor-live-setup">
            Loading information...
        </div>
        <div class="raptor-live-footer">
            View Setup Wizard
            <i class="fa fa-arrow-right"></i>
        </div>
    </a>
    
</div>

<style>
.raptor-live-grid {
    grid-template-columns:repeat(2,minmax(0,1fr))!important;
    gap:18px!important;
}
.raptor-live-tile {
    display:flex!important;
    flex-direction:column;
    padding:24px!important;
}
.raptor-live-heading {
    display:flex;
    align-items:center;
    gap:14px;
}
.raptor-live-heading h3 {
    font-size:21px!important;
    font-weight:700!important;
    margin:0!important;
}
.raptor-live-heading > i {
    font-size:27px!important;
}
.raptor-live-rows {
    margin:14px 0;
    padding:10px 0;
    border-top:1px solid #ffffff25;
    border-bottom:1px solid #ffffff25;
    flex:1;
}
.raptor-live-row {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    padding:8px 10px;
    margin:4px 0;
    background:rgba(0,0,0,.18);
    border-radius:7px;
    font-size:14px;
}
.raptor-live-row strong {
    text-align:right;
    font-weight:700;
}
.raptor-live-footer {
    display:flex;
    justify-content:space-between;
    align-items:center;
    font-weight:700;
    padding-top:6px;
}
@media(max-width:800px) {
    .raptor-live-grid {
        grid-template-columns:1fr!important;
    }
}
</style>

<script>
(function () {
    const colours = {
        ok: '#4ade80',
        warning: '#fbbf24',
        error: '#f87171',
        unknown: '#cbd5e1',
        neutral: '#ffffff'
    };

    let busy = false;

    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;

        try {
            const response = await fetch(
                @json(\Illuminate\Support\Facades\Route::has('admin.raptor.dashboard-summary') ? route('admin.raptor.dashboard-summary', [], false) : null),
                {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {Accept: 'application/json'}
                }
            );

            if (!response.ok) throw new Error('Unavailable');

            const data = await response.json();

            for (const key of ['health','backups','blueprint','setup']) {
                const container = document.getElementById(
                    'raptor-live-' + key
                );

                if (!container) continue;

                container.replaceChildren();

                for (const item of data[key] || []) {
                    const row = document.createElement('div');
                    row.className = 'raptor-live-row';

                    const label = document.createElement('span');
                    label.textContent = item.label;

                    const value = document.createElement('strong');
                    value.textContent = item.value;
                    value.style.setProperty(
                        'color',
                        colours[item.status] || colours.unknown,
                        'important'
                    );

                    row.append(label, value);
                    container.append(row);
                }
            }
        } catch (error) {
            document.querySelectorAll('.raptor-live-rows')
                .forEach(el => {
                    el.textContent = 'Information temporarily unavailable.';
                });
        } finally {
            busy = false;
        }
    }

    refresh();
    setInterval(refresh, 60000);

    document.addEventListener('visibilitychange', refresh);
})();
</script>

@php
    $raptorRelease = json_decode(
        @file_get_contents(base_path('raptor-release.json')) ?: '{}',
        true
    ) ?: [];

    if (empty($raptorRelease['version'])) {
        $raptorRelease = json_decode(
            @file_get_contents(base_path('raptor/release.json')) ?: '{}',
            true
        ) ?: [];
    }
@endphp

<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title" style="display:inline-flex;align-items:center;gap:10px;">
    <img src="{{ asset('raptor/release-emblem.png') }}"
         alt=""
         style="width:28px;height:28px;object-fit:contain;flex-shrink:0;">
    <span>Raptor Control Panel – Release Information</span>
</h3>
    </div>

    <div class="box-body">
        <div class="row">

            <div class="col-md-3 col-sm-6">
                <p>Installed Raptor Release</p>
                <h3 style="margin-top:5px;font-weight:700;color:#4ade80 !important;">
                    {{ $raptorRelease['name'] ?? 'Unknown release' }}
                </h3>
            </div>

            <div class="col-md-3 col-sm-6">
                <p>Release Version</p>
                <h3 style="margin-top:5px;font-weight:700;color:#4ade80 !important;">
                    {{ preg_replace('/-rc\.(\d+)$/i', ' RC$1', $raptorRelease['version'] ?? 'Unknown') }}
                </h3>
            </div>

            <div class="col-md-3 col-sm-6">
                <p>Release Date</p>
                <h3 style="margin-top:5px;font-weight:700;color:#4ade80 !important;">
                    {{ $raptorRelease['date'] ?? 'Unknown' }}
                </h3>
            </div>

            <div class="col-md-3 col-sm-6">
                <p>Release Type</p>
                <h3 style="margin-top:5px;font-weight:700;">
                    <span style="color:{{ ($raptorRelease['type'] ?? '') === 'Public Release' ? '#4ade80' : '#fbbf24' }} !important;">
                        {{ $raptorRelease['type'] ?? (stripos($raptorRelease['version'] ?? '', 'rc') !== false ? 'Release Candidate' : 'Unknown') }}
                    </span>
                </h3>
            </div>

        </div>

        <hr>

        <p>
            <strong>Build:</strong>
            {{ $raptorRelease['build'] ?? 'Unknown' }}
            &nbsp; | &nbsp;
            <strong>Panel Core:</strong>
            {{ config('app.version') }}
        </p>

        <p>
            <strong>Release Status:</strong>
            <span style="font-weight:700;color:{{ ($raptorRelease['status'] ?? '') === 'Live — Operational' ? '#4ade80' : '#fbbf24' }} !important;">
                {{ $raptorRelease['status'] ?? 'Unknown' }}
            </span>
        </p>
    </div>
</div>

@endsection
