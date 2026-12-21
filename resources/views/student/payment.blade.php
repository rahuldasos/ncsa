@extends('layouts.student')
@section('title','Course fee payment')
@section('subtitle','Review your enrollment, payments received and remaining balance.')
@section('content')
@php
    $paidAmount = $enrollment->paidAmount();
    $balanceDue = max(0, round((float) $enrollment->amount - $paidAmount, 2));
    $canPay = $enrollment->canMakePayment() && $balanceDue > 0;
    $gateway = app(\App\Services\PaymentService::class);
    $minimum = $gateway->minimumOrderAmount($enrollment, $paidAmount);
    $balanceMinor = (int) round($balanceDue * 100);
    $canPayOnline = $canPay && $gateway->ready() && $minimum <= $balanceMinor;
    $canPayInstallment = $balanceMinor - $minimum >= $gateway->gatewayMinimum($enrollment);
@endphp
<div class="info-grid"><section class="panel"><div class="panel-header"><h2>Enrollment details</h2><span class="badge badge-{{ $enrollment->status }}">{{ \App\Support\AdminDisplay::value($enrollment,'status') }}</span></div><div class="panel-body"><dl class="detail-list"><div><dt>Student</dt><dd>{{ auth()->user()->name }}</dd></div><div><dt>Course</dt><dd>{{ $enrollment->course_snapshot['name']??'' }}</dd></div><div><dt>Registration</dt><dd>{{ $enrollment->registration_number }}</dd></div><div><dt>Total course fee</dt><dd>{{ $enrollment->currency }} {{ number_format($enrollment->amount,2) }}</dd></div><div><dt>Payments received</dt><dd>{{ $enrollment->currency }} {{ number_format($paidAmount,2) }}</dd></div><div><dt>Balance due</dt><dd>{{ $enrollment->currency }} {{ number_format($balanceDue,2) }}</dd></div><div><dt>Payment status</dt><dd>{{ $enrollment->paymentStatusLabel() }}</dd></div><div><dt>Country at enrollment</dt><dd>{{ \App\Support\AdminDisplay::country($enrollment->country) }}</dd></div></dl></div></section>
<div class="payment-hero"><span class="eyebrow">COURSE FEES</span><h2>{{ $enrollment->status==='suspended'?'Enrollment blocked':($balanceDue>0?'Complete your enrollment payment.':'Your course fee is paid.') }}</h2><div class="price">{{ $enrollment->currency }} {{ number_format($balanceDue,2) }}</div>
@if($canPay)
    <p>Start studying after your first payment. Pay the full course fee to unlock exams.</p>
    @if($canPayOnline)
        <form id="razorpay-checkout">
            @if($canPayInstallment)
                <label for="payment-amount">Amount to pay ({{ $enrollment->currency }})</label>
                <input id="payment-amount" name="amount" type="number" step="0.01" required
                    min="{{ number_format($minimum / 100, 2, '.', '') }}" max="{{ number_format($balanceDue, 2, '.', '') }}"
                    value="{{ number_format($balanceDue, 2, '.', '') }}" aria-describedby="payment-amount-help">
                <p id="payment-amount-help">Pay the full balance or enter an installment of at least {{ $enrollment->currency }} {{ number_format($minimum / 100, 2) }}.</p>
            @endif
            <button class="btn btn-block" id="pay-button" type="submit">Pay securely →</button>
        </form>
        <p id="payment-message" role="status"></p>
    @else
        <p>Use manual payment or contact the office to pay your remaining balance.</p>
    @endif
    @include('student.partials.manual-payment')
@elseif($enrollment->canAccessLearning())<p>Your course is ready. Start learning or continue where you left off.</p>
@elseif($enrollment->status==='suspended')<p>Please contact the office about this enrollment. Payments and learning are unavailable while it is blocked.</p>
@else<p>Please contact the office to review this enrollment.</p>@endif
@if($enrollment->canAccessLearning())<a class="btn" href="{{ url('student/courses/'.$enrollment->id) }}">Open your course →</a>@endif
</div></div>
<section class="panel" style="margin-top:24px"><div class="panel-header"><h2>Payment history</h2></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Payment / receipt reference</th><th>Amount</th><th>Method</th><th>Status</th><th>Receipt</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td>{{ ($payment->paid_at??$payment->created_at)?->format('d M Y, h:i A') }}</td><td>{{ $payment->reference?:($payment->payment_id?:($payment->order_id?:'Not recorded')) }}</td><td>{{ $payment->currency }} {{ number_format($payment->amount,2) }}</td><td>{{ \App\Support\AdminDisplay::value($payment,'method',$payment->method?:'online') }}@if(!$payment->is_manual&&$payment->mode==='test')<small class="muted"> · Test transaction</small>@endif</td><td><span class="badge {{ $payment->status==='captured'?'badge-pass':'' }}">{{ \App\Support\AdminDisplay::value($payment,'status') }}</span></td><td>@if($payment->status==='captured')<a class="btn btn-small btn-outline" href="{{ url('student/payments/receipts/'.$payment->id) }}">Receipt ↓</a>@else—@endif</td></tr>
@empty<tr><td colspan="6"><div class="empty-state">No payment transactions yet.</div></td></tr>@endforelse
</tbody></table></div></section>
@endsection
@if($canPayOnline)
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(() => {
    const form = document.getElementById('razorpay-checkout');
    const button = document.getElementById('pay-button');
    const message = document.getElementById('payment-message');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    async function request(url, data) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'},
            body: JSON.stringify(data),
        });
        const body = await response.json();
        if (!response.ok) {
            throw new Error(body.errors?.amount?.[0] || body.errors?.payment?.[0] || body.message || 'Unable to process payment. Please try again.');
        }
        return body;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        button.disabled = true;
        message.textContent = 'Preparing secure checkout…';
        try {
            const amount = form.elements.namedItem('amount')?.value;
            const order = await request(@json(url('student/payments/'.$enrollment->id.'/order')), amount ? {amount} : {});
            const checkout = new Razorpay({
                key: order.key_id, order_id: order.order_id, amount: order.amount, currency: order.currency,
                name: order.name, description: @json($enrollment->course_snapshot['name'] ?? ''), prefill: order.prefill,
                theme: {color: '#0b2347'},
                handler: async (data) => {
                    message.textContent = 'Verifying captured payment…';
                    try {
                        await request(@json(url('student/payments/razorpay/verify')), data);
                        window.location.reload();
                    } catch (error) {
                        message.textContent = error.message + ' Check your payment history before retrying.';
                        button.disabled = false;
                    }
                },
                modal: {ondismiss: () => {
                    message.textContent = 'Checkout closed. Your enrollment remains saved.';
                    button.disabled = false;
                }},
            });
            checkout.on('payment.failed', () => {
                message.textContent = 'Payment was not completed. Retry in checkout.';
            });
            checkout.open();
            message.textContent = '';
        } catch (error) {
            message.textContent = error.message;
            button.disabled = false;
        }
    });
})();
</script>
@endpush
@endif
