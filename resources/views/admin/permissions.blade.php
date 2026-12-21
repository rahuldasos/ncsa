@extends('layouts.admin')
@section('title','Available permissions')
@section('content')<section class="panel"><div class="panel-heading"><h2>Permission catalogue</h2><a class="button primary small" href="{{ url('admin/roles') }}">Manage roles</a></div><div class="panel-body"><p class="muted">Permissions are enforced by the server. Assign them to roles, then assign roles to staff accounts.</p>@include('admin.partials.permission-matrix',['readOnly'=>true])</div></section>@endsection
