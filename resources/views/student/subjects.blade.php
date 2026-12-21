@extends('layouts.student')
@section('title','Your subject library')
@section('subtitle',$enrollment->course_snapshot['name'] ?? '')
@section('content')<section class="panel"><div class="panel-header"><h2>Explore. Understand. Put it into practice.</h2><span class="badge">{{ count($enrollment->course_snapshot['subjects'] ?? []) }} subjects</span></div><div class="table-wrap"><table><thead><tr><th>#</th><th>Subject</th><th>Learning material</th><th></th></tr></thead><tbody>@foreach($enrollment->course_snapshot['subjects'] ?? [] as $subject)<tr><td><span class="subject-number">{{ $loop->iteration }}</span></td><td class="subject-title">{{ $subject['title'] }}</td><td><span class="badge">PDF + reading</span></td><td style="text-align:right"><a class="btn btn-small" href="{{ url('student/courses/'.$enrollment->id.'/subjects/'.$subject['id']) }}">Read now →</a></td></tr>@endforeach</tbody></table></div></section>@if($enrollment->canAccessExams())
    <a class="btn btn-outline" href="{{ url('student/courses/'.$enrollment->id.'/exams') }}">Ready for your subject exams? →</a>
@else
    <a class="btn btn-outline" href="{{ url('student/payments/'.$enrollment->id) }}">Pay balance to unlock exams →</a>
@endif@endsection
