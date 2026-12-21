@extends('layouts.student')
@section('title','Your course result')
@section('subtitle',$enrollment->course_snapshot['name'] ?? '')
@section('content')<div class="result-total"><div><small>OVERALL SCORE</small><strong>{{ number_format($summary['percentage'],2) }}%</strong></div><div><small>MARKS OBTAINED</small><strong style="font-size:24px">{{ number_format($summary['obtained'],2) }} / {{ number_format($summary['total'],2) }}</strong></div><span class="badge badge-{{ $summary['passed']?'pass':'fail' }}">{{ $summary['passed']?'ALL SUBJECTS PASSED':'NOT PASSED' }}</span></div><section class="panel"><div class="panel-header"><h2>Subject-wise marks</h2><span class="text-small muted">{{ $enrollment->registration_number }}</span></div><div class="table-wrap"><table><thead><tr><th>Subject</th><th>Maximum</th><th>Obtained</th><th>Percentage</th><th>Status</th></tr></thead><tbody>@foreach($summary['subjects'] as $subject)<tr><td class="subject-title">{{ $subject['title'] }}</td><td>{{ number_format($subject['total'],2) }}</td><td>{{ number_format($subject['obtained'],2) }}</td><td>{{ number_format($subject['percentage'],2) }}%</td><td><span class="badge badge-{{ $subject['passed']?'pass':'fail' }}">{{ $subject['passed']?'Pass':'Fail' }}</span></td></tr>@endforeach</tbody></table></div></section>
<section class="panel">
    <div class="panel-header"><h2>Your academic documents</h2></div>
    <div class="panel-body">
        <p>Download your provisional marksheet and certificate here as they become available. Original hardcopies will be sent to the delivery address you submit.</p>
        <div class="form-actions">
            @if(isset($documents['marksheet']))
                <a class="btn btn-gold" href="{{ url('student/results/'.$enrollment->id.'/marksheet') }}">↓ Download provisional marksheet</a>
            @endif
            @if(isset($documents['certificate']))
                <a class="btn" href="{{ url('student/results/'.$enrollment->id.'/certificate') }}">↓ Download provisional certificate</a>
            @endif
            @if($documents->isNotEmpty() || $hardcopyRequest)
                <a class="btn btn-hardcopy" href="{{ route('student.hardcopy.show', $enrollment) }}">{{ $hardcopyRequest ? 'View hardcopy request' : 'Request original hardcopy' }}</a>
            @endif
        </div>
        @if(!$summary['passed'])
            <p class="text-small muted">A certificate requires at least {{ $summary['pass_percentage'] }}% in every subject.</p>
        @endif
        @if($documents->isEmpty())
            <p class="text-small muted">Your result is recorded. Contact the office if document preparation remains pending.</p>
        @endif
    </div>
</section>
@endsection
