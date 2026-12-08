@extends('layouts.admin')
@section('title','Import installed eggs')
@section('content-header')<h1>Scan & import installed eggs</h1>@endsection
@section('content')
<p><a href="/admin/raptor/shop/products">← Games & plans</a></p>
@if(session('notice'))<div class="alert alert-info">{{ session('notice') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<p>{{ count($rows) }} installed eggs. {{ count(array_filter($rows,fn($row)=>!$row['exists'])) }} do not yet have a shop plan. Each new plan and newly created category starts hidden. Existing plans, prices, images and categories are preserved. Scan again after installing more eggs.</p>
<p>Game variants share a category. Bots, databases and runtimes are grouped separately. All imported plans need deployment and pricing review. Starting-price references are not per-slot or per-GB rates and populate new fixed-package prices only when they match the shop currency. Three-month totals receive 10% off and yearly totals 20% off. Review resources and provider terms before publishing.</p>
<form method="post">@csrf<button class="btn btn-primary">Import missing eggs as hidden plans</button></form>
<div style="overflow:auto;margin-top:20px"><table class="table"><thead><tr><th>Egg</th><th>Category</th><th>Import status</th><th>Price research · checked 5 December 2026</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $row['egg']->name }} (#{{ $row['egg']->id }})</td><td>{{ $row['group'] }}</td><td>{{ $row['exists']?'Existing plan — unchanged':'New hidden plan' }}</td><td>@if($row['benchmark'])<a href="{{ $row['benchmark']['url'] }}" target="_blank" rel="noopener noreferrer">{{ $row['benchmark']['provider'] }}</a> · from {{ \Pterodactyl\Services\Raptor\Shop\Money::format($row['benchmark']['amount']) }} {{ $row['benchmark']['currency'] }}/month<br>{{ $row['benchmark']['note'] }}@else No verified game-specific GBP price. Draft resource estimate: £3/month for the placeholder 1 GB allocation. Review before publishing.@endif</td></tr>@endforeach</tbody></table></div>
@endsection
