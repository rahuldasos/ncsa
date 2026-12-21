@extends('layouts.admin')
@section('title', $readOnly ? 'View call #'.$call->id : ($call->exists ? 'Edit call #'.$call->id : 'Add call'))
@section('subtitle', 'Daily operations')
@section('content')
<form class="panel" method="post" action="{{ $call->exists ? route('admin.leads.daily.update', $call) : route('admin.leads.daily.store') }}">
    @csrf
    @if($call->exists)
        @method('PATCH')
    @endif
    <fieldset class="settings-fields" @disabled($readOnly)><div class="panel-body form-grid">
        <div class="form-group">
            <label for="lead-mobile">Mobile number <b>*</b></label>
            <input type="tel" id="lead-mobile" name="mobile" value="{{ old('mobile', $call->mobile) }}" maxlength="25" required>
        </div>
        <div class="form-group">
            <label for="lead-name">Name</label>
            <input id="lead-name" name="name" value="{{ old('name', $call->name) }}" maxlength="120">
        </div>
        <div class="form-group">
            <label for="lead-course">Course interest</label>
            <select id="lead-course" name="course_id">
                <option value="">Select course</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" @selected((string) old('course_id', $call->course_id) === (string) $course->id)>{{ $course->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="lead-status">Status <b>*</b></label>
            <select id="lead-status" name="status" required>
                <option value="">Select status</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $call->status) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div id="lead-follow-up-group">
            <div class="form-group">
                <label for="lead-follow-up">Follow-up date <b>*</b></label>
                <input type="date" id="lead-follow-up" name="follow_up_date" value="{{ old('follow_up_date', $call->follow_up_date) }}">
            </div>
        </div>
        <div class="form-group full">
            <label for="lead-remarks">Remarks</label>
            <textarea id="lead-remarks" name="remarks" rows="4" maxlength="3000">{{ old('remarks', $call->remarks) }}</textarea>
        </div>
        <div class="form-group full">
            <div class="table-actions">
                @unless($readOnly)<button class="button primary">Save call</button>@endunless
                <a class="button ghost" href="{{ route('admin.leads.daily.index') }}">Back to calls</a>
            </div>
        </div>
    </div>
</fieldset></form>
@endsection

@push('scripts')
<script>
    const callStatus = document.getElementById('lead-status');
    const followUpGroup = document.getElementById('lead-follow-up-group');
    const followUpDate = document.getElementById('lead-follow-up');

    function syncFollowUpDate() {
        const needsFollowUp = callStatus.value === 'callback_requested';
        followUpGroup.hidden = !needsFollowUp;
        followUpDate.required = needsFollowUp;
        followUpDate.disabled = !needsFollowUp;
    }

    callStatus.addEventListener('change', syncFollowUpDate);
    syncFollowUpDate();
</script>
@endpush
