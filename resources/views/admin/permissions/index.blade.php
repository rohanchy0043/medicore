@extends('layouts.app')
@section('title', 'Role permissions')
@section('content')
<div class="page-head"><div><h1 class="page-title">Role permissions</h1><div class="page-subtitle">Changes are enforced by backend permission checks and recorded in the audit log.</div></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="row g-3">@foreach($roles as $role)<div class="col-xl-6"><form class="card h-100" method="post" action="{{ route('admin.permissions.update', $role) }}">@csrf @method('put')<div class="card-header d-flex justify-content-between"><strong>{{ $role->label }}</strong><button class="btn btn-sm btn-primary">Save</button></div><div class="card-body"><div class="row g-2">@foreach($permissions as $permission)<div class="col-sm-6"><label class="form-check"><input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked($role->permissions->contains('id', $permission->id))><span class="form-check-label">{{ $permission->label }}<small class="d-block text-secondary">{{ $permission->name }}</small></span></label></div>@endforeach</div></div></form></div>@endforeach</div>
@endsection
