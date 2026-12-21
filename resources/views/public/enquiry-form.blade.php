<form class="contact-form" method="post" action="{{ route('public.enquiry') }}">
    @csrf
    <h2>Send an Enquiry</h2>
    <p>Share your question and the best way to reach you.</p>
    <div class="form-grid">
        <label>Your Name <span>*</span><input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" placeholder="Full name"></label>
        <label>Mobile Number <span>*</span><input type="tel" name="mobile" value="{{ old('mobile') }}" required maxlength="25" autocomplete="tel" placeholder="Include your country code"></label>
    </div>
    <label>Email Address<input type="email" name="email" value="{{ old('email') }}" maxlength="190" autocomplete="email" placeholder="you@example.com"></label>
    <label>Interested in
        <select name="course_id">
            <option value="">Select a course</option>
            @foreach($courses as $course)
                <option value="{{ $course->id }}" @selected((string) old('course_id') === (string) $course->id)>{{ $course->name }}</option>
            @endforeach
        </select>
    </label>
    <label>Your Message<textarea name="message" rows="6" maxlength="3000" placeholder="How can we help?">{{ old('message') }}</textarea></label>
    <label class="honeypot" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
    <p class="form-note">We use your contact details to respond to this enquiry. <a href="{{ url('privacy-policy') }}">Privacy Policy</a></p>
    <button class="button button-gold">Send Message <span class="button-icon">↗</span></button>
</form>
