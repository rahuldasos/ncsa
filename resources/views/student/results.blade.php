@extends('layouts.student')
@section('title','Results & documents')
@section('subtitle','Your marksheet follows all subject submissions. Passing every subject unlocks your certificate.')
@section('content')<section class="panel"><div class="table-wrap"><table><thead><tr><th>Course / registration</th><th>Exams submitted</th><th>Result</th><th></th></tr></thead><tbody>@forelse($enrollments as $enrollment)
    @unless($enrollment->canAccessExams())
        <tr>
            <td><strong>{{ $enrollment->course_snapshot['name'] ?? $enrollment->course->name }}</strong><br><span class="muted text-small">{{ $enrollment->registration_number }}</span></td>
            <td>—</td>
            <td><span class="badge">Balance due</span></td>
            <td><a class="btn btn-small btn-outline" href="{{ url('student/payments/'.$enrollment->id) }}">Pay remaining balance</a></td>
        </tr>
        @continue
    @endunless
    @php($summary=$academic->summary($enrollment))<tr><td><strong>{{ $enrollment->course_snapshot['name'] ?? '' }}</strong><br><span class="muted text-small">{{ $enrollment->registration_number }}</span></td><td>{{ $summary['submitted_count'] }} / {{ $summary['subject_count'] }}</td><td>@if($summary['complete'])<span class="badge badge-{{ $summary['passed']?'pass':'fail' }}">{{ $summary['passed']?'Passed':'Not passed' }}</span>@else<span class="badge">Awaiting all submissions</span>@endif</td><td>@if($summary['complete'])<a class="btn btn-small" href="{{ url('student/results/'.$enrollment->id) }}">View result →</a>@else<a class="btn btn-small btn-outline" href="{{ url('student/courses/'.$enrollment->id.'/exams') }}">Go to exams</a>@endif</td></tr>@empty<tr><td colspan="4"><div class="empty-state">Your results will be available here after completing your examinations.</div></td></tr>@endforelse</tbody></table></div></section>@endsection
