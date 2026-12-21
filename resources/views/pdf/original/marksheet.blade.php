<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 78pt 56pt 58pt; }
        body { margin: 0; color: #173a50; font: 9pt "DejaVu Sans", sans-serif; }
        .masthead { width: 84%; margin: 0 auto 9pt; padding: 5pt 8pt; background: #fffdf7; text-align: center; }
        .logo { max-width: 148pt; max-height: 38pt; }
        .monogram { color: #27546a; font-size: 19pt; font-weight: bold; letter-spacing: 3pt; }
        .academy { margin: 4pt 0 2pt; font: bold 16pt "DejaVu Serif", serif; }
        .eyebrow { margin: 4pt 0 0; color: #79346d; font-size: 7.4pt; font-weight: bold; letter-spacing: 1.6pt; }
        .masthead-rule { margin: 5pt auto; width: 142pt; border-top: 1pt solid #9a5088; }
        h1 { margin: 0; font-size: 18pt; letter-spacing: 2.4pt; }
        table { width: 100%; border-collapse: collapse; }
        .identity { margin-bottom: 12pt; table-layout: fixed; }
        .identity td { vertical-align: top; }
        .identity .details { margin-bottom: 0; }
        .portrait-cell { width: 16%; padding: 0 0 0 8pt; text-align: right; }
        .portrait { max-width: 74pt; max-height: 82pt; border: .6pt solid #bdd3cb; }
        .details { table-layout: fixed; background: #f7f0f5; margin-bottom: 12pt; }
        .details td { padding: 4pt 7pt; border-bottom: .5pt solid #e4d7e1; word-wrap: break-word; }
        .details .label { width: 20%; color: #63475d; font-size: 8pt; }
        .details .value { width: 30%; font-weight: bold; }
        .marks { table-layout: fixed; background: #fffdf7; }
        .marks th, .marks td { border: .55pt solid #c9d6dc; padding: 5pt 7pt; text-align: left; word-wrap: break-word; }
        .marks th { color: #fff; background: #173a50; font-size: 7.8pt; text-transform: uppercase; letter-spacing: .3pt; }
        .marks .subject { width: 52%; }
        .marks .number { text-align: center; }
        .marks tbody tr:nth-child(even) { background: #f3f6f7; }
        .marks .total td { background: #e9f0f3; font-weight: bold; }
        .marks tr { page-break-inside: avoid; }
        .summary { margin-top: 10pt; background: #f7f0f5; border: .6pt solid #d9bfce; }
        .summary td { padding: 6pt 8pt; width: 50%; }
        .summary td + td { border-left: .6pt solid #d9bfce; }
        .summary-label { color: #79346d; font-size: 7.3pt; text-transform: uppercase; letter-spacing: .8pt; }
        .summary-value { margin-top: 2pt; font-size: 11pt; font-weight: bold; }
        .authentication { margin-top: 11pt; background: #fffdf7; page-break-inside: avoid; }
        .authentication td { width: 33%; padding: 3pt 5pt; vertical-align: bottom; }
        .qr { width: 49pt; height: 49pt; }
        .seal { max-width: 52pt; max-height: 50pt; }
        .signature { max-width: 105pt; max-height: 32pt; }
        .micro { font-size: 7pt; color: #4d6472; }
        .footer { margin-top: 4pt; padding: 3pt 5pt; background: #fffdf7; border-top: .7pt solid #9a5088; text-align: center; font-size: 7pt; color: #4d6472; }
        .compact .masthead { margin-bottom: 6pt; padding: 3pt 8pt; }
        .compact .logo { max-height: 29pt; }
        .compact .academy { font-size: 14pt; }
        .compact .masthead-rule { margin: 3pt auto; }
        .compact h1 { font-size: 16pt; }
        .compact .marks th, .compact .marks td { padding: .5pt 5pt; font-size: 7.6pt; line-height: 8.4pt; }
        .compact .marks .subject { width: 55%; }
        .compact .details { margin-bottom: 7pt; }
        .compact .identity { margin-bottom: 7pt; }
        .compact .identity .details { margin-bottom: 0; }
        .compact .portrait { max-height: 66pt; }
        .compact .details td { padding-top: 2.4pt; padding-bottom: 2.4pt; }
        .compact .summary td { padding: 4pt 8pt; }
        .compact .authentication { margin-top: 8pt; }
        .compact .qr { width: 37pt; height: 37pt; }
    </style>
</head>
@php
    $summary = $data['summary'] ?? [];
    $subjects = $summary['subjects'] ?? [];
@endphp
<body class="{{ ($compact ?? false) || count($subjects) > 15 ? 'compact' : '' }}">
    <header class="masthead">
        @if(!empty($data['logo']))
            <img class="logo" src="{{ $data['logo'] }}" alt="">
        @else
            <div class="monogram">NCSA</div>
        @endif
        <div class="academy">{{ $data['company_name'] ?? 'National Council of Skill Academy' }}</div>
        <p class="eyebrow">Statement of academic performance</p>
        <div class="masthead-rule"></div>
        <h1>MARKSHEET</h1>
    </header>

    @if(!empty($data['student_photo']))
        <table class="identity"><tr><td>
    @endif
    <table class="details">
        <tr>
            <td class="label">Student name</td><td class="value" colspan="3">{{ $data['student_name'] ?? '' }}</td>
        </tr>
        @if(!empty($data['father_name']))
            <tr>
                <td class="label">Father's name</td><td class="value" colspan="3">{{ $data['father_name'] }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Course</td><td class="value" colspan="3">{{ $data['course_name'] ?? '' }}</td>
        </tr>
        <tr>
            <td class="label">Course code</td><td class="value">{{ $data['course_code'] ?? '' }}</td>
            <td class="label">Duration</td><td class="value">{{ $data['duration'] ?? '' }}</td>
        </tr>
        <tr>
            <td class="label">Registration no.</td><td class="value">{{ $data['registration_number'] ?? '' }}</td>
            <td class="label">Issue date</td><td class="value">{{ $document->issued_at?->format('d M Y') }}</td>
        </tr>
    </table>
    @if(!empty($data['student_photo']))
        </td><td class="portrait-cell"><img class="portrait" src="{{ $data['student_photo'] }}" alt="Student photo"></td></tr></table>
    @endif

    <table class="marks">
        <thead>
            <tr>
                <th class="subject" scope="col">Subject</th>
                <th class="number" scope="col">Maximum</th>
                <th class="number" scope="col">Obtained</th>
                <th class="number" scope="col">Result</th>
            </tr>
        </thead>
        <tbody>
            @foreach($subjects as $subject)
                <tr>
                    <td>{{ $subject['title'] }}</td>
                    <td class="number">{{ number_format($subject['total'], 2) }}</td>
                    <td class="number">{{ number_format($subject['obtained'], 2) }}</td>
                    <td class="number">{{ $subject['passed'] ? 'PASS' : 'FAIL' }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td>Total</td>
                <td class="number">{{ number_format($summary['total'] ?? 0, 2) }}</td>
                <td class="number">{{ number_format($summary['obtained'] ?? 0, 2) }}</td>
                <td class="number">{{ !empty($summary['passed']) ? 'PASS' : 'NOT PASSED' }}</td>
            </tr>
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>
                <div class="summary-label">Overall percentage</div>
                <div class="summary-value">{{ number_format($summary['percentage'] ?? 0, 2) }}%</div>
            </td>
            <td>
                <div class="summary-label">Overall result</div>
                <div class="summary-value">{{ !empty($summary['passed']) ? 'Passed' : 'Not passed' }}</div>
            </td>
        </tr>
    </table>

    <table class="authentication">
        <tr>
            <td>
                @if(!empty($qr))
                    <img class="qr" src="{{ $qr }}" alt="">
                @endif
                <div class="micro">Serial no. {{ $document->serial }}</div>
            </td>
            <td style="text-align: center">
                @if(!empty($data['seal']))
                    <img class="seal" src="{{ $data['seal'] }}" alt="">
                @endif
            </td>
            <td style="text-align: right">
                @if(!empty($data['signature']))
                    <img class="signature" src="{{ $data['signature'] }}" alt=""><br>
                @endif
                <strong>{{ $data['signatory'] ?? 'Authorized Signatory' }}</strong>
            </td>
        </tr>
    </table>

    <footer class="footer">
        {{ $data['company_name'] ?? 'National Council of Skill Academy' }}
        @if(!empty($data['address'])) · {{ $data['address'] }} @endif
        @if(!empty($data['marksheet_footer']))<br>{{ $data['marksheet_footer'] }}@endif
    </footer>
</body>
</html>
