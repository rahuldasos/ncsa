@extends('layouts.admin')
@section('title',$student->name)
@section('subtitle','Student profile · Personal details, documents and enrollment history')
@section('content')
<div class="detail-actions"><a class="button ghost" href="{{ url('admin/students') }}">← Student list</a>@if(auth()->user()->canAccess('students.edit'))<a class="button primary" href="{{ url('admin/students/'.$student->id.'/edit') }}">Edit student details</a>@endif
@if(auth()->user()->canAccess('students.edit'))<form method="post" action="{{ url('admin/students/'.$student->id.'/status') }}" data-confirm="{{ $student->is_active?'Suspend this student account? The student will not be able to sign in.':'Activate this student account?' }}">@csrf @method('PATCH')<input type="hidden" name="action" value="{{ $student->is_active?'suspend':'activate' }}"><button class="button {{ $student->is_active?'danger':'outline' }}">{{ $student->is_active?'Suspend student':'Activate student' }}</button></form>@endif
</div>
<section class="profile-summary panel panel-personal"><div class="profile-initials" aria-hidden="true">{{ mb_substr($student->name,0,1) }}</div><div><span class="eyebrow">STUDENT PROFILE</span><h2>{{ $student->name }}</h2><p>{{ $student->email ?: 'Email not provided' }} <span>·</span> {{ $student->mobile ?: 'Mobile not provided' }}</p></div><span class="badge {{ $student->is_active?'good':'danger' }}">{{ $student->is_active?'Active account':'Suspended account' }}</span></section>
@include('admin.partials.student-details')
@if(auth()->user()->canAccess('enrollments.view'))
<section class="panel panel-enrollment"><div class="panel-heading"><h2>Enrollment history</h2><span class="muted">{{ $student->enrollments->count() }} enrollments</span></div><div class="table-scroll"><table><thead><tr><th>Registration number</th><th>Course</th><th>Enrollment status</th><th>Course fee</th><th>Enrolled on</th><th>Actions</th></tr></thead><tbody>
@forelse($student->enrollments as $enrollment)<tr><td>{{ $enrollment->registration_number }}</td><td>{{ $enrollment->course_snapshot['name']??$enrollment->course?->name??'Course unavailable' }}</td><td><span class="badge {{ in_array($enrollment->status,['enrolled','completed'])?'good':'pending' }}">{{ $enrollment->status==='suspended'?'Blocked':\Illuminate\Support\Str::headline($enrollment->status) }}</span></td><td>{{ $enrollment->currency }} {{ number_format($enrollment->amount,2) }}</td><td>{{ $enrollment->created_at?->format('d M Y') }}</td><td><div class="row-actions">@include('admin.partials.action-link',['actionUrl'=>url('admin/enrollments/'.$enrollment->id),'actionIcon'=>'view','actionLabel'=>'View enrollment'])@include('admin.partials.delete-action',['deleteModule'=>'enrollments','deleteUrl'=>url('admin/enrollments/'.$enrollment->id)])</div></td></tr>
@empty<tr><td colspan="6" class="empty-cell">This student has no enrollments yet.</td></tr>@endforelse
</tbody></table></div></section>
@endif
@endsection

