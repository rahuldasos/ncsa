<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Validation\ValidationException;

class AcademicService
{
    public function captureSnapshot(Course $course): array
    {
        $subjects = $course->subjects()->where('is_published', true)->with('questions')->orderBy('sort_order')->get();
        if ($subjects->isEmpty()) {
            throw ValidationException::withMessages(['course_id' => 'This course is not ready for enrollment.']);
        }
        $items = [];
        foreach ($subjects as $subject) {
            if (!$subject->pdf_path || $subject->questions->isEmpty()) {
                throw ValidationException::withMessages(['course_id' => 'Every subject needs a learning PDF and an examination before enrollment.']);
            }
            $questions = [];
            foreach ($subject->questions->sortBy('sort_order') as $question) {
                $options = array_values($question->options ?? []);
                if (count($options) !== 4 || !isset($options[$question->correct_option]) || (float) $question->marks <= 0) {
                    throw ValidationException::withMessages(['course_id' => 'The course has an incomplete examination.']);
                }
                $questions[] = ['id' => $question->id, 'text' => $question->text, 'options' => $options, 'correct_option' => (int) $question->correct_option, 'marks' => (float) $question->marks];
            }
            $items[] = ['id' => $subject->id, 'title' => $subject->title, 'content' => $subject->content, 'content_mode' => $subject->content_mode ?? 'visual', 'image' => $subject->image, 'pdf_path' => $subject->pdf_path, 'questions' => $questions];
        }
        return ['name' => $course->name, 'code' => $course->code, 'duration' => $course->duration, 'revision' => $course->revision, 'pass_percentage' => (float) $course->pass_percentage, 'subjects' => $items];
    }

    public function summary(Enrollment $enrollment): array
    {
        $snapshot = $enrollment->course_snapshot ?? [];
        $attempts = $enrollment->attempts()->get()->keyBy('subject_id');
        $subjects = [];
        $obtained = 0; $total = 0; $submitted = 0; $passed = true;
        $threshold = (float) ($snapshot['pass_percentage'] ?? 40);
        foreach ($snapshot['subjects'] ?? [] as $subject) {
            $attempt = $attempts->get($subject['id']);
            $done = $attempt && $attempt->status === 'submitted';
            $maximum = array_sum(array_column($subject['questions'] ?? [], 'marks'));
            $score = $done ? (float) $attempt->obtained_marks : 0;
            $percentage = $maximum > 0 ? $score / $maximum * 100 : 0;
            $pass = $done && $maximum > 0 && $percentage >= $threshold;
            $subjects[] = ['id' => $subject['id'], 'title' => $subject['title'], 'submitted' => (bool) $done, 'obtained' => $score, 'total' => $maximum, 'percentage' => round($percentage, 2), 'passed' => $pass];
            $obtained += $score; $total += $maximum; $submitted += $done ? 1 : 0;
            $passed = $passed && $pass;
        }
        $complete = count($subjects) > 0 && $submitted === count($subjects);
        return ['complete' => $complete, 'passed' => $complete && $passed, 'percentage' => $total > 0 ? round($obtained / $total * 100, 2) : 0, 'obtained' => $obtained, 'total' => $total, 'subjects' => $subjects, 'pass_percentage' => $threshold, 'submitted_count' => $submitted, 'subject_count' => count($subjects)];
    }
}
