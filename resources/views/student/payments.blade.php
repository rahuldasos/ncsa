@extends('layouts.student')
@section('title','Fees & payments')
@section('subtitle','Track your course fees, complete payment and access your receipts.')
@section('content')
<section class="panel">
    <div class="panel-header"><h2>Your course fees</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Course</th><th>Registration</th><th>Fee</th><th>Payment status</th><th></th></tr></thead>
            <tbody>
                @forelse($enrollments as $enrollment)
                    @php($canPay = $enrollment->canMakePayment() && !$enrollment->isFullyPaid())
                    <tr>
                        <td class="subject-title">{{ $enrollment->course_snapshot['name'] ?? '' }}</td>
                        <td>{{ $enrollment->registration_number }}</td>
                        <td>{{ $enrollment->currency }} {{ number_format($enrollment->amount, 2) }}</td>
                        <td><span class="badge badge-{{ $enrollment->status }}">{{ $enrollment->paymentStatusLabel() }}</span></td>
                        <td><a class="btn btn-small {{ $canPay ? 'btn-gold' : 'btn-outline' }}" href="{{ url('student/payments/'.$enrollment->id) }}">{{ $canPay ? 'Pay now' : 'View payments' }} →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state">No course fees yet. Apply for a course to begin.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
