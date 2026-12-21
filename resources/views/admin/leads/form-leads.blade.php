@extends('layouts.admin')
@section('title', 'Form Leads')
@section('subtitle', 'Review Contact Us submissions and update their status.')
@section('content')
<section class="panel">
    <div class="panel-heading"><h2>Contact Us submissions</h2></div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr><th>Name</th><th>Mobile number</th><th>Email</th><th>Interested in</th><th>Message</th><th>Status</th><th>Action taken by</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($leads as $lead)
                    <tr>
                        <td>{{ $lead->title }}</td>
                        <td>{{ $lead->data['mobile'] ?? '—' }}</td>
                        <td>{{ $lead->data['email'] ?? $lead->excerpt ?? '—' }}</td>
                        <td>{{ $lead->data['course_name'] ?? '—' }}</td>
                        <td>
                            @if(filled($lead->content))
                                <details class="list-detail-view">
                                    <summary class="list-action list-action-view" title="View message" aria-label="View message">@include('admin.partials.action-icon',['icon'=>'view'])</summary>
                                    <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ htmlspecialchars_decode($lead->content, ENT_QUOTES) }}</p>
                                </details>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if(auth()->user()->canAccess('form-leads.edit'))<form method="post" class="lead-status-form" action="{{ route('admin.leads.form.update', $lead) }}">
                                @csrf
                                @method('PATCH')
                                <select name="status" aria-label="Status for {{ $lead->title }}">
                                    @foreach($statuses as $value => $label)
                                        <option value="{{ $value }}" @selected(($lead->status === 'draft' ? 'new' : $lead->status) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="list-action list-action-edit" title="Save lead status" aria-label="Save lead status">@include('admin.partials.action-icon',['icon'=>'edit'])</button>
                            </form>@else{{ $statuses[$lead->status === 'draft' ? 'new' : $lead->status] ?? $lead->status }}@endif

                        </td>
                        <td>{{ $lead->data['action_taken_by'] ?? '—' }}</td><td><div class="row-actions">@include('admin.partials.delete-action',['deleteModule'=>'form-leads','deleteUrl'=>url('admin/leads/form-leads/'.$lead->id)])</div></td>
                    </tr>
                @empty
                    <tr><td colspan="8">No form leads received.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-row">{{ $leads->links() }}</div>
</section>
@endsection
