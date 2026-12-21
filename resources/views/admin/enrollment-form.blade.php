@extends('layouts.admin')
@section('title',$enrollment->exists?'Edit enrollment':'Add enrollment')
@section('subtitle',$enrollment->exists?$enrollment->registration_number.' · Course, fees, payments and access':'Register a student for a course and record fees or payments')
@section('content')
@php
    $returnUrl=url('admin/enrollments'.($enrollment->exists?'/'.$enrollment->id:''));
    $enrollmentStatuses=['pending'=>'Pending','enrolled'=>'Enrolled','completed'=>'Completed','suspended'=>'Blocked'];
    $paymentStatuses=['created'=>'Pending','captured'=>'Paid / received','partial'=>'Partial payment','failed'=>'Failed','refunded'=>'Refunded'];
    $paymentMethods=['cash'=>'Cash','online'=>'Online / payment gateway','upi'=>'UPI','bank_transfer'=>'Bank transfer','cheque'=>'Cheque','card'=>'Card','other'=>'Other'];
    $countryValue=old('country',$enrollment->country??'IN');
    $countries=\App\Support\AdminDisplay::countries();
@endphp
<div class="detail-actions"><a class="button ghost" href="{{ $returnUrl }}">← Back to {{ $enrollment->exists?'enrollment':'enrollment list' }}</a></div>
<form method="post" action="{{ url('admin/enrollments'.($enrollment->exists?'/'.$enrollment->id:'')) }}" class="editor-form">@csrf @if($enrollment->exists)@method('PATCH')@endif
<div class="form-layout"><div>
<section class="panel panel-enrollment"><div class="panel-heading"><h2>1. Student & course</h2></div><div class="panel-body form-grid">
    <div class="form-group full"><label for="enrollment-student">Student <b>*</b></label><select id="enrollment-student" name="user_id" required><option value="">Select student</option>@foreach($students as $studentOption)<option value="{{ $studentOption->id }}" @selected((string)old('user_id',$enrollment->user_id)===(string)$studentOption->id)>{{ $studentOption->name }} · {{ $studentOption->email }}{{ !$studentOption->is_active?' (Suspended account)':'' }}</option>@endforeach</select>@error('user_id')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-group full"><label for="enrollment-course">Course <b>*</b></label><select id="enrollment-course" name="course_id" required><option value="">Select course</option>@foreach($courses as $courseOption)<option value="{{ $courseOption->id }}" data-price-inr="{{ $courseOption->price_inr }}" data-price-usd="{{ $courseOption->price_usd }}" @selected((string)old('course_id',$enrollment->course_id)===(string)$courseOption->id)>{{ $courseOption->name }} · {{ $courseOption->code }}{{ !$courseOption->enrollment_enabled?' (Enrollment not open)':'' }}</option>@endforeach</select><small>After changing the course, check the course fee and currency below before saving.</small>@error('course_id')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-group"><label for="enrollment-registration">Registration number{{ $enrollment->exists?' *':'' }}</label><input id="enrollment-registration" name="registration_number" value="{{ old('registration_number',$enrollment->registration_number) }}" maxlength="100" @if($enrollment->exists) required @endif placeholder="{{ $enrollment->exists?'':'Generated automatically if left blank' }}">@error('registration_number')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-group"><label for="enrollment-country">Country <b>*</b></label><select id="enrollment-country" name="country" required><option value="">Select country</option>@if($countryValue&&!isset($countries[$countryValue]))<option value="{{ $countryValue }}" selected>{{ $countryValue }}</option>@endif @foreach($countries as $code=>$country)<option value="{{ $code }}" @selected($countryValue===$code)>{{ $country }}</option>@endforeach</select>@error('country')<small class="field-error">{{ $message }}</small>@enderror</div>
    @if($enrollment->exists)<div class="form-group full"><label class="checkbox-label" for="reset-learning"><input id="reset-learning" type="checkbox" name="reset_learning" value="1" @checked(old('reset_learning'))><span>Confirm reset of learning progress if I change the course or student.</span></label><small>Changing the course or student resets learning progress. Existing exam attempts are archived in enrollment change history, and old academic documents are revoked.</small>@error('reset_learning')<small class="field-error">{{ $message }}</small>@enderror</div>@endif
</div></section>
<section class="panel panel-payment"><div class="panel-heading"><h2>2. Course fee & enrollment status</h2></div><div class="panel-body form-grid">
    <div class="form-group"><label for="enrollment-currency">Fee currency <b>*</b></label><select id="enrollment-currency" name="currency" required>@foreach(['INR'=>'INR — Indian rupee','USD'=>'USD — US dollar'] as $code=>$label)<option value="{{ $code }}" @selected(old('currency',$enrollment->currency??'INR')===$code)>{{ $label }}</option>@endforeach</select>@error('currency')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-group"><label for="enrollment-amount">Agreed course fee <b>*</b></label><input id="enrollment-amount" name="amount" type="number" min="0" step="0.01" value="{{ old('amount',$enrollment->amount) }}" required><small>The fee agreed for this enrollment, including any admin adjustment.</small>@error('amount')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-group"><label for="enrollment-status">Enrollment status <b>*</b></label><select id="enrollment-status" name="status" required>@foreach($enrollmentStatuses as $value=>$label)<option value="{{ $value }}" @selected(old('status',$enrollment->status??'pending')===$value)>{{ $label }}</option>@endforeach</select><small>Blocked stops course access. Payment status is recorded separately below.</small>@error('status')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-group"><label for="enrollment-started">Learning started on</label><input id="enrollment-started" name="started_at" type="datetime-local" value="{{ old('started_at',$enrollment->started_at?->format('Y-m-d\TH:i')) }}">@error('started_at')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-group"><label for="enrollment-completed">Completed on</label><input id="enrollment-completed" name="completed_at" type="datetime-local" value="{{ old('completed_at',$enrollment->completed_at?->format('Y-m-d\TH:i')) }}">@error('completed_at')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-group full"><label for="enrollment-notes">Administration notes</label><textarea id="enrollment-notes" name="notes" rows="3" maxlength="5000">{{ old('notes',$enrollment->notes) }}</textarea>@error('notes')<small class="field-error">{{ $message }}</small>@enderror</div>
</div></section>
@if(auth()->user()->canAccess('payments.add')||auth()->user()->canAccess('payments.edit'))
<section class="panel panel-payment" id="payments"><div class="panel-heading"><h2>3. Payment records</h2></div><div class="panel-body"><p><strong>Paid / received</strong> and <strong>Partial payment</strong> count toward the amount received. Record the amount actually received in the enrollment currency.</p><div class="notice-box">Changing a payment record updates the academy ledger. Select Refunded after the refund is made.</div>
@if(auth()->user()->canAccess('payments.edit'))
@forelse($payments as $payment)
    <fieldset class="payment-record"><legend>Payment {{ $loop->iteration }} · {{ $payment->reference?:($payment->payment_id?:($payment->order_id?:'No reference recorded')) }}</legend>
    @include('admin.partials.enrollment-payment-fields',['prefix'=>'payments['.$payment->id.']','oldPrefix'=>'payments.'.$payment->id,'payment'=>$payment,'isNew'=>false])
    </fieldset>
@empty<p class="muted">No payments have been recorded. Add one below when a payment is received or needs to be tracked.</p>@endforelse
@endif
@if(auth()->user()->canAccess('payments.add'))
<fieldset class="payment-record"><legend>Add a payment</legend><p class="muted">Leave payment status at “Do not add a payment” to save the enrollment without creating a payment record.</p>
@include('admin.partials.enrollment-payment-fields',['prefix'=>'new_payment','oldPrefix'=>'new_payment','payment'=>null,'isNew'=>true])
</fieldset>
@endif
</div></section>
@endif
<section class="panel panel-enrollment"><div class="panel-heading"><h2>{{ auth()->user()->canAccess('payments.add')||auth()->user()->canAccess('payments.edit')?'4.':'3.' }} Reason for change</h2></div><div class="panel-body"><div class="form-group"><label for="enrollment-change-reason">{{ $enrollment->exists?'Reason for this update *':'Administration remark' }}</label><textarea id="enrollment-change-reason" name="change_reason" rows="3" maxlength="2000" @if($enrollment->exists) required @endif placeholder="For example: course transferred at student request; cash payment received at office.">{{ old('change_reason') }}</textarea><small>This remark is saved with the audit history.</small>@error('change_reason')<small class="field-error">{{ $message }}</small>@enderror</div></div></section>
</div><aside class="form-aside"><section class="panel panel-enrollment"><div class="panel-heading"><h2>Save enrollment</h2></div><div class="panel-body"><p>Check the student, course, fee and payment details before saving.</p><button class="button primary full-button">{{ $enrollment->exists?'Save enrollment changes':'Create enrollment' }}</button><a class="button ghost full-button" href="{{ $returnUrl }}">Cancel</a></div></section></aside></div>
</form>
@endsection
@if(!$enrollment->exists)
@push('scripts')
<script>
(()=>{
    const course=document.getElementById('enrollment-course');
    const currency=document.getElementById('enrollment-currency');
    const amount=document.getElementById('enrollment-amount');
    if(!course||!currency||!amount)return;
    const fillCourseFee=()=>{
        const option=course.options[course.selectedIndex];
        const price=option?.dataset[currency.value==='USD'?'priceUsd':'priceInr'];
        amount.value=price!==undefined&&price!==''?Number(price).toFixed(2):'';
    };
    course.addEventListener('change',fillCourseFee);
    currency.addEventListener('change',fillCourseFee);
    if(!amount.value)fillCourseFee();
})();
</script>
@endpush
@endif
