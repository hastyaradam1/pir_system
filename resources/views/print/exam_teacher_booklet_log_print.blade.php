<!DOCTYPE html>
<html lang="{{ $isWord ? 'AR-IQ' : 'ku' }}" dir="rtl" @if($isWord) xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40" @endif>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>تۆماری پێدان و وەرگرتنەوەی دەفتەر بەمامۆستای وانە - {{ $schedule->title }}</title>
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
            size: A4 landscape;
            margin: 7mm 8mm;
        }

        @page WordSection1 {
            size: 29.7cm 21.0cm;
            mso-page-orientation: landscape;
            margin: 0.5cm 0.6cm 0.5cm 0.6cm;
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
            font-size: {{ $isWord ? '10.5pt' : '11.5pt' }};
            line-height: {{ $isWord ? '1.15' : '1.35' }};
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
            mso-padding-alt: 1.5pt 2pt 1.5pt 2pt;
        }
        @endif

        .page-wrapper {
            width: 100%;
            max-width: {{ $isWord ? '100%' : '297mm' }};
            margin: 0 auto;
            padding: {{ $isWord ? '0' : '8px 12px' }};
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
            margin-bottom: 8px;
            border-bottom: 2pt solid #1e3a5f;
        }

        table.header-table td {
            border: none;
            vertical-align: middle;
            padding: 4px 6px;
        }

        .doc-header-center {
            text-align: center;
        }

        .doc-header-center h1 {
            margin: 0;
            font-size: 17pt;
            font-weight: bold;
            color: #1e3a5f;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        .doc-header-center h2 {
            margin: 2px 0;
            font-size: 12pt;
            font-weight: bold;
            color: #475569;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        .doc-header-center h3 {
            margin: 3px 0 4px 0;
            font-size: 14pt;
            font-weight: bold;
            color: #0f172a;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        table.teacher-log-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1.5pt solid #1e3a5f;
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }

        table.teacher-log-table th,
        table.teacher-log-table td {
            border: 0.75pt solid #374151;
            text-align: center;
            vertical-align: middle;
            padding: 5px 4px;
            word-wrap: break-word;
            font-family: {!! $fontStack !!};
            mso-ascii-font-family: {!! $fontPrimary !!};
            mso-hansi-font-family: {!! $fontPrimary !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        table.teacher-log-table thead th {
            background-color: #1e3a5f;
            color: #ffffff;
            font-weight: bold;
            font-size: 11pt;
            padding: 8px 4px;
            line-height: 1.3;
        }

        table.teacher-log-table tbody tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        table.teacher-log-table tbody tr.row-even td:not(.col-day):not(.col-stage-main) {
            background-color: #f8fafc;
        }

        td.col-day {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #1e3a5f;
            padding: 6px 4px;
        }

        .day-name {
            display: block;
            font-size: 13pt;
            font-weight: bold;
            color: #1e3a5f;
        }

        .day-date {
            display: block;
            font-size: 11.5pt;
            font-weight: bold;
            color: #334155;
            margin-top: 4px;
        }

        td.col-stage-main {
            background-color: #f8fafc;
            font-weight: bold;
            font-size: 11pt;
            color: #1e3a5f;
        }

        td.col-dept {
            background-color: #f8fafc;
            font-weight: bold;
            font-size: 10.5pt;
            color: #334155;
        }

        td.col-subject {
            font-size: 11.5pt;
            font-weight: bold;
            color: #111827;
        }

        td.col-teacher {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
        }

        td.col-empty-dash {
            color: #64748b;
            font-weight: bold;
            font-size: 11pt;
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
            table.teacher-log-table thead th,
            td.col-day,
            td.col-stage-main,
            td.col-dept {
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
            <button class="btn-print" onclick="triggerFitPrint()">پرێنتکردنی تۆماری مامۆستای وانە (A4) — {{ count($pages) }} پەڕە</button>
            <button class="btn-close" onclick="window.close()">داخستن</button>
        </div>
        @endif

        @php
            $coverYear = '';
            if (preg_match('/[٠-٩0-9]{4}\s*[-–—]\s*[٠-٩0-9]{4}/u', (string) $schedule->title, $ym)) {
                $coverYear = trim($ym[0]);
            }
        @endphp
        @if(!empty($pages))
            <div class="log-page log-cover-page" style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; width: 100%; min-height: 186mm; padding: 5mm 10mm; background-color: #ffffff; border: 2pt solid #1e3a5f; border-radius: 4px; outline: 1pt solid #94a3b8; outline-offset: -3mm;">
                <img src="{{ asset('images/logo/images.png') }}" alt="Logo" style="width: 280px; height: 280px; object-fit: contain; margin: 0 auto 8px auto;" />
                <div style="width: 72%; margin: 0 auto 3px auto; background-color: #d6e2f0; color: #1e3a5f; font-size: 14.5pt; padding: 4px 12px; border: 0.75pt solid #cbd5e1;">{{ $schedule->institute_name }}</div>
                <div style="width: 72%; margin: 0 auto 3px auto; background-color: #dff0d8; color: #3a6b2a; font-size: 14.5pt; padding: 4px 12px; border: 0.75pt solid #cbd5e1;">تاقیـکـردنــەوەی {{ $schedule->examTypeLabel() }} نیوەی وەرزی یەکەم</div>
                @if($coverYear !== '')
                <div style="width: 72%; margin: 0 auto 3px auto; background-color: #fff2cc; color: #7a5612; font-size: 14.5pt; padding: 4px 12px; border: 0.75pt solid #cbd5e1;">{{ $coverYear }}</div>
                @endif
                <div style="width: 72%; margin: 0 auto; background-color: #e5e7eb; color: #1e3a5f; font-size: 14.5pt; padding: 5px 12px; border: 0.75pt solid #cbd5e1;">پێدان و وەرگرتنەوەی دەفتەر بە مامۆستای بابەت</div>
            </div>
        @endif

        @forelse($pages as $pIdx => $page)
        @php
            $entries = $page['entries'] ?? [];
            $entryCount = max(1, count($entries));
            $rowHeightMm = $isWord
                ? max(10, min(18, (int) floor(118 / $entryCount)))
                : max(13, min(24, (int) floor(145 / $entryCount)));
            $fontPt = $isWord
                ? ($entryCount <= 8 ? 10.5 : ($entryCount <= 11 ? 9.5 : 8.5))
                : ($entryCount <= 8 ? 11.5 : ($entryCount <= 11 ? 10.5 : 9.5));
        @endphp
        @if($isWord)
            <p style="margin: 0; padding: 0; font-size: 1pt; line-height: 1pt;"><br clear="all" style="mso-special-character: line-break; page-break-before: always;" /></p>
        @endif
        <div class="log-page @if(!$isWord) log-page-break @endif">
            <table class="header-table" dir="rtl">
                <tr>
                    @if(!$isWord)
                    <td style="width: 68px; text-align: right;">
                        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" style="width: 58px; height: 58px; object-fit: contain;" />
                    </td>
                    @endif
                    <td class="doc-header-center">
                        <h1>{{ $schedule->institute_name }}</h1>
                        <h2>{{ $schedule->title }}</h2>
                        <h3>تۆماری پێدان و وەرگرتنەوەی دەفتەر بەمامۆستای وانە</h3>
                    </td>
                    @if(!$isWord)
                    <td style="width: 68px;">&nbsp;</td>
                    @endif
                </tr>
            </table>

            <table class="teacher-log-table" dir="rtl" border="1" cellspacing="0" cellpadding="{{ $isWord ? '0' : '4' }}">
                <thead>
                    <tr>
                        <th style="width: 11%;">ڕۆژ و بەروار</th>
                        <th colspan="2" style="width: 18%;">قۆناغ</th>
                        <th style="width: 19%;">ناوی تاقیکردنەوە</th>
                        <th style="width: 10%;">ژمارەی دەفتەری<br />پێدراو</th>
                        <th style="width: 13%;">ناوی مامۆستای<br />بابەت</th>
                        <th style="width: 10%;">ئیمزای مامۆستای<br />بابەت</th>
                        <th style="width: 10%;">ژمارەی دەفتەری<br />وەرگیراو</th>
                        <th style="width: 9%;">ئیمزای<br />وەرگر</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($entries as $eIdx => $entry)
                    <tr class="{{ $eIdx % 2 === 1 ? 'row-even' : '' }}" style="height: {{ $rowHeightMm }}mm;">
                        @if($eIdx === 0)
                        <td class="col-day" rowspan="{{ $entryCount }}">
                            <span class="day-name">{{ $page['day_name'] }}</span>
                            <span class="day-date">{{ $page['formatted_date'] }}</span>
                        </td>
                        @endif

                        @if($entry['is_grouped'])
                            @if($entry['is_group_start'])
                            <td class="col-stage-main" rowspan="{{ $entry['group_rowspan'] }}" style="width: 7%; font-size: {{ $fontPt }}pt;">
                                {{ $entry['stage_label'] }}
                            </td>
                            @endif
                            <td class="col-dept" style="width: 11%; height: {{ $rowHeightMm }}mm; font-size: {{ $fontPt - 0.5 }}pt;">
                                {{ $entry['dept_label'] }}
                            </td>
                        @else
                            <td class="col-stage-main" colspan="2" style="height: {{ $rowHeightMm }}mm; font-size: {{ $fontPt }}pt;">
                                {{ $entry['stage_label'] }}
                            </td>
                        @endif

                        @if($entry['has_exam'])
                            <td class="col-subject" style="height: {{ $rowHeightMm }}mm; font-size: {{ $fontPt }}pt;">{{ $entry['subject_name'] }}</td>
                            <td style="height: {{ $rowHeightMm }}mm;">&nbsp;</td>
                            <td class="col-teacher" style="height: {{ $rowHeightMm }}mm; font-size: {{ $fontPt }}pt;">{{ $entry['teacher_name'] ?: '—' }}</td>
                            <td style="height: {{ $rowHeightMm }}mm;">&nbsp;</td>
                            <td style="height: {{ $rowHeightMm }}mm;">&nbsp;</td>
                            <td style="height: {{ $rowHeightMm }}mm;">&nbsp;</td>
                        @else
                            <td class="col-empty-dash" style="height: {{ $rowHeightMm }}mm;">-</td>
                            <td class="col-empty-dash" style="height: {{ $rowHeightMm }}mm;">-</td>
                            <td class="col-empty-dash" style="height: {{ $rowHeightMm }}mm;">-</td>
                            <td class="col-empty-dash" style="height: {{ $rowHeightMm }}mm;">-</td>
                            <td class="col-empty-dash" style="height: {{ $rowHeightMm }}mm;">-</td>
                            <td class="col-empty-dash" style="height: {{ $rowHeightMm }}mm;">-</td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @empty
            <p style="text-align: center; padding: 40px; font-weight: bold;">
                هیچ ڕۆژێکی تاقیکردنەوە لە خشتەکەدا نییە بۆ دروستکردنی تۆمار.
            </p>
        @endforelse
    </div>

    @if(!$isWord)
    <div id="a4-landscape-probe" style="position: fixed; top: 0; left: 0; width: 1px; height: 192mm; visibility: hidden; pointer-events: none;"></div>
    <script>
        (function () {
            var probe = document.getElementById('a4-landscape-probe');

            function fitLogPages() {
                if (!probe) return;
                var maxHeight = probe.getBoundingClientRect().height || 725;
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
