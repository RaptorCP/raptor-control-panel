@extends('layouts.admin')
@section('title', 'Node storage')
@section('content-header')<h1>Per-node backup storage</h1>@endsection
@section('content')
@if(session('raptor_notice'))<div class="alert alert-info">{{ session('raptor_notice') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="raptor-banner"><h2>A home for every backup.</h2><p>Profiles are immutable and credentials are encrypted. New node assignments affect future backups only. Keep your APP_KEY and database backed up.</p></div><div class="raptor-tools-grid">
<form class="raptor-tool" method="post">@csrf<h3>Create and test S3 profile</h3>
@foreach(['name'=>'Profile name','bucket'=>'Bucket','region'=>'Region','endpoint'=>'Endpoint (optional for AWS)','key'=>'Access key','secret'=>'Secret key'] as $field=>$label)
<label>{{ $label }}<input name="{{ $field }}" type="{{ in_array($field,['key','secret'])?'password':'text' }}" autocomplete="off" {{ $field==='endpoint'?'':'required' }}></label>@endforeach
<label><input type="checkbox" name="path_style" value="1"> Use path-style addressing (S3-compatible providers)</label>
<p>The test writes, reads and deletes a small temporary object in your bucket. Multipart upload permissions are also needed for real backups.</p><button class="btn btn-primary">Test and save profile</button></form>
<div class="raptor-tool"><h3>Node assignments</h3>@foreach($nodes as $node)
<form method="post" action="{{ route('admin.raptor.storage.assign') }}">@csrf<input type="hidden" name="node" value="{{ $node->id }}"><label>{{ $node->name }}<select name="profile"><option value="inherit">Global panel default</option><option value="wings" {{ ($bindings[$node->id]->driver??'')==='wings'?'selected':'' }}>Wings local storage</option>@foreach($profiles as $profile)<option value="{{ $profile->id }}" {{ ($bindings[$node->id]->profile_id??null)===$profile->id?'selected':'' }}>{{ $profile->name }} (#{{ $profile->id }})</option>@endforeach</select></label><button class="btn btn-primary">Save {{ $node->name }}</button></form>@endforeach
<p>Changing credentials or a bucket: create a new profile. Retain the previous credentials while its backups still exist.</p></div></div>@endsection
