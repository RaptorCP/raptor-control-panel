@extends('layouts.admin')
@include('partials/admin.settings.nav', ['activeTab' => 'cron'])
@section('title','Cron & Queue')
@section('content-header')<h1>Raptor Cron & Queue<small>Background task setup and status</small></h1>@endsection
@section('content')
@yield('settings::nav')
@php
$store=app(\Pterodactyl\Services\Raptor\ReportStore::class);
$scheduler=(int)($store->get('scheduler')['at']??0);$queue=(int)($store->get('queue')['at']??0);
$async=!in_array(config('queue.default'),['sync','null'],true);
$panel=base_path();$artisan=escapeshellarg($panel.'/artisan');
$cron='/usr/bin/php '.$artisan.' schedule:run >> /dev/null 2>&1';
@endphp
<div class="box"><div class="box-header"><h3 class="box-title">Current status</h3></div><div class="box-body">
<table class="table"><tr><th>Component</th><th>Status</th><th>Last heartbeat (UTC)</th></tr>
@foreach(['Scheduler'=>$scheduler,'Raptor Queue Worker'=>$queue] as $label=>$timestamp)
@php $healthy=$timestamp>0 && abs(time()-$timestamp)<=180 && ($label==='Scheduler'||$async); @endphp
<tr><td>{{ $label }}</td><td><span class="label {{ $healthy?'label-success':'label-danger' }}">{{ $healthy?'OK':'Needs attention' }}</span></td><td>{{ $timestamp?gmdate('Y-m-d H:i:s',$timestamp):'Not received' }}</td></tr>
@endforeach</table><p>Queue driver: <strong>{{ config('queue.default') }}</strong>. Status is checked on page load.</p>
@if(!$async)<div class="alert alert-danger">An asynchronous queue driver is required. Configure the supported Redis/database queue connection for this installation before starting a worker. Do not use sync or null.</div>@endif
<a class="btn btn-primary" href="{{ url('/admin/settings/cron') }}">Recheck status</a> <a href="{{ url('/admin/raptor/health') }}">Panel Health</a>
<p>Allow 2–3 minutes after starting services. An error clears only when a real heartbeat arrives. A green scheduler means its cron is already working.</p></div></div>
<div class="box"><div class="box-header"><h3 class="box-title">Scheduler cron command</h3></div><div class="box-body"><p>Paste the command below into your cron manager’s Command field. Add it only if no scheduler entry for this panel already exists. Verify that /usr/bin/php is your supported PHP CLI binary.</p>
<pre id="raptor-cron-command">{{ $cron }}</pre><button type="button" class="btn btn-primary" onclick="navigator.clipboard.writeText(document.getElementById('raptor-cron-command').textContent).then(()=>this.textContent='Copied').catch(()=>this.textContent='Select the command to copy')">Copy cron command</button>
<h4>Schedule — every minute</h4>
<p>Set the timing fields separately as follows, or select <strong>Once per minute</strong> in your cron manager.</p>
<table class="table"><thead><tr><th>Minute</th><th>Hour</th><th>Day of month</th><th>Month</th><th>Day of week</th></tr></thead><tbody><tr><td><code>*</code></td><td><code>*</code></td><td><code>*</code></td><td><code>*</code></td><td><code>*</code></td></tr></tbody></table>
<p>This runs the scheduler every minute, every hour, every day. Keep these timing values out of the Command field.</p>
<p><strong>Using SSH instead?</strong> Run <code>sudo crontab -u www-data -e</code>. In a raw crontab, the five timing fields are required before the command on the same line:</p>
<pre>* * * * * {{ $cron }}</pre>
<p>Use the panel's web-service user if it is not www-data. Website administrators cannot edit the host's root crontab through the web panel; run these commands over SSH.</p></div></div>
<div class="box"><div class="box-header"><h3 class="box-title">Raptor Queue Worker</h3></div><div class="box-body"><p>The worker processes queued jobs separately from cron. Existing installations may retain the legacy systemd service identifier; its Raptor display name does not require reinstalling it.</p><pre>systemctl status raptor-queue --no-pager -l</pre><p>If your installation uses the legacy service:</p><pre>systemctl status pteroq --no-pager -l
systemctl enable --now pteroq
journalctl -u pteroq -n 50 --no-pager</pre><p>For a new Raptor worker, use <code>configure-worker.sh</code> supplied in this update. It reuses an existing worker service if present and creates raptor-queue only when neither known service exists. If you use Supervisor or a custom service, check that configuration first.</p><p>The worker must listen to <code>high,standard,low</code>; Raptor's queue heartbeat uses the standard queue.</p></div></div>
@endsection
