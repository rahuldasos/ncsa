@php
    $payee = 'Ncsa';
    $upiId = 'dasbond@icici';
    $phone = setting('phone');
    $phoneLink = preg_replace('/[^+0-9]/', '', (string) $phone);
@endphp
<details class="manual-payment">
    <summary>Manual payment</summary>
    <div class="manual-payment-body">
        @if($enrollment->currency === 'INR')
            @php
                $upiUri = 'upi://pay?'.http_build_query([
                    'pa' => $upiId,
                    'pn' => $payee,
                    'am' => number_format($balanceDue, 2, '.', ''),
                    'cu' => 'INR',
                    'tn' => 'Course fee '.$enrollment->registration_number,
                ], '', '&', PHP_QUERY_RFC3986);
                $qr = new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions([
                    'outputType' => \chillerlan\QRCode\QRCode::OUTPUT_IMAGE_PNG,
                    'imageBase64' => true,
                    'scale' => 5,
                ]));
            @endphp
            <div>
                <h3>Pay by UPI</h3>
                <img class="manual-payment-qr" src="{{ $qr->render($upiUri) }}" width="225" height="225" alt="UPI QR code for INR {{ number_format($balanceDue, 2) }} payable to {{ $payee }}">
                <p>UPI ID <strong>{{ $upiId }}</strong></p>
            </div>
        @endif
        <div>
            <h3>Bank transfer details</h3>
            <dl>
                <dt>Pay to</dt><dd>{{ $payee }}</dd>
                <dt>Bank account</dt><dd>9999999999</dd>
                <dt>IFSC</dt><dd>NCS0000A00</dd>
                <dt>Branch</dt><dd>Malda</dd>
            </dl>
            <p>Confirm these bank details with the counselor before making a transfer.</p>
        </div>
        <p class="manual-payment-notice">
            After successful payment, contact our counselor
            @if($phoneLink)
                at <a href="tel:{{ $phoneLink }}">{{ $phone }}</a>
            @else
                through <a href="{{ url('contact-us') }}">Contact Us</a>
            @endif
            with your payment reference so the office can record your payment.
        </p>
    </div>
</details>
