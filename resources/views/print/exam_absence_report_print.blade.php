<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>تۆماری نەهاتنی خوێندکاران - {{ $schedule->title }}</title>
    <style>
        @font-face {
            font-family: 'NRT';
            src: url("{{ asset('fonts/nrt.ttf') }}") format('truetype');
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }

        @page {
            size: A4 portrait;
            margin: 7mm 6mm;
        }

        * {
            box-sizing: border-box;
            font-family: 'NRT', 'Tahoma', sans-serif !important;
        }

        html, body {
            font-family: 'NRT', 'Tahoma', sans-serif !important;
            direction: rtl;
            color: #111827;
            background: #ffffff;
            margin: 0;
            padding: 0;
            font-size: 11pt;
            line-height: 1.3;
        }

        .page-wrapper {
            width: 100%;
            max-width: 210mm;
            margin: 0 auto;
            padding: 8px 10px;
        }

        .log-page {
            margin-bottom: 28px;
            padding-bottom: 18px;
            border-bottom: 2px dashed #cbd5e1;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .log-page:last-of-type {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .log-page-break {
            page-break-before: always;
            break-before: page;
        }

        .log-page:first-of-type {
            page-break-before: auto;
            break-before: auto;
        }

        table.header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            border-bottom: 2pt solid #1e3a5f;
        }

        table.header-table td {
            border: none;
            vertical-align: middle;
            padding: 3px 6px;
        }

        .doc-header-center {
            text-align: center;
        }

        .doc-header-center h1 {
            margin: 0;
            font-size: 16pt;
            font-weight: bold;
            color: #1e3a5f;
        }

        .doc-header-center h2 {
            margin: 2px 0;
            font-size: 12.5pt;
            font-weight: bold;
            color: #0f172a;
        }

        .doc-header-center h3 {
            margin: 1px 0 3px 0;
            font-size: 11pt;
            font-weight: bold;
            color: #475569;
        }

        .date-bar {
            width: 100%;
            background-color: #f1f5f9;
            border: 1pt solid #1e3a5f;
            border-bottom: none;
            padding: 5px 12px;
            font-size: 12pt;
            font-weight: bold;
            color: #1e3a5f;
            text-align: center;
        }

        .table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table.log-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1.5pt solid #1e3a5f;
        }

        table.log-table th,
        table.log-table td {
            border: 0.75pt solid #374151;
            text-align: center;
            vertical-align: middle;
            padding: 4px 3px;
            word-wrap: break-word;
        }

        table.log-table thead th {
            background-color: #1e3a5f;
            color: #ffffff;
            font-weight: bold;
            font-size: 10.5pt;
            padding: 7px 3px;
            line-height: 1.25;
        }

        table.log-table tbody {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        table.log-table tbody tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        table.log-table tbody tr.sector-even td {
            background-color: #f8fafc;
        }

        table.log-table tbody tr.sector-even td.col-sector {
            background-color: #f1f5f9;
        }

        table.log-table tbody tr.sub-row-not-last td.sub-cell {
            border-bottom: 0.5pt dashed #94a3b8;
        }

        table.log-table tbody tr.sub-row-mid td.sub-cell {
            border-top: 0.5pt dashed #94a3b8;
        }

        td.col-sector {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 10.5pt;
            color: #1e3a5f;
        }

        td.col-subjects {
            font-size: 9.5pt;
            font-weight: bold;
            color: #111827;
            line-height: 1.22;
            padding: 2px 3px;
        }

        td.col-stages {
            font-size: 9.5pt;
            font-weight: bold;
            color: #1e3a5f;
            line-height: 1.22;
            padding: 2px 2px;
        }

        td.col-proctor {
            font-size: 10pt;
            font-weight: bold;
            color: #0f172a;
        }

        td.col-absent {
            padding: 3px 5px;
            text-align: right;
            font-size: 9.5pt;
            font-weight: bold;
            color: #111827;
            line-height: 1.3;
        }

        .absent-student-item {
            display: inline-block;
            margin-left: 6px;
        }

        .absent-excused-tag {
            font-size: 8pt;
            font-weight: bold;
            color: #92400e;
            background: #fef3c7;
            border: 0.5pt solid #f59e0b;
            border-radius: 4px;
            padding: 0 4px;
            margin-right: 2px;
        }

        .print-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
            text-align: center;
            margin-bottom: 12px;
            padding: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .btn-print {
            background: #1e3a5f;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
        }

        .btn-close {
            background: #e2e8f0;
            color: #1e293b;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
        }

        @media screen and (max-width: 640px) {
            .page-wrapper {
                padding: 6px;
            }
            .btn-print, .btn-close {
                flex: 1;
                min-width: 120px;
            }
            .doc-header-center h1 {
                font-size: 13.5pt;
            }
            .doc-header-center h2 {
                font-size: 10.5pt;
            }
            .doc-header-center h3 {
                font-size: 9.5pt;
            }
            .date-bar {
                font-size: 10.5pt;
                padding: 5px 8px;
            }
            table.log-table {
                min-width: 640px;
            }
        }

        @media print {
            html, body {
                margin: 0 !important;
                padding: 0 !important;
            }
            .print-actions {
                display: none !important;
            }
            .page-wrapper {
                padding: 0 !important;
                max-width: 100%;
            }
            .table-scroll {
                overflow: visible !important;
            }
            table.log-table {
                min-width: 0 !important;
                width: 100% !important;
            }
            .log-page {
                margin-bottom: 0 !important;
                padding-bottom: 0 !important;
                border-bottom: none !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .log-page-break {
                page-break-before: always !important;
                break-before: page !important;
            }
            .log-page:first-of-type {
                page-break-before: auto !important;
                break-before: auto !important;
            }
            table.log-table thead th,
            td.col-sector,
            .date-bar,
            .absent-excused-tag {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="print-actions">
            <button type="button" class="btn-print" onclick="triggerFitPrint()">پرێنتکردنی تۆماری نەهاتنی خوێندکاران (A4 درێژی) — {{ count($pages) }} پەڕە</button>
            <button type="button" class="btn-close" onclick="window.close()">داخستن</button>
        </div>

        @forelse($pages as $pIdx => $page)
        @php
            $sectorRows = $page['rows'] ?? [];
            $secCount = max(1, count($sectorRows));
            $rowHeightMm = max(12, min(25, (int) floor(222 / $secCount)));
            $subjectLines = !empty($page['subject_lines']) ? $page['subject_lines'] : [['subject' => '—', 'stage' => '—']];
            $pageInstitute = $page['institute_name'] ?? $schedule->institute_name ?: 'پەیمانگەی ڕانیەی ناحکومی';
            $pageTitle = $page['schedule_title'] ?? $schedule->title;
        @endphp
        <div class="log-page @if($pIdx > 0) log-page-break @endif">
            <table class="header-table" dir="rtl">
                <tr>
                    <td style="width: 64px; text-align: right;">
                        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" style="width: 56px; height: 56px; object-fit: contain;" />
                    </td>
                    <td class="doc-header-center">
                        <h1>{{ $pageInstitute }}</h1>
                        <h2>
                            تۆماری نەهاتنی خوێندکاران
                            @if(!empty($page['stages_summary']))
                                قۆناغی ({{ $page['stages_summary'] }})
                            @endif
                            @if(!empty($page['time']))
                                – کاتژمێر ( {{ $page['time'] }} )
                            @endif
                        </h2>
                        <h3>{{ $pageTitle }}</h3>
                    </td>
                    <td style="width: 64px;">&nbsp;</td>
                </tr>
            </table>

            <div class="date-bar" @if(!empty($page['header_bg'])) style="background-color: {{ $page['header_bg'] }}; color: {{ $page['header_text'] ?? '#111827' }};" @endif>
                ڕۆژ و بەروار/ &nbsp; {{ $page['day_name'] }} &nbsp;-&nbsp; ({{ $page['formatted_date_compact'] ?? $page['formatted_date'] }})
            </div>

            <div class="table-scroll">
                <table class="log-table" dir="rtl" border="1" cellspacing="0" cellpadding="3">
                    <thead>
                        <tr>
                            <th style="width: 11%;">کەرتەکان</th>
                            <th style="width: 25%;">تاقیکردنەوە</th>
                            <th style="width: 11%;">قۆناغ</th>
                            <th style="width: 14%;">م. چاودێر</th>
                            <th style="width: 29%;">خوێندکاری نەهاتوو</th>
                            <th style="width: 10%;">واژۆی وەرگر</th>
                        </tr>
                    </thead>
                    @foreach($sectorRows as $sIdx => $sRow)
                    @php
                        $rowSubjectLines = !empty($sRow['subject_lines']) ? $sRow['subject_lines'] : $subjectLines;
                        $rowSubCount = max(1, count($rowSubjectLines));
                        $rowSubHeightMm = max(4.5, round($rowHeightMm / $rowSubCount, 1));
                        $rowSubFontPt = $rowSubCount <= 2 ? 9.5 : ($rowSubCount <= 4 ? 8.5 : 7.5);
                    @endphp
                    <tbody>
                        @foreach($rowSubjectLines as $lIdx => $line)
                        @php
                            $rowClasses = [];
                            if ($sIdx % 2 === 1) $rowClasses[] = 'sector-even';
                            if ($lIdx > 0) $rowClasses[] = 'sub-row-mid';
                            if ($lIdx < $rowSubCount - 1) $rowClasses[] = 'sub-row-not-last';
                            $absentStudents = $line['absent_students'] ?? [];
                        @endphp
                        <tr class="{{ implode(' ', $rowClasses) }}" style="height: {{ $rowSubHeightMm }}mm;">
                            @if($lIdx === 0)
                            <td class="col-sector" rowspan="{{ $rowSubCount }}">{{ $sRow['sector_name'] }}</td>
                            @endif
                            <td class="col-subjects sub-cell" style="font-size: {{ $rowSubFontPt }}pt; height: {{ $rowSubHeightMm }}mm;">{{ $line['subject'] }}</td>
                            <td class="col-stages sub-cell" style="font-size: {{ $rowSubFontPt }}pt; height: {{ $rowSubHeightMm }}mm;">{{ $line['stage'] }}</td>
                            @if($lIdx === 0)
                            <td class="col-proctor" rowspan="{{ $rowSubCount }}">{{ $sRow['proctor_name'] ?: '—' }}</td>
                            @endif
                            <td class="col-absent sub-cell" style="font-size: {{ $rowSubFontPt }}pt; height: {{ $rowSubHeightMm }}mm;">
                                @if(!empty($absentStudents))
                                    @foreach($absentStudents as $stIdx => $st)
                                        <span class="absent-student-item">
                                            {{ $st['name'] }}
                                            @if(($st['status'] ?? '') === 'excused')
                                                <span class="absent-excused-tag">مۆڵەت</span>
                                            @endif
                                            @if(!$loop->last)
                                                ،
                                            @endif
                                        </span>
                                    @endforeach
                                @else
                                    &nbsp;
                                @endif
                            </td>
                            @if($lIdx === 0)
                            <td rowspan="{{ $rowSubCount }}">&nbsp;</td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                    @endforeach
                </table>
            </div>
        </div>
        @empty
            <p style="text-align: center; padding: 40px; font-weight: bold;">
                هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی تۆماری نەهاتنی خوێندکاران.
            </p>
        @endforelse
    </div>

    <div id="a4-portrait-probe" style="position: fixed; top: 0; left: 0; width: 1px; height: 280mm; visibility: hidden; pointer-events: none;"></div>
    <script>
        (function () {
            var probe = document.getElementById('a4-portrait-probe');

            function fitLogPages() {
                if (!probe) return;
                var maxHeight = probe.getBoundingClientRect().height || 1058;
                var pages = document.querySelectorAll('.log-page');
                pages.forEach(function (page) {
                    page.style.zoom = '1';
                    var h = page.scrollHeight;
                    if (h > maxHeight) {
                        var scale = Math.max(0.55, Math.min(1, (maxHeight / h) * 0.985));
                        page.style.zoom = String(scale);
                    }
                });
            }

            function resetZoom() {
                document.querySelectorAll('.log-page').forEach(function (page) {
                    page.style.zoom = '';
                });
            }

            window.triggerFitPrint = function () {
                fitLogPages();
                window.print();
            };

            window.addEventListener('beforeprint', fitLogPages);
            window.addEventListener('afterprint', resetZoom);
        })();
    </script>
</body>
</html>
