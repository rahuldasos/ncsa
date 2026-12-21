<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Services\AcademicService;
use App\Services\Audit;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExamController extends Controller
{
    private function authorizeExam(Request $request, Enrollment $enrollment, $subject): array
    {
        abort_unless((int) $enrollment->user_id === (int) $request->user()->id, 403);
        abort_unless($enrollment->canAccessExams(), 403, 'Full payment is required to access examinations.');
        $item = collect($enrollment->course_snapshot['subjects'] ?? [])->firstWhere('id', (int) $subject);
        abort_unless($item && count($item['questions'] ?? []) > 0, 404);
        return $item;
    }
    public function show(Request $request, Enrollment $enrollment, $subject)
    {
        $item = $this->authorizeExam($request, $enrollment, $subject);
        abort_if($enrollment->attempts()->where('subject_id', $subject)->where('status','submitted')->exists(), 403, 'This subject exam has already been submitted.');
        return response()->view('student.exam', ['enrollment' => $enrollment, 'subject' => $item])->header('Cache-Control', 'no-store, private');
    }
    public function start(Request $request, Enrollment $enrollment, $subject)
    {
        $token = Str::random(64);
        $item = DB::transaction(function () use ($request, $enrollment, $subject, $token) {
            $enrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $item = $this->authorizeExam($request, $enrollment, $subject);
            $attempt = ExamAttempt::firstOrNew(['enrollment_id' => $enrollment->id, 'subject_id' => (int) $subject]);
            abort_if($attempt->exists && $attempt->status === 'submitted', 409, 'This exam has already been submitted.');
            $attempt->fill(['run_token' => hash('sha256', $token), 'status' => 'in_progress', 'question_snapshot' => $item['questions'], 'answers' => null, 'obtained_marks' => 0, 'total_marks' => array_sum(array_column($item['questions'], 'marks'))])->save();
            return $item;
        });
        $questions = array_map(function ($q) { return ['id' => $q['id'], 'text' => $q['text'], 'options' => $q['options'], 'marks' => $q['marks']]; }, $item['questions']);
        return response()->json(['run_token' => $token, 'questions' => $questions])->header('Cache-Control','no-store');
    }
    public function submit(Request $request, Enrollment $enrollment, $subject, AcademicService $academic, DocumentService $documents)
    {
        $this->authorizeExam($request, $enrollment, $subject);
        $data = $request->validate(['run_token' => 'required|string|size:64', 'answers' => 'present|array', 'answers.*' => 'nullable|integer|between:0,3']);
        $enrollment = DB::transaction(function () use ($request, $enrollment, $subject, $data) {
            $enrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $this->authorizeExam($request, $enrollment, $subject);
            $attempt = ExamAttempt::where('enrollment_id', $enrollment->id)->where('subject_id', $subject)->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals((string) $attempt->run_token, hash('sha256', $data['run_token'])), 409, 'This exam run has expired because it was reopened. Start again from the exam list.');
            if ($attempt->status === 'submitted') return $enrollment;
            $expectedIds = array_map('strval', array_column($attempt->question_snapshot, 'id'));
            foreach (array_keys($data['answers']) as $id) if (!in_array((string) $id, $expectedIds, true)) throw ValidationException::withMessages(['answers' => 'An unknown question was submitted.']);
            $score = 0; $answers = [];
            foreach ($attempt->question_snapshot as $question) {
                $answer = $data['answers'][$question['id']] ?? null;
                $answers[(string) $question['id']] = $answer === null ? null : (int) $answer;
                if ($answer !== null && (int) $answer === (int) $question['correct_option']) $score += (float) $question['marks'];
            }
            $attempt->update(['status' => 'submitted', 'answers' => $answers, 'obtained_marks' => $score, 'submitted_at' => now()]);
            Audit::record('exam.submitted', $attempt, [], ['obtained_marks' => $score]);
            return $enrollment;
        });
        $summary = $academic->summary($enrollment);
        if ($summary['complete'] && !$enrollment->documents()->where('status','current')->exists()) {
            try { $documents->regenerate($enrollment); $documents->send($enrollment); }
            catch (\Throwable $e) { report($e); }
        }
        $next = $summary['complete'] ? url('student/results/'.$enrollment->id) : url('student/courses/'.$enrollment->id.'/exams');
        return $request->expectsJson() ? response()->json(['redirect' => $next]) : redirect($next)->with('success', 'Your examination has been submitted.');
    }
}

