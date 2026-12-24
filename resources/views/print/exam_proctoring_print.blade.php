<!DOCTYPE html>
<html lang="{{ $isWord ? 'AR-IQ' : 'ku' }}" dir="rtl" @if($isWord) xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40" @endif>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>خشتەی چاودێری مامۆستایان - {{ $schedule->title }}</title>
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
            size: A3 landscape;
            margin: 6mm 7mm;
        }

        @page WordSection1 {
            size: 42.0cm 29.7cm;
            mso-page-orientation: landscape;
            margin: 0.45cm 0.55cm 0.45cm 0.55cm;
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
            font-size: {{ $isWord ? '12pt' : '14pt' }};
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
            margin: 0 auto;
            padding: {{ $isWord ? '0' : '8px 12px' }};
        }

        .slot-page {
            margin-bottom: {{ $isWord ? '0' : '24px' }};
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .slot-page-break {
            page-break-before: always;
            break-before: page;
        }

        .slot-page:last-of-type {
            margin-bottom: 0;
        }

        table.header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border-bottom: 2.5pt solid #1e3a5f;
        }

        table.header-table td {
            border: none;
            vertical-align: middle;
            padding: 6px 8px;
        }

        .doc-header-center {
            text-align: center;
        }

        .doc-header-center h1 {
            margin: 0;
            font-size: 24pt;
            font-weight: bold;
            color: #1e3a5f;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        .doc-header-center h2 {
            margin: 4px 0 6px 0;
            font-size: 17pt;
            font-weight: bold;
            color: #1e293b;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        table.proctor-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 8px;
            border: 2pt solid #1e3a5f;
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }

        table.proctor-table th,
        table.proctor-table td {
            border: 1pt solid #374151;
            text-align: center;
            vertical-align: middle;
            padding: 6px 4px;
            word-wrap: break-word;
            font-family: {!! $fontStack !!};
            mso-ascii-font-family: {!! $fontPrimary !!};
            mso-hansi-font-family: {!! $fontPrimary !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        table.proctor-table thead th {
            background-color: #1e3a5f;
            color: #ffffff;
            font-weight: bold;
            font-size: 14pt;
            padding: 10px 4px;
        }

        table.proctor-table tbody tr {
            page-break-inside: avoid;
        }

        table.proctor-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        td.sector-cell {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 16pt;
            color: #1e3a5f;
            width: 82px;
        }

        td.proctor-cell {
            font-size: 15pt;
            font-weight: bold;
            color: #111827;
        }

        .proctor-multi-top {
            padding: 3px 2px;
            border-bottom: 0.75pt dashed #94a3b8;
        }

        .proctor-multi-bottom {
            padding: 3px 2px;
        }

        .day-header-name {
            display: block;
            font-size: 14pt;
            font-weight: bold;
        }

        .day-header-date {
            display: block;
            font-size: 11.5pt;
            font-weight: bold;
            margin-top: 3px;
        }

        .notes-box {
            margin-top: 12px;
            border: 1.5pt solid #1e3a5f;
            background-color: #f8fafc;
            padding: 12px 18px;
            border-radius: 6px;
        }

        .notes-box p {
            margin: 4px 0;
            font-size: 13.5pt;
            font-weight: bold;
            color: #1e293b;
            line-height: 1.5;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        .print-actions {
            text-align: center;
            margin-bottom: 10px;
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
            .slot-page {
                margin-bottom: 0 !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .slot-page-break {
                page-break-before: always !important;
                break-before: page !important;
            }
            table.proctor-table thead th,
            td.sector-cell,
            .notes-box {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    @php
        $isPracticalProctoring = ($proctoring['layout'] ?? '') === 'practical_proctoring';
        $tables = $proctoring['tables'] ?? [];
        $notes = $proctoring['notes'] ?? [];
        $pColumns = $proctoring['columns'] ?? [];
        $pHeaderGroups = $proctoring['header_groups'] ?? ['has_sub_header' => true, 'groups' => []];
        $pRows = $proctoring['rows'] ?? [];

        $shortProctorName = function (?string $name): string {
            $trimmed = trim((string) $name);
            if ($trimmed === '') {
                return '';
            }
            $prefix = '';
            if (preg_match('/^(م\.|د\.|پ\.|م\s+|د\s+)\s*(.+)$/u', $trimmed, $m)) {
                $rawPrefix = trim($m[1]);
                $prefix = str_ends_with($rawPrefix, '.') ? $rawPrefix : ($rawPrefix . '.');
                $trimmed = trim($m[2]);
            }
            $parts = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY);
            $firstName = $parts[0] ?? $trimmed;
            return $prefix . $firstName;
        };

        $buildHelperSpans = function (array $rowCells, array $cols): array {
            $spans = [];
            $n = count($cols);
            $i = 0;
            while ($i < $n) {
                $ck = (string) ($cols[$i]['col_key'] ?? (($cols[$i]['grade_id'] ?? '') . '_' . ($cols[$i]['group'] ?? 'A')));
                $cell = $rowCells[$ck] ?? null;
                $helper = trim((string) ($cell['helper_name'] ?? ''));
                $time = trim((string) ($cell['time'] ?? ''));
                $span = 1;
                if ($helper !== '') {
                    while ($i + $span < $n) {
                        $nextCol = $cols[$i + $span];
                        $nextCk = (string) ($nextCol['col_key'] ?? (($nextCol['grade_id'] ?? '') . '_' . ($nextCol['group'] ?? 'A')));
                        $nextCell = $rowCells[$nextCk] ?? null;
                        $nextHelper = trim((string) ($nextCell['helper_name'] ?? ''));
                        $nextTime = trim((string) ($nextCell['time'] ?? ''));
                        if ($nextHelper === $helper && $nextTime === $time) {
                            $span++;
                        } else {
                            break;
                        }
                    }
                }
                $spans[] = ['text' => $helper, 'colspan' => $span];
                $i += $span;
            }
            return $spans;
        };

        $practicalTitleHtml = e((string) $schedule->title);
        if (str_starts_with(trim((string) $schedule->title), 'خشتەی ')) {
            $restTitle = mb_substr(trim((string) $schedule->title), mb_strlen('خشتەی '));
            $practicalTitleHtml = 'خشتەی <span style="color:#dc2626;">چاودێری</span> ' . e($restTitle);
        } else {
            $practicalTitleHtml = 'خشتەی <span style="color:#dc2626;">چاودێری</span> ' . e((string) $schedule->title);
        }
    @endphp

    <div class="WordSection1 page-wrapper">
        @if(!$isWord)
        <div class="print-actions">
            <button class="btn-print" onclick="window.print()">پرێنتکردنی خشتەی چاودێری (A3)</button>
            <button class="btn-close" onclick="window.close()">داخستن</button>
        </div>
        @endif

        @if($isPracticalProctoring && !empty($pRows) && !empty($pColumns))
        @php
            $pColCount = max(1, count($pColumns));
            $pDayColPct = 6.0;
            $pGroupColPct = round((100 - $pDayColPct) / $pColCount, 4);
            $pSubFont = $pColCount <= 12 ? '11pt' : ($pColCount <= 18 ? '9.8pt' : '8.8pt');
            $pMetaFont = $pColCount <= 12 ? '10.2pt' : ($pColCount <= 18 ? '9.2pt' : '8.4pt');
        @endphp
        <div class="slot-page practical-proctor-page">
            <div style="text-align: center; margin-bottom: 6px;">
                <h1 style="margin: 0; font-size: 20pt; font-weight: bold; color: #111827;">{!! $practicalTitleHtml !!}</h1>
            </div>

            <table class="proctor-table" dir="rtl" border="1" cellspacing="0" cellpadding="2" style="margin-top: 4px; border: 2pt solid #1f3864;">
                <colgroup>
                    <col style="width: {{ $pDayColPct }}%;" />
                    @for($ci = 0; $ci < $pColCount; $ci++)
                        <col style="width: {{ $pGroupColPct }}%;" />
                    @endfor
                </colgroup>
                <thead>
                    <tr>
                        <th rowspan="2" style="background-color: #1f3864; color: #ffffff; font-size: 10.5pt; padding: 4px 2px;">کات و بەروار</th>
                        @foreach($pHeaderGroups['groups'] ?? [] as $grp)
                            <th colspan="{{ $grp['colspan'] ?? 1 }}" style="background-color: {{ $grp['header_bg'] ?? '#DEEAF6' }}; color: {{ $grp['header_text'] ?? '#111827' }}; font-size: 11.5pt; padding: 4px 2px;">
                                {{ $grp['title'] ?? '' }}
                            </th>
                        @endforeach
                    </tr>
                    <tr>
                        @foreach($pHeaderGroups['groups'] ?? [] as $grp)
                            @foreach($grp['columns'] ?? [] as $sc)
                                <th style="background-color: {{ $sc['header_bg'] ?? ($sc['bg_color'] ?? '#DEEAF6') }}; color: {{ $sc['header_text'] ?? '#111827' }}; font-size: 10pt; padding: 3px 2px; border-bottom: 1.5pt solid #1f3864;">
                                    {{ $sc['sub_label'] ?? $sc['group'] ?? '' }}
                                </th>
                            @endforeach
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($pRows as $row)
                        @php
                            $rowCells = $row['cells'] ?? [];
                            $pShortDate = !empty($row['date']) ? \Carbon\Carbon::parse($row['date'])->format('j/n') : ($row['formatted_date'] ?? '');
                            $helperSpans = $buildHelperSpans($rowCells, $pColumns);
                        @endphp
                        {{-- Row 1: Date/Day + Subjects --}}
                        <tr>
                            <td style="background-color: #1f3864; color: #ffffff; font-weight: bold; font-size: 9.5pt; padding: 3px 2px; line-height: 1.2;">
                                <div dir="ltr" style="font-variant-numeric: tabular-nums;">{{ $pShortDate }}</div>
                                <div dir="rtl">{{ $row['day_name'] ?? '' }}</div>
                            </td>
                            @foreach($pColumns as $col)
                                @php
                                    $ck = (string) ($col['col_key'] ?? (($col['grade_id'] ?? '') . '_' . ($col['group'] ?? 'A')));
                                    $cell = $rowCells[$ck] ?? null;
                                    $subShort = $cell && !empty($cell['subject_name']) ? \App\Services\ExamWordExportService::practicalSubjectShortName((string) $cell['subject_name']) : '';
                                @endphp
                                <td style="background-color: {{ $col['bg_color'] ?? '#FFFFFF' }}; color: #111827; font-weight: bold; font-size: {{ $pSubFont }}; padding: 3px 2px; overflow-wrap: anywhere;">
                                    @if($subShort !== '')<span dir="auto">{{ $subShort }}</span>@else&nbsp;@endif
                                </td>
                            @endforeach
                        </tr>
                        {{-- Row 2: کات --}}
                        <tr>
                            <td style="background-color: #1f3864; color: #ffffff; font-weight: bold; font-size: 9pt; padding: 2px;">کات</td>
                            @foreach($pColumns as $col)
                                @php
                                    $ck = (string) ($col['col_key'] ?? (($col['grade_id'] ?? '') . '_' . ($col['group'] ?? 'A')));
                                    $cell = $rowCells[$ck] ?? null;
                                @endphp
                                <td style="background-color: {{ $col['bg_color'] ?? '#FFFFFF' }}; color: #111827; font-weight: bold; font-size: {{ $pMetaFont }}; padding: 2px;">
                                    @if(!empty($cell['time']))<span dir="ltr" style="font-variant-numeric: tabular-nums;">{{ $cell['time'] }}</span>@else&nbsp;@endif
                                </td>
                            @endforeach
                        </tr>
                        {{-- Row 3: تاقیگە LAB --}}
                        <tr>
                            <td style="background-color: #1f3864; color: #ffffff; font-weight: bold; font-size: 8.8pt; padding: 2px;">
                                <span dir="rtl">تاقیگە</span> <span dir="ltr">LAB</span>
                            </td>
                            @foreach($pColumns as $col)
                                @php
                                    $ck = (string) ($col['col_key'] ?? (($col['grade_id'] ?? '') . '_' . ($col['group'] ?? 'A')));
                                    $cell = $rowCells[$ck] ?? null;
                                @endphp
                                <td style="background-color: {{ $col['bg_color'] ?? '#FFFFFF' }}; color: #1e293b; font-weight: bold; font-size: {{ $pMetaFont }}; padding: 2px;">
                                    @if(!empty($cell['lab']))<span dir="ltr">{{ $cell['lab'] }}</span>@else&nbsp;@endif
                                </td>
                            @endforeach
                        </tr>
                        {{-- Row 4: م.چاودێر --}}
                        <tr>
                            <td style="background-color: #1f3864; color: #ffffff; font-weight: bold; font-size: 9pt; padding: 2px;">م.چاودێر</td>
                            @foreach($pColumns as $col)
                                @php
                                    $ck = (string) ($col['col_key'] ?? (($col['grade_id'] ?? '') . '_' . ($col['group'] ?? 'A')));
                                    $cell = $rowCells[$ck] ?? null;
                                    $pName = trim((string) ($cell['proctor_name'] ?? ''));
                                @endphp
                                <td style="background-color: #ffffff; color: #0f172a; font-weight: bold; font-size: {{ $pMetaFont }}; padding: 2px; overflow-wrap: anywhere;">
                                    {{ $pName !== '' ? $shortProctorName($pName) : '' }}
                                </td>
                            @endforeach
                        </tr>
                        {{-- Row 5: م.هاوکار (merged horizontally across same helper + same time) --}}
                        <tr>
                            <td style="background-color: #1f3864; color: #ffffff; font-weight: bold; font-size: 9pt; padding: 2px; border-bottom: 1.8pt solid #1f3864;">م.هاوکار</td>
                            @foreach($helperSpans as $sp)
                                <td colspan="{{ $sp['colspan'] }}" style="background-color: #ffffff; color: #0f172a; font-weight: bold; font-size: {{ $pMetaFont }}; padding: 2px; border-bottom: 1.8pt solid #1f3864; overflow-wrap: anywhere;">
                                    {{ $sp['text'] !== '' ? $shortProctorName($sp['text']) : '' }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if(!empty($notes))
            <div class="notes-box" style="margin-top: 6px; padding: 6px 12px;">
                <p style="font-size: 10.5pt; margin: 2px 0;"><strong>تێبینی:</strong></p>
                @foreach($notes as $note)
                    @if(trim($note) !== '')
                        <p style="font-size: 10pt; margin: 2px 0;">• {{ $note }}</p>
                    @endif
                @endforeach
            </div>
            @endif
        </div>
        @else
        @forelse($tables as $tIdx => $table)
        @php
            $sectorCount = max(1, count($table['sectors'] ?? []));
            $dayCount = max(1, count($table['days'] ?? []));
            $notesCount = count(array_filter($notes, fn ($n) => trim((string) $n) !== ''));
            $availableBodyMm = $isWord
                ? ($notesCount > 0 ? 152 : 186)
                : ($notesCount > 0 ? 182 : 216);
            $rowHeightMm = max(8, min($isWord ? 18 : 26, (int) floor($availableBodyMm / $sectorCount)));
            $cellFontPt = $sectorCount <= 10 ? 15 : ($sectorCount <= 14 ? 13 : 11.5);
            if ($dayCount > 13) {
                $cellFontPt = min($cellFontPt, 12.5);
            }
            if ($isWord) {
                $cellFontPt = min($cellFontPt, 12.5);
            }
        @endphp
        @if($isWord && !$loop->first)
            <p style="margin: 0; padding: 0; font-size: 1pt; line-height: 1pt;"><br clear="all" style="mso-special-character: line-break; page-break-before: always;" /></p>
        @endif
        <div class="slot-page @if(!$isWord && !$loop->first) slot-page-break @endif">
            <table class="header-table" dir="rtl">
                <tr>
                    @if(!$isWord)
                    <td style="width: 86px; text-align: right;">
                        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" style="width: 76px; height: 76px; object-fit: contain;" />
                    </td>
                    @endif
                    <td class="doc-header-center">
                        <h1>{{ $schedule->institute_name }}</h1>
                        <h2>{{ $table['title'] ?? 'خشتەی چاودێری مامۆستایان' }}</h2>
                    </td>
                    @if(!$isWord)
                    <td style="width: 86px;">&nbsp;</td>
                    @endif
                </tr>
            </table>

            <table class="proctor-table" dir="rtl" border="1" cellspacing="0" cellpadding="{{ $isWord ? '0' : '4' }}">
                <thead>
                    <tr>
                        <th style="width: {{ $isWord ? '7%' : '82px' }};">کەرتەکان</th>
                        @foreach($table['days'] ?? [] as $day)
                            <th @if(!empty($table['header_bg'])) style="background-color: {{ $table['header_bg'] }}; color: {{ $table['header_text'] ?? '#111827' }};" @endif>
                                <span class="day-header-name">{{ $day['day_name'] ?? '' }}</span>
                                <span class="day-header-date">{{ $day['formatted_date'] ?? $day['date'] ?? '' }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($table['sectors'] ?? [] as $sector)
                        @php
                            $secNum = $sector['number'];
                        @endphp
                        <tr style="height: {{ $rowHeightMm }}mm;">
                            <td class="sector-cell" style="height: {{ $rowHeightMm }}mm;">{{ $sector['label'] }}</td>
                            @foreach($table['days'] ?? [] as $day)
                                @php
                                    $entries = $table['grid'][$secNum][$day['date']] ?? $table['grid'][(string) $secNum][$day['date']] ?? [];
                                @endphp
                                <td class="proctor-cell" style="height: {{ $rowHeightMm }}mm; font-size: {{ $cellFontPt }}pt;">
                                    @if(count($entries) === 1)
                                        {{ $shortProctorName($entries[0]['name'] ?? '') }}
                                    @elseif(count($entries) > 1)
                                        @foreach($entries as $eIdx => $entry)
                                            <div class="{{ $eIdx === 0 ? 'proctor-multi-top' : 'proctor-multi-bottom' }}">{{ $shortProctorName($entry['name'] ?? '') }}</div>
                                        @endforeach
                                    @else
                                        &nbsp;
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if(!empty($notes))
            <div class="notes-box">
                <p><strong>تێبینی:</strong></p>
                @foreach($notes as $note)
                    @if(trim($note) !== '')
                        <p>• {{ $note }}</p>
                    @endif
                @endforeach
            </div>
            @endif
        </div>
        @empty
            <p style="text-align: center; padding: 40px; font-weight: bold;">هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە.</p>
        @endforelse
        @endif
    </div>
    @if(!$isWord)
    <div id="a3-height-probe" style="position: fixed; top: 0; left: 0; width: 406mm; height: 282mm; visibility: hidden; pointer-events: none;"></div>
    <script>
        (function () {
            var probe = document.getElementById('a3-height-probe');

            function fitSlotsToPages() {
                if (!probe) return;
                var rect = probe.getBoundingClientRect();
                var maxHeight = rect.height || 1058;
                var maxWidth = rect.width || 1534;
                var pages = document.querySelectorAll('.slot-page');
                pages.forEach(function (page) {
                    page.style.zoom = '1';
                    var h = page.scrollHeight;
                    var w = page.scrollWidth;
                    var scaleH = h > maxHeight ? (maxHeight / h) * 0.985 : 1;
                    var scaleW = w > maxWidth ? (maxWidth / w) * 0.985 : 1;
                    var scale = Math.min(scaleH, scaleW);
                    if (scale < 1) {
                        page.style.zoom = String(Math.max(0.5, scale));
                    }
                });
            }

            function resetZoom() {
                document.querySelectorAll('.slot-page').forEach(function (page) {
                    page.style.zoom = '';
                });
            }

            window.addEventListener('beforeprint', fitSlotsToPages);
            window.addEventListener('afterprint', resetZoom);
        })();
    </script>
    @endif
</body>
</html>
