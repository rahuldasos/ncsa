<!doctype html><html><head><meta charset="utf-8"><style>@page{margin:35px}body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#0b2347}.page{border:3px solid #0b2347;padding:23px;min-height:950px}.top{text-align:center;border-bottom:2px solid #c5994a;padding-bottom:18px}.brand{font-size:26px;font-weight:bold;letter-spacing:4px}.company{font-size:17px;font-weight:bold;margin:6px 0}.tag{color:#798496;font-size:9px;letter-spacing:2px}.title{font-size:24px;letter-spacing:3px;text-align:center;margin:25px 0;color:#0b2347}.details{width:100%;margin-bottom:22px}.details td{padding:6px 0;vertical-align:top}.label{color:#6c7889;width:150px}.marks{width:100%;border-collapse:collapse}.marks th{background:#0b2347;color:white;text-align:left;padding:10px 8px;font-size:9px}.marks td{border-bottom:1px solid #dfe5eb;padding:12px 8px}.total td{background:#f1f7f8;font-weight:bold}.notes{font-size:9px;color:#6c7889;line-height:1.7;margin:20px 0}.signatures{width:100%;margin-top:35px}.signatures td{vertical-align:bottom}.qr{width:82px}.serial{font-size:8px;color:#6c7889}.footer{font-size:8px;color:#6c7889;text-align:center;border-top:1px solid #c5994a;margin-top:25px;padding-top:12px}</style>
@if($provisional ?? false)
    <style>
        @page { margin: 36pt; }
        body { margin: 0; }
        .page { border: 0; padding: 0; min-height: 0; }
        .marks-content { min-height: 690px; }
        .details, .marks { table-layout: fixed; word-wrap: break-word; }
        .details td:first-child { width: 32%; }
        .marks th:first-child { width: 51%; }
        .marks td { padding: 8px; }
        .signatures { margin-top: 22px; page-break-inside: avoid; }
        .footer { margin-top: 16px; }
    </style>
    @if($compact ?? false)
        <style>
            .marks-content { min-height: 0; }
            .details td { padding: 4px 0; }
            .marks td { padding: 4px 8px; }
        </style>
    @endif
@endif
</head><body><div class="page">@if($provisional ?? false)<div class="marks-content">@endif<div class="top">@if(!empty($data['logo']))<img src="{{ $data['logo'] }}" style="max-width:180px;max-height:50px">@else<div class="brand">NCSA</div>@endif<div class="company">{{ $data['company_name'] }}</div><div class="tag">LEARNING WITH PURPOSE. SKILLS FOR THE FUTURE.</div></div><div class="title">STATEMENT OF MARKS</div><table class="details"><tr><td class="label">Student name</td><td><strong>{{ $data['student_name'] }}</strong></td></tr><tr><td class="label">Father's name</td><td>{{ $data['father_name'] }}</td></tr><tr><td class="label">Registration number</td><td>{{ $data['registration_number'] }}</td></tr><tr><td class="label">Course</td><td>{{ $data['course_name'] }}</td></tr><tr><td class="label">Course code / duration</td><td>{{ $data['course_code'] }} / {{ $data['duration'] }}</td></tr><tr><td class="label">Date of issue</td><td>{{ $document->issued_at->format('d F Y') }}</td></tr></table><table class="marks"><thead><tr><th>SUBJECT</th><th>MAXIMUM</th><th>OBTAINED</th><th>RESULT</th></tr></thead><tbody>@foreach($data['summary']['subjects'] as $subject)<tr><td>{{ $subject['title'] }}</td><td>{{ number_format($subject['total'],2) }}</td><td>{{ number_format($subject['obtained'],2) }}</td><td>{{ $subject['passed']?'PASS':'FAIL' }}</td></tr>@endforeach<tr class="total"><td>TOTAL</td><td>{{ number_format($data['summary']['total'],2) }}</td><td>{{ number_format($data['summary']['obtained'],2) }}</td><td>{{ $data['summary']['passed']?'PASS':'NOT PASSED' }}</td></tr></tbody></table><p><strong>Overall percentage: {{ number_format($data['summary']['percentage'],2) }}%</strong></p>@if($provisional ?? false)</div>@endif<table class="signatures"><tr><td><img class="qr" src="{{ $qr }}"><div class="serial">{{ $document->serial }}</div></td><td style="text-align:right">@if(!empty($data['signature']))<img src="{{ $data['signature'] }}" style="max-width:130px;max-height:55px"><br>@endif<strong>{{ $data['signatory'] }}</strong><br>Authorized Signatory</td></tr></table><div class="footer">{{ $data['company_name'] }}@if($data['address']) · {{ $data['address'] }}@endif<br>{{ $data['marksheet_footer'] ?? 'This document is valid subject to the current verification record.' }}</div></div></body></html>
