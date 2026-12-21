@extends('layouts.public')
@section('title','Verify Academic Documents')
@section('content')
@php
    $registrationInput=request()->isMethod('post')?request('registration_number'):old('registration_number');
    $dobInput=request()->isMethod('post')?request('dob'):old('dob');
    $registrationValue=is_string($registrationInput)?mb_substr($registrationInput,0,60):'';
    $dobValue=is_string($dobInput)?mb_substr($dobInput,0,10):'';
@endphp
<section class="page-hero"><div class="wrap"><div class="breadcrumb"><a href="{{ url('/') }}">Home</a><span>/</span>Document Verification</div><span class="eyebrow">ACADEMIC RECORDS</span><h1>Verify a <span>{{ $type ? ucfirst($type) : 'Document' }}.</span></h1></div></section>
<section class="section wrap verification-layout">
@if(!$type)
<div class="verification-options">
    <a class="verification-option" href="{{ url('verify/admission') }}">
        <span aria-hidden="true">✓</span>
        <h2>Verify Admission</h2>
        <p>Check a student's course admissions and their current status.</p>
        <strong>Continue →</strong>
    </a>
    @foreach(['marksheet','certificate'] as $option)
        <a class="verification-option" href="{{ url('verify/'.$option) }}"><span aria-hidden="true">{{ $option==='marksheet'?'▤':'✧' }}</span><h2>Verify {{ ucfirst($option) }}</h2><p>Check the validity of an issued {{ $option }}.</p><strong>Continue →</strong></a>
    @endforeach
</div>
@else
<form class="verification-form" method="post" action="{{ url('verify/'.$type) }}">@csrf
<h2>{{ ucfirst($type) }} Verification</h2>
@if(isset($retryAfter))<div class="alert alert-error" role="alert"><strong>Too many verification attempts.</strong> Please wait {{ $retryAfter }} seconds before submitting again. Your entered details are kept below.</div>@endif
<label for="verify-registration">Course Registration Number <span>*</span><input id="verify-registration" name="registration_number" value="{{ $registrationValue }}" required maxlength="60" placeholder="Enter registration number" autocomplete="off"></label>
<label for="verify-dob">Date of Birth <span>*</span><input id="verify-dob" type="date" name="dob" required value="{{ $dobValue }}" max="{{ date('Y-m-d') }}"></label>
<button class="button button-gold full-width">Verify {{ ucfirst($type) }} →</button>
</form>
@if($result)
<div class="verification-result {{ $result['valid']?'valid':'not-found' }}" role="status">
@if($type === 'admission')
    @if($result['valid'])
        <span class="verification-icon" aria-hidden="true">✓</span>
        <h2>Admissions Found</h2>
        <p>Course admissions for <strong>{{ $result['name'] }}</strong></p>
        <dl class="verification-admissions">
            @foreach($result['courses'] as $course)
                <div><dt>{{ $course['name'] }}</dt><dd>{{ $course['status'] }}</dd></div>
            @endforeach
        </dl>
    @else
        <span class="verification-icon" aria-hidden="true">!</span>
        <h2>Unable to Verify</h2>
        <p>No course admissions match the supplied details. Check the registration number and date of birth or contact the academy.</p>
    @endif
@elseif($result['valid'])<span class="verification-icon">✓</span><h2>Document Verified</h2><p>This is a current issued {{ $type }} in the academy's records.</p><dl><div><dt>Student</dt><dd>{{ $result['name'] }}</dd></div><div><dt>Course</dt><dd>{{ $result['course'] }}</dd></div><div><dt>Registration</dt><dd>{{ $result['registration_number'] }}</dd></div><div><dt>Document Serial</dt><dd>{{ $result['serial'] }}</dd></div><div><dt>Issued</dt><dd>{{ optional($result['issued_at'])->format('d M Y') }}</dd></div></dl>
@if($type==='marksheet')
    @if(!empty($result['marks']))
    <section class="verification-marks" aria-labelledby="verified-marks-heading">
        <h3 id="verified-marks-heading">Marksheet results</h3>
        <div class="verification-marks-scroll" role="region" aria-label="Subject marks" tabindex="0"><table class="verification-marks-table">
            <thead><tr><th scope="col">Subject</th><th scope="col">Maximum marks</th><th scope="col">Marks obtained</th><th scope="col">Percentage</th><th scope="col">Result</th></tr></thead>
            <tbody>@foreach($result['marks']['subjects'] as $subject)<tr><th scope="row">{{ $subject['title'] }}</th><td>{{ number_format($subject['total'],2) }}</td><td>{{ number_format($subject['obtained'],2) }}</td><td>{{ number_format($subject['percentage'],2) }}%</td><td><span class="marks-status {{ $subject['passed']?'pass':'fail' }}">{{ $subject['passed']?'PASS':'FAIL' }}</span></td></tr>@endforeach</tbody>
            <tfoot><tr><th scope="row">Total</th><td>{{ number_format($result['marks']['total'],2) }}</td><td>{{ number_format($result['marks']['obtained'],2) }}</td><td>{{ number_format($result['marks']['percentage'],2) }}%</td><td><span class="marks-status {{ $result['marks']['passed']?'pass':'fail' }}">{{ $result['marks']['passed']?'PASS':'FAIL' }}</span></td></tr></tfoot>
        </table></div>
        <p class="verification-overall">Overall result: <strong class="marks-status {{ $result['marks']['passed']?'pass':'fail' }}">{{ $result['marks']['passed']?'PASS':'FAIL' }}</strong></p>
    </section>
    @else<p class="form-note">Marks are unavailable for this document.</p>@endif
@endif
@else<span class="verification-icon">!</span><h2>Unable to Verify</h2><p>No current issued {{ $type }} matches the supplied details. Check the registration number and date of birth or contact the academy.</p>@endif
</div>
@endif
@endif
</section>
@endsection
