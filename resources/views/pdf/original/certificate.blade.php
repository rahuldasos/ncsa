<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; color: #102941; font: 11pt 'DejaVu Sans', sans-serif; }
        .sheet { margin: 58pt 74pt 52pt; }
        .masthead { text-align: center; margin: 0 76pt; }
        .logo { max-width: 132pt; max-height: 48pt; }
        .issuer { margin: 5pt 0 0; font-weight: bold; font-size: 23pt; line-height: 1.12; overflow-wrap: break-word; }
        .main { text-align: center; margin: 18pt 18pt 0; }
        .title { margin: 0; font: 35pt 'DejaVu Serif', serif; line-height: 1.06; letter-spacing: 2pt; overflow-wrap: break-word; }
        .subtitle { color: #825015; font-weight: bold; font-size: 9pt; letter-spacing: 3pt; margin: 7pt 0 16pt; }
        .presented { font-size: 10pt; color: #43576d; margin: 0 0 5pt; }
        .name { margin: 0; font: bold 25pt 'DejaVu Serif', serif; line-height: 1.2; overflow-wrap: break-word; }
        .rule { width: 108pt; margin: 10pt auto; border-top: 1.25pt solid #b48533; }
        .wording { color: #354b60; font-size: 10.5pt; line-height: 1.45; margin: 0; overflow-wrap: break-word; }
        .course { font-size: 17pt; font-weight: bold; line-height: 1.25; margin: 7pt 0 0; overflow-wrap: break-word; }
        .details { color: #43576d; font-size: 9pt; line-height: 1.5; margin: 10pt 0 0; }
        .details strong { color: #102941; }
        .authentication { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 25pt; page-break-inside: avoid; }
        .authentication td { width: 33.33%; padding: 0; vertical-align: bottom; }
        .record { font-size: 9pt; line-height: 1.45; }
        .verification { text-align: center; }
        .verification img { vertical-align: middle; }
        .qr { width: 52pt; height: 52pt; }
        .seal { max-width: 57pt; max-height: 52pt; margin-left: 8pt; }
        .signature { text-align: right; }
        .signature img { display: inline-block; max-width: 116pt; max-height: 35pt; }
        .signed-name { font-weight: bold; font-size: 9pt; }
        .caption { display: block; color: #43576d; font-size: 7.5pt; margin-top: 4pt; letter-spacing: .6pt; }
        .address { margin: 12pt 30pt 0; text-align: center; font-size: 7pt; line-height: 1.3; color: #43576d; }
        .compact .issuer { font-size: 19pt; }
        .compact .main { margin-top: 18pt; }
        .compact .title { font-size: 28pt; }
        .compact .name { font-size: 21pt; }
        .compact .course { font-size: 14pt; }
        .compact .authentication { margin-top: 15pt; }
    </style>
</head>
<body class="{{ ($compact ?? false) ? 'compact' : '' }}">
    @php
        $issuer = trim($data['company_name'] ?? '') ?: 'National Council of Skill Academy';
        $issuerWords = preg_split('/\s+/u', $issuer);
        $issuerLines = array_chunk($issuerWords, (int) ceil(count($issuerWords) / 2));
    @endphp

    <div class="sheet">
        <header class="masthead">
            @if(!empty($data['logo']))<img class="logo" src="{{ $data['logo'] }}" alt="">@endif
            <div class="issuer">
                @foreach($issuerLines as $line)
                    {{ implode(' ', $line) }}@unless($loop->last)<br>@endunless
                @endforeach
            </div>
        </header>

        <div class="main">
            <h1 class="title">{{ $data['certificate_title'] ?? 'Certificate' }}</h1>
            <p class="subtitle">OF COURSE COMPLETION</p>
            <p class="presented">This certificate is awarded to</p>
            <p class="name">{{ $data['student_name'] }}</p>
            <div class="rule"></div>
            <p class="wording">{{ $data['certificate_text'] ?? 'has successfully completed the prescribed learning and passed all subject examinations in' }}</p>
            <p class="course">{{ $data['course_name'] }}</p>
            <p class="details">
                Course code <strong>{{ $data['course_code'] }}</strong> &nbsp; · &nbsp;
                Duration <strong>{{ $data['duration'] }}</strong> &nbsp; · &nbsp; Registration number <strong>{{ $data['registration_number'] }}</strong>
            </p>
        </div>

        <table class="authentication">
            <tr>
                <td class="record">
                    <strong>{{ $document->serial }}</strong><br>
                    Issued {{ $document->issued_at->format('d F Y') }}
                </td>
                <td class="verification">
                    <img class="qr" src="{{ $qr }}" alt="">
                    @if(!empty($data['seal']))<img class="seal" src="{{ $data['seal'] }}" alt="">@endif
                    <span class="caption">VERIFY AUTHENTICITY</span>
                </td>
                <td class="signature">
                    @if(!empty($data['signature']))<img src="{{ $data['signature'] }}" alt=""><br>@endif
                    <span class="signed-name">{{ $data['signatory'] }}</span>
                    <span class="caption">AUTHORIZED SIGNATORY</span>
                </td>
            </tr>
        </table>

        @if(!empty($data['address']))<p class="address">{{ $data['address'] }}</p>@endif
    </div>
</body>
</html>
