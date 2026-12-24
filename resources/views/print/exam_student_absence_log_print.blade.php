<!DOCTYPE html>
<html lang="{{ $isWord ? 'AR-IQ' : 'ku' }}" dir="rtl" @if($isWord) xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40" @endif>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>تۆماری نەهاتنی خوێندکاران - {{ $schedule->title }}</title>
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
            font-size: 12.5pt;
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
            padding: 2px 4px;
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
            <button class="btn-print" onclick="triggerFitPrint()">پرێنتکردنی تۆماری نەهاتنی خوێندکاران (A4 درێژی) — {{ count($pages) }} پەڕە</button>
            <button class="btn-close" onclick="window.close()">داخستن</button>
        </div>
        @endif

        @php
            $absenceCoverYear = '';
            if (preg_match('/[٠-٩0-9]{4}\s*[-–—]\s*[٠-٩0-9]{4}/u', (string) $schedule->title, $aym)) {
                $absenceCoverYear = trim($aym[0]);
            }
            $firstAbsencePage = $pages[0] ?? null;
            foreach ($pages as $p) {
                if (!empty($p['time']) && ((int) ($p['slot_index'] ?? 0)) % 2 === 1) {
                    $firstAbsencePage = $p;
                    break;
                }
            }
            $absIsSecondSlot = ((int) ($firstAbsencePage['slot_index'] ?? 0)) % 2 === 1;
            $absStageBg = $absIsSecondSlot ? '#1e3a5f' : '#335224';
            $absTimeBg = $absIsSecondSlot ? '#c9dcbe' : '#cee5c1';
        @endphp
        @if($firstAbsencePage)
            <div class="log-page log-cover-page" style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; width: 100%; min-height: 274mm; padding: 6mm 10mm; background-color: #ffffff; border: 2pt solid #1e3a5f; border-radius: 4px; outline: 1pt solid #94a3b8; outline-offset: -4mm;">
                <img src="{{ asset('images/logo/images.png') }}" alt="Logo" style="width: 310px; height: 310px; object-fit: contain; margin: 0 auto 14px auto;" />
                <div style="width: 84%; margin: 0 auto 4px auto; background-color: #d6e2f0; color: #1e3a5f; font-size: 16.5pt; padding: 6px 12px; border: 0.75pt solid #cbd5e1;">{{ $schedule->institute_name }}</div>
                <div style="width: 84%; margin: 0 auto 4px auto; background-color: #dff0d8; color: #3a6b2a; font-size: 16.5pt; padding: 6px 12px; border: 0.75pt solid #cbd5e1;">تاقیـکـردنــەوەی {{ $schedule->examTypeLabel() }} نیوەی وەرزی یەکەم</div>
                @if($absenceCoverYear !== '')
                <div style="width: 84%; margin: 0 auto 4px auto; background-color: #fff2cc; color: #7a5612; font-size: 16.5pt; padding: 6px 12px; border: 0.75pt solid #cbd5e1;">{{ $absenceCoverYear }}</div>
                @endif
                <div style="width: 84%; margin: 0 auto 4px auto; background-color: #d8dee6; color: #374151; font-size: 16pt; padding: 6px 12px; border: 0.75pt solid #cbd5e1;">تۆماری نەهاتنی خوێندکاران</div>
                @if(!empty($firstAbsencePage['stages_summary']))
                <div style="width: 84%; margin: 0 auto 4px auto; background-color: {{ $absStageBg }}; color: #ffffff; font-size: 17pt; padding: 7px 12px; border: 0.75pt solid #cbd5e1;">قۆناغی ({{ $firstAbsencePage['stages_summary'] }})</div>
                @endif
                @if(!empty($firstAbsencePage['time']))
                <div style="width: 84%; margin: 0 auto; background-color: {{ $absTimeBg }}; color: #0f172a; font-size: 17pt; padding: 7px 12px; border: 0.75pt solid #cbd5e1;">کاتژمێر &nbsp;&nbsp; {{ $firstAbsencePage['time'] }}</div>
                @endif
            </div>
        @endif

        @forelse($pages as $pIdx => $page)
        @php
            $sectorRows = $page['rows'] ?? [];
            $secCount = max(1, count($sectorRows));
            $rowHeightMm = $isWord
                ? max(10, min(18, (int) floor(182 / $secCount)))
                : max(12, min(25, (int) floor(222 / $secCount)));
            $subjectLines = !empty($page['subject_lines']) ? $page['subject_lines'] : [['subject' => '—', 'stage' => '—']];
        @endphp
        @if($isWord)
            <p style="margin: 0; padding: 0; font-size: 1pt; line-height: 1pt;"><br clear="all" style="mso-special-character: line-break; page-break-before: always;" /></p>
        @endif
        <div class="log-page @if(!$isWord) log-page-break @endif">
            <table class="header-table" dir="rtl">
                <tr>
                    @if(!$isWord)
                    <td style="width: 64px; text-align: right;">
                        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" style="width: 56px; height: 56px; object-fit: contain;" />
                    </td>
                    @endif
                    <td class="doc-header-center">
                        <h1>{{ $schedule->institute_name }}</h1>
                        <h2>
                            تۆماری نەهاتنی خوێندکاران
                            @if(!empty($page['stages_summary']))
                                قۆناغی ({{ $page['stages_summary'] }})
                            @endif
                            @if(!empty($page['time']))
                                – کاتژمێر ( {{ $page['time'] }} )
                            @endif
                        </h2>
                        <h3>{{ $schedule->title }}</h3>
                    </td>
                    @if(!$isWord)
                    <td style="width: 64px;">&nbsp;</td>
                    @endif
                </tr>
            </table>

            <div class="date-bar" @if(!empty($page['header_bg'])) style="background-color: {{ $page['header_bg'] }}; color: {{ $page['header_text'] ?? '#111827' }};" @endif>
                ڕۆژ و بەروار/ &nbsp; {{ $page['day_name'] }} &nbsp;-&nbsp; ({{ $page['formatted_date_compact'] ?? $page['formatted_date'] }})
            </div>

            <table class="log-table" dir="rtl" border="1" cellspacing="0" cellpadding="{{ $isWord ? '0' : '3' }}">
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
                        <td class="col-absent sub-cell" style="height: {{ $rowSubHeightMm }}mm;">&nbsp;</td>
                        @if($lIdx === 0)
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
                هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی تۆماری نەهاتنی خوێندکاران.
            </p>
        @endforelse
    </div>

    @if(!$isWord)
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
    @endif
</body>
</html>
