@extends('layouts.admin')
@section('title','Panel Health')
@section('content-header')
<h1>Panel health<small>Live checks. Clear answers.</small></h1>
@endsection
@section('content')
<div class="raptor-banner"><span class="raptor-eyebrow">Raptor diagnostics</span><h2>Know where you stand.</h2><p>Service connections, background workers and node reachability. Checked when you load this page; this is not a historical uptime monitor.</p></div>
<div class="box"><div class="box-header with-border"><h3 class="box-title">Checks · {{ now()->format('H:i:s T') }}</h3></div><div class="box-body">@include('admin.raptor.checks', ['hideIpv6Advisory' => true])</div><div class="box-footer">
<form method="POST" action="{{ route('admin.raptor.probe') }}">@csrf<button class="btn btn-primary">Send queue probe</button> <a class="btn btn-default" href="{{ route('admin.raptor.health') }}">Refresh checks</a></form>
</div></div>
@endsection
