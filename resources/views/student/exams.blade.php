@extends('layouts.student')
@section('title','Subject examinations')
@section('subtitle','Complete each subject examination once. Your consolidated result follows the final submission.')
@section('content')<div class="exam-notice"><strong>Before you start:</strong> Exams have no timer. Refreshing, leaving or reopening an unfinished exam clears all its selections. A submitted subject exam cannot be retaken. The pass mark is recorded with your enrollment.</div>@forelse($enrollments as $enrollment)
    @unless($enrollment->canAccessExams())
        <section class="panel">
            <div class="panel-header"><h2>{{ $enrollment->course_snapshot['name'] ?? $enrollment->course->name }}</h2></div>
            <div class="panel-body">
                <p>Pay your remaining balance to unlock subject examinations.</p>
                <a class="btn" href="{{ url('student/payments/'.$enrollment->id) }}">Pay remaining balance</a>
            </div>
        </section>
        @continue
    @endunless
    @php($summary=$academic->summary($enrollment))<section class="panel"><div class="panel-header"><h2>{{ $enrollment->course_snapshot['name'] ?? '' }}</h2><span class="badge">{{ $summary['submitted_count'] }} / {{ $summary['subject_count'] }} submitted</span></div><div class="table-wrap"><table><thead><tr><th>Subject</th><th>Maximum marks</th><th>Status</th><th></th></tr></thead><tbody>@foreach($summary['subjects'] as $subject)<tr><td class="subject-title">{{ $subject['title'] }}</td><td>{{ number_format($subject['total'],2) }}</td><td><span class="badge {{ $subject['submitted']?'badge-pass':'' }}">{{ $subject['submitted']?'Submitted':'Not submitted' }}</span></td><td style="text-align:right">@if(!$subject['submitted'])<a class="btn btn-small" href="{{ url('student/courses/'.$enrollment->id.'/exams/'.$subject['id']) }}">Start exam →</a>@else<span class="muted text-small">Submission locked</span>@endif</td></tr>@endforeach</tbody></table></div>@if($summary['complete'])<div class="panel-body"><a class="btn btn-gold" href="{{ url('student/results/'.$enrollment->id) }}">View consolidated result →</a></div>@endif</section>@empty<div class="panel empty-state"><h3>Your examinations will appear here.</h3><p>Pay your course fee in full to unlock examinations.</p><a class="btn" href="{{ url('student/payments') }}">View payments</a></div>@endforelse @endsection
