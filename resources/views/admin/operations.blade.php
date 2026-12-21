@extends('layouts.admin')
@section('title',$d['title'])
@section('subtitle','Review academy activity and maintain accurate records.')
@section('content')
<section class="panel">
<div class="panel-heading"><h2>{{ $d['title'] }}</h2><span class="muted">{{ $records->total() }} records</span></div>
@if(in_array($d['key'],['results','exam-attempts']))
<form method="get" action="{{ url($base) }}" class="operations-filters" aria-label="Filter {{ strtolower($d['title']) }}">
    <div class="form-group"><label for="filter-registration">Registration Number</label><input id="filter-registration" type="text" name="registration_number" value="{{ request('registration_number') }}" maxlength="100" placeholder="Enter registration number"></div>
    <div class="form-group"><label for="filter-student">Student / account</label><select id="filter-student" name="user_id"><option value="">All students</option>@foreach($filters['students']??[] as $filterStudent)<option value="{{ $filterStudent->id }}" @selected((string)request('user_id')===(string)$filterStudent->id)>{{ $filterStudent->name }}{{ $filterStudent->email?' · '.$filterStudent->email:'' }}</option>@endforeach</select></div>
    <div class="form-group"><label for="filter-course">Course</label><select id="filter-course" name="course_id"><option value="">All courses</option>@foreach($filters['courses']??[] as $filterCourse)<option value="{{ $filterCourse->id }}" @selected((string)request('course_id')===(string)$filterCourse->id)>{{ $filterCourse->name }}{{ $filterCourse->code?' · '.$filterCourse->code:'' }}</option>@endforeach</select></div>
    <div class="operations-filter-actions"><button class="button primary" type="submit">Filter</button><a class="button ghost" href="{{ url($base) }}">Clear</a></div>
</form>
@endif
<div class="table-scroll"><table><thead><tr>@foreach($d['columns'] as $col)<th>{{ \App\Support\AdminDisplay::label($col) }}</th>@endforeach<th>Actions</th></tr></thead><tbody>
@forelse($records as $record)<tr>@foreach($d['columns'] as $col)<td>@if($col==='status')<span class="badge {{ in_array($record->{$col},['captured','completed','enrolled','sent','current','submitted'])?'good':'pending' }}">{{ \App\Support\AdminDisplay::value($record,$col) }}</span>@else{{ \Illuminate\Support\Str::limit(\App\Support\AdminDisplay::value($record,$col),100) }}@endif</td>@endforeach<td><div class="row-actions">
@include('admin.partials.action-link',['actionUrl'=>url($base.'/'.$record->id),'actionIcon'=>'view','actionLabel'=>'View record'])
@if($d['key']==='payments'&&auth()->user()->canAccess('payments.edit')&&auth()->user()->canAccess('enrollments.edit'))
@include('admin.partials.action-link',['actionUrl'=>url('admin/enrollments/'.$record->enrollment_id.'/edit').'#payments','actionIcon'=>'edit','actionLabel'=>'Edit payment'])
@endif
@include('admin.partials.delete-action',['deleteModule'=>$d['key'],'deleteUrl'=>url($base.'/'.$record->id),'deleteConfirm'=>$d['key']==='results'?'Delete all exam results for this enrollment? The student will need to take the exams again and current documents will be revoked.':'Permanently delete this record? This cannot be undone.'])
</div></td></tr>
@empty<tr><td colspan="{{ count($d['columns'])+1 }}"><div class="empty-state"><span>▧</span><h3>No records found</h3><p>{{ request()->hasAny(['registration_number','user_id','course_id'])?'Try a different registration, student or course, or clear the filters.':'Activity will appear here as your academy grows.' }}</p></div></td></tr>@endforelse
</tbody></table></div><div class="pagination-row">{{ $records->links() }}</div></section>
@endsection
