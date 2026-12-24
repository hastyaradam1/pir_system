<!DOCTYPE html>
<html lang="{{ $isWord ? 'AR-IQ' : 'ku' }}" dir="rtl" @if($isWord) xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40" @endif>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>تۆماری پێدان و وەرگرتنەوەی دەفتەر - {{ $schedule->title }}</title>
    @if($isWord)
    <!--[if gte mso 9]>
    <xml>
        <w:WordDocument>
            <w:View>Print</w:View>
            <w:Zoom>100</w:Zoom>
            <w:DoNotOptimizeForBrowser/>
        </w:WordDocument>
    </xml>
    <![endif]-->
    @endif
    <style>
        @if(!$isWord)
        @font-face {
            font-family: 'NRT';
            src: url("{{ asset('fonts/nrt-webfont.woff2') }}") format('woff2'),
                 url("{{ asset('fonts/nrt-webfont.woff') }}") format('woff'),
                 url("{{ asset('fonts/nrt.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        @endif

        @page {
            size: A4 portrait;
            margin: 7mm 6mm;
        }

        @page WordSection1 {
            size: 21.0cm 29.7cm;
            mso-page-orientation: portrait;
            margin: 0.5cm 0.5cm 0.5cm 0.5cm;
            mso-header-margin: 0.2cm;
            mso-footer-margin: 0.2cm;
            mso-paper-source: 0;
        }

        div.WordSection1 {
            page: WordSection1;
        }

        @php
            $fontPrimary = $isWord ? "'NRT Reg'" : "'NRT'";
            $fontStack = $isWord ? "'NRT Reg', 'NRT', 'Tahoma', sans-serif" : "'NRT', 'NRT Reg', 'Tahoma', sans-serif";
        @endphp

        * {
            box-sizing: border-box;
            font-family: {!! $fontStack !!};
            mso-ascii-font-family: {!! $fontPrimary !!};
            mso-hansi-font-family: {!! $fontPrimary !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        html, body {
            font-family: {!! $fontStack !!};
            mso-ascii-font-family: {!! $fontPrimary !!};
            mso-hansi-font-family: {!! $fontPrimary !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
            direction: rtl;
            color: #111827;
            background: #ffffff;
            margin: 0;
            padding: 0;
            font-size: {{ $isWord ? '10pt' : '11pt' }};
            line-height: {{ $isWord ? '1.12' : '1.3' }};
        }

        @if($isWord)
        p.MsoNormal, li.MsoNormal, div.MsoNormal,
        body, div, p, span, td, th, h1, h2, h3, strong {
            font-family: 'NRT Reg', 'NRT', 'Tahoma', sans-serif !important;
            mso-ascii-font-family: 'NRT Reg' !important;
            mso-hansi-font-family: 'NRT Reg' !important;
            mso-bidi-font-family: 'NRT Reg' !important;
            mso-fareast-font-family: 'NRT Reg' !important;
            margin-top: 0pt;
            margin-bottom: 0pt;
            mso-para-margin-top: 0pt;
            mso-para-margin-bottom: 0pt;
        }
        table {
            mso-table-layout-alt: fixed;
            mso-padding-alt: 1pt 2pt 1pt 2pt;
        }
        @endif

        .page-wrapper {
            width: 100%;
            max-width: {{ $isWord ? '100%' : '210mm' }};
            margin: 0 auto;
            padding: {{ $isWord ? '0' : '8px 10px' }};
        }

        .log-page {
            margin-bottom: {{ $isWord ? '0' : '28px' }};
            padding-bottom: {{ $isWord ? '0' : '18px' }};
            border-bottom: {{ $isWord ? 'none' : '2px dashed #cbd5e1' }};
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
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        .doc-header-center h2 {
            margin: 2px 0;
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        .doc-header-center h3 {
            margin: 1px 0 3px 0;
            font-size: 11pt;
            font-weight: bold;
            color: #475569;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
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

        table.log-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1.5pt solid #1e3a5f;
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }

        table.log-table th,
        table.log-table td {
            border: 0.75pt solid #374151;
            text-align: center;
            vertical-align: middle;
            padding: 4px 3px;
            word-wrap: break-word;
            font-family: {!! $fontStack !!};
            mso-ascii-font-family: {!! $fontPrimary !!};
            mso-hansi-font-family: {!! $fontPrimary !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        table.log-table thead th {
            background-color: #1e3a5f;
            color: #ffffff;
            font-weight: bold;
            font-size: 9.5pt;
            padding: 6px 2px;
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
            font-size: 10pt;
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

        td.col-count {
            padding: 2px 2px;
            font-weight: bold;
            color: #0f172a;
        }

        td.col-proctor {
            font-size: 10pt;
            font-weight: bold;
            color: #0f172a;
        }

        .print-actions {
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
            font-family: 'NRT', sans-serif;
            font-size: 13px;
            font-weight: bold;
            margin: 0 4px;
        }

        .btn-close {
            background: #e2e8f0;
            color: #1e293b;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-family: 'NRT', sans-serif;
            font-size: 13px;
            font-weight: bold;
            margin: 0 4px;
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
            .log-page {
                margin-bottom: 0 !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .log-page:not(.log-cover-page) {
                padding-bottom: 0 !important;
                border-bottom: none !important;
            }
            .log-cover-page {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .log-page-break {
                page-break-before: always !important;
                break-before: page !important;
            }
            table.log-table thead th,
            td.col-sector,
            .date-bar {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    <div class="WordSection1 page-wrapper">
        @if(!$isWord)
        <div class="print-actions">
            <button class="btn-print" onclick="triggerFitPrint()">پرێنتکردنی تۆماری دەفتەر (A4 درێژی) — {{ count($pages) }} پەڕە</button>
            <button class="btn-close" onclick="window.close()">داخستن</button>
        </div>
        @endif

        @php $seenPrintSlots = []; @endphp
        @forelse($pages as $pIdx => $page)
        @php
            $sectorRows = $page['rows'] ?? [];
            $secCount = max(1, count($sectorRows));
            $rowHeightMm = $isWord
                ? max(10, min(18, (int) floor(182 / $secCount)))
                : max(12, min(25, (int) floor(222 / $secCount)));
            $subjectLines = !empty($page['subject_lines']) ? $page['subject_lines'] : [['subject' => '—', 'stage' => '—']];
            $subjectLinesCount = max(1, count($subjectLines));
            $subRowHeightMm = max(4, round($rowHeightMm / $subjectLinesCount, 1));
            $subFontPt = $subjectLinesCount <= 2 ? 9.5 : ($subjectLinesCount <= 4 ? 8.5 : 7.5);

            $printSlotKey = (string) ($page['slot_id'] ?? ($page['slot_index'] ?? $pIdx));
            $isFirstOfPrintSlot = !isset($seenPrintSlots[$printSlotKey]);
            if ($isFirstOfPrintSlot) {
                $seenPrintSlots[$printSlotKey] = true;
            }

            $coverGrades = [];
            $seenCoverGrades = [];
            $examRow = $page['exam_row'] ?? null;
            if ($examRow && !empty($examRow['cells'])) {
                foreach ($page['grade_ids'] ?? [] as $gId) {
                    if (empty($examRow['cells'][(string) $gId]['subjects'])) {
                        continue;
                    }
                    $col = $columnsByGrade[(int) $gId] ?? null;
                    if (!$col) continue;
                    $t = trim((string) (($col['stage_title'] ?? '') . ' ' . ($col['class_name'] ?? '')));
                    $r = str_contains($t, 'یەکەم') || preg_match('/\b1\b|١/u', $t) ? 1
                        : (str_contains($t, 'دووەم') || preg_match('/\b2\b|٢/u', $t) ? 2
                        : (str_contains($t, 'سێیەم') || preg_match('/\b3\b|٣/u', $t) ? 3
                        : (str_contains($t, 'چوارەم') || preg_match('/\b4\b|٤/u', $t) ? 4
                        : (str_contains($t, 'پێنجەم') || preg_match('/\b5\b|٥/u', $t) ? 5 : 0))));
                    $wMap = [1 => 'یەکەم', 2 => 'دووەم', 3 => 'سێیەم', 4 => 'چوارەم', 5 => 'پێنجەم'];
                    $lbl = $r > 0 ? $wMap[$r] : trim((string) preg_replace('/^قۆناغی\s+/u', '', $t));
                    $tl = mb_strtolower($t);
                    if (str_contains($tl, 'پڕۆگرام') || str_contains($tl, 'پرۆگرام') || str_contains($tl, 'بەرنامەسازی') || str_contains($tl, 'program') || str_contains($tl, 'software')) {
                        $lbl .= 'ی پڕۆگرام';
                    } elseif (str_contains($tl, 'نێتۆرک') || str_contains($tl, 'نێتوۆرک') || str_contains($tl, 'نیتۆرک') || str_contains($tl, 'نێتۆڕک') || str_contains($tl, 'network')) {
                        $lbl .= 'ی نێتۆرک';
                    } elseif (str_contains($tl, 'وێب') || str_contains($tl, 'ویب') || preg_match('/\bweb\b/u', $tl)) {
                        $lbl .= 'ی وێب';
                    }
                    $dept = trim((string) ($col['department_label'] ?? ''));
                    if ($dept !== '' && !in_array($dept, ['کۆمپیوتەر', 'زانستی کۆمپیوتەر', 'ئاسایشی سایبەری', 'سایبەر', 'زیرەکی دەستکرد', 'ژیری دەستکرد', 'ژمێریاری و کارگێڕی', 'کارگێڕی'], true)) {
                        $cleanDept = trim((string) preg_replace('/\s*[-–]\s*(بەیانی|ئێوارە)\s*$/u', '', $dept));
                        if ($cleanDept !== '') $lbl .= ' - ' . $cleanDept;
                    }
                    if (str_contains(mb_strtolower($dept . ' ' . $t), 'بەیانی')) {
                        $lbl .= ' / بەیانی';
                    }
                    if ($lbl !== '' && !isset($seenCoverGrades[$lbl])) {
                        $seenCoverGrades[$lbl] = true;
                        $coverGrades[] = $lbl;
                    }
                }
            }
            $hasCover = !empty($coverGrades);
            $coverYear = '';
            if (preg_match('/[٠-٩0-9]{4}\s*[-–—]\s*[٠-٩0-9]{4}/u', (string) $schedule->title, $ym)) {
                $coverYear = trim($ym[0]);
            }
        @endphp
        @if($hasCover && $isFirstOfPrintSlot)
            @php
                $coverJoined = count($coverGrades) === 1
                    ? $coverGrades[0]
                    : (count($coverGrades) === 2
                        ? ($coverGrades[0] . ' و ' . $coverGrades[1])
                        : (implode('، ', array_slice($coverGrades, 0, -1)) . ' و ' . end($coverGrades)));
                $isSecondSlot = ((int) ($page['slot_index'] ?? 0)) % 2 === 1;
                $stageBg = $isSecondSlot ? '#1e4b7a' : '#335224';
                $timeBg = $isSecondSlot ? '#d6e2f0' : '#cee5c1';
            @endphp
            @if($isWord && !$loop->first)
                <p style="margin: 0; padding: 0; font-size: 1pt; line-height: 1pt;"><br clear="all" style="mso-special-character: line-break; page-break-before: always;" /></p>
            @endif
            <div class="log-page log-cover-page @if(!$isWord && !$loop->first) log-page-break @endif" style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; width: 100%; min-height: 274mm; padding: 6mm 10mm; background-color: #ffffff; border: 2pt solid #1e3a5f; border-radius: 4px; outline: 1pt solid #94a3b8; outline-offset: -4mm;">
                <img src="{{ asset('images/logo/images.png') }}" alt="Logo" style="width: 310px; height: 310px; object-fit: contain; margin: 0 auto 14px auto;" />
                <div style="width: 84%; margin: 0 auto 4px auto; background-color: #d6e2f0; color: #1e3a5f; font-size: 16.5pt; padding: 6px 12px; border: 0.75pt solid #cbd5e1;">{{ $schedule->institute_name }}</div>
                <div style="width: 84%; margin: 0 auto 4px auto; background-color: #dff0d8; color: #3a6b2a; font-size: 16.5pt; padding: 6px 12px; border: 0.75pt solid #cbd5e1;">تاقیکردنەوەی {{ $schedule->examTypeLabel() }} نیوەی وەرزی یەکەم</div>
                @if($coverYear !== '')
                <div style="width: 84%; margin: 0 auto 4px auto; background-color: #fff2cc; color: #7a5612; font-size: 16.5pt; padding: 6px 12px; border: 0.75pt solid #cbd5e1;">{{ $coverYear }}</div>
                @endif
                <div style="width: 84%; margin: 0 auto 4px auto; background-color: #e5e7eb; color: #374151; font-size: 16pt; padding: 6px 12px; border: 0.75pt solid #cbd5e1;">پێدان و وەرگرتنەوەی دەفتەر بە مامۆستای چاودێر</div>
                <div style="width: 84%; margin: 0 auto 4px auto; background-color: {{ $stageBg }}; color: #ffffff; font-size: 17pt; padding: 7px 12px; border: 0.75pt solid #cbd5e1;">قۆناغی ({{ $coverJoined }})</div>
                @if(!empty($page['time']))
                <div style="width: 84%; margin: 0 auto; background-color: {{ $timeBg }}; color: #0f172a; font-size: 17pt; padding: 7px 12px; border: 0.75pt solid #cbd5e1;">کاتژمێر &nbsp;&nbsp; {{ $page['time'] }}</div>
                @endif
            </div>
        @endif
        @if($isWord && (!$loop->first || ($hasCover && $isFirstOfPrintSlot)))
            <p style="margin: 0; padding: 0; font-size: 1pt; line-height: 1pt;"><br clear="all" style="mso-special-character: line-break; page-break-before: always;" /></p>
        @endif
        <div class="log-page @if(!$isWord && (!$loop->first || ($hasCover && $isFirstOfPrintSlot))) log-page-break @endif">
            <table class="header-table" dir="rtl">
                <tr>
                    @if(!$isWord)
                    <td style="width: 64px; text-align: right;">
                        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" style="width: 56px; height: 56px; object-fit: contain;" />
                    </td>
                    @endif
                    <td class="doc-header-center">
                        <h1>{{ $schedule->institute_name }}</h1>
                        <h2>تۆماری پێدان و وەرگرتنەوەی دەفتەر لە م.چاودێر – کاتژمێر ( {{ $page['time'] }} )</h2>
                        <h3>{{ $schedule->title }}</h3>
                    </td>
                    @if(!$isWord)
                    <td style="width: 64px;">&nbsp;</td>
                    @endif
                </tr>
            </table>

            <div class="date-bar" @if(!empty($page['header_bg'])) style="background-color: {{ $page['header_bg'] }}; color: {{ $page['header_text'] ?? '#111827' }};" @endif>
                ڕۆژ و بەروار/ &nbsp; {{ $page['day_name'] }} &nbsp;-&nbsp; {{ $page['formatted_date'] }}
            </div>

            <table class="log-table" dir="rtl" border="1" cellspacing="0" cellpadding="{{ $isWord ? '0' : '3' }}">
                <thead>
                    <tr>
                        <th style="width: 9%;">کەرتەکان</th>
                        <th style="width: 24%;">بابەت</th>
                        <th style="width: 10%;">قۆناغ</th>
                        <th style="width: 12%;">م.چاودێر</th>
                        <th style="width: 9%;">ژ.دەفتەری<br />پێدراو</th>
                        <th style="width: 9%;">واژۆی<br />م.چاودێر</th>
                        <th style="width: 9%;">ژ.دەفتەری<br />وەرگیراو</th>
                        <th style="width: 9%;">واژۆی<br />م.وەرگر</th>
                        <th style="width: 9%;">ژ.خوێندکاری<br />نەهاتو</th>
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
                        <td class="col-count sub-cell" style="font-size: {{ $rowSubFontPt }}pt; height: {{ $rowSubHeightMm }}mm;">{{ ($line['booklet_count_display'] ?? '') !== '' ? $line['booklet_count_display'] : '—' }}</td>
                        @if($lIdx === 0)
                        <td rowspan="{{ $rowSubCount }}">&nbsp;</td>
                        @endif
                        <td class="col-count sub-cell" style="height: {{ $rowSubHeightMm }}mm;">&nbsp;</td>
                        @if($lIdx === 0)
                        <td rowspan="{{ $rowSubCount }}">&nbsp;</td>
                        <td rowspan="{{ $rowSubCount }}">&nbsp;</td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
                @endforeach
            </table>
        </div>
        @empty
            <p style="text-align: center; padding: 40px; font-weight: bold;">
                هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی تۆماری دەفتەر.
            </p>
        @endforelse
    </div>

    @if(!$isWord)
    <div id="a4-height-probe" style="position: fixed; top: 0; left: 0; width: 1px; height: 280mm; visibility: hidden; pointer-events: none;"></div>
    <script>
        (function () {
            var probe = document.getElementById('a4-height-probe');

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
    @endif
</body>
</html>
