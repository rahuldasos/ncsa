@extends('layouts.admin')
@section('title',$d['title'])
@section('subtitle',$d['key']==='students'?'View complete student profiles, edit personal details or suspend account access.':($d['key']==='enrollments'?'Manage course registrations, payments and enrollment access.':'Create, organize and manage '.strtolower($d['title']).'.'))
@section('content')
@php
    $showPaymentSummary=$d['key']==='enrollments'&&auth()->user()->canAccess('payments.view');
@endphp
<section class="panel {{ $d['key']==='students'?'panel-personal':($d['key']==='enrollments'?'panel-enrollment':'') }}"><div class="resource-toolbar"><form method="get" class="search-form"><label class="sr-only" for="resource-search">Search {{ strtolower($d['title']) }}</label><input id="resource-search" name="q" value="{{ request('q') }}" placeholder="{{ $d['key']==='enrollments'?'Search registration, student or course…':($d['key']==='students'?'Search name, email or mobile…':'Search '.strtolower($d['title']).'…') }}">
@if(!empty($recordFilters))
<label class="sr-only" for="resource-relation">{{ $recordFilters['label'] }}</label><select id="resource-relation" name="{{ $recordFilters['name'] }}" aria-label="{{ $recordFilters['label'] }}"><option value="">{{ $recordFilters['all'] }}</option>@foreach($recordFilters['options'] as $filterId=>$filterLabel)<option value="{{ $filterId }}" @selected((string)request($recordFilters['name'])===(string)$filterId)>{{ $filterLabel }}</option>@endforeach</select>
@endif
@if(in_array($d['key'],['students','enrollments']))
@php
    $filterStatuses=$d['key']==='students'?['active'=>'Active students','suspended'=>'Suspended students']:['pending'=>'Pending','enrolled'=>'Enrolled','completed'=>'Completed','suspended'=>'Blocked'];
@endphp
<label class="sr-only" for="resource-status">Filter by status</label><select id="resource-status" name="status" aria-label="Filter by status"><option value="">All statuses</option>@foreach($filterStatuses as $value=>$label)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>@endforeach</select>
@endif
<button class="button ghost small">Search</button>@if(request('q')||request('status')||request('course_id')||request('subject_id'))<a class="text-link" href="{{ url($base) }}">Clear filters</a>@endif</form>@if(auth()->user()->canAccess($d['key'].'.add'))<a class="button primary" href="{{ url($base.'/create') }}">Add {{ \Illuminate\Support\Str::singular(strtolower($d['title'])) }}</a>@endif
</div>
<div class="table-scroll"><table><thead><tr>@foreach($d['columns'] as $col)<th>{{ \App\Support\AdminDisplay::label($col) }}</th>@endforeach @if($showPaymentSummary)<th>Payment summary</th>@endif<th class="actions-col">Actions</th></tr></thead><tbody>
@forelse($records as $record)<tr>@foreach($d['columns'] as $col)<td>@if(in_array($col,['is_active','is_published','status']))
@php
    $positive=in_array($col,['is_active','is_published'])?$record->{$col}:in_array($record->{$col},['published','enrolled','completed']);
    $statusText=\App\Support\AdminDisplay::value($record,$col);
    if($d['key']==='students'&&$col==='is_active')$statusText=$record->is_active?'Active':'Suspended';
    if($d['key']==='enrollments'&&$col==='status'&&$record->status==='suspended')$statusText='Blocked';
@endphp
<span class="badge {{ $positive?'good':(($d['key']==='students'||$record->{$col}==='suspended')?'danger':'pending') }}">{{ $statusText }}</span>
@else{{ \Illuminate\Support\Str::limit(\App\Support\AdminDisplay::value($record,$col),100) }}@endif</td>@endforeach
@if($showPaymentSummary)
@php
    $received=$record->payments->filter(fn($payment)=>$payment->countsTowardBalance()&&$payment->currency===$record->currency)->sum('amount');
    $due=max(0,(float)$record->amount-(float)$received);
    $paidInFull=$due<=0;
@endphp
<td><span class="badge {{ $paidInFull?'good':'pending' }}">{{ $paidInFull?'Paid':($received>0?'Partly paid':'Unpaid') }}</span><br><span>{{ $record->currency }} {{ number_format($received,2) }} received</span><br><span class="muted">{{ $record->currency }} {{ number_format($due,2) }} due</span>@if($record->payments->contains(fn($payment)=>!empty($payment->metadata['exclude_from_balance'])))<br><strong class="field-error">Needs review — excluded from balance</strong>@elseif($record->payments->contains(fn($payment)=>!empty($payment->metadata['needs_reconciliation'])))<br><strong>Review gateway capture</strong>@endif</td>
@endif
<td><div class="row-actions">
@include('admin.partials.action-link',['actionUrl'=>url($base.'/'.$record->id),'actionIcon'=>'view','actionLabel'=>'View record'])
@if(auth()->user()->canAccess($d['key'].'.edit'))
@include('admin.partials.action-link',['actionUrl'=>url($base.'/'.$record->id.'/edit'),'actionIcon'=>'edit','actionLabel'=>'Edit record'])
@if(in_array($d['key'],['students','enrollments']))
@php
    $restore=$d['key']==='students'?!$record->is_active:$record->status==='suspended';
    $action=$d['key']==='students'?($restore?'activate':'suspend'):($restore?'unblock':'block');
    $actionLabel=ucfirst($action);
    $confirm=$d['key']==='students'?($restore?'Activate this student account?':'Suspend this student account? The student will not be able to sign in.'):($restore?'Unblock this enrollment?':'Block this enrollment? Access to this course will stop.');
@endphp
<form method="post" action="{{ url($base.'/'.$record->id.'/status') }}" class="list-action-form" data-confirm="{{ $confirm }}">@csrf @method('PATCH')<input type="hidden" name="action" value="{{ $action }}"><button type="submit" class="list-action list-action-archive" title="{{ $actionLabel }}" aria-label="{{ $actionLabel }}">@include('admin.partials.action-icon',['icon'=>$restore?'restore':'archive'])</button></form>
@elseif($d['type']||in_array($d['key'],['courses','course-categories','subjects','users']))
@include('admin.partials.action-form',['actionUrl'=>url($base.'/'.$record->id.'/archive'),'actionMethod'=>'PATCH','actionIcon'=>'archive','actionLabel'=>'Archive record','actionConfirm'=>'Archive this record? It will be unpublished or deactivated.'])
@endif
@endif
@include('admin.partials.delete-action',['deleteModule'=>$d['key'],'deleteUrl'=>url($base.'/'.$record->id)])
</div></td></tr>
@empty<tr><td colspan="{{ count($d['columns'])+1+($showPaymentSummary?1:0) }}"><div class="empty-state"><h3>No {{ strtolower($d['title']) }} found</h3><p>Add your first record or try a different search.</p></div></td></tr>@endforelse
</tbody></table></div><div class="pagination-row"><span class="muted">{{ $records->total() }} records</span>{{ $records->links() }}</div></section>
@endsection
