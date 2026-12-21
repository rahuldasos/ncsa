<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\HardcopyRequest;
use App\Services\AcademicService;
use App\Services\Audit;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function dashboard(Request $request)
    {
        $enrollments = $request->user()->enrollments()->with('course')->latest()->get();
        return view('student.dashboard', compact('enrollments'));
    }

    public function profile(Request $request) { return view('student.profile', ['user' => $request->user()]); }
    public function photo(Request $request)
    {
        $path = $request->user()->profile['photo_path'] ?? null;
        abort_unless($path && !Str::contains($path, ['..', '\\']) && Storage::disk('local')->exists($path), 404);
        $file = Storage::disk('local')->path($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file);
        abort_unless(in_array($mime, ['image/png','image/jpeg','image/webp']), 404);
        return Storage::disk('local')->response($path, basename($path), ['Content-Type'=>$mime,'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'], 'inline');
    }
    public function editProfile(Request $request) { return view('student.profile-edit', ['user' => $request->user()]); }
    public function updateProfile(Request $request)
    {
        $data = $request->validate(['address' => 'required|string|max:1500', 'district' => 'nullable|string|max:100', 'state' => 'nullable|string|max:100', 'postal_code' => 'nullable|string|max:30', 'qualification' => 'nullable|string|max:255']);
        $user = $request->user(); $before = $user->profile;
        $user->update(['profile' => array_merge($user->profile ?? [], $data)]);
        Audit::record('student.profile.updated', $user, $before ?? [], $data);
        return redirect(url('student/profile'))->with('success', 'Your profile has been updated. Contact the office for changes to identity or registration details.');
    }

    public function courses(Request $request) { return view('student.courses', ['enrollments' => $request->user()->enrollments()->with('course')->latest()->get()]); }
    public function apply(Request $request) { return view('student.apply', ['courses' => Course::where('is_published', true)->where('enrollment_enabled', true)->orderBy('name')->get()]); }
    public function enroll(Request $request, \App\Services\EnrollmentService $enrollments)
    {
        $request->validate(['course_id' => 'required|integer|exists:courses,id']);
        $course = Course::whereKey($request->course_id)->where('is_published', true)->where('enrollment_enabled', true)->firstOrFail();
        $enrollment = $enrollments->create($request->user(), $course, $request->user()->profile['country'] ?? 'IN');
        return redirect(url('student/payments/'.$enrollment->id))->with('success', 'Your enrollment is ready. Make a payment to begin learning.');
    }

    public function course(Request $request, Enrollment $enrollment) { $this->owns($request, $enrollment); return view('student.course', compact('enrollment')); }
    public function subjects(Request $request, Enrollment $enrollment)
    {
        $this->owns($request, $enrollment, true);
        if (!$enrollment->started_at) $enrollment->update(['started_at' => now()]);
        return view('student.subjects', compact('enrollment'));
    }
    public function subject(Request $request, Enrollment $enrollment, $subject)
    {
        $this->owns($request, $enrollment, true);
        $subject = collect($enrollment->course_snapshot['subjects'] ?? [])->firstWhere('id', (int) $subject);
        abort_unless($subject, 404);
        return view('student.subject', compact('enrollment', 'subject'));
    }
    public function subjectHtml(Request $request, Enrollment $enrollment, $subject)
    {
        $this->owns($request, $enrollment, true);
        $subject = collect($enrollment->course_snapshot['subjects'] ?? [])->firstWhere('id', (int) $subject);
        abort_unless($subject && ($subject['content_mode'] ?? 'visual') === 'html', 404);
        return response(\App\Services\Html::courseDocument($subject['content'] ?? ''))
            ->header('Content-Type', 'text/html; charset=UTF-8')->header('Cache-Control', 'private, no-store');
    }
    public function pdf(Request $request, Enrollment $enrollment, $subject)
    {
        $this->owns($request, $enrollment, true);
        $subject = collect($enrollment->course_snapshot['subjects'] ?? [])->firstWhere('id', (int) $subject);
        abort_unless($subject && !empty($subject['pdf_path']), 404);
        $path = $subject['pdf_path'];
        abort_if(Str::contains($path, ['..', '\\']) || !Storage::disk('local')->exists($path), 404);
        $file = Storage::disk('local')->path($path);
        $name = Str::slug($subject['title']).'.pdf';
        $headers = ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        return $request->boolean('download') ? Storage::disk('local')->download($path, $name, $headers) : Storage::disk('local')->response($path, $name, $headers, 'inline');
    }
    public function exams(Request $request, AcademicService $academic)
    {
        $enrollments = $request->user()->enrollments()->whereIn('status', ['enrolled', 'completed'])->with('course')->latest()->get();
        return view('student.exams', ['enrollments' => $enrollments, 'academic' => $academic]);
    }
    public function courseExams(Request $request, Enrollment $enrollment, AcademicService $academic)
    {
        $this->owns($request, $enrollment);
        abort_unless($enrollment->canAccessExams(), 403, 'Full payment is required to access examinations.');
        return view('student.exams', ['enrollments' => collect([$enrollment]), 'academic' => $academic]);
    }

    public function results(Request $request, AcademicService $academic)
    {
        $enrollments = $request->user()->enrollments()->whereIn('status', ['enrolled', 'completed'])->with('course')->latest()->get();
        return view('student.results', compact('enrollments', 'academic'));
    }
    public function result(Request $request, Enrollment $enrollment, AcademicService $academic, DocumentService $documentService)
    {
        $this->owns($request, $enrollment);
        abort_unless($enrollment->canAccessExams(), 403, 'Full payment is required to access results and documents.');
        $summary = $academic->summary($enrollment);
        abort_unless($summary['complete'], 403, 'Complete every subject examination to unlock the result.');
        $documents = $documentService->studentDocuments($enrollment, $summary);
        $hardcopyRequest = HardcopyRequest::forEnrollment($enrollment);
        return response()->view('student.result', compact('enrollment', 'summary', 'documents', 'hardcopyRequest'))
            ->header('Cache-Control', 'private, no-store');
    }
    public function payments(Request $request) { return view('student.payments', ['enrollments' => $request->user()->enrollments()->with('payments')->latest()->get()]); }
    public function payment(Request $request, Enrollment $enrollment) { $this->owns($request, $enrollment); return view('student.payment', ['enrollment' => $enrollment, 'payments' => $enrollment->payments()->latest()->get()]); }

    private function owns(Request $request, Enrollment $enrollment, bool $requiresLearning = false): void
    {
        abort_unless((int) $enrollment->user_id === (int) $request->user()->id, 403);
        if ($requiresLearning) abort_unless($enrollment->canAccessLearning(), 403, 'An active enrollment is required to access this course.');
    }
}
