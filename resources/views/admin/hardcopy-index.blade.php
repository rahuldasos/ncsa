@extends('layouts.admin')
@section('title', 'Original hardcopy requests')
@section('subtitle', 'Review delivery addresses and record dispatch of original academic documents.')

@section('content')
    <section class="panel">
        <form method="get" action="{{ route('admin.hardcopy.index') }}" class="operations-filters" aria-label="Filter hardcopy requests">
            <div class="form-group">
                <label for="hardcopy-filter-name">Student name</label>
                <input id="hardcopy-filter-name" name="student_name" value="{{ $filters['student_name'] ?? '' }}" maxlength="255">
            </div>
            <div class="form-group">
                <label for="hardcopy-filter-registration">Registration number</label>
                <input id="hardcopy-filter-registration" name="registration_number" value="{{ $filters['registration_number'] ?? '' }}" maxlength="255">
            </div>
            <div class="form-group">
                <label for="hardcopy-filter-course">Course</label>
                <select id="hardcopy-filter-course" name="course_name">
                    <option value="">All courses</option>
                    @foreach($courses as $course)
                        <option value="{{ $course }}" @selected(($filters['course_name'] ?? null) === $course)>{{ $course }}</option>
                    @endforeach
                </select>
            </div>
            <div class="operations-filter-actions">
                <button class="button primary" type="submit">Filter</button>
                <a class="button ghost" href="{{ route('admin.hardcopy.index') }}">Clear</a>
            </div>
        </form>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Student</th><th>Course</th><th>Registration</th><th>Requested on</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($requests as $hardcopy)
                        <tr>
                            <td>{{ $hardcopy->student_name }}</td>
                            <td>{{ $hardcopy->course_name }}</td>
                            <td>{{ $hardcopy->registration_number }}</td>
                            <td>{{ $hardcopy->created_at->format('d M Y') }}</td>
                            <td><span class="badge">{{ \App\Models\HardcopyRequest::STATUSES[$hardcopy->status] }}</span></td>
                            <td><div class="row-actions">@include('admin.partials.action-link',['actionUrl'=>route('admin.hardcopy.review', $hardcopy),'actionIcon'=>'view','actionLabel'=>'Review request'])
@if(auth()->user()->canAccess('hardcopy-requests.edit'))
@include('admin.partials.action-link',['actionUrl'=>route('admin.hardcopy.review', $hardcopy),'actionIcon'=>'edit','actionLabel'=>'Edit dispatch details'])
@endif
@include('admin.partials.delete-action',['deleteModule'=>'hardcopy-requests','deleteUrl'=>url('admin/hardcopy-requests/'.$hardcopy->id)])</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">{{ collect($filters)->contains(fn ($value) => filled($value)) ? 'No requests match these filters.' : 'No original hardcopy requests yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $requests->links() }}</div>
    </section>
@endsection
