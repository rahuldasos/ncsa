@php
    $dialCountries=\App\Support\CallingCodes::all();
    $dialCountry=old('calling_country',old('country','IN'));
    if(!isset($dialCountries[$dialCountry]))$dialCountry='IN';
@endphp
<div class="form-group">
    <label for="registration-calling-country">Calling code *</label>
    <select id="registration-calling-country" name="calling_country" required data-calling-country aria-label="Calling code">
        @foreach($dialCountries as $iso=>$dialCountryData)
        <option value="{{ $iso }}" data-dial-code="{{ $dialCountryData['code'] }}" data-flag="{{ asset('assets/flags/'.strtolower($iso).'.svg') }}" @selected($dialCountry===$iso)>{{ $dialCountryData['name'] }} (+{{ $dialCountryData['code'] }})</option>
        @endforeach
    </select>
    <input type="hidden" name="country_code" data-country-code value="{{ $dialCountries[$dialCountry]['code'] }}">
</div>
