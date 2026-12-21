@extends('layouts.admin')
@section('title',\App\Support\AdminDisplay::title($record))
@section('subtitle',$d['title'].' · Activity details')
@section('content')
<div class="detail-actions">
    <a href="{{ url('admin/'.$d['key']) }}" class="button ghost">← Back</a>
    @if($d['key']==='documents')
        @if($canDownloadDocument)
            <a class="button primary" href="{{ url('admin/documents/'.$record->id.'/download') }}">Download original PDF</a>
            <a class="button outline" href="{{ url('admin/documents/'.$record->id.'/download/provisional') }}">Download provisional PDF</a>
            @if($record->status==='current'&&auth()->user()->canAccess('documents.edit'))
                <form method="post" action="{{ url('admin/documents/'.$record->id.'/send-email') }}">@csrf<button class="button outline">Email provisional documents</button></form>
            @endif
        @else
            <span class="muted">This document has no complete issued record to generate a PDF.</span>
        @endif
    @endif
    @if($d['key']==='mail-deliveries'&&$record->status==='failed'&&auth()->user()->canAccess('mail-deliveries.edit'))<form method="post" action="{{ url('admin/mail-deliveries/'.$record->id.'/retry') }}">@csrf<button class="button primary">Retry delivery</button></form>@endif
</div>
@if($d['key']==='payments')<div class="detail-actions">@if(auth()->user()->canAccess('enrollments.edit')&&auth()->user()->canAccess('payments.edit'))<a class="button primary" href="{{ url('admin/enrollments/'.$record->enrollment_id.'/edit').'#payments' }}">Edit payment details</a>@endif
@if(auth()->user()->canAccess('enrollments.view'))@include('admin.partials.action-link',['actionUrl'=>url('admin/enrollments/'.$record->enrollment_id),'actionIcon'=>'view','actionLabel'=>'View enrollment'])@endif
</div>@endif
@if($d['key']==='results'&&auth()->user()->canAccess('documents.view'))
<section class="panel panel-education"><div class="panel-heading"><h2>Download academic documents</h2></div><div class="panel-body result-document-actions">
@foreach(['marksheet'=>'Marksheet','certificate'=>'Certificate'] as $documentType=>$documentLabel)
@php
    $availableDocument=$availableDocuments[$documentType]??null;
@endphp
<div class="result-document-option">
    <strong>{{ $documentLabel }}</strong>
    @if($availableDocument)
        <a class="button primary" href="{{ url('admin/documents/'.$availableDocument->id.'/download') }}">Download original {{ strtolower($documentLabel) }}</a>
        <a class="button outline" href="{{ url('admin/documents/'.$availableDocument->id.'/download/provisional') }}">Download provisional {{ strtolower($documentLabel) }}</a>
    @else
        <span class="muted">{{ $documentLabel }} not available</span>
    @endif
</div>
@endforeach
</div></section>
@endif
@if($summary)<section class="panel"><div class="panel-heading"><h2>{{ $record->registration_number }} · {{ $record->user?->name }}</h2><span class="badge {{ $summary['passed']?'good':'pending' }}">{{ !$summary['complete']?'Awaiting all exams':($summary['passed']?'Passed':'Not passed') }}</span></div><div class="table-scroll"><table><thead><tr><th>Subject</th><th>Obtained</th><th>Maximum</th><th>Percentage</th><th>Status</th><th></th></tr></thead><tbody>@foreach($summary['subjects'] as $subject)<tr><td>{{ $subject['title'] }}</td><td>{{ $subject['obtained'] }}</td><td>{{ $subject['total'] }}</td><td>{{ number_format($subject['percentage'],2) }}%</td><td>{{ !$subject['submitted']?'Not submitted':($subject['passed']?'Pass':'Fail') }}</td><td>@if($subject['submitted']&&auth()->user()->canAccess('results.edit'))@include('admin.partials.action-link',['actionUrl'=>url('admin/results/'.$record->id.'/subjects/'.$subject['id'].'/edit'),'actionIcon'=>'edit','actionLabel'=>'Adjust marks'])@endif</td></tr>@endforeach</tbody><tfoot><tr><th>Total</th><th>{{ $summary['obtained'] }}</th><th>{{ $summary['total'] }}</th><th>{{ number_format($summary['percentage'],2) }}%</th><th colspan="2">{{ $summary['pass_percentage'] }}% required in every subject</th></tr></tfoot></table></div>@if($summary['complete']&&auth()->user()->canAccess('documents.add'))<div class="panel-body"><form method="post" action="{{ url('admin/results/'.$record->id.'/regenerate-documents') }}" data-confirm="Regenerate the academic documents and replace the current documents?">@csrf<button class="button primary">Regenerate documents</button></form></div>@endif</section>@endif
<section class="panel"><div class="panel-heading"><h2>Details</h2></div><dl class="panel-body profile-fields">@foreach(\App\Support\AdminDisplay::details($record) as $label=>$value)@if($d['key']!=='documents'||$label!=='Revision')<div class="profile-field"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endif @endforeach</dl></section>
@endsection
