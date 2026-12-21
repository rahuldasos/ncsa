@extends('layouts.admin')
@section('title', 'Original hardcopy request')
@section('subtitle', $hardcopy->registration_number.' · '.$hardcopy->course_name)

@section('content')
    <div class="detail-actions"><a class="button ghost" href="{{ route('admin.hardcopy.index') }}">← Back to hardcopy requests</a></div>

    <section class="panel">
        <div class="panel-heading"><h2>Delivery details</h2><span class="badge">{{ \App\Models\HardcopyRequest::STATUSES[$hardcopy->status] }}</span></div>
        @php($address = $hardcopy->delivery_address)
        <dl class="panel-body profile-fields">
            <div class="profile-field"><dt>Student</dt><dd>{{ $hardcopy->student_name }}</dd></div>
            <div class="profile-field"><dt>Recipient</dt><dd>{{ $address['recipient'] }}</dd></div>
            <div class="profile-field"><dt>Full address</dt><dd>{!! nl2br(e($address['address'])) !!}</dd></div>
            @if(!empty($address['landmark']))
                <div class="profile-field"><dt>Landmark</dt><dd>{{ $address['landmark'] }}</dd></div>
            @endif
            <div class="profile-field"><dt>City / district</dt><dd>{{ $address['district'] }}</dd></div>
            @if(!empty($address['state']))<div class="profile-field"><dt>State / province</dt><dd>{{ $address['state'] }}</dd></div>@endif
            <div class="profile-field"><dt>PIN / postal code</dt><dd>{{ $address['postal_code'] }}</dd></div>
            <div class="profile-field"><dt>Country</dt><dd>{{ \App\Support\CallingCodes::all()[$address['country']]['name'] ?? $address['country'] }}</dd></div>
            <div class="profile-field"><dt>Mobile</dt><dd>{{ $address['mobile'] }}</dd></div>
            <div class="profile-field"><dt>Marksheet photo</dt><dd>{{ $hardcopy->photo_path ? 'Uploaded' : 'Not uploaded' }}</dd></div>
        </dl>
    </section>

    <section class="panel">
        <div class="panel-heading"><h2>Requested originals</h2></div>
        <div class="panel-body result-document-actions">
            @foreach($hardcopy->document_types as $type)
                <div class="result-document-option">
                    <strong>{{ ucfirst($type) }}</strong>
                    @if(isset($available[$type])&&auth()->user()->canAccess('documents.view'))
                        <a class="button primary" href="{{ url('admin/documents/'.$available[$type]->id.'/download') }}">Download original {{ $type }}</a>
                    @else
                        <span class="muted">Currently unavailable</span>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    <section class="panel">
        <div class="panel-heading"><h2>Dispatch tracking</h2></div>
        <div class="panel-body">
            @if($hardcopy->dispatched_at)<p>Dispatched {{ $hardcopy->dispatched_at->format('d M Y') }}</p>@endif
            @if($hardcopy->delivered_at)<p>Delivered {{ $hardcopy->delivered_at->format('d M Y') }}</p>@endif
            @if(!$canDispatch && !$hardcopy->dispatched_at)<p class="notice-box">Every requested original must be available before dispatch.</p>@endif
            @php($value = fn ($key) => is_scalar(old($key, $hardcopy->$key)) ? old($key, $hardcopy->$key) : $hardcopy->$key)
            @if(auth()->user()->canAccess('hardcopy-requests.edit'))<form method="post" action="{{ route('admin.hardcopy.update', $hardcopy) }}">
                @csrf
                @method('PATCH')
                <div class="form-grid">
                    <div class="form-group">
                        <label for="hardcopy-status">Status</label>
                        <select id="hardcopy-status" name="status" required>
                            <option value="{{ $hardcopy->status }}">{{ \App\Models\HardcopyRequest::STATUSES[$hardcopy->status] }}</option>
                            @if(($next = $hardcopy->nextStatus()) && ($next !== 'dispatched' || $canDispatch))
                                <option value="{{ $next }}" @selected(old('status') === $next)>{{ \App\Models\HardcopyRequest::STATUSES[$next] }}</option>
                            @endif
                        </select>
                        @if($hardcopy->addressEditable())<small>Marking this request as Processed locks the student's delivery address.</small>@endif
                    </div>
                    <div class="form-group">
                        <label for="hardcopy-courier">Courier</label>
                        <input id="hardcopy-courier" name="courier" value="{{ $value('courier') }}" maxlength="120">
                    </div>
                    <div class="form-group">
                        <label for="hardcopy-tracking">Tracking number</label>
                        <input id="hardcopy-tracking" name="tracking_number" value="{{ $value('tracking_number') }}" maxlength="120">
                    </div>
                    <div class="form-group full">
                        <label for="hardcopy-notes">Dispatch notes</label>
                        <textarea id="hardcopy-notes" name="dispatch_notes" rows="3" maxlength="2000">{{ $value('dispatch_notes') }}</textarea>
                    </div>
                </div>
                <div class="form-actions"><button class="button primary">Save dispatch details</button></div>
            </form>@endif

        </div>
    </section>
@endsection
