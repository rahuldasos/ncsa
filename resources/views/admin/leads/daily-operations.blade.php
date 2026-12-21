@extends('layouts.admin')
@section('title', 'Daily operations')
@section('subtitle', 'Record calls and track follow-up dates.')
@section('content')
<section class="panel">
    <div class="panel-heading">
        <h2>Calls</h2>
        @if(auth()->user()->canAccess('daily-operations.add'))<a class="button primary small" href="{{ route('admin.leads.daily.create') }}">Add call</a>@endif

    </div>
    <form method="get" action="{{ route('admin.leads.daily.index') }}" class="panel-body form-grid lead-call-filters" aria-label="Filter calls">
        <div class="form-group">
            <label for="filter-status">Status</label>
            <select id="filter-status" name="status">
                <option value="">All statuses</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="filter-follow-up">Follow-up date</label>
            <input type="date" id="filter-follow-up" name="follow_up_date" value="{{ $filters['follow_up_date'] ?? '' }}">
        </div>
        <div class="form-group">
            <label for="filter-called-by">Called by</label>
            <select id="filter-called-by" name="called_by">
                <option value="">All callers</option>
                @foreach($callers as $caller)
                    <option value="{{ $caller }}" @selected(($filters['called_by'] ?? null) === $caller)>{{ $caller }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="filter-created-from">Created from</label>
            <input type="date" id="filter-created-from" name="created_from" value="{{ $filters['created_from'] ?? '' }}">
        </div>
        <div class="form-group">
            <label for="filter-created-to">Created to</label>
            <input type="date" id="filter-created-to" name="created_to" value="{{ $filters['created_to'] ?? '' }}">
        </div>
        <div class="operations-filter-actions">
            <button type="submit" class="button primary">Filter</button>
            <a class="button ghost" href="{{ route('admin.leads.daily.index') }}">Clear</a>
            <button type="submit" class="button outline" name="export" value="csv">Export CSV</button>
        </div>
    </form>
    <div class="table-scroll">
        <table>
            <thead>
                <tr><th>ID</th><th>Mobile number</th><th>Name</th><th>Course interest</th><th>Remarks</th><th>Status</th><th>Follow-up date</th><th>Called by</th><th>Created date</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($calls as $call)
                    <tr>
                        <td>{{ $call->id }}</td>
                        <td>{{ $call->mobile }}</td>
                        <td>{{ $call->name ?? '—' }}</td>
                        <td>{{ $call->course->name ?? '—' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($call->remarks ?? '—', 100) }}</td>
                        <td>{{ $statuses[$call->status] }}</td>
                        <td>{{ $call->follow_up_date ?? '—' }}</td>
                        <td>{{ $call->called_by }}</td>
                        <td>{{ $call->created_at?->toDateString() ?? '—' }}</td>
                        <td><div class="row-actions">@include('admin.partials.action-link',['actionUrl'=>route('admin.leads.daily.show',$call),'actionIcon'=>'view','actionLabel'=>'View call'])@if(auth()->user()->canAccess('daily-operations.edit'))@include('admin.partials.action-link',['actionUrl'=>route('admin.leads.daily.edit', $call),'actionIcon'=>'edit','actionLabel'=>'Edit'])@endif
@include('admin.partials.delete-action',['deleteModule'=>'daily-operations','deleteUrl'=>url('admin/leads/daily-operations/'.$call->id)])</div></td>
                    </tr>
                @empty
                    <tr><td colspan="10">No calls found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-row">{{ $calls->links() }}</div>
</section>
@endsection
