@extends('layouts.admin')
@section('title',$title)
@section('subtitle','Update academy configuration. Sensitive values are stored encrypted.')
@section('content')
@php($canEditSettings=auth()->user()->canAccess($group==='documents'?'document-templates.edit':'settings.'.$group.'.edit'))
<section class="panel settings-panel"><div class="panel-heading"><h2>{{ $title }}</h2>@if($group==='documents')<a href="{{ url('admin/documents') }}" class="text-link">Issued documents →</a>@endif</div><div class="panel-body">
@if($group==='razorpay')<div class="notice-box">Use test mode while configuring the gateway. Webhook endpoint:<code>{{ url('payments/razorpay/webhook') }}</code>The first received payment unlocks study material. Full payment unlocks exams. USD payments require international payments enabled on your Razorpay account.</div>@endif
@if($group==='mail')<div class="notice-box">Email is delivered through the private outbox. Run the delivery worker/cron and review delivery status. Passwords and credentials are never written to application logs.</div>@endif
<form method="post" action="{{ isset($template)?url('admin/document-templates/'.$template):($group==='documents'?url('admin/document-templates/certificate'):url('admin/settings/'.$group)) }}" enctype="multipart/form-data">@csrf @method('PATCH')<fieldset class="settings-fields" @disabled(!$canEditSettings)><div class="form-grid">@foreach($fields as $key=>$label)
    @if($key === 'homepage_announcement')
        @php($announcement = setting($key, \App\Services\Settings::DEFAULT_HOMEPAGE_ANNOUNCEMENT))
        @php($announcementInput = old($key, $announcement))
        <div class="form-group full">
            <label for="homepage-announcement">{{ $label }}</label>
            <textarea id="homepage-announcement" name="{{ $key }}" rows="3" maxlength="500" aria-describedby="homepage-announcement-help">{{ is_string($announcementInput) ? $announcementInput : $announcement }}</textarea>
            <small id="homepage-announcement-help">Leave blank to hide the banner.</small>
        </div>
    @elseif($key === 'razorpay_minimum_first_payment_percent')
        <div class="form-group">
            <label for="razorpay-first-payment-percent">{{ $label }}</label>
            <input id="razorpay-first-payment-percent" type="number" min="1" max="100" step="1" required name="{{ $key }}"
                value="{{ (int) old($key, setting($key) ?: \App\Services\PaymentService::DEFAULT_MINIMUM_FIRST_PAYMENT_PERCENT) }}" aria-describedby="razorpay-first-payment-help">
            <small id="razorpay-first-payment-help">Enter 100 to require full payment at the first Razorpay checkout.</small>
            @error($key)<small class="field-error">{{ $message }}</small>@enderror
        </div>
    @else
        @php($secret=in_array($key,['razorpay_key_secret','razorpay_webhook_secret','smtp_password']))@php($image=in_array($key,['logo','seo_image','certificate_signature','certificate_seal']))<div class="form-group {{ in_array($key,['address','registered_address','footer_text','certificate_text','marksheet_footer','seo_description'])?'full':'' }}"><label @if($key==='seo_keywords')for="seo-keywords"@endif>{{ $label }}</label>@if($image)<input type="file" name="{{ $key }}" accept="image/png,image/jpeg,image/webp">@if(setting($key))<img class="image-preview" src="{{ asset(setting($key)) }}" alt="Current {{ $label }}">@endif @elseif($key==='razorpay_mode')<select name="{{ $key }}"><option value="test">Test mode</option><option value="live" @selected(setting($key)==='live')>Live mode</option></select>@elseif($key==='seo_keywords')<input id="seo-keywords" name="seo_keywords" value="{{ old($key,setting($key,'')) }}" maxlength="2000" placeholder="e.g. skill training, online courses" aria-describedby="seo-keywords-help"><small id="seo-keywords-help">Separate phrases with commas. Used when a page has no focus keywords. Use these phrases naturally in titles, descriptions and content.</small>@elseif(in_array($key,['address','registered_address','footer_text','certificate_text','marksheet_footer','seo_description']))<textarea name="{{ $key }}" rows="4">{{ old($key,setting($key,'')) }}</textarea>@else<input type="{{ $secret?'password':'text' }}" name="{{ $key }}" value="{{ $secret?'':old($key,setting($key,'')) }}" autocomplete="{{ $secret?'new-password':'off' }}" @if($secret)placeholder="{{ setting($key)?'Configured — leave blank to retain':'Not configured' }}"@endif>@endif @if($secret)<small>Leave blank to retain the existing secret.</small>@endif</div>
    @endif
@endforeach</div></fieldset>@if($canEditSettings)<div class="form-actions"><button class="button primary">Save settings</button></div>@endif
</form>@if($group==='mail'&&$canEditSettings)<form method="post" action="{{ url('admin/settings/mail/test') }}">@csrf<button class="button outline">Send a test email to my address</button>@if(auth()->user()->canAccess('mail-deliveries.view'))<a class="button ghost" href="{{ url('admin/mail-deliveries') }}">View email delivery →</a>@endif
</form>@endif</div></section>@endsection
