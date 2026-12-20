<!DOCTYPE html>
<html lang="ku" dir="rtl">

<head>
    <meta charset="utf-8" />
    <title>ڕاپۆرتی نمرەکان</title>
    <style>
        @font-face {
            font-family: 'NRT';
            src: url("{{ public_path('fonts/nrt.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            font-family: 'NRT', 'dejavu sans', sans-serif;
            font-size: 11px;
            line-height: 1.3;
            color: #1a1a1a;
            direction: rtl;
            background: white;
        }

        @page {
            size: A4 landscape;
            margin: 10mm 12mm;
            padding: 10mm;
        }

        @media print {
            body {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            
            .no-print {
                display: none;
            }
        }

        .container {
            width: 100%;
            max-width: 277mm;
            margin: 0 auto;
        }

        /* Header Section */
        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 3px solid #1F2937;
            gap: 15px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        header img {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #1F2937;
        }

        .header-titles h1 {
            font-size: 16px;
            font-weight: bold;
            color: #1F2937;
            margin-bottom: 3px;
        }

        .header-titles h2 {
            font-size: 13px;
            font-weight: 600;
            color: #4B5563;
        }

        /* Info Box */
        .info-box {
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            padding: 6px 12px;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            min-width: 180px;
        }

        .info-box p {
            font-size: 10px;
            color: #374151;
            margin: 2px 0;
            font-weight: 600;
        }

        .info-box span {
            color: #1F2937;
            font-weight: 700;
        }

        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 10px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        th {
            background: linear-gradient(180deg, #374151 0%, #1F2937 100%);
            color: #ffffff;
            font-weight: 700;
            padding: 5px 3px;
            text-align: center;
            vertical-align: middle;
            border: 1px solid #1F2937;
            font-size: 10px;
            letter-spacing: 0.3px;
        }

        td {
            padding: 4px 3px;
            text-align: center;
            vertical-align: middle;
            border: 1px solid #d1d5db;
            font-size: 10px;
        }

        /* Row Number Column */
        td:first-child,
        th:first-child {
            width: 25px;
            background-color: #f9fafb;
            font-weight: 600;
        }

        /* Name Column - Wider */
        td:nth-child(2),
        th:nth-child(2) {
            width: 140px;
            text-align: right;
            padding-right: 6px;
        }

        /* Score Columns - Equal Width */
        td:nth-child(n+3),
        th:nth-child(n+3) {
            width: 60px;
        }

        /* Zebra Striping */
        tbody tr:nth-child(odd) {
            background-color: #ffffff;
        }

        tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

        tbody tr:hover {
            background-color: #e0f2fe !important;
        }

        /* Highlight Final Mark */
        td:last-child {
            background-color: #fef3c7;
            font-weight: 700;
            color: #92400e;
        }

        /* No Data Message */
        .no-data {
            text-align: center;
            padding: 40px 0;
            color: #9ca3af;
            font-style: italic;
            font-size: 14px;
        }

        /* Footer */
        .footer {
            margin-top: 10px;
            padding-top: 6px;
            text-align: center;
            font-size: 9px;
            color: #6b7280;
            border-top: 1px solid #d1d5db;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer .left {
            text-align: left;
        }

        .footer .right {
            text-align: right;
        }

        /* Compact Mode for More Records */
        .compact tbody tr {
            line-height: 1.1;
        }

        .compact td,
        .compact th {
            padding: 3px 2px;
        }
    </style>
</head>

<body onload="window.print()">
    <div class="container">
        <header>
            <div class="header-right">
                <img src="{{ asset('images/logo/images.png') }}" alt="Logo" />
                <div class="header-titles">
                    <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
                    <h2>ڕاپۆرتی نمرەکانی قوتابیان</h2>
                </div>
            </div>

            @if ($marks->isNotEmpty())
                <div class="info-box">
                    <p><span>پۆل:</span> {{ $marks->first()->student->class->class_name ?? '-' }}</p>
                    <p><span>گرووپ:</span> {{ $group ?? '-' }}</p>
                    <p><span>ساڵی خوێندن:</span dir="rtl"> {{ $education_year ?? '-' }}</p>
                    <p><span>بابەت:</span> {{ $marks->first()->subject->name ?? '-' }}</p>
                </div>
            @endif
        </header>

        @if ($marks->isEmpty())
            <p class="no-data">هیچ تۆمارێک نەدۆزرایەوە</p>
        @else
            <table class="compact">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>ناوی قوتابی</th>
                        <th>وەرزی ١</th>
                        <th>وەرزی ٢</th>
                        <th>تێکڕا (40)</th>
                        <th>سەری ساڵ</th>
                        <th>خولی ١</th>
                        <th>خولی ٢</th>
                        <th>کۆتایی</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($marks as $index => $mark)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ optional($mark->student)->name ?? '-' }}</td>
                            <td>{{ $mark->season1>0? $mark->season1 : '' }}</td>
                            <td>{{ $mark->season2>0? $mark->season2 : '' }}</td>
                            <td>{{ $mark->total_season>0? $mark->total_season : '' }}</td>
                            <td>{{ $mark->n_sary_sal>0? $mark->n_sary_sal : '' }}</td>
                            <td>{{ (($mark->n_kotay_sal ?? 0) + ($mark->n_bryar_sarysal ?? 0)) > 0 ? (($mark->n_kotay_sal ?? 0) + ($mark->n_bryar_sarysal ?? 0)) : '' }}</td>
                            <td>{{ (($mark->nmray_xwly_2 ?? 0) + ($mark->n_bryar_xwly_2 ?? 0)) > 0 ? (($mark->nmray_xwly_2 ?? 0) + ($mark->n_bryar_xwly_2 ?? 0)) : '' }}</td>
                            <td>{{ $mark->final_mark > 0 ? number_format($mark->final_mark, 0) : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="footer">
            <div class="left">
                بەرواری چاپ: {{ now()->format('Y/m/d - h:i A') }}
            </div>
            <div class="right">
                © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی
            </div>
        </div>
    </div>
</body>

</html>
