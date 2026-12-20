<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>لیستی کویزەکان</title>
    <style>
        @font-face {
            font-family: 'NRT';
            src: url('{{ public_path("fonts/nrt.ttf") }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        html, body {
            font-family: 'NRT', 'dejavu sans', 'Arial', sans-serif;
            font-size: 13px;
            line-height: 1.5;
            color: #222;
            direction: rtl;
            margin: 0;
            background: white;
        }

        body {
            padding: 2%;
        }

        @page {
            size: A4;
            margin: 15mm 10mm;
        }

        /* Header */
        header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
            gap: 15px;
        }

        header img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            order: 1;
        }

        .header-titles {
            flex: 1 1 auto;
            text-align: center;
            order: 2;
            min-width: 200px;
        }

        .header-titles h1 {
            margin: 0;
            font-size: 20px;
            font-weight: bold;
            color: #333;
            line-height: 1.8;
        }

        .header-titles h2 {
            margin-top: 5px;
            font-weight: normal;
            font-size: 19px;
            color: #555;
        }

        /* Subject Info Box */
        .info-box {
            background-color: #f8f9fa;
            border: 1px solid #ddd;
            border-right: 4px solid #3490dc;
            border-radius: 6px;
            padding: 12px 20px;
            margin-bottom: 20px;
            text-align: right;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .info-box strong {
            font-size: 16px;
            color: #333;
        }

        .info-box span {
            font-size: 15px;
            color: #666;
        }

        /* Quiz Section */
        .quiz-section {
            margin-bottom: 35px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .quiz-header {
            background-color: #3490dc;
            color: white;
            padding: 10px 15px;
            border-radius: 6px 6px 0 0;
            margin-bottom: 0;
            text-align: right;
            page-break-after: avoid;
            break-after: avoid;
        }

        .quiz-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: bold;
        }

        .quiz-meta {
            background-color: #e3f2fd;
            padding: 8px 15px;
            border-right: 4px solid #2196f3;
            margin-bottom: 10px;
            text-align: right;
            font-size: 16px;
            page-break-inside: avoid;
            break-inside: avoid;
            page-break-after: avoid;
            break-after: avoid;
        }

        .quiz-meta span {
            display: inline-block;
            margin-left: 15px;
            margin-bottom: 5px;
        }

        .quiz-meta strong {
            color: #1976d2;
        }

        /* Table Container for Responsive Scroll */
        .table-container {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            page-break-inside: auto;
            min-width: 500px;
        }

        thead {
            display: table-header-group;
        }

        tbody {
            display: table-row-group;
        }

        tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        th, td {
            border: 1px solid #aaa;
            padding: 10px 15px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            background-color: #3490dc;
            color: black;
            font-weight: bold;
            font-size: 13px;
        }

        tbody tr:nth-child(even) {
            background-color: #f3f6f9;
        }

        tbody tr:hover {
            background-color: #d6eaff;
        }

        td.name-cell {
            text-align: right;
            padding-right: 20px;
            font-size: 18px;
        }

        .mark-cell {
            font-weight: bold;
            font-size: 14px;
        }

        .pass {
            color: #2e7d32;
        }

        .fail {
            color: #c62828;
        }

        /* Statistics */
        .statistics {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 6px;
            padding: 10px 15px;
            margin-top: 10px;
            text-align: right;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-around;
            gap: 10px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .stat-item {
            text-align: center;
            min-width: 80px;
            flex: 1 1 auto;
        }

        .stat-item strong {
            display: block;
            font-size: 18px;
            color: #856404;
            margin-bottom: 3px;
        }

        .stat-item span {
            font-size: 14px;
            color: #856404;
        }

        /* Footer */
        .footer {
            text-align: center;
            font-size: 12px;
            color: #666;
            margin-top: 40px;
            border-top: 1px solid #ccc;
            padding-top: 10px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .no-data {
            text-align: center;
            padding: 30px 0;
            color: #999;
            font-style: italic;
            background-color: #f8f9fa;
            border-radius: 6px;
            margin: 20px 0;
        }

        /* Print button */
        .print-button {
            position: fixed;
            top: 20px;
            left: 20px;
            background-color: #3490dc;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            z-index: 1000;
        }

        .print-button:hover {
            background-color: #2779bd;
        }

        /* Tablet Styles (481px to 768px) */
        @media screen and (max-width: 768px) {
            body {
                padding: 1%;
            }

            .header-titles h1 {
                font-size: 18px;
            }

            .header-titles h2 {
                font-size: 16px;
            }

            header img {
                width: 60px;
                height: 60px;
            }

            .info-box {
                padding: 10px 15px;
            }

            .info-box strong,
            .info-box span {
                font-size: 14px;
            }

            .quiz-header h3 {
                font-size: 15px;
            }

            .quiz-meta {
                font-size: 12px;
            }

            .quiz-meta span {
                margin-left: 10px;
            }

            .statistics {
                gap: 8px;
            }

            .stat-item {
                min-width: 70px;
            }

            .stat-item strong {
                font-size: 16px;
            }

            th, td {
                padding: 8px 10px;
                font-size: 12px;
            }

            td.name-cell {
                font-size: 16px;
            }
        }

        /* Mobile Styles (up to 480px) */
        @media screen and (max-width: 480px) {
            body {
                padding: 1%;
                font-size: 12px;
            }

            header {
                flex-direction: column;
                text-align: center;
            }

            header img {
                width: 50px;
                height: 50px;
                order: 0;
            }

            .header-titles {
                order: 1;
            }

            .header-titles h1 {
                font-size: 16px;
            }

            .header-titles h2 {
                font-size: 14px;
            }

            .info-box {
                padding: 8px 12px;
            }

            .info-box strong {
                font-size: 13px;
                display: block;
                margin-top: 5px;
            }

            .info-box span {
                font-size: 13px;
            }

            .quiz-header {
                padding: 8px 12px;
            }

            .quiz-header h3 {
                font-size: 14px;
            }

            .quiz-meta {
                padding: 6px 12px;
                font-size: 11px;
            }

            .quiz-meta span {
                display: block;
                margin-left: 0;
                margin-bottom: 5px;
            }

            table {
                min-width: 450px;
                font-size: 11px;
            }

            th, td {
                padding: 6px 8px;
            }

            td.name-cell {
                font-size: 14px;
                padding-right: 10px;
            }

            .mark-cell {
                font-size: 12px;
            }

            .statistics {
                flex-direction: column;
                align-items: stretch;
                gap: 5px;
            }

            .stat-item {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 5px 10px;
                min-width: 100%;
            }

            .stat-item strong {
                font-size: 16px;
                margin-bottom: 0;
            }

            .stat-item span {
                font-size: 16px;
            }

            .print-button {
                top: 10px;
                left: 10px;
                padding: 10px 20px;
                font-size: 12px;
            }

            .footer {
                font-size: 11px;
                margin-top: 30px;
            }
        }

        /* Extra Small Mobile (up to 360px) */
        @media screen and (max-width: 360px) {
            .header-titles h1 {
                font-size: 14px;
            }

            .header-titles h2 {
                font-size: 12px;
            }

            table {
                min-width: 400px;
                font-size: 10px;
            }

            th, td {
                padding: 5px 6px;
            }

            td.name-cell {
                font-size: 12px;
            }
        }

        /* Print-specific styles */
        @media print {
            @page {
                size: A4;
                margin: 15mm 10mm;
            }

            html, body {
                width: 100%;
                height: 100%;
                margin: 0;
                padding: 0;
                font-size: 14pt;
                line-height: 1.4;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                color-adjust: exact;
            }

            body {
                margin: 0;
                padding: 0;
            }

            .print-button {
                display: none !important;
            }

            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                color-adjust: exact;
            }

            header {
                page-break-after: avoid;
                break-after: avoid;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .info-box {
                page-break-inside: avoid;
                break-inside: avoid;
                page-break-after: avoid;
                break-after: avoid;
            }

            .quiz-section {
                page-break-inside: avoid;
                break-inside: avoid;
                margin-bottom: 25px;
            }

            .quiz-header {
                page-break-after: avoid;
                break-after: avoid;
            }

            .quiz-meta {
                page-break-inside: avoid;
                break-inside: avoid;
                font-size: 22px
                page-break-after: avoid;
                break-after: avoid;
            }

            .table-container {
                overflow-x: visible;
            }

            table {
                page-break-inside: auto;
                border-collapse: collapse;
                width: 100%;
                min-width: 100%;
            }

            thead {
                display: table-header-group;
            }

            tbody {
                display: table-row-group;
            }

            tr {
                page-break-inside: avoid;
                break-inside: avoid;
                page-break-after: auto;
            }

            th, td {
                padding: 8px 12px;
            }

            .statistics {
                page-break-inside: avoid;
                break-inside: avoid;
                page-break-before: avoid;
                break-before: avoid;
            }

            .footer {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            tbody tr:hover {
                background-color: inherit;
            }

            .quiz-header,
            tbody tr:nth-child(even),
            .statistics,
            .info-box,
            .quiz-meta {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">🖨️ چاپکردن</button>

    <header>
        <div class="header-titles">
            <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
            <h2>راپۆرتی کویزەکان و نمرەکان</h2>
        </div>
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo">
    </header>

    @if($quizzes->isEmpty())
        <p class="no-data">هیچ کویزێک تۆمار نەکراوە</p>
    @else
        @php
            $subject = $quizzes->first()->subject ?? null;
            $grade = $quizzes->first()->grade ?? null;
            $teacher = $quizzes->first()->teacher ?? null;
        @endphp

        @if($subject)
            <div class="info-box">
                <strong>بابەت:</strong> <span>{{ $subject->name }}</span>
                @if($grade)
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    <strong>پۆل:</strong> <span>{{ $grade->class_name }}</span>
                @endif
                @if($teacher)
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    <strong>مامۆستا:</strong> <span>{{ $teacher->user->name }}</span>
                @endif
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <strong>بەروار:</strong> <span>{{ now()->format('Y-m-d') }}</span>
            </div>
        @endif

        @foreach($quizzes as $quizIndex => $quiz)
            <div class="quiz-section">
                <div class="quiz-header">
                    <h3>{{ $quizIndex + 1 }}. {{ $quiz->quiz_title ?? 'کویزی بێ ناو' }}</h3>
                </div>

                <div class="quiz-meta">
                    <span><strong>بەروار:</strong> {{ $quiz->quiz_date ? $quiz->quiz_date->format('Y-m-d') : '---' }}</span>
                    <span><strong>نمرەی گشتی:</strong> {{ $quiz->quiz_mark ?? '---' }}</span>
                    <span><strong>وەرزی:</strong>
                        @if($quiz->season=='s1')
                            <span>وەرزی یەکەم</span>
                        @elseif($quiz->season=='s2')
                            <span>وەرزی دووەم</span>
                        @else
                            <span>---</span>
                        @endif
                    </span>
                    <span><strong>گرووپ:{{$quiz->group  }}</strong></span>
                    <span><strong>ژمارەی قوتابیان:</strong> {{ $quiz->studentMarks->count() }}</span>
                </div>

                @if($quiz->studentMarks->isEmpty())
                    <p class="no-data">هیچ نمرەیەک بۆ ئەم کویزە تۆمار نەکراوە</p>
                @else
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 10%;">#</th>
                                    <th style="width: 50%;">ناوی قوتابی</th>
                                    <th style="width: 15%;">گرووپ</th>
                                    <th style="width: 15%;">نمرە</th>
                                    <th style="width: 10%;">دۆخ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $i = 1;
                                @endphp
                                @foreach($quiz->studentMarks->sortBy('student.name') as $index => $mark)
                                    @php
                                        $percentage = $quiz->quiz_mark > 0 ? ($mark->mark / $quiz->quiz_mark) * 100 : 0;
                                        $passed = $percentage >= 50;
                                    @endphp
                                    <tr>
                                        <td>{{ $i++ }}</td>
                                        <td class="name-cell">{{ $mark->student->name ?? '---' }}</td>
                                        <td>{{ $mark->student->group ?? '---' }}</td>
                                        <td class="mark-cell {{ $passed ? 'pass' : 'fail' }}">
                                            {{ $mark->mark ?? '-' }} نمرە لە {{ $quiz->quiz_mark }}
                                        </td>
                                        <td class="{{ $passed ? 'pass' : 'fail' }}">
                                            {{ $passed ? '✓' : '✗' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @php
                        $totalStudents = $quiz->studentMarks->count();
                        $passedCount = $quiz->studentMarks->filter(function($mark) use ($quiz) {
                            return $quiz->quiz_mark > 0 && ($mark->mark / $quiz->quiz_mark) >= 0.5;
                        })->count();
                        $failedCount = $totalStudents - $passedCount;
                        $averageMark = $quiz->studentMarks->avg('mark');
                        $highestMark = $quiz->studentMarks->max('mark');
                        $lowestMark = $quiz->studentMarks->min('mark');
                    @endphp

                    <div class="statistics" dir="ltr">
                        <div class="stat-item">
                            <strong>{{ $totalStudents }}</strong>
                            <span>کۆی گشتی</span>
                        </div>
                        <div class="stat-item">
                            <strong style="color: #2e7d32;">{{ $passedCount }}</strong>
                            <span>سەرکەوتوو</span>
                        </div>
                        <div class="stat-item">
                            <strong style="color: #c62828;">{{ $failedCount }}</strong>
                            <span>شکستخواردوو</span>
                        </div>
                        <div class="stat-item">
                            <strong style="color: #1565c0;">{{ number_format($averageMark, 2) }}</strong>
                            <span>تێکڕای نمرە</span>
                        </div>
                        <div class="stat-item">
                            <strong style="color: #2e7d32;">{{ $highestMark }}</strong>
                            <span>بەرزترین</span>
                        </div>
                        <div class="stat-item">
                            <strong style="color: #c62828;">{{ $lowestMark }}</strong>
                            <span>نزمترین</span>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    @endif

    <div class="footer">
        © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی
        <br>
        چاپکراوە لە: {{ now()->format('Y-m-d H:i') }}
    </div>
</body>
</html>
