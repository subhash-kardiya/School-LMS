<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promotion Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 16px;
            color: #0f172a;
        }

        .head {
            margin-bottom: 12px;
        }

        .title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .sub {
            color: #334155;
            font-size: 13px;
        }

        .meta {
            margin-top: 6px;
            font-size: 12px;
            color: #475569;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
            margin: 10px 0 14px;
        }

        .card {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 8px;
            background: #f8fafc;
        }

        .card .k {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
        }

        .card .v {
            font-size: 22px;
            font-weight: 700;
            margin-top: 2px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .table th,
        .table td {
            border: 1px solid #cbd5e1;
            padding: 6px;
            text-align: left;
            vertical-align: top;
        }

        .table th {
            background: #e2e8f0;
        }

        .toolbar {
            margin-bottom: 10px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        .btn {
            border: 1px solid #94a3b8;
            background: #fff;
            padding: 6px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                margin: 8px;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar no-print">
        <button class="btn" onclick="window.print()">PDF / Print</button>
    </div>

    <div class="head">
        <div class="title">Student Promotion Report</div>
        <div class="sub">
            From Academic Year: <strong>{{ $fromYear->name ?? '-' }}</strong>
            &nbsp;|&nbsp;
            To Academic Year: <strong>{{ $toYear->name ?? '-' }}</strong>
        </div>
        <div class="meta">Generated on: {{ optional($generatedAt)->format('d M Y, h:i A') }}</div>
    </div>

    <div class="cards">
        <div class="card">
            <div class="k">Total</div>
            <div class="v">{{ (int) ($summary['total'] ?? 0) }}</div>
        </div>
        <div class="card">
            <div class="k">Promoted</div>
            <div class="v" style="color:#166534;">{{ (int) ($summary['promoted'] ?? 0) }}</div>
        </div>
        <div class="card">
            <div class="k">Detained</div>
            <div class="v" style="color:#9a3412;">{{ (int) ($summary['detained'] ?? 0) }}</div>
        </div>
        <div class="card">
            <div class="k">Skipped</div>
            <div class="v" style="color:#991b1b;">{{ (int) ($summary['skipped'] ?? 0) }}</div>
        </div>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Student</th>
                <th>Roll</th>
                <th>From Class</th>
                <th>To Class</th>
                <th>Result</th>
                <th>Decision</th>
                <th>Remark</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row->student_name }}</td>
                    <td>{{ $row->roll_no ?: '-' }}</td>
                    <td>{{ $row->from_label }}</td>
                    <td>{{ $row->to_label }}</td>
                    <td>{{ $row->result_label }}</td>
                    <td>{{ $row->decision_label }}</td>
                    <td>{{ $row->message ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align:center; color:#64748b;">No promotion records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 180);
        });
    </script>
</body>

</html>
