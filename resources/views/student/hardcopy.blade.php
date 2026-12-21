@extends('layouts.student')
@section('title', $hardcopy ? 'Original hardcopy request' : 'Request original hardcopy')
@section('subtitle', $enrollment->course_snapshot['name'] ?? '')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/hardcopy-delivery.css').'?v='.filemtime(public_path('assets/hardcopy-delivery.css')) }}">
@endpush

@section('content')
    <div class="hardcopy-layout">
    <section class="panel hardcopy-form-panel">
        <div class="panel-header">
            <h2>Delivery details</h2>
            @if($hardcopy)<span class="badge">{{ \App\Models\HardcopyRequest::STATUSES[$hardcopy->status] }}</span>@endif
        </div>
        <div class="panel-body">
            <p>Your original hardcopy documents will be sent to the address you provide here.</p>

            @if($hardcopy)
                <p>Requested documents: {{ collect($hardcopy->document_types)->map(fn ($type) => ucfirst($type))->implode(', ') }}</p>
                @if($hardcopy->photo_path)<p>Your marksheet photo has been uploaded.</p>@endif
                @unless($hardcopy->addressEditable())<p>Your delivery address is locked.</p>@endunless
                @if($hardcopy->dispatched_at)<p>Dispatched {{ $hardcopy->dispatched_at->format('d M Y') }}</p>@endif
                @if($hardcopy->courier || $hardcopy->tracking_number)
                    <dl class="detail-list">
                        @if($hardcopy->courier)<div><dt>Courier</dt><dd>{{ $hardcopy->courier }}</dd></div>@endif
                        @if($hardcopy->tracking_number)<div><dt>Tracking number</dt><dd>{{ $hardcopy->tracking_number }}</dd></div>@endif
                    </dl>
                @endif
            @endif

            @if($editable)
                @php($value = fn ($key) => is_scalar(old($key, $address[$key] ?? '')) ? old($key, $address[$key] ?? '') : ($address[$key] ?? ''))
                <form method="post" enctype="multipart/form-data" action="{{ route($hardcopy ? 'student.hardcopy.update' : 'student.hardcopy.store', $enrollment) }}">
                    @csrf
                    @if($hardcopy)@method('PATCH')@endif
                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="hardcopy-recipient">Recipient name *</label>
                            <input id="hardcopy-recipient" name="recipient" value="{{ $value('recipient') }}" autocomplete="shipping name" maxlength="120" required>
                        </div>
                        <div class="form-group full">
                            <label for="hardcopy-address">Full address *</label>
                            <textarea id="hardcopy-address" name="address" autocomplete="shipping street-address" maxlength="1500" rows="3" required>{{ $value('address') }}</textarea>
                        </div>
                        <div class="form-group full">
                            <label for="hardcopy-landmark">Landmark (optional)</label>
                            <input id="hardcopy-landmark" name="landmark" value="{{ $value('landmark') }}" maxlength="150" placeholder="Nearby building or familiar place">
                        </div>
                        @foreach(['district' => ['City / district', 'address-level2', 120], 'state' => ['State / province', 'address-level1', 120], 'postal_code' => ['PIN / postal code', 'postal-code', 30]] as $key => [$label, $autocomplete, $length])
                            <div class="form-group">
                                <label for="hardcopy-{{ $key }}">{{ $label }}{{ $key !== 'state' ? ' *' : '' }}</label>
                                <input id="hardcopy-{{ $key }}" name="{{ $key }}" value="{{ $value($key) }}" autocomplete="shipping {{ $autocomplete }}" maxlength="{{ $length }}" @if($key !== 'state') required @endif>
                            </div>
                        @endforeach
                        <div class="form-group">
                            <label for="hardcopy-country">Country *</label>
                            <select id="hardcopy-country" name="country" autocomplete="shipping country" required>
                                <option value="">Select country</option>
                                @foreach($countries as $code => $country)
                                    <option value="{{ $code }}" @selected(strtoupper((string) $value('country')) === $code)>{{ $country['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="hardcopy-calling-country">Calling code *</label>
                            <select id="hardcopy-calling-country" name="calling_country" autocomplete="shipping tel-country-code" required data-calling-country>
                                <option value="">Select calling code</option>
                                @foreach($countries as $code => $country)
                                    <option value="{{ $code }}" data-flag="{{ asset('assets/flags/'.strtolower($code).'.svg') }}" @selected(old('calling_country', $callingCountry) === $code)>{{ $country['name'] }} (+{{ $country['code'] }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="hardcopy-mobile">Mobile number *</label>
                            <input id="hardcopy-mobile" name="mobile" type="tel" value="{{ is_string(old('mobile')) ? old('mobile') : $localMobile }}" autocomplete="shipping tel-national" inputmode="numeric" pattern="[0-9]{5,15}" maxlength="15" required>
                        </div>
                        @unless($hardcopy?->photo_path)
                            <div class="form-group full">
                                <label for="hardcopy-photo">Photo for your original marksheet *</label>
                                <input id="hardcopy-photo" name="photo" type="file" accept="image/jpeg,image/png" aria-describedby="hardcopy-photo-help" required>
                                <small id="hardcopy-photo-help">Upload a clear JPG or PNG up to 4 MB. The photo cannot be changed after submission.</small>
                            </div>
                        @endunless
                    </div>
                    <div class="form-actions"><button class="btn btn-hardcopy">{{ $hardcopy ? 'Save delivery details' : 'Submit request' }}</button></div>
                </form>
            @else
                <div class="hardcopy-delivery-address">
                    <strong>{{ $address['recipient'] }}</strong><br>
                    {!! nl2br(e($address['address'])) !!}<br>
                    @if(!empty($address['landmark']))
                        Landmark: {{ $address['landmark'] }}<br>
                    @endif
                    {{ implode(', ', array_filter([$address['district'], $address['state'] ?? null, $address['postal_code']])) }}<br>
                    {{ $countries[$address['country']]['name'] ?? $address['country'] }}<br>
                    {{ $address['mobile'] }}
                </div>
            @endif
        </div>
    </section>
    @include('student.partials.hardcopy-delivery')
    </div>
    <div class="form-actions"><a class="btn btn-outline" href="{{ url('student/results/'.$enrollment->id) }}">← Back to results</a></div>
@endsection
