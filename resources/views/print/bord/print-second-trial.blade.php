<!DOCTYPE html>
<html lang="ku" dir="rtl">

<head>
    <meta charset="utf-8" />
    <title>بۆردی خوولی دووەم - {{ $className }}</title>
    <style>
        /* Import NRT font */
        @font-face {
            font-family: 'NRT';
            src: url('{{ public_path('fonts/nrt.ttf') }}') format('truetype');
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
            font-size: 12px;
            line-height: 1.4;
            color: #222;
            direction: rtl;
            background: white;
        }

        body {
            padding: 2%;
        }

        /* Page size and margin for print */
        @page {
            size: A3 landscape;
            margin: 10mm;
        }

        /* Print button styles */
        .no-print {
            text-align: center;
            margin-bottom: 15px;
        }

        .no-print button {
            font-family: 'NRT', sans-serif;
            padding: 10px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            margin: 0 5px;
            transition: all 0.3s;
        }

        .btn-print {
            background: #16a34a;
            color: white;
        }

        .btn-print:hover {
            background: #15803d;
        }

        .btn-close {
            background: #6b7280;
            color: white;
        }

        .btn-close:hover {
            background: #4b5563;
        }

        /* Header styles */
        header {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            margin-bottom: 15px;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
            gap: 15px;
        }

        header img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
        }

        .header-titles {
            flex-grow: 1;
            text-align: center;
        }

        .header-titles h1 {
            margin: 0;
            font-size: 20px;
            font-weight: bold;
            color: #333;
            line-height: 1.6;
        }

        .header-titles h2 {
            margin-top: 3px;
            font-weight: normal;
            font-size: 18px;
            color: #555;
        }

        .header-info {
            margin-top: 5px;
            font-size: 14px;
            color: #666;
        }

        /* Table styles */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        thead {
            display: table-header-group !important;
        }

        tbody {
            display: table-row-group !important;
        }

        tfoot {
            display: table-footer-group !important;
        }

        th,
        td {
            border: 1px solid #555;
            padding: 5px 3px;
            text-align: center;
            vertical-align: middle;
        }

        td {
            font-size: 14px;
        }

        th {
            background-color: #e5e7eb !important;
            font-weight: 700;
            color: #1a1a1a;
            text-align: center;
            font-size: 14px;
        }

        tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

        .student-name {
            text-align: right;
            padding-right: 8px;
            font-weight: 600;
            font-size: 14px;
        }

        /* Color coding for marks */
        .bg-green {
            background-color: #d1fae5 !important;
            color: #065f46;
            font-weight: 700;
        }

        .bg-red {
            background-color: #fee2e2 !important;
            color: #991b1b;
            font-weight: 700;
        }

        .bg-blue {
            background-color: #dbeafe !important;
            color: #1e40af;
            font-weight: 700;
        }

        .bg-orange {
            background-color: #fed7aa !important;
            color: #c2410c;
            font-weight: 700;
        }

        .bg-cyan {
            background-color: #cffafe !important;
            color: #0e7490;
            font-weight: 700;
        }

        .bg-gray {
            background-color: #e5e7eb !important;
            color: #6b7280;
            font-weight: 400;
        }

        /* Vertical text for subject headers */
        .vertical-text {
            writing-mode: vertical-rl;
            text-orientation: mixed;
            transform: rotate(180deg);
            white-space: wrap;
            font-size: 14px;
            padding: 3px;
            display: inline-block;
            text-align: center;
            font-weight: 600;
        }

        .no-data {
            text-align: center;
            padding: 30px 0;
            color: #999;
            font-style: italic;
            font-size: 14px;
        }

        .footer {
            margin-top: 15px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 8px;
            font-weight: 600;
        }

        /* PRINT STYLES */
        @media print {
            .no-print {
                display: none !important;
            }

            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            @page {
                size: A3 landscape;
                margin: 5mm;
            }

            /* FORCE HEADER REPETITION */
            table {
                page-break-inside: auto;
            }

            thead {
                display: table-header-group !important;
            }

            tbody {
                display: table-row-group !important;
            }

            tfoot {
                display: table-footer-group !important;
            }

            tr {
                page-break-inside: avoid !important;
                page-break-after: auto !important;
            }

            th {
                page-break-inside: avoid !important;
                page-break-after: avoid !important;
            }

            /* Ensure colors print */
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <!-- Print Buttons -->
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">
            🖨️ چاپکردن
        </button>
        <button class="btn-close" onclick="window.close()">
            ✕ داخستن
        </button>
    </div>

    <!-- Header with Logo -->
    <header>
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" />
        <div class="header-titles">
            <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
            <h2>بۆردی خوولی دووەم</h2>
            <div class="header-info">
                <strong>{{ $className }}</strong> - {{ $educationYear }} - ڕێژەی سەدی قۆناغ: {{ $classNumeric }}%
                @if($group !== 'all')
                - گرووپ: <strong>{{ $group }}</strong>
                @endif
            </div>
        </div>
    </header>

    @if(empty($students))
    <p class="no-data">هیچ تۆمارێک نەدۆزرایەوە</p>
    @else
    <!-- Table -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th rowspan="2" style="width: 35px;">#</th>
                    <th rowspan="2" style="width: 250px;">ناوی خوێندکار</th>
                    @foreach($subjects as $subject)
                    <th style="min-width: 28px; padding: 3px;">
                        <div class="vertical-text" dir="ltr">{{ $subject['name'] }}</div>
                    </th>
                    @endforeach
                    <th rowspan="2" class="bg-blue" style="min-width: 45px;">
                        <div class="vertical-text">کۆی گشتیی یەکەکان</div>
                    </th>
                    <th rowspan="2" class="bg-orange" style="min-width: 40px;">
                        <div class="vertical-text">تێکڕا</div>
                    </th>
                    <th rowspan="2" class="bg-cyan" style="min-width: 40px;">
                        <div class="vertical-text">ڕێژەی سەدی</div>
                    </th>
                    <th rowspan="2" class="bg-gray" style="min-width: 70px;">تێبینی</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $index => $student)
                @php
                    // Calculate sum and average
                    $sumUnitMark = 0;
                    $totalUnits = 0;
                    foreach($subjects as $subject) {
                        $mark = $student['marks'][$subject['id']] ?? null;
                        if($mark) {
                            $sumMark = floatval($mark['final_mark'] ?? 0);
                            $subUnit = floatval($mark['sub_unit'] ?? 0);
                            $sumUnitMark += ($sumMark * $subUnit);
                            $totalUnits += $subUnit;
                        }
                    }
                    $average = $totalUnits > 0 ? ($sumUnitMark / $totalUnits) : 0;
                    $percentage = ($average * $classNumeric) / 100;
                    $note = $student['bord']['note_bord_xwly_2'] ?? '-';

                    // Check if all marks are 0
                    $allMarksZero = true;
                    foreach($subjects as $subject) {
                        $mark = $student['marks'][$subject['id']] ?? null;
                        if($mark) {
                            $nmrayBryarXwly2 = floatval($mark['n_bryar_xwly_2'] ?? 0);
                            $finalMark = floatval($mark['final_mark'] ?? 0);
                            $subMark = $finalMark - $nmrayBryarXwly2;
                            if($subMark > 0) {
                                $allMarksZero = false;
                                break;
                            }
                        }
                    }

                    // Check if student has failing marks (> 0 and < 50) and bryar marks
                    $failingSubjects = [];
                    $bryarSubjects = [];
                    if (!$allMarksZero) {
                        foreach($subjects as $subject) {
                            $mark = $student['marks'][$subject['id']] ?? null;
                            if($mark) {
                                $nmrayBryarXwly2 = floatval($mark['n_bryar_xwly_2'] ?? 0);
                                $finalMark = floatval($mark['final_mark'] ?? 0);
                                $subMark = $finalMark - $nmrayBryarXwly2;
                                if($finalMark > 0 && $finalMark < 50) {
                                    $failingSubjects[] = $subject['name'];
                                }
                                if ($nmrayBryarXwly2 > 0) {
                                    $bryarSubjects[] = $subject['name'] . '(' . $nmrayBryarXwly2 . ')';
                                }
                            }
                        }
                    }
                    
                    $hasFailingMark = count($failingSubjects) > 1 || count($failingSubjects) == count($subjects);

                    // Hide columns if all marks are 0 OR if any mark is failing
                    $shouldHideColumns = $allMarksZero || $hasFailingMark;
                    
                    if (count($failingSubjects) === 1) {
                        $note = 'دەرچووە بە پەڕینەوە لە بابەتی (' . $failingSubjects[0] . ')';
                        if (count($bryarSubjects) > 0) {
                            $note .= ' | دوای وەرگرتنی نمرەی بڕیار لە ' . implode('، ', $bryarSubjects);
                        }
                    } else {
                        $note = $student['bord']['note_bord_xwly_2'] ?? '-';
                    }
                    
                    if ($note !== '-') {
                        $parts = explode(' | ', $note);
                        $formattedParts = array_map(function($part) {
                            if (str_starts_with($part, 'کەووتوە لە')) {
                                return '<span style="color: #dc2626; font-weight: bold;" dir="ltr">' . $part . '</span>';
                            } elseif (str_starts_with($part, 'دەرچووە بە') || str_starts_with($part, 'دەرچووە بە بڕیار لە') || str_starts_with($part, 'دەرچووە بە پەڕینەوە لە')) {
                                return '<span style="color: #2563eb; font-weight: bold;">' . $part . '</span>';
                            } elseif ($part === 'دەرچووە') {
                                return '<span style="color: #16a34a; font-weight: bold;">' . $part . '</span>';
                            } elseif (str_starts_with($part, 'دوای وەرگرتنی نمرەی بڕیار لە')) {
                                return '<span style="color: #9333ea; font-weight: bold;">' . $part . '</span>';
                            }
                            return '<span>' . $part . '</span>';
                        }, $parts);
                        $formattedNote = implode(' <span style="color: #9ca3af; font-weight: bold; margin: 0 4px;">|</span> ', $formattedParts);
                    } else {
                        $formattedNote = '-';
                    }
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="student-name">{{ $student['name'] }} ({{ $student['group'] }})</td>

                    @foreach($subjects as $subject)
                    @php
                        $mark = $student['marks'][$subject['id']] ?? null;
                        $nmrayBryarXwly2 = floatval($mark['n_bryar_xwly_2'] ?? 0);
                        $finalMark = floatval($mark['final_mark'] ?? 0);
                        $subMark = $finalMark - $nmrayBryarXwly2;
                        $Mark = $subMark > 0 ? $subMark : 0;
                    @endphp
                    <td class="@if($Mark >= 50) bg-green @elseif($Mark > 0 && $Mark < 50) bg-red @endif">
                        {{ $Mark > 0 ? number_format($Mark, 0) : 0 }}
                    </td>
                    @endforeach

                    @if($shouldHideColumns)
                    <!-- Show dashes if all marks are 0 OR if failing -->
                    <td class="bg-gray">-</td>
                    <td class="bg-gray">-</td>
                    <td class="bg-gray">-</td>
                    @else
                    <!-- Show calculated values -->
                    <td class="bg-blue">{{ number_format($sumUnitMark, 2) }}</td>
                    <td class="bg-orange">{{ number_format($average, 2) }}</td>
                    <td class="bg-cyan">{{ number_format($percentage, 2) }}</td>
                    @endif

                    <td style="@if($note === 'دەرچووە') background-color: #d1fae5; @endif">
                        {!! $formattedNote !!}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="footer">
        © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی - بۆردی خوولی دووەم
    </div>

</body>

</html>
