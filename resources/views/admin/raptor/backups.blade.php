@extends('layouts.admin')
@section('title','Backup Checks')
@section('content-header')<h1>Backup restore checks<small>Integrity evidence and restore-test records.</small></h1>@endsection
@section('content')
<div class="raptor-banner"><span class="raptor-eyebrow">Recovery readiness</span><h2>A backup deserves a check.</h2><p>Verify downloaded bytes against the saved size and checksum. Record a separate restore test after checking a disposable server. Integrity checks alone do not prove a successful game-server restore.</p></div>
<div class="box"><div class="box-body">Automatic backup integrity verification runs through a dedicated background queue with no fixed backup size limit. Verification streams backup data without restoring or modifying server files.</div></div>
<style>
    #raptor-backup-scroll {
        max-height: 1900px;
        overflow-y: auto;
        overflow-x: hidden;
        padding-right: 12px;
        scrollbar-width: thin;
        scrollbar-color: #2563eb transparent;
    }
    #raptor-backup-scroll::-webkit-scrollbar {
        width: 8px;
    }
    #raptor-backup-scroll::-webkit-scrollbar-thumb {
        background: #2563eb;
        border-radius: 8px;
    }
    </style>

    <div class="box">
        <div class="box-body">
            <strong>Backup records</strong>
            <span class="pull-right">
                {{ $backups->count() }} records
            </span>
            <p style="margin-bottom:0">
                Scroll down to view older backups.
            </p>
        </div>
    </div>

    <div id="raptor-backup-scroll">
    @forelse($backups as $backup)
@php($result=$results[$backup->id])
@php($drill=$drills[$backup->id])
<div class="box"><div class="box-header with-border"><h3 class="box-title">{{ $backup->name }}</h3></div><div class="box-body">
<p>{{ $backup->server?->name ?? 'Server unavailable' }} · {{ number_format($backup->bytes/1048576,2) }} MiB · {{ $backup->disk }}</p>
<div class="raptor-check"><span class="raptor-badge {{ $result['status']??'unknown' }}">{{ $result['status']??'Not checked' }}</span><div><strong>Integrity verification</strong><p>{{ $result['detail']??'No verification report yet.' }}</p>@if(isset($result['at']))<p>{{ date('Y-m-d H:i:s T',$result['at']) }}</p>@endif</div></div>
@if($backup->is_successful && $backup->completed_at && $backup->bytes>0)
<form method="POST" action="{{ route('admin.raptor.verify',['backup'=>$backup->id]) }}">@csrf<button class="btn btn-primary" {{ in_array(($result['status']??''),['queued','running'],true)?'disabled':'' }}>Queue integrity check</button></form>
@else<p class="help-block">Not eligible for automatic verification: backup must be successful, completed and have a valid recorded size.</p>@endif
<hr>
<strong>Restore test · manual record</strong>
@if($drill)<p class="help-block">Attested by {{ $drill['by'] }} on {{ date('Y-m-d H:i:s T',$drill['at']) }}. Target: {{ $drill['target'] }} (#{{ $drill['target_id'] }}).</p><p>{{ $drill['notes'] }}</p>@if(($drill['checksum']??'')!==$backup->checksum)<p class="text-warning">Backup checksum changed since this test was recorded.</p>@endif
@else<p class="help-block">No restore test recorded.</p>@endif
<details><summary>Record a completed restore test</summary><p class="help-block">First restore this backup into a separate disposable server using your normal recovery procedure. Confirm the files, configuration and game startup. This form records your result; it does not run a restore.</p>
<form method="POST" action="{{ route('admin.raptor.drill',['backup'=>$backup->id]) }}">@csrf
<div class="form-group"><label for="target-{{ $backup->id }}">Test server numeric ID (must differ from source)</label><input class="form-control" id="target-{{ $backup->id }}" type="number" min="1" name="target_server" required></div>
<div class="form-group"><label for="notes-{{ $backup->id }}">What you restored and tested</label><textarea class="form-control" id="notes-{{ $backup->id }}" name="notes" minlength="12" maxlength="1000" required></textarea></div>
<label><input type="checkbox" name="confirmed" value="1" required> I completed and checked this restore on a separate test server.</label><br><button class="btn btn-default">Save restore-test record</button>
</form></details>
</div></div>
@empty<div class="box"><div class="box-body">No backups yet. Once Wings is configured, create a small backup from a test server and return here.</div></div>@endforelse
</div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const list = document.getElementById('raptor-backup-scroll');
        if (!list) return;

        const cards = Array.from(list.children).filter(
            element => element.classList.contains('box')
        );

        if (cards.length > 5) {
            list.style.maxHeight =
                (cards[5].offsetTop - cards[0].offsetTop) + 'px';
        } else {
            list.style.maxHeight = 'none';
        }
    });
    </script>
@endsection
