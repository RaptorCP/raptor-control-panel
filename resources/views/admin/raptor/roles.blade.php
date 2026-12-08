@extends('layouts.admin')
@section('title','Roles & Permissions')
@section('content-header')<h1>Roles & Permissions</h1>@endsection
@section('content')
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<p>Main administrators retain full access. Assign roles to ordinary accounts to grant limited administration access. Manage automatically includes View.</p>
<p>Role management, user changes, billing credentials, credit/bans, Application API keys, extension installation and advanced operations remain main-admin only. Server access in the client panel still requires ownership or subuser permissions.</p>
<div class="raptor-tools-grid">
@foreach($roles->prepend((object)['id'=>null,'name'=>'','permissions'=>'[]']) as $role)
<form class="raptor-tool" method="post" action="{{ url('/admin/raptor/roles') }}">@csrf
<h2>{{ $role->id ? $role->name : 'Create role' }}</h2><input type="hidden" name="id" value="{{ $role->id }}"><label>Role name<input name="name" value="{{ $role->name }}" required maxlength="80"></label>
<table class="table"><thead><tr><th>Section</th><th>View</th><th>Manage</th></tr></thead><tbody>
@foreach(\Pterodactyl\Services\Raptor\AdminRoles::SECTIONS as $key=>$label)
<tr><td>{{ $label }}</td>@foreach(['view','manage'] as $mode)<td>@if($mode==='view'||!in_array($key,\Pterodactyl\Services\Raptor\AdminRoles::VIEW_ONLY))<input aria-label="{{ $label }} {{ $mode }}" type="checkbox" name="permissions[]" value="{{ $key.':'.$mode }}" {{ in_array($key.':'.$mode,json_decode($role->permissions,true))?'checked':'' }}>@else — @endif</td>@endforeach</tr>
@endforeach</tbody></table><button class="btn btn-primary">Save role</button></form>
@endforeach</div>
<h2>Assign staff access</h2><p>Clear a user's role to remove delegated admin access. To retire a role, remove all its permissions.</p>
@foreach($users as $staff)<form method="post" action="{{ url('/admin/raptor/roles/assign') }}" class="raptor-tool">@csrf<input type="hidden" name="user_id" value="{{ $staff->id }}"><label>{{ $staff->username }} — {{ $staff->email }}<select name="role_id"><option value="">No staff role</option>@foreach($roles as $role)@if($role->id)<option value="{{ $role->id }}" {{ ($assignments[$staff->id]??null)==$role->id?'selected':'' }}>{{ $role->name }}</option>@endif @endforeach</select></label><button class="btn btn-primary">Update access</button></form>@endforeach
{{ $users->links() }}
<h2>Recent permission changes</h2><table class="table"><tr><th>Time</th><th>Administrator ID</th><th>Action</th><th>Details</th></tr>@foreach($audit as $event)<tr><td>{{ $event->created_at }}</td><td>{{ $event->actor_id }}</td><td>{{ $event->action }}</td><td>{{ $event->details }}</td></tr>@endforeach</table>
@endsection
