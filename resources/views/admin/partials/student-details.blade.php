@php
    $profile=$student->profile ?? [];
    $sections=[
        'Personal details'=>['Student name'=>$student->name,'Father’s name'=>$profile['father_name']??null,'Mother’s name'=>$profile['mother_name']??null,'Gender'=>$profile['gender']??null,'Date of birth'=>!empty($profile['dob'])?\Illuminate\Support\Carbon::parse($profile['dob'])->format('d M Y'):null],
        'Contact & address'=>['Email address'=>$student->email,'Mobile number'=>$student->mobile,'Calling code'=>!empty($profile['country_code'])?'+'.ltrim($profile['country_code'],'+'):null,'Country'=>\App\Support\AdminDisplay::country($profile['country']??null),'Complete postal address'=>$profile['address']??null,'District / city'=>$profile['district']??null,'State / province'=>$profile['state']??null,'PIN / postal code'=>$profile['postal_code']??null],
        'Education & account'=>['Educational qualification'=>$profile['qualification']??null,'Account status'=>$student->is_active?'Active':'Suspended','Registered on'=>$student->created_at?->format('d M Y, h:i A'),'Last updated'=>$student->updated_at?->format('d M Y, h:i A')],
    ];
@endphp
<div class="student-sections">
@foreach($sections as $heading=>$fields)
<section class="panel {{ ['Personal details'=>'panel-personal','Contact & address'=>'panel-contact','Education & account'=>'panel-education'][$heading] }}"><div class="panel-heading"><h2>{{ $heading }}</h2></div><dl class="panel-body profile-fields">
    @foreach($fields as $label=>$value)<div class="profile-field {{ $label==='Complete postal address'?'wide':'' }}"><dt>{{ $label }}</dt><dd class="{{ $value===null||$value===''?'muted':'' }}">{{ $value===null||$value===''?'Not provided':$value }}</dd></div>@endforeach
</dl></section>
@endforeach
<section class="panel panel-education"><div class="panel-heading"><h2>Uploaded documents</h2><span class="muted">Student submissions</span></div><div class="panel-body student-documents">
@foreach(['photo'=>['Passport photograph','photo_path'],'signature'=>['Signature','signature_path'],'qualification'=>['Qualification document','qualification_path']] as $kind=>[$label,$key])
    @php
        $uploaded=!empty($profile[$key]) && \Illuminate\Support\Facades\Storage::disk('local')->exists($profile[$key]);
    @endphp
    <article class="student-document"><h3>{{ $label }}</h3>
        @if($uploaded)
            @if($kind!=='qualification')<a href="{{ route('admin.students.file',[$student,$kind]) }}" target="_blank" rel="noopener"><img class="student-document-image {{ $kind }}" src="{{ route('admin.students.file',[$student,$kind]) }}" alt="{{ $student->name }} — {{ $label }}" loading="lazy"></a>@else<div class="document-symbol" aria-hidden="true">▤</div>@endif
            @include('admin.partials.action-link',['actionUrl'=>route('admin.students.file',[$student,$kind]),'actionIcon'=>'view','actionLabel'=>'View document'])
        @else<div class="document-placeholder">{{ !empty($profile[$key])?'File unavailable':'Not uploaded' }}</div>@endif
    </article>
@endforeach
</div></section>
</div>
