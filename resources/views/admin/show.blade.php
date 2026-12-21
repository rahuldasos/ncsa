@extends('layouts.admin')
@section('title',$record->{$d['label']}??$d['title'])
@section('subtitle',\Illuminate\Support\Str::singular($d['title']).' details')
@section('content')
<div class="detail-actions"><a class="button ghost" href="{{ url($base) }}">← Back to list</a>@if(auth()->user()->canAccess($d['key'].'.edit'))<a class="button primary" href="{{ url($base.'/'.$record->id.'/edit') }}">Edit record</a>@endif
@if($d['key']==='courses')@if(auth()->user()->canAccess('subjects.view'))<a class="button outline" href="{{ url('admin/courses/'.$record->id.'/subjects') }}">Manage subjects →</a>@endif
<a class="button outline" href="{{ url('courses/'.$record->slug) }}" target="_blank" rel="noopener">View public course ↗</a>@elseif($d['key']==='subjects'&&auth()->user()->canAccess('questions.view'))<a class="button outline" href="{{ url('admin/subjects/'.$record->id.'/questions') }}">Manage MCQs →</a>@elseif($d['key']==='gallery-albums')<a class="button outline" href="{{ url('admin/gallery-albums/'.$record->id.'/images') }}">Manage photographs →</a>@endif</div>
<section class="panel"><div class="panel-heading"><h2>Record details</h2></div><div class="panel-body">@if($record->image)<img class="detail-image" src="{{ asset($record->image) }}" alt="{{ $record->{$d['label']} }}">@endif<dl class="profile-fields">@foreach(\App\Support\AdminDisplay::details($record) as $label=>$value)<div class="profile-field"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>@if($d['key']==='users')<div class="profile-field"><dt>Assigned roles</dt><dd>{{ $record->roles->pluck('name')->join(', ')?:'No roles assigned' }}</dd></div>@endif @if($record->content||$record->description)@if($d['key']==='courses')
@include('partials.course-content', ['course' => $record, 'contentClass' => 'rich-preview', 'sanitize' => true])
@elseif($d['key']==='subjects')
@include('partials.subject-content', ['subject' => $record, 'frameUrl' => route('admin.subject.html',$record), 'contentClass' => 'rich-preview', 'sanitize' => true])
@elseif($d['key']==='pages')
@include('partials.page-content', ['page' => $record, 'contentClass' => 'rich-preview', 'sanitize' => true])
@else
<div class="rich-preview">{!! \App\Services\Html::clean($record->content??$record->description??'') !!}</div>
@endif
@endif</div></section>
@if($d['key']==='courses'&&auth()->user()->canAccess('subjects.view'))<section class="panel"><div class="panel-heading"><h2>Course curriculum</h2>@if(auth()->user()->canAccess('subjects.add'))<a class="button small primary" href="{{ url('admin/courses/'.$record->id.'/subjects/create') }}">＋ Add subject</a>@endif
</div><div class="table-scroll"><table><thead><tr><th>Subject</th><th>PDF</th><th>Questions</th><th>Status</th><th></th></tr></thead><tbody>@forelse($record->subjects as $subject)<tr><td>{{ $subject->title }}</td><td>{{ $subject->pdf_path?'Attached':'Missing' }}</td><td>{{ $subject->questions()->count() }}</td><td>{{ $subject->is_published?'Published':'Draft' }}</td><td>@if(auth()->user()->canAccess('subjects.view'))<div class="row-actions">@include('admin.partials.action-link',['actionUrl'=>url('admin/subjects/'.$subject->id),'actionIcon'=>'view','actionLabel'=>'Manage →'])@include('admin.partials.delete-action',['deleteModule'=>'subjects','deleteUrl'=>url('admin/subjects/'.$subject->id)])</div>@endif
</td></tr>@empty<tr><td colspan="5" class="empty-cell">No subjects yet. Add the learning material and question bank before opening enrollment.</td></tr>@endforelse</tbody></table></div></section>@endif
@endsection
