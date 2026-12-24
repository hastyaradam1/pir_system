<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>تۆماری نەهاتنی خوێندکاران (پراکتیکی) - {{ $schedule->title }}</title>
    <style>
        @font-face {
            font-family: 'NRT Reg';
            src: local('NRT Reg'),
                 local('NRT-Reg'),
                 url("{{ asset('fonts/nrt-webfont.woff2') }}") format('woff2'),
                 url("{{ asset('fonts/nrt-webfont.woff') }}") format('woff'),
                 url("{{ asset('fonts/nrt.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: 'NRT Reg';
            src: local('NRT Reg'),
                 local('NRT-Reg'),
                 url("{{ asset('fonts/nrt-webfont.woff2') }}") format('woff2'),
                 url("{{ asset('fonts/nrt-webfont.woff') }}") format('woff'),
                 url("{{ asset('fonts/nrt.ttf') }}") format('truetype');
            font-weight: bold;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: 'NRT';
            src: url("{{ asset('fonts/nrt-webfont.woff2') }}") format('woff2'),
                 url("{{ asset('fonts/nrt-webfont.woff') }}") format('woff'),
                 url("{{ asset('fonts/nrt.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }

        @page {
            size: A4 portrait;
            margin: 6mm 6mm;
        }

        * {
            box-sizing: border-box;
            font-family: 'NRT Reg', 'NRT', 'Tahoma', sans-serif;
        }

        html, body {
            font-family: 'NRT Reg', 'NRT', 'Tahoma', sans-serif;
            direction: rtl;
            color: #0f172a;
            background: #e5e7eb;
            margin: 0;
            padding: 0;
            font-size: 11pt;
            line-height: 1.3;
        }

        .print-actions {
            position: sticky;
            top: 0;
            z-index: 20;
            text-align: center;
            padding: 10px 16px;
            background: #ffffff;
            border-bottom: 1px solid #cbd5e1;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
        }

        .btn-print {
            background: #1e3a5f;
            color: #ffffff;
            border: none;
            padding: 9px 22px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
            margin: 0 4px;
        }

        .btn-print:hover {
            background: #162d4a;
        }

        .btn-close {
            background: #e2e8f0;
            color: #1e293b;
            border: none;
            padding: 9px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
            margin: 0 4px;
        }

        .pages-wrapper {
            width: 210mm;
            margin: 16px auto;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .sheet {
            width: 210mm;
            min-height: 285mm;
            background: #ffffff;
            padding: 7mm 6mm;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.14);
            display: flex;
            flex-direction: column;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .sheet.page-break {
            page-break-before: always;
            break-before: page;
        }

        /* Cover Page matching user PDF */
        .cover-sheet {
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 16mm 14mm;
        }

        .cover-logo {
            width: 340px;
            max-width: 78%;
            height: auto;
            object-fit: contain;
            margin: 0 auto 24px auto;
            display: block;
        }

        .cover-bands {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .cover-band {
            width: 100%;
            padding: 11px 18px;
            text-align: center;
            font-weight: bold;
            line-height: 1.45;
        }

        .band-institute {
            background-color: #d9e1f2;
            color: #36506c;
            font-size: 24pt;
        }

        .band-exam {
            background-color: #e2efda;
            color: #548235;
            font-size: 22pt;
        }

        .band-year {
            background-color: #fff2cc;
            color: #7f6000;
            font-size: 24pt;
        }

        .band-register {
            background-color: #d6dce4;
            color: #2f3b4a;
            font-size: 23pt;
        }

        .band-time {
            background-color: #c5e0b4;
            color: #000000;
            font-size: 24pt;
        }

        /* Daily Sheet matching user PDF */
        .daily-header {
            width: 100%;
            margin-bottom: 4px;
            text-align: center;
        }

        .dh-institute {
            background-color: #d9e1f2;
            color: #36506c;
            font-size: 20pt;
            font-weight: bold;
            padding: 5px 10px;
            line-height: 1.35;
        }

        .dh-register {
            background-color: #548235;
            color: #ffffff;
            font-size: 16pt;
            font-weight: bold;
            padding: 4px 10px;
            line-height: 1.3;
        }

        .dh-title {
            background-color: #c5e0b4;
            color: #385723;
            font-size: 15.5pt;
            font-weight: bold;
            padding: 5px 10px;
            line-height: 1.35;
        }

        .dh-date-time {
            background-color: #e2efda;
            color: #374151;
            font-size: 15pt;
            font-weight: bold;
            padding: 6px 10px;
            line-height: 1.45;
        }

        .dh-time-line {
            color: #000000;
            font-size: 15.5pt;
            margin-top: 2px;
        }

        table.prac-log-table {
            width: 100%;
            flex: 1;
            border-collapse: collapse;
            table-layout: fixed;
            border: 2.2pt solid #000000;
        }

        table.prac-log-table th,
        table.prac-log-table td {
            border: 0.9pt solid #1f2937;
            text-align: center;
            vertical-align: middle;
            padding: 6px 5px;
            word-wrap: break-word;
        }

        table.prac-log-table thead th {
            background-color: #2f5597;
            color: #ffffff;
            font-size: 12.5pt;
            font-weight: bold;
            padding: 10px 4px;
            line-height: 1.3;
            border-bottom: 1.5pt solid #000000;
        }

        table.prac-log-table tbody td.col-lab {
            background-color: #b4c6e7;
            color: #000000;
            font-size: 13pt;
            font-weight: bold;
            line-height: 1.35;
        }

        table.prac-log-table tbody td.col-subject {
            color: #000000;
            font-size: 12.5pt;
            font-weight: 600;
            direction: ltr;
        }

        table.prac-log-table tbody td.col-stage {
            color: #000000;
            font-size: 12pt;
            font-weight: bold;
            direction: ltr;
            line-height: 1.35;
        }

        table.prac-log-table tbody td.col-proctor {
            color: #000000;
            font-size: 12.5pt;
            font-weight: bold;
        }

        table.prac-log-table tbody td.col-absent,
        table.prac-log-table tbody td.col-sign {
            background-color: #ffffff;
        }

        .empty-state {
            background: #ffffff;
            padding: 40px;
            text-align: center;
            font-size: 14pt;
            font-weight: bold;
            border-radius: 10px;
            color: #475569;
        }

        @media print {
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .print-actions {
                display: none !important;
            }
            .pages-wrapper {
                width: 100% !important;
                margin: 0 !important;
                gap: 0 !important;
                display: block !important;
            }
            .sheet {
                width: 100% !important;
                height: 283mm !important;
                min-height: 283mm !important;
                max-height: 283mm !important;
                padding: 0 !important;
                box-shadow: none !important;
                margin: 0 !important;
            }
            .cover-band,
            .dh-institute,
            .dh-register,
            .dh-title,
            .dh-date-time,
            table.prac-log-table thead th,
            table.prac-log-table tbody td.col-lab {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    @php
        $totalPages = 0;
        foreach ($groups as $g) {
            $totalPages += 1 + count($g['days'] ?? []);
        }

        $rawTitle = trim((string) $schedule->title);
        $academicYear = '';
        if (preg_match('/[٠-٩0-9]{4}\s*[-–—]\s*[٠-٩0-9]{4}/u', $rawTitle, $ym)) {
            $academicYear = trim($ym[0]);
            $academicYear = str_replace(['0','1','2','3','4','5','6','7','8','9'], ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'], $academicYear);
        }

        $cleanTitle = preg_replace('/^خشتەی\s+/u', '', $rawTitle);
        $cleanTitle = preg_replace('/ساڵی\s*خوێندنی\s*\([^)]*\)/u', '', $cleanTitle);
        $cleanTitle = preg_replace('/\([^)]*[٠-٩0-9]{4}\s*[-–—]\s*[٠-٩0-9]{4}[^)]*\)/u', '', $cleanTitle);
        $cleanTitle = preg_replace('/[-–—ـ]*\s*دەوامی\s*(ئێواران|بەیانیان)\s*[-–—ـ]*/u', ' ', (string) $cleanTitle);
        $cleanTitle = preg_replace('/\s*[-–—]\s*$/u', '', (string) $cleanTitle);
        $cleanTitle = preg_replace('/^\s*[-–—]\s*/u', '', (string) $cleanTitle);
        $cleanTitle = trim(preg_replace('/\s{2,}/u', ' ', (string) $cleanTitle));
        if ($cleanTitle === '') {
            $cleanTitle = 'تاقیکردنەوەی پراکتیکی نیوەی وەرزی یەکەم';
        }

        $cleanInstitute = trim(preg_replace('/[-–—ـ]*\s*دەوامی\s*(ئێواران|بەیانیان)\s*[-–—ـ]*/u', ' ', (string) $schedule->institute_name));
        $cleanInstitute = trim(preg_replace('/\s{2,}/u', ' ', (string) $cleanInstitute));
    @endphp

    <div class="print-actions">
        <button class="btn-print" onclick="window.print()">پرێنتکردن (A4 درێژی) — {{ $totalPages }} پەڕە</button>
        <button class="btn-close" onclick="window.close()">داخستن</button>
    </div>

    <div class="pages-wrapper">
        @php $pageIndex = 0; @endphp
        @forelse($groups as $group)
            <!-- Cover Page for time slot {{ $group['time'] }} -->
            <div class="sheet cover-sheet @if($pageIndex > 0) page-break @endif">
                <img src="{{ asset('images/logo/images.png') }}" alt="PIR Logo" class="cover-logo" />
                <div class="cover-bands">
                    <div class="cover-band band-institute">{{ $cleanInstitute }}</div>
                    <div class="cover-band band-exam">{{ $cleanTitle }}</div>
                    @if($academicYear !== '')
                        <div class="cover-band band-year">{{ $academicYear }}</div>
                    @endif
                    <div class="cover-band band-register">تۆماری نەهاتنی خوێندکاران</div>
                    <div class="cover-band band-time">کاتژمێر &nbsp; {{ $group['time_display'] }}</div>
                </div>
            </div>
            @php $pageIndex++; @endphp

            <!-- Daily Sheets for time slot {{ $group['time'] }} -->
            @foreach($group['days'] as $day)
                @php
                    $dayRows = $day['rows'] ?? [];
                    $rowCount = max(1, count($dayRows));
                    // Estimate comfortable row height in mm to fill the A4 sheet nicely
                    $tableAreaMm = 212;
                    $rowHeightMm = max(14, min(34, (int) floor($tableAreaMm / $rowCount)));
                @endphp
                <div class="sheet page-break">
                    <div class="daily-header">
                        <div class="dh-institute">{{ $cleanInstitute }}</div>
                        <div class="dh-register">تۆماری نەهاتنی خوێندکاران</div>
                        <div class="dh-title">
                            {{ $cleanTitle }}@if($academicYear !== '') ({{ $academicYear }})@endif
                        </div>
                        <div class="dh-date-time">
                            <div>ڕۆژ : {{ $day['day_name'] }} &nbsp;&nbsp;-&nbsp;&nbsp; بەروار : {{ $day['formatted_date'] }}</div>
                            <div class="dh-time-line">کاتژمێر ({{ $group['time_display'] }})</div>
                        </div>
                    </div>

                    <table class="prac-log-table" dir="rtl">
                        <thead>
                            <tr>
                                <th style="width: 12%;">تاقیگەکان</th>
                                <th style="width: 20%;">تاقیکردنەوە</th>
                                <th style="width: 14%;">قۆناغ و<br>گروپ</th>
                                <th style="width: 16%;">م.چاودێر</th>
                                <th style="width: 24%;">خوێندکاری نەهاتوو</th>
                                <th style="width: 14%;">واژۆی وەرگر</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dayRows as $r)
                                <tr style="height: {{ $rowHeightMm }}mm;">
                                    <td class="col-lab">{{ $r['lab_display'] }}</td>
                                    <td class="col-subject">{{ $r['subject'] }}</td>
                                    <td class="col-stage">
                                        @foreach($r['stage_group_lines'] as $sLine)
                                            <div>{{ $sLine }}</div>
                                        @endforeach
                                    </td>
                                    <td class="col-proctor">{{ $r['proctor_name'] ?: '' }}</td>
                                    <td class="col-absent">
                                        @if(!empty($r['absent_students']))
                                            <div style="font-size: 10.5pt; line-height: 1.4; text-align: right; padding: 2px 4px;">
                                                @foreach($r['absent_students'] as $st)
                                                    <div>
                                                        {{ $st['name'] }}@if(($st['status'] ?? '') === 'excused') <span style="color: #92400e;">(مۆڵەت)</span>@endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            &nbsp;
                                        @endif
                                    </td>
                                    <td class="col-sign">&nbsp;</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @php $pageIndex++; @endphp
            @endforeach
        @empty
            <div class="empty-state">
                هیچ تاقیکردنەوەیەکی پراکتیکی نەدۆزرایەوە بۆ دروستکردنی تۆماری نەهاتنی خوێندکاران.
            </div>
        @endforelse
    </div>
</body>
</html>
