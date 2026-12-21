@extends('layouts.admin')
@section('title',($record->exists?'Edit student details':'Add student'))
@section('subtitle',$record->exists?$record->name.' · Update the student’s profile and uploaded documents':'Create a student profile with contact and education details')
@section('content')
@php
    $formAction=$formAction??url('admin/students'.($record->exists?'/'.$record->id:''));
    $returnUrl=$returnUrl??url('admin/students'.($record->exists?'/'.$record->id:''));
    $groups=['Personal details'=>['name','profile.father_name','profile.mother_name','profile.gender','profile.dob'],'Contact & address'=>['email','mobile','profile.country_code','profile.country','profile.address','profile.district','profile.state','profile.postal_code'],'Education & documents'=>['profile.qualification','profile.photo_path','profile.signature_path','profile.qualification_path'],'Account access'=>['is_active','password']];
@endphp
<div class="detail-actions"><a href="{{ $returnUrl }}" class="button ghost">← Back to {{ isset($enrollment)?'enrollment':'student profile' }}</a></div>
@if(isset($enrollment))<div class="notice-box"><strong>{{ $enrollment->registration_number }} · {{ $enrollment->course_snapshot['name']??$enrollment->course?->name }}</strong><p>These changes update {{ $record->name }}’s shared student profile across all enrollments. The enrolled course, fee and academic history are kept as recorded.</p></div>@endif
<form method="post" action="{{ $formAction }}" enctype="multipart/form-data" class="editor-form">@csrf @if($record->exists)@method('PATCH')@endif
<div class="form-layout"><div>
@foreach($groups as $heading=>$keys)
<section class="panel {{ ['Personal details'=>'panel-personal','Contact & address'=>'panel-contact','Education & documents'=>'panel-education','Account access'=>'panel-enrollment'][$heading] }}"><div class="panel-heading"><h2>{{ $heading }}</h2></div><div class="panel-body form-grid">
@foreach($keys as $key)
@php
    [$type,$label]=$d['fields'][$key];$name=preg_replace('/\.([^\.]+)/','[$1]',$key);$fieldId='field-'.str_replace('.','-',$key);$value=old($key,data_get($record,$key));
@endphp
<div class="form-group {{ in_array($type,['textarea','student_document'])?'full':'' }}"><label for="{{ $fieldId }}">{{ $label }}@if(in_array($key,['name','email'])) <b>*</b>@endif</label>
@if($type==='textarea')<textarea id="{{ $fieldId }}" name="{{ $name }}" rows="3">{{ $value }}</textarea>
@elseif($type==='country')
<select id="{{ $fieldId }}" name="{{ $name }}"><option value="">Select country</option>@php($countries=\App\Support\AdminDisplay::countries())@if($value&&!isset($countries[$value]))<option value="{{ $value }}" selected>{{ $value }}</option>@endif @foreach($countries as $code=>$country)<option value="{{ $code }}" @selected($value===$code)>{{ $country }}</option>@endforeach</select>
@elseif($type==='gender')<select id="{{ $fieldId }}" name="{{ $name }}"><option value="">Select gender</option>@foreach(['Male','Female','Other','Others'] as $gender)<option value="{{ $gender }}" @selected($value===$gender)>{{ $gender }}</option>@endforeach</select>
@elseif($type==='checkbox')<input type="hidden" name="{{ $name }}" value="0"><label class="checkbox-label"><input id="{{ $fieldId }}" type="checkbox" name="{{ $name }}" value="1" @checked($value)><span>Allow this student to sign in</span></label>
@elseif(in_array($type,['student_image','student_document']))
    <input id="{{ $fieldId }}" name="{{ $name }}" type="file" accept="{{ $type==='student_image'?'image/jpeg,image/png,image/webp':'application/pdf,image/jpeg,image/png,image/webp' }}">
    <small>{{ $type==='student_image'?'JPG, PNG or WebP, up to 4 MB.':'PDF, JPG, PNG or WebP, up to 8 MB.' }} Leave blank to keep the current upload.</small>
    @if($record->exists&&data_get($record,$key))@php($kind=['profile.photo_path'=>'photo','profile.signature_path'=>'signature','profile.qualification_path'=>'qualification'][$key])<a class="text-link" href="{{ route('admin.students.file',[$record,$kind]) }}" target="_blank" rel="noopener">View current {{ strtolower($label) }} ↗</a>@endif
@else<input id="{{ $fieldId }}" name="{{ $name }}" type="{{ in_array($type,['email','date','password'])?$type:'text' }}" value="{{ $type==='password'?'':$value }}" @if(in_array($key,['name','email'])) required @endif @if($type==='password') autocomplete="new-password" minlength="8" maxlength="128" @endif @if($key==='profile.dob') max="{{ date('Y-m-d') }}" @endif>
@if($key==='mobile')<small>Include + and calling code, for example +919876543210.</small>@elseif($type==='password')<small>Setting a new password requires the student to change it at next sign-in.</small>@endif
@endif
@error($key)<small class="field-error">{{ $message }}</small>@enderror</div>
@endforeach
</div></section>
@endforeach
</div><aside class="form-aside"><section class="panel"><div class="panel-heading"><h2>Save student details</h2></div><div class="panel-body"><p class="muted">Check the name, date of birth and contact information before saving. Existing uploaded documents are kept unless you replace them.</p><button class="button primary full-button">{{ $record->exists?'Save student details':'Create student' }}</button><a href="{{ $returnUrl }}" class="button ghost full-button">Cancel</a></div></section></aside></div></form>
@endsection
