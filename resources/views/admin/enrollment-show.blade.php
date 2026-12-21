@extends('layouts.admin')
@section('title',$student->name.' · Enrollment')
@section('subtitle',$enrollment->registration_number.' · '.($enrollment->course_snapshot['name']??$enrollment->course?->name??'Course unavailable'))
@section('content')
<div class="detail-actions">
    <a class="button ghost" href="{{ url('admin/enrollments') }}">← Enrollment list</a>
    @if(auth()->user()->canAccess('enrollments.edit'))<a class="button primary" href="{{ url('admin/enrollments/'.$enrollment->id.'/edit') }}">Edit enrollment</a>@endif

    @if(auth()->user()->canAccess('students.view'))<a class="button outline" href="{{ url('admin/students/'.$student->id) }}">View full student profile</a>@endif
    @if(auth()->user()->canAccess('enrollments.edit'))<form method="post" action="{{ url('admin/enrollments/'.$enrollment->id.'/status') }}" data-confirm="{{ $enrollment->status==='suspended'?'Unblock this enrollment?':'Block access to this enrollment?' }}">@csrf @method('PATCH')<input type="hidden" name="action" value="{{ $enrollment->status==='suspended'?'unblock':'block' }}"><button class="button {{ $enrollment->status==='suspended'?'outline':'danger' }}">{{ $enrollment->status==='suspended'?'Unblock enrollment':'Block enrollment' }}</button></form>@endif

</div>
<section class="profile-summary panel panel-enrollment"><div class="profile-initials" aria-hidden="true">{{ mb_substr($student->name,0,1) }}</div><div><span class="eyebrow">{{ $enrollment->registration_number }}</span><h2>{{ $student->name }}</h2><p>{{ $enrollment->course_snapshot['name']??$enrollment->course?->name??'Course unavailable' }}</p></div><span class="badge {{ $enrollment->status==='suspended'?'danger':(in_array($enrollment->status,['enrolled','completed'])?'good':'pending') }}">{{ $enrollment->status==='suspended'?'Blocked':\Illuminate\Support\Str::headline($enrollment->status) }}</span></section>
<section class="panel panel-enrollment"><div class="panel-heading"><h2>Enrollment information</h2></div><dl class="panel-body profile-fields">
@foreach(['Registration number'=>$enrollment->registration_number,'Student name'=>$student->name,'Email address'=>$student->email,'Mobile number'=>$student->mobile,'Course'=>$enrollment->course_snapshot['name']??$enrollment->course?->name,'Course code'=>$enrollment->course_snapshot['code']??$enrollment->course?->code,'Duration'=>$enrollment->course_snapshot['duration']??$enrollment->course?->duration,'Country'=>\App\Support\AdminDisplay::country($enrollment->country),'Course fee'=>$enrollment->currency.' '.number_format($enrollment->amount,2),'Enrollment status'=>$enrollment->status==='suspended'?'Blocked':\Illuminate\Support\Str::headline($enrollment->status),'Registered on'=>$enrollment->created_at?->format('d M Y, h:i A'),'Learning started'=>$enrollment->started_at?->format('d M Y, h:i A')??'Not started','Completed on'=>$enrollment->completed_at?->format('d M Y, h:i A')??'Not completed','Administration notes'=>$enrollment->notes] as $label=>$value)<div class="profile-field {{ $label==='Administration notes'?'wide':'' }}"><dt>{{ $label }}</dt><dd>{{ $value?:'Not provided' }}</dd></div>@endforeach
</dl></section>
@if(auth()->user()->canAccess('payments.view'))
@php
    $captured=$enrollment->payments->filter(fn($payment)=>$payment->countsTowardBalance()&&$payment->currency===$enrollment->currency)->sum('amount');
    $balance=max(0,(float)$enrollment->amount-(float)$captured);
    $paymentMethods=['cash'=>'Cash','online'=>'Online / payment gateway','upi'=>'UPI','bank_transfer'=>'Bank transfer','cheque'=>'Cheque','card'=>'Card','other'=>'Other'];
@endphp
<section class="panel panel-payment"><div class="panel-heading"><h2>Payment summary</h2>@if(auth()->user()->canAccess('enrollments.edit')&&auth()->user()->canAccess('payments.edit'))<a class="button small outline" href="{{ url('admin/enrollments/'.$enrollment->id.'/edit').'#payments' }}">Edit payments</a>@endif
</div><dl class="panel-body profile-fields">
@foreach(['Course fee'=>$enrollment->currency.' '.number_format($enrollment->amount,2),'Amount received'=>$enrollment->currency.' '.number_format($captured,2),'Balance due'=>$enrollment->currency.' '.number_format($balance,2),'Payment status'=>$captured>=(float)$enrollment->amount?'Paid in full':($captured>0?'Partly paid':'Unpaid')] as $label=>$value)<div class="profile-field"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
</dl><div class="table-scroll"><table><thead><tr><th>Method</th><th>Reference number</th><th>Amount</th><th>Status</th><th>Paid on</th><th>Payer / notes</th><th>Actions</th></tr></thead><tbody>
@forelse($enrollment->payments as $payment)
@php
    $method=$payment->method??$payment->metadata['method']??($payment->order_id?'online':null);
    $reference=$payment->reference??$payment->metadata['reference']??$payment->payment_id??$payment->order_id;
    $payer=$payment->payer_name??$payment->metadata['payer_name']??null;
    $paymentNotes=$payment->notes??$payment->metadata['notes']??null;
@endphp
<tr><td>{{ $paymentMethods[$method]??($method?\Illuminate\Support\Str::headline($method):'Not recorded') }}</td><td>{{ $reference?:'Not recorded' }}</td><td>{{ $payment->currency }} {{ number_format($payment->amount,2) }}</td><td><span class="badge {{ $payment->status==='captured'?'good':($payment->status==='failed'?'danger':'pending') }}">{{ ['created'=>'Pending','captured'=>'Paid / received','failed'=>'Failed','refunded'=>'Refunded'][$payment->status]??\Illuminate\Support\Str::headline($payment->status) }}</span>@if($payment->metadata['exclude_from_balance']??false)<br><strong class="field-error">Needs review — excluded from balance</strong>@elseif($payment->metadata['needs_reconciliation']??false)<br><strong>Review gateway capture</strong>@endif</td><td>{{ $payment->paid_at?->format('d M Y, h:i A')??'Not paid' }}</td><td>{{ $payer?:'Not provided' }}@if($paymentNotes)<br><span class="muted">{{ $paymentNotes }}</span>@endif</td><td><div class="row-actions">@include('admin.partials.action-link',['actionUrl'=>url('admin/payments/'.$payment->id),'actionIcon'=>'view','actionLabel'=>'View payment'])@include('admin.partials.delete-action',['deleteModule'=>'payments','deleteUrl'=>url('admin/payments/'.$payment->id)])</div></td></tr>
@empty<tr><td colspan="7" class="empty-cell">No payments recorded for this enrollment.</td></tr>@endforelse
</tbody></table></div></section>
@endif
<section class="panel panel-education"><div class="panel-heading"><h2>Enrolled curriculum</h2>@if(auth()->user()->canAccess('results.view'))<a class="button small outline" href="{{ url('admin/results/'.$enrollment->id) }}">View results</a>@endif</div><div class="table-scroll"><table><thead><tr><th>Subject</th><th>Learning material</th><th>Assessment</th></tr></thead><tbody>@forelse($enrollment->course_snapshot['subjects']??[] as $subject)<tr><td>{{ $subject['title']??'Subject' }}</td><td>{{ !empty($subject['pdf_path'])?'PDF included':'No PDF attached' }}</td><td>{{ count($subject['questions']??[]) }} questions</td></tr>@empty<tr><td colspan="3" class="empty-cell">No subjects were recorded at enrollment.</td></tr>@endforelse</tbody></table></div></section>
@if(auth()->user()->canAccess('documents.view'))
<section class="panel panel-education"><div class="panel-heading"><h2>Issued academic documents</h2></div><div class="table-scroll"><table><thead><tr><th>Document</th><th>Serial number</th><th>Status</th><th>Issued on</th><th>Actions</th></tr></thead><tbody>@forelse($enrollment->documents as $document)<tr><td>{{ \Illuminate\Support\Str::headline($document->type) }}</td><td>{{ $document->serial }}</td><td>{{ \Illuminate\Support\Str::headline($document->status) }}</td><td>{{ $document->issued_at?->format('d M Y')??'Not issued' }}</td><td><div class="row-actions">@include('admin.partials.action-link',['actionUrl'=>url('admin/documents/'.$document->id),'actionIcon'=>'view','actionLabel'=>'View document'])@include('admin.partials.delete-action',['deleteModule'=>'documents','deleteUrl'=>url('admin/documents/'.$document->id)])</div></td></tr>@empty<tr><td colspan="5" class="empty-cell">Academic documents will appear here when issued.</td></tr>@endforelse</tbody></table></div></section>
@endif
@if(isset($history))
<section class="panel panel-enrollment"><div class="panel-heading"><h2>Enrollment change history</h2></div><div class="table-scroll"><table><thead><tr><th>Changed on / by</th><th>Previous student & course</th><th>Previous registration / status</th><th>Previous fee</th><th>Reason for change</th></tr></thead><tbody>
@forelse($history as $revision)
@php
    $previous=is_array($revision->previous_details)?$revision->previous_details:(json_decode($revision->previous_details,true)??[]);
    $previousEnrollment=$previous['enrollment']??[];
    $previousCourse=$previousEnrollment['course_snapshot']['name']??'Course not recorded';
    $previousStatus=$previousEnrollment['status']??null;
@endphp
<tr><td>{{ !empty($revision->created_at)?\Illuminate\Support\Carbon::parse($revision->created_at)->format('d M Y, h:i A'):'Date unavailable' }}<br><span class="muted">{{ $revision->admin_name??'Administrator unavailable' }}</span></td><td>{{ $previous['student_name']??'Student not recorded' }}<br><span class="muted">{{ $previousCourse }}</span></td><td>{{ $previousEnrollment['registration_number']??'Not recorded' }}<br><span>{{ $previousStatus==='suspended'?'Blocked':($previousStatus?\Illuminate\Support\Str::headline($previousStatus):'Status not recorded') }}</span></td><td>{{ $previousEnrollment['currency']??'' }} {{ isset($previousEnrollment['amount'])?number_format((float)$previousEnrollment['amount'],2):'Not recorded' }}</td><td>{{ $revision->reason?:'Not recorded' }}</td></tr>
@empty<tr><td colspan="5" class="empty-cell">No administrative changes have been recorded for this enrollment.</td></tr>@endforelse
</tbody></table></div></section>
@endif
@endsection
