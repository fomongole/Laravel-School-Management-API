<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Student Report - {{ $report['student']['name'] }}</title>
    <style>
        @page {
            margin: 24pt 36pt;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #223128;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10.5pt;
            line-height: 1.5;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            padding: 0;
            vertical-align: top;
        }

        .school-name {
            color: #176b3a;
            font-size: 17pt;
            font-weight: bold;
            letter-spacing: -0.4pt;
        }

        .document-type {
            margin-top: 2pt;
            color: #647568;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 1.2pt;
            text-transform: uppercase;
        }

        .generated {
            color: #647568;
            font-size: 8.5pt;
            text-align: right;
        }

        .rule {
            height: 3pt;
            margin: 8pt 0 10pt;
            background-color: #176b3a;
        }

        h1 {
            margin: 0 0 2pt;
            color: #15231a;
            font-size: 20pt;
            line-height: 1.2;
        }

        .admission {
            margin: 0 0 12pt;
            color: #647568;
            font-size: 10pt;
        }

        .panel {
            border: 1pt solid #dce5de;
            border-radius: 3pt;
        }

        .student-details {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
            page-break-inside: avoid;
        }

        .student-details td {
            padding: 5pt 9pt;
            border-bottom: 1pt solid #dce5de;
            font-size: 9.5pt;
        }

        .student-details tr:last-child td {
            border-bottom: 0;
        }

        .student-details .label {
            width: 26%;
            color: #647568;
            font-weight: bold;
        }

        .metrics {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
            page-break-inside: avoid;
        }

        .metrics td {
            width: 50%;
            padding: 8pt;
            border: 1pt solid #dce5de;
            text-align: center;
        }

        .metrics td + td {
            border-left: 0;
        }

        .metric-label {
            color: #647568;
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 0.8pt;
            text-transform: uppercase;
        }

        .metric-value {
            margin-top: 4pt;
            color: #176b3a;
            font-size: 24pt;
            font-weight: bold;
            line-height: 1.1;
        }

        .metric-caption {
            margin-top: 2pt;
            color: #647568;
            font-size: 8.5pt;
        }

        .section-title {
            margin: 0 0 4pt;
            color: #15231a;
            font-size: 11pt;
            font-weight: bold;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
            page-break-inside: avoid;
        }

        .data-table th {
            padding: 4.5pt 9pt;
            border-bottom: 1.5pt solid #176b3a;
            background-color: #eff8f1;
            color: #145a32;
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 0.5pt;
            text-align: left;
            text-transform: uppercase;
        }

        .data-table td {
            padding: 5.5pt 9pt;
            border-bottom: 1pt solid #dce5de;
            font-size: 9.5pt;
        }

        .data-table .value {
            color: #15231a;
            font-weight: bold;
            text-align: right;
        }

        .note {
            margin: 0 0 10pt;
            color: #647568;
            font-size: 8.5pt;
        }

        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12pt;
            page-break-inside: avoid;
        }

        .signatures td {
            width: 50%;
            padding: 0 14pt 0 0;
            vertical-align: bottom;
        }

        .signature-line {
            height: 22pt;
            border-bottom: 1pt solid #96a69b;
        }

        .signature-label {
            padding-top: 4pt;
            color: #647568;
            font-size: 8.5pt;
        }

        .footer {
            margin-top: 8pt;
            padding-top: 6pt;
            border-top: 1pt solid #dce5de;
            color: #96a69b;
            font-size: 8pt;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $attendance = $report['attendance'];
        $excusedDays = max($attendance['total_days'] - $attendance['days_present'] - $attendance['days_late'] - $attendance['days_absent'], 0);
    @endphp

    <table class="header-table">
        <tr>
            <td>
                <div class="school-name">{{ $school?->name ?? 'SOMA SMS' }}</div>
                <div class="document-type">Student Report Card</div>
            </td>
            <td class="generated">
                Generated {{ $generatedAt->format('M j, Y') }}<br>
                {{ $generatedAt->format('g:i A') }}
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <h1>{{ $report['student']['name'] }}</h1>
    <p class="admission">Admission No: {{ $report['student']['admission_no'] ?? 'Not assigned' }}</p>

    <table class="student-details panel">
        <tr>
            <td class="label">Class</td>
            <td>{{ $enrollment?->schoolClass?->name ?? 'Not enrolled' }}</td>
        </tr>
        <tr>
            <td class="label">Academic year</td>
            <td>{{ $enrollment?->schoolYear?->name ?? 'Not assigned' }}</td>
        </tr>
        <tr>
            <td class="label">School</td>
            <td>{{ $school?->name ?? '—' }}</td>
        </tr>
    </table>

    <table class="metrics">
        <tr>
            <td>
                <div class="metric-label">Attendance Rate</div>
                <div class="metric-value">{{ $attendance['attendance_rate'] }}</div>
                <div class="metric-caption">{{ $attendance['days_present'] }} present / {{ $attendance['total_days'] }} recorded days</div>
            </td>
            <td>
                <div class="metric-label">Average Score</div>
                <div class="metric-value">{{ number_format((float) $report['academics']['average_score'], 1) }}%</div>
                <div class="metric-caption">Across {{ $report['academics']['total_assessments'] }} assessments</div>
            </td>
        </tr>
    </table>

    <h2 class="section-title">Attendance summary</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Status</th>
                <th style="text-align: right;">Days</th>
                <th style="text-align: right;">Share</th>
            </tr>
        </thead>
        <tbody>
            @foreach ([
                'Present' => $attendance['days_present'],
                'Late' => $attendance['days_late'],
                'Absent' => $attendance['days_absent'],
                'Excused' => $excusedDays,
            ] as $label => $days)
                <tr>
                    <td>{{ $label }}</td>
                    <td class="value">{{ $days }}</td>
                    <td class="value">{{ $attendance['total_days'] > 0 ? number_format(($days / $attendance['total_days']) * 100, 1) : '0.0' }}%</td>
                </tr>
            @endforeach
            <tr>
                <td><strong>Total recorded days</strong></td>
                <td class="value">{{ $attendance['total_days'] }}</td>
                <td class="value">100%</td>
            </tr>
        </tbody>
    </table>

    <h2 class="section-title">Academic summary</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Measure</th>
                <th style="text-align: right;">Result</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Assessments recorded</td>
                <td class="value">{{ $report['academics']['total_assessments'] }}</td>
            </tr>
            <tr>
                <td>Average score (normalised)</td>
                <td class="value">{{ number_format((float) $report['academics']['average_score'], 1) }}%</td>
            </tr>
        </tbody>
    </table>

    <p class="note">
        Scores are normalised per assessment before averaging, so assessments with different maximum scores carry equal weight.
        Attendance counts late arrivals as attended.
    </p>

    <table class="signatures">
        <tr>
            <td>
                <div class="signature-line"></div>
                <div class="signature-label">Class teacher</div>
            </td>
            <td>
                <div class="signature-line"></div>
                <div class="signature-label">Head of school</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Generated by SOMA School Management System for {{ $school?->name ?? 'SOMA SMS' }} on {{ $generatedAt->format('F j, Y') }}.
    </div>
</body>
</html>
