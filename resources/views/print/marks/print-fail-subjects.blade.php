<!DOCTYPE html>
<html lang="ckb" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>چاپکردنی نمرەی بابەتە کەوتووەکان</title>
    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 1cm;
            }
            body {
                background: none;
                margin: 0;
                padding: 0;
                -webkit-print-color-adjust: exact;
            }
            .no-print {
                display: none;
            }
        }

        body {
            font-family: 'Rabar_013', 'Arial', sans-serif;
            background-color: #f3f4f6;
            margin: 0;
            padding: 20px;
        }

        .print-container {
            max-width: 21cm;
            margin: auto;
            background: #fff;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .header h1 {
            color: #1e3a8a;
            font-size: 24px;
            margin: 0 0 10px 0;
        }

        .header p {
            margin: 5px 0;
            font-size: 14px;
            color: #4b5563;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        th, td {
            border: 1px solid #9ca3af;
            padding: 8px 4px;
            text-align: center;
        }

        th {
            background-color: #f3f4f6;
            font-weight: bold;
            color: #111827;
        }

        .btn-print {
            display: block;
            width: 150px;
            margin: 20px auto;
            background-color: #2563eb;
            color: white;
            text-align: center;
            padding: 10px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            border: none;
        }

        .btn-print:hover {
            background-color: #1d4ed8;
        }
    </style>
</head>
<body>

    <button onclick="window.print()" class="btn-print no-print">🖨️ چاپکردن</button>

    <div class="print-container">
        <div class="header">
            <h1>لیستی نمرەی بابەتە کەوتووەکان (عوبوور)</h1>
            <p><strong>ساڵی خوێندن:</strong> {{ $education_year }}</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 5%">#</th>
                    <th style="width: 20%">ناوی خوێندکار</th>
                    <th style="width: 20%">ناوی بابەت</th>
                    <th style="width: 15%">قۆناغ</th>
                    <th style="width: 10%">کۆتایی ساڵ</th>
                    <th style="width: 15%">خولی دووەم</th>
                    <th style="width: 15%">نمرەی کۆتایی</th>
                </tr>
            </thead>
            <tbody>
                @forelse($marks as $index => $mark)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $mark->student->name ?? '-' }}</td>
                    <td>{{ $mark->subject->name ?? '-' }}</td>
                    <td>{{ $mark->grade->class_name ?? '-' }}</td>
                    <td>{{ $mark->n_kotay_sal }}</td>
                    <td>{{ $mark->nmray_xwly_2 }}</td>
                    <td style="font-weight: bold;">{{ $mark->final_mark }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="padding: 20px; color: #6b7280;">هیچ داتایەک نەدۆزرایەوە</td>
                </tr>
                @endforelse
            </tbody>
        </table>

    </div>

</body>
</html>
