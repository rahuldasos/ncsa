@php
    $isIndia=old('country','IN')==='IN';
    $stateValue=old('state','');
    $indianRegions=[
        'States'=>['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal'],
        'Union Territories'=>['Andaman and Nicobar Islands','Chandigarh','Dadra and Nagar Haveli and Daman and Diu','Delhi','Jammu and Kashmir','Ladakh','Lakshadweep','Puducherry'],
    ];
@endphp
<div class="form-group" data-registration-state>
    <label data-state-label for="{{ $isIndia?'registration-indian-state':'registration-state-text' }}">State / province</label>
    <div data-indian-state-field @if(!$isIndia) hidden @endif>
        <select id="registration-indian-state" name="state" aria-label="State / province" data-indian-state @disabled(!$isIndia)>
            <option value="">Select state / union territory</option>
            @if($isIndia && $stateValue && !in_array($stateValue,array_merge(...array_values($indianRegions))))<option value="{{ $stateValue }}" selected>{{ $stateValue }}</option>@endif
            @foreach($indianRegions as $group=>$regions)<optgroup label="{{ $group }}">@foreach($regions as $region)<option value="{{ $region }}" @selected($isIndia && $stateValue===$region)>{{ $region }}</option>@endforeach</optgroup>@endforeach
        </select>
    </div>
    <div data-other-state-field @if($isIndia) hidden @endif>
        <input id="registration-state-text" name="state" value="{{ !$isIndia?$stateValue:'' }}" maxlength="100" aria-label="State / province" data-other-state @disabled($isIndia)>
    </div>
</div>
