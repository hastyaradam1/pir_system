<!DOCTYPE html>
<html lang="{{ $isWord ? 'AR-IQ' : 'ku' }}" dir="rtl" @if($isWord) xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40" @endif>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>{{ $schedule->title }}</title>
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
            margin: 5mm 6mm;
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
            font-size: {{ $isWord ? '11.5pt' : '13.5pt' }};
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
            font-size: {{ $isWord ? '18pt' : '22pt' }};
            font-weight: bold;
            color: #1e3a5f;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        .doc-header-center h2 {
            margin: {{ $isWord ? '1pt 0 2pt 0' : '2px 0 4px 0' }};
            font-size: {{ $isWord ? '13pt' : '15pt' }};
            font-weight: bold;
            color: #374151;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        table.exam-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 4px;
            border: 2pt solid #1e3a5f;
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }

        table.exam-table th,
        table.exam-table td {
            border: 1pt solid #374151;
            text-align: center;
            vertical-align: middle;
            padding: {{ $isWord ? '1.5pt 2pt' : '3px 3px' }};
            word-wrap: break-word;
            line-height: {{ $isWord ? '1.12' : '1.22' }};
            font-family: {!! $fontStack !!};
            mso-ascii-font-family: {!! $fontPrimary !!};
            mso-hansi-font-family: {!! $fontPrimary !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        table.exam-table thead th {
            background-color: #1e3a5f;
            color: #ffffff;
            font-weight: bold;
            font-size: {{ $isWord ? '11.5pt' : '13pt' }};
            padding: {{ $isWord ? '4pt 2pt' : '7px 4px' }};
        }

        table.exam-table thead tr.sub-header-row th {
            background-color: #e2e8f0;
            color: #1e293b;
            font-size: {{ $isWord ? '10.5pt' : '12pt' }};
            padding: {{ $isWord ? '3pt 2pt' : '5px 4px' }};
        }

        table.exam-table tbody tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        table.exam-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        td.day-cell {
            background-color: #f1f5f9;
            font-weight: bold;
            width: 120px;
            white-space: nowrap;
            padding: 4px 4px;
        }

        .day-name {
            display: block;
            font-size: 12.5pt;
            font-weight: bold;
            color: #1e3a5f;
        }

        .day-date {
            display: block;
            font-size: 11pt;
            color: #334155;
            margin-top: 1px;
        }

        td.subject-cell {
            font-size: 12.5pt;
            font-weight: bold;
            color: #111827;
            padding: 0;
        }

        .single-subject {
            padding: 4px 3px;
            line-height: 1.22;
        }

        .paired-top {
            padding: 2px 3px;
            line-height: 1.18;
            font-size: 0.92em;
            border-bottom: 0.75pt dashed #64748b;
        }

        .paired-bottom {
            padding: 2px 3px;
            line-height: 1.18;
            font-size: 0.92em;
        }

        table.notes-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin-top: 8px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        table.notes-table td {
            vertical-align: top;
            padding: 7px 12px;
            border-radius: 6px;
            font-family: {!! $fontStack !!};
            mso-bidi-font-family: {!! $fontPrimary !!};
        }

        .notes-box {
            width: 58%;
            border: 1.25pt solid #cbd5e1;
            background-color: #f8fafc;
        }

        .time-notes-box {
            width: 42%;
            border: 1.25pt solid #1e3a5f;
            background-color: #eff6ff;
        }

        .notes-box p,
        .time-notes-box p {
            margin: 2px 0;
            font-size: 11.5pt;
            font-weight: bold;
            color: #1e293b;
            line-height: 1.35;
        }

        .time-swatch {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 0.75pt solid #475569;
            vertical-align: middle;
            margin-inline-end: 6px;
        }
        .bidi-ltr {
            direction: ltr;
            unicode-bidi: isolate;
            display: inline;
        }
        .bidi-rtl {
            direction: rtl;
            unicode-bidi: isolate;
            display: inline;
        }
        .tabular-nums {
            font-variant-numeric: tabular-nums;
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
                margin: 0 auto !important;
                max-width: 100%;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            table.exam-table thead th,
            table.exam-table thead tr.sub-header-row th,
            table.exam-table td,
            td.day-cell,
            .notes-box,
            .time-notes-box,
            .time-swatch,
            .practical-title-banner,
            .practical-navy-cell,
            .practical-table th,
            .practical-table td {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }

        /* Practical Grid (عەمەلی وەرزی یەکەم.docx exact format) */
        .practical-institute-title {
            text-align: center;
            color: #2B4C27;
            font-size: {{ $isWord ? '22pt' : '26pt' }};
            font-weight: bold;
            margin: 0 0 6px 0;
            line-height: 1.25;
        }
        .practical-title-banner {
            background-color: #C5E0B4;
            color: #111827;
            text-align: center;
            font-size: {{ $isWord ? '13.5pt' : '15.5pt' }};
            font-weight: bold;
            padding: 6px 12px;
            margin: 0 0 8px 0;
            border: 1pt solid #84A972;
        }
        table.practical-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1.5pt solid #1F3864;
        }
        table.practical-table th,
        table.practical-table td {
            border: 0.75pt solid #475569;
            text-align: center;
            vertical-align: middle;
            padding: 2px 3px;
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }
        table.practical-table thead th {
            font-weight: bold;
            font-size: {{ $isWord ? '11.5pt' : '12.5pt' }};
            border-bottom: 1.25pt solid #1F3864;
            padding: 3px 3px;
            line-height: 1.25;
            letter-spacing: 0;
        }
        table.practical-table thead tr.practical-sub-header th {
            font-size: {{ $isWord ? '10.5pt' : '11.5pt' }};
            border-bottom: 1.5pt solid #1F3864;
            padding: 2px 3px;
        }
        .practical-navy-cell {
            background-color: #1F3864 !important;
            color: #FFFFFF !important;
            font-weight: bold;
        }
        tr.practical-day-row-1 td {
            font-weight: bold;
            line-height: 1.25;
            letter-spacing: 0;
        }
        tr.practical-day-row-2 td {
            font-weight: bold;
            color: #111827;
            font-variant-numeric: tabular-nums;
        }
        tr.practical-day-row-3 td {
            font-weight: bold;
            color: #1E293B;
            border-bottom: 1.75pt solid #1F3864 !important;
            font-variant-numeric: tabular-nums;
        }
        .practical-notes-block {
            margin-top: 8px;
            text-align: start;
            color: #DC2626;
            font-weight: bold;
            font-size: {{ $isWord ? '11.5pt' : '13pt' }};
            line-height: 1.5;
            letter-spacing: 0;
        }
        .practical-notes-block p {
            margin: 2px 0;
        }
    </style>
</head>
<body>
    @php
        $isPracticalGrid = ($data['layout'] ?? '') === 'practical_grid';
        $columns = $data['columns'] ?? [];
        $headerGroups = $data['header_groups'] ?? ['has_sub_header' => false, 'groups' => []];
        $hasSubHeader = $headerGroups['has_sub_header'] ?? false;
        $groups = $headerGroups['groups'] ?? [];
        $rows = $data['rows'] ?? [];
        $notes = $data['notes'] ?? [];
        $timeNotes = $data['time_notes'] ?? [];
        $timeGroups = array_values(array_filter($data['time_groups'] ?? [], fn ($tg) => !empty($tg['grade_ids'])));
        $rowCount = max(1, count($rows));
        $nonEmptyNotesCount = count(array_filter($notes, fn ($n) => trim((string) $n) !== ''));
        $nonEmptyTimeLines = count($timeGroups) + count(array_filter($timeNotes, fn ($n) => trim((string) $n) !== '')) + 1;
        $notesBlockLines = max($nonEmptyNotesCount, $nonEmptyTimeLines);
        $reservedNotesMm = $notesBlockLines > 0 ? min(54, max(24, $notesBlockLines * 7 + 12)) : 0;
        $reservedHeaderMm = $hasSubHeader ? 46 : 38;
        $totalPageMm = $isWord ? 242 : 276;
        $availableBodyMm = max(105, $totalPageMm - $reservedHeaderMm - $reservedNotesMm);
        $examRowHeightMm = max(8, min($isWord ? 15 : 20, (int) floor($availableBodyMm / $rowCount)));
        $examCellFontPt = $isWord
            ? (count($columns) <= 9 ? 11 : (count($columns) <= 12 ? 10 : 9.5))
            : (count($columns) <= 9 ? 12.5 : (count($columns) <= 12 ? 11.5 : 10.5));
        $practicalColCount = max(1, count($columns));
        $practicalFontPt = $practicalColCount <= 12 ? 12.5 : ($practicalColCount <= 18 ? 11.0 : 9.8);
        $practicalSubRowH = max(6, min(14, (int) floor(max(115, 226 - ($nonEmptyNotesCount * 7)) / max(1, $rowCount * 3))));
        $isLtrText = static function (string $text): bool {
            $t = trim($text);
            if ($t === '') return false;
            $hasRtl = (bool) preg_match('/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $t);
            return !$hasRtl && (bool) preg_match('/[A-Za-z0-9]/', $t);
        };
    @endphp

    <div id="print-root" class="WordSection1 page-wrapper">
        @if(!$isWord)
        <div class="print-actions">
            <button class="btn-print" onclick="triggerFitPrint()">پرێنتکردنی خشتە (A3)</button>
            <button class="btn-close" onclick="window.close()">داخستن</button>
        </div>
        @endif

        @if($isPracticalGrid)
            <div class="practical-institute-title">{{ $schedule->institute_name }}</div>
            <div class="practical-title-banner">{{ $schedule->title }}</div>

            <table class="practical-table" dir="rtl" border="1" cellspacing="0" cellpadding="2">
                <thead>
                    <tr>
                        <th rowspan="2" class="practical-navy-cell" style="width: 6%;">کات و بەروار</th>
                        @foreach($groups as $group)
                            @php
                                $gBg = $group['header_bg'] ?? '#DEEAF6';
                                $gFg = $group['header_text'] ?? '#111827';
                            @endphp
                            <th colspan="{{ max(1, (int) ($group['colspan'] ?? 1)) }}" style="background-color: {{ $gBg }}; color: {{ $gFg }};">
                                {{ $group['title'] ?? '' }}
                            </th>
                        @endforeach
                    </tr>
                    <tr class="practical-sub-header">
                        @foreach($groups as $group)
                            @foreach($group['columns'] ?? [] as $subCol)
                                @php
                                    $scBg = $subCol['header_bg'] ?? $subCol['bg_color'] ?? '#DEEAF6';
                                    $scFg = $subCol['header_text'] ?? '#111827';
                                    $scLabel = (string) ($subCol['sub_label'] ?? $subCol['group'] ?? '');
                                @endphp
                                <th style="background-color: {{ $scBg }}; color: {{ $scFg }};" @if($isLtrText($scLabel)) dir="ltr" @endif>
                                    @if($isLtrText($scLabel))
                                        <span class="bidi-ltr" dir="ltr">{{ $scLabel }}</span>
                                    @else
                                        {{ $scLabel }}
                                    @endif
                                </th>
                            @endforeach
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        @php
                            $pShortDate = !empty($row['date'])
                                ? \Carbon\Carbon::parse($row['date'])->format('j/n')
                                : ($row['formatted_date'] ?? '');
                            $pDayName = (string) ($row['day_name'] ?? '');
                        @endphp
                        <tr class="practical-day-row-1" style="height: {{ $practicalSubRowH + 2 }}mm;">
                            <td class="practical-navy-cell tabular-nums" style="font-size: {{ max(9.5, $practicalFontPt) }}pt;" dir="rtl">
                                <div dir="ltr" style="direction: ltr; unicode-bidi: isolate; line-height: 1.15;">{{ $pShortDate }}</div>
                                <div dir="rtl" style="direction: rtl; unicode-bidi: isolate; line-height: 1.2;">{{ $pDayName }}</div>
                            </td>
                            @foreach($columns as $col)
                                @php
                                    $cKey = (string) ($col['col_key'] ?? ($col['grade_id'] . '_' . ($col['group'] ?? 'A')));
                                    $cell = $row['cells'][$cKey] ?? null;
                                    $rawSubName = (string) ($cell['subject_name'] ?? ($cell['subjects'][0]['name'] ?? ''));
                                    $subName = \App\Services\ExamWordExportService::practicalSubjectShortName($rawSubName);
                                    $bg = $col['bg_color'] ?? '#FFFFFF';
                                    $subIsLtr = $isLtrText($subName);
                                @endphp
                                <td style="background-color: {{ $bg }}; font-size: {{ $practicalFontPt }}pt;" @if($subIsLtr) dir="ltr" @endif>
                                    @if($subName !== '')
                                        <span class="{{ $subIsLtr ? 'bidi-ltr' : 'bidi-rtl' }}" dir="{{ $subIsLtr ? 'ltr' : 'rtl' }}">{{ $subName }}</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        <tr class="practical-day-row-2" style="height: {{ $practicalSubRowH }}mm;">
                            <td class="practical-navy-cell" style="font-size: {{ max(9.5, $practicalFontPt) }}pt;" dir="rtl">کات</td>
                            @foreach($columns as $col)
                                @php
                                    $cKey = (string) ($col['col_key'] ?? ($col['grade_id'] . '_' . ($col['group'] ?? 'A')));
                                    $cell = $row['cells'][$cKey] ?? null;
                                    $timeVal = $cell['time'] ?? '';
                                    $bg = $col['bg_color'] ?? '#FFFFFF';
                                @endphp
                                <td style="background-color: {{ $bg }}; font-size: {{ $practicalFontPt }}pt;" dir="ltr">
                                    <span class="bidi-ltr tabular-nums" dir="ltr">{{ $timeVal }}</span>
                                </td>
                            @endforeach
                        </tr>
                        <tr class="practical-day-row-3" style="height: {{ $practicalSubRowH }}mm;">
                            <td class="practical-navy-cell" style="font-size: {{ max(9.0, $practicalFontPt - 0.5) }}pt;" dir="rtl">
                                <span class="bidi-ltr" dir="ltr">LAB</span>
                                &nbsp;
                                <span class="bidi-rtl" dir="rtl">تاقیگە</span>
                            </td>
                            @foreach($columns as $col)
                                @php
                                    $cKey = (string) ($col['col_key'] ?? ($col['grade_id'] . '_' . ($col['group'] ?? 'A')));
                                    $cell = $row['cells'][$cKey] ?? null;
                                    $labVal = $cell['lab'] ?? '';
                                    $bg = $col['bg_color'] ?? '#FFFFFF';
                                @endphp
                                <td style="background-color: {{ $bg }}; font-size: {{ $practicalFontPt }}pt;" dir="ltr">
                                    <span class="bidi-ltr tabular-nums" dir="ltr">{{ $labVal }}</span>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if($nonEmptyNotesCount > 0)
            <div class="practical-notes-block">
                <p>تێبینی/</p>
                @foreach($notes as $note)
                    @if(trim((string) $note) !== '')
                        <p>{{ $note }}</p>
                    @endif
                @endforeach
            </div>
            @endif
        @else
        <table class="header-table" dir="rtl">
            <tr>
                @if(!$isWord)
                <td style="width: 72px; text-align: right;">
                    <img src="{{ asset('images/logo/images.png') }}" alt="Logo" style="width: 64px; height: 64px; object-fit: contain;" />
                </td>
                @endif
                <td class="doc-header-center">
                    <h1>{{ $schedule->institute_name }}</h1>
                    <h2>{{ $schedule->title }}</h2>
                </td>
                @if(!$isWord)
                <td style="width: 72px;">&nbsp;</td>
                @endif
            </tr>
        </table>

        <table class="exam-table" dir="rtl" border="1" cellspacing="0" cellpadding="{{ $isWord ? '0' : '3' }}">
            <thead>
                <tr>
                    <th @if($hasSubHeader) rowspan="2" @endif style="width: {{ $isWord ? '9%' : '120px' }};">ڕۆژ و بەروار</th>
                    @foreach($groups as $group)
                        @php
                            $gStyle = '';
                            if (!empty($group['header_bg'])) {
                                $gStyle = 'background-color: ' . $group['header_bg'] . '; color: ' . ($group['header_text'] ?? '#111827') . ';';
                            }
                        @endphp
                        @if($group['colspan'] > 1)
                            <th colspan="{{ $group['colspan'] }}" @if($gStyle) style="{{ $gStyle }}" @endif>{{ $group['title'] }}</th>
                        @else
                            <th @if($hasSubHeader) rowspan="2" @endif @if($gStyle) style="{{ $gStyle }}" @endif>{{ $group['title'] }}</th>
                        @endif
                    @endforeach
                </tr>
                @if($hasSubHeader)
                <tr class="sub-header-row">
                    @foreach($groups as $group)
                        @if($group['colspan'] > 1)
                            @foreach($group['columns'] as $subCol)
                                @php
                                    $scStyle = '';
                                    if (!empty($subCol['header_bg'])) {
                                        $scStyle = 'background-color: ' . $subCol['header_bg'] . '; color: ' . ($subCol['header_text'] ?? '#111827') . ';';
                                    }
                                @endphp
                                <th @if($scStyle) style="{{ $scStyle }}" @endif>{{ $subCol['department_label'] ?: $subCol['class_name'] }}</th>
                            @endforeach
                        @endif
                    @endforeach
                </tr>
                @endif
            </thead>
            <tbody>
                @foreach($rows as $row)
                <tr style="height: {{ $examRowHeightMm }}mm;">
                    <td class="day-cell" style="height: {{ $examRowHeightMm }}mm;">
                        <span class="day-name">{{ $row['day_name'] ?? '' }}</span>
                        <span class="day-date">{{ $row['formatted_date'] ?? $row['date'] ?? '' }}</span>
                    </td>
                    @foreach($columns as $col)
                        @php
                            $gKey = (string) $col['grade_id'];
                            $cell = $row['cells'][$gKey] ?? null;
                            $subs = $cell['subjects'] ?? [];
                            $cellBgStyle = !empty($col['bg_color']) ? 'background-color: ' . $col['bg_color'] . ';' : '';
                        @endphp
                        <td class="subject-cell" style="height: {{ $examRowHeightMm }}mm; font-size: {{ $examCellFontPt }}pt; {{ $cellBgStyle }}">
                            @if(count($subs) === 1)
                                @php $sName = (string) ($subs[0]['name'] ?? ''); $sIsLtr = $isLtrText($sName); @endphp
                                <div class="single-subject {{ $sIsLtr ? 'bidi-ltr' : '' }}" @if($sIsLtr) dir="ltr" @endif>{{ $sName }}</div>
                            @elseif(count($subs) > 1)
                                @foreach($subs as $sIdx => $sub)
                                    @php $sName = (string) ($sub['name'] ?? ''); $sIsLtr = $isLtrText($sName); @endphp
                                    <div class="{{ $sIdx === 0 ? 'paired-top' : 'paired-bottom' }} {{ $sIsLtr ? 'bidi-ltr' : '' }}" @if($sIsLtr) dir="ltr" @endif>{{ $sName }}</div>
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

        @if(!empty($notes) || !empty($timeNotes) || !empty($timeGroups))
        <table class="notes-table" dir="rtl">
            <tr>
                @if(!empty($notes))
                <td class="notes-box">
                    @foreach($notes as $note)
                        @if(trim($note) !== '')
                            <p>{{ $note }}</p>
                        @endif
                    @endforeach
                </td>
                @endif

                @if(!empty($timeGroups) || !empty($timeNotes))
                <td class="time-notes-box">
                    <p><strong>تێبینی کاتی تاقیکردنەوە:</strong></p>
                    @foreach($timeGroups as $tg)
                        <p>
                            <span class="time-swatch" style="background-color: {{ $tg['bg_color'] ?? '#e2e8f0' }};">&nbsp;&nbsp;&nbsp;</span>
                            {{ $tg['label'] ?? '' }}
                        </p>
                    @endforeach
                    @foreach($timeNotes as $tNote)
                        @if(trim($tNote) !== '')
                            <p>• {{ $tNote }}</p>
                        @endif
                    @endforeach
                </td>
                @endif
            </tr>
        </table>
        @endif
        @endif
    </div>

    @if(!$isWord)
    <div id="a3-page-probe" style="position: fixed; top: 0; left: 0; width: 406mm; height: 282mm; visibility: hidden; pointer-events: none;"></div>
    <script>
        (function () {
            var root = document.getElementById('print-root');
            var probe = document.getElementById('a3-page-probe');

            function fitToSinglePage() {
                if (!root || !probe) return;
                root.style.zoom = '1';

                var actions = root.querySelector('.print-actions');
                var prevDisplay = actions ? actions.style.display : '';
                if (actions) actions.style.display = 'none';

                var rect = probe.getBoundingClientRect();
                var maxHeight = rect.height || 1065;
                var maxWidth = rect.width || 1534;
                var contentHeight = root.scrollHeight;
                var contentWidth = root.scrollWidth;

                if (actions) actions.style.display = prevDisplay;

                var scaleH = contentHeight > maxHeight ? (maxHeight / contentHeight) : 1;
                var scaleW = contentWidth > maxWidth ? (maxWidth / contentWidth) : 1;
                var scale = Math.min(scaleH, scaleW);

                if (scale < 1) {
                    root.style.zoom = String(Math.max(0.55, scale * 0.985));
                }
            }

            function resetZoom() {
                if (root) root.style.zoom = '';
            }

            window.triggerFitPrint = function () {
                fitToSinglePage();
                window.print();
            };

            window.addEventListener('beforeprint', fitToSinglePage);
            window.addEventListener('afterprint', resetZoom);
        })();
    </script>
    @endif
</body>
</html>
