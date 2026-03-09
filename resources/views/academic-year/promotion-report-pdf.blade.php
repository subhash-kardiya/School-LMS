<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Promotion Report</title>
    <style>
        @page {
            margin: 20px 22px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #111827;
            font-size: 11px;
            line-height: 1.35;
        }

        .head {
            border: 1px solid #c7d2fe;
            border-radius: 10px;
            padding: 12px;
            background: #f8faff;
            margin-bottom: 12px;
        }

        .title {
            font-size: 20px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 4px;
        }

        .sub {
            color: #334155;
            font-size: 11px;
        }

        .meta {
            margin-top: 8px;
            font-size: 10px;
            color: #475569;
        }

        .grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px;
            margin-bottom: 10px;
        }

        .card {
            border: 1px solid #dbe3f4;
            border-radius: 8px;
            padding: 8px;
            background: #ffffff;
        }

        .label {
            color: #64748b;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .value {
            margin-top: 4px;
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        .table th,
        .table td {
            border: 1px solid #dbe3f4;
            padding: 6px;
            vertical-align: top;
        }

        .table th {
            background: #eef2ff;
            color: #1e293b;
            font-weight: 700;
            font-size: 10px;
            text-transform: uppercase;
        }

        .muted {
            color: #64748b;
        }

        .badge {
            display: inline-block;
            border: 1px solid #cbd5e1;
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: 700;
        }

        .ok {
            background: #ecfdf5;
            border-color: #86efac;
            color: #166534;
        }

        .warn {
            background: #fff7ed;
            border-color: #fdba74;
            color: #9a3412;
        }

        .bad {
            background: #fef2f2;
            border-color: #fca5a5;
            color: #991b1b;
        }

        .footer {
            margin-top: 10px;
            font-size: 10px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>

<body>
    <div class="head">
        <div class="title">Student Promotion Report</div>
        <div class="sub">
            From Academic Year: <strong>{{ $fromYear->name ?? '-' }}</strong>
            &nbsp;|&nbsp;
            To Academic Year: <strong>{{ $toYear->name ?? '-' }}</strong>
        </div>
        <div class="meta">
            Generated on: {{ optional($generatedAt)->format('d M Y, h:i A') }}
        </div>
    </div>

    <table class="grid">
        <tr>
            <td class="card">
                <div class="label">Total Students</div>
                <div class="value">{{ (int) ($summary['total'] ?? 0) }}</div>
            </td>
            <td class="card">
                <div class="label">Promoted</div>
                <div class="value" style="color:#166534;">{{ (int) ($summary['promoted'] ?? 0) }}</div>
            </td>
            <td class="card">
                <div class="label">Detained</div>
                <div class="value" style="color:#9a3412;">{{ (int) ($summary['detained'] ?? 0) }}</div>
            </td>
            <td class="card">
                <div class="label">Graduated</div>
                <div class="value" style="color:#1e40af;">{{ (int) ($summary['graduated'] ?? 0) }}</div>
            </td>
            <td class="card">
                <div class="label">Skipped</div>
                <div class="value" style="color:#991b1b;">{{ (int) ($summary['skipped'] ?? 0) }}</div>
            </td>
        </tr>
    </table>

    <table class="table">
        <thead>
            <tr>
                <th style="width:4%;">No.</th>
                <th style="width:20%;">Student</th>
                <th style="width:8%;">Roll</th>
                <th style="width:15%;">From Class</th>
                <th style="width:15%;">To Class</th>
                <th style="width:10%;">Result</th>
                <th style="width:12%;">Decision</th>
                <th style="width:16%;">Remark</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                @php
                    $decision = strtolower((string) ($row->decision ?? ''));
                    $badgeClass = $decision === 'promoted' || $decision === 'graduated' ? 'ok' : ($decision === 'detained' ? 'warn' : 'bad');
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row->student_name }}</td>
                    <td>{{ $row->roll_no ?: '-' }}</td>
                    <td>{{ $row->from_label }}</td>
                    <td>{{ $row->to_label }}</td>
                    <td>{{ $row->result_label }}</td>
                    <td><span class="badge {{ $badgeClass }}">{{ $row->decision_label }}</span></td>
                    <td>{{ $row->message ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="muted" style="text-align:center;">No promotion records found for selected years.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        School LMS • Promotion Run Report
    </div>
</body>

</html>
