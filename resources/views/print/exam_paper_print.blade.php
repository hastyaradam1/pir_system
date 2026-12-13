@php
    $lang = $paper->language ?: 'en';
    $isRtl = in_array($lang, ['ku', 'ar'], true);
    $dir = $isRtl ? 'rtl' : 'ltr';
    $fontSize = max(9, min(20, (int) ($paper->font_size ?: 14)));

    $typeLabel = $paper->exam_type === 'practical'
        ? ($lang === 'ku' ? 'پڕاکتیکی' : ($lang === 'ar' ? 'عملي' : 'Practical'))
        : ($lang === 'ku' ? 'تیۆری' : ($lang === 'ar' ? 'نظري' : 'Theory'));

    $titleText = trim((string) $paper->title);
    if ($typeLabel !== '' && ! str_contains(mb_strtolower($titleText), mb_strtolower($typeLabel))) {
        $titleText .= ' (' . $typeLabel . ')';
    }

    $locNum = function ($val) use ($isRtl): string {
        $s = (string) $val;
        if (! $isRtl) return $s;
        return strtr($s, [
            '0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤',
            '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩',
        ]);
    };

    $dateStr = $paper->exam_date ? $locNum($paper->exam_date->format('d / m / Y')) : '___ / ___ / _____';
    $yearStr = trim((string) $paper->academic_year) ?: '2026 – 2027';
    $yearSpaced = (string) preg_replace('/\s*([–\-])\s*/u', ' $1 ', trim($yearStr, " \t\n\r\0\x0B()"));

    $fmtNum = function ($n) use ($locNum): string {
        $f = (float) $n;
        $raw = fmod($f, 1.0) === 0.0 ? (string) ((int) $f) : rtrim(rtrim(number_format($f, 2, '.', ''), '0'), '.');
        return $locNum($raw);
    };

    $capEnWords = function (string $str) use ($lang): string {
        if ($lang !== 'en') return $str;
        return (string) preg_replace_callback('/\b([a-zA-Z])/u', fn ($m) => mb_strtoupper($m[1], 'UTF-8'), $str);
    };

    $capOptWord = function (string $str) use ($lang, $capEnWords): string {
        if ($lang !== 'en') return $str;
        $trimmed = trim($str);
        if (mb_strlen($trimmed, 'UTF-8') === 1 && preg_match('/^[a-zA-Z]$/u', $trimmed)) {
            return (string) preg_replace_callback('/[a-zA-Z]/u', fn ($m) => mb_strtoupper($m[0], 'UTF-8'), $str);
        }
        return $capEnWords($str);
    };

    $fmtMath = function (?string $raw): string {
        return e((string) ($raw ?? ''));
    };

    $marksLabel = function ($m) use ($lang, $fmtNum): string {
        $v = $fmtNum($m);
        if ($lang === 'ku') return '(' . $v . ' نمرە)';
        if ($lang === 'ar') return '(' . $v . ' درجة)';
        return '(' . $v . ((float) $m == 1.0 ? ' Mark' : ' Marks') . ')';
    };

    $labels = match ($lang) {
        'ku' => [
            'name' => 'ناو:',
            'group' => 'گرووپ:',
            'stage' => 'قۆناغ:',
            'subject' => 'بابەت:',
            'time' => 'کات:',
            'date' => 'بەروار:',
            'year' => 'ساڵی خوێندن:',
            'note' => 'تێبینی:',
            'qPrefix' => 'پ',
            'colA' => 'ستوونی A',
            'colB' => 'ستوونی B',
            'letters' => ['أ', 'ب', 'ج', 'د', 'هـ', 'و', 'ز', 'ح'],
        ],
        'ar' => [
            'name' => 'الاسم:',
            'group' => 'المجموعة:',
            'stage' => 'المرحلة:',
            'subject' => 'المادة:',
            'time' => 'الوقت:',
            'date' => 'التاريخ:',
            'year' => 'السنة الدراسية:',
            'note' => 'ملاحظة:',
            'qPrefix' => 'س',
            'colA' => 'العمود A',
            'colB' => 'العمود B',
            'letters' => ['أ', 'ب', 'ج', 'د', 'هـ', 'و', 'ز', 'ح'],
        ],
        default => [
            'name' => 'Name:',
            'group' => 'Group:',
            'stage' => 'Stage:',
            'subject' => 'Subject:',
            'time' => 'Time:',
            'date' => 'Date:',
            'year' => 'Year',
            'note' => 'Note:',
            'qPrefix' => 'Q',
            'colA' => 'Column A',
            'colB' => 'Column B',
            'letters' => ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'],
        ],
    };

    $questions = is_array($paper->questions) ? array_values($paper->questions) : [];
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $paper->subject_label ?: $subject->name }} — {{ $titleText }}</title>
    <style>
        @font-face {
            font-family: 'NRT';
            src: url("{{ asset('fonts/nrt-webfont.woff2') }}") format('woff2'),
                 url("{{ asset('fonts/nrt-webfont.woff') }}") format('woff'),
                 url("{{ asset('fonts/nrt.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        @page {
            size: A4 portrait;
            margin: 8mm 9mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            color: #000000;
            font-family: 'Calibri', 'Calibri Body', 'Segoe UI', Arial, sans-serif;
            font-size: {{ $fontSize }}pt;
            line-height: 1.45;
            direction: {{ $dir }};
        }

        /* Screen Toolbar */
        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #f8fafc;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-family: 'NRT', 'Tahoma', sans-serif;
            direction: rtl;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.18);
        }

        .print-toolbar .toolbar-title {
            font-size: 15px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .print-toolbar .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tb-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-family: 'NRT', 'Tahoma', sans-serif;
            transition: opacity 0.15s;
        }
        .tb-btn:hover { opacity: 0.9; }
        .tb-btn-print { background: #10b981; color: #fff; }
        .tb-btn-word { background: #2563eb; color: #fff; }
        .tb-btn-back { background: #334155; color: #f1f5f9; }

        /* A4 Paper Sheet */
        .paper-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto 36px;
            background: #ffffff;
            padding: 8mm 9mm;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.18);
        }

        /* Outer Full-Page Container */
        .exam-frame {
            display: flex;
            flex-direction: column;
            min-height: 277mm;
            position: relative;
        }

        /* Thick-Bordered 3-Column Header Box */
        .exam-header-box {
            border: 2.8px solid #000000;
            padding: 5px 10px;
            display: grid;
            grid-template-columns: 42% 16% 42%;
            align-items: center;
            gap: 0;
            position: relative;
        }

        .hdr-col-start {
            text-align: {{ $isRtl ? 'right' : 'left' }};
            min-width: 0;
            padding-{{ $isRtl ? 'left' : 'right' }}: 8px;
        }

        .hdr-col-center {
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .hdr-col-end {
            text-align: {{ $isRtl ? 'right' : 'left' }};
            min-width: 0;
            padding-{{ $isRtl ? 'right' : 'left' }}: 8px;
        }

        .hdr-logo {
            width: 112px;
            height: 112px;
            object-fit: contain;
        }

        .hdr-line {
            font-size: {{ $fontSize + 0.5 }}pt;
            font-weight: 700;
            color: #000000;
            line-height: 1.24;
            margin: 0 0 2px;
            padding: 0;
            overflow-wrap: break-word;
        }

        .hdr-title-line {
            font-size: {{ $fontSize + 0.5 }}pt;
            font-weight: 700;
            white-space: nowrap;
        }

        .hdr-year-line {
            white-space: nowrap;
            margin-bottom: 0;
            padding-{{ $isRtl ? 'left' : 'right' }}: 46px;
        }

        .hdr-student-row {
            font-size: {{ $fontSize }}pt;
            font-weight: 700;
            color: #000000;
            line-height: 1.24;
            margin-top: 2px;
            display: flex;
            align-items: baseline;
            gap: 3px;
            width: 100%;
            position: relative;
            z-index: 2;
            white-space: nowrap;
        }

        .hdr-dots-name {
            flex: 0 1 155px;
            width: 155px;
            min-width: 70px;
            border-bottom: 2.2px dotted #000000;
            display: inline-block;
        }

        .hdr-dots-group {
            width: 18px;
            flex-shrink: 0;
            border-bottom: 2.2px dotted #000000;
            display: inline-block;
        }

        /* Signature Overlapping Score Circle */
        .score-circle {
            position: absolute;
            bottom: -43px;
            {{ $isRtl ? 'left: 4px;' : 'right: 4px;' }}
            width: 84px;
            height: 84px;
            border-radius: 50%;
            border: 1.2px solid #000000;
            background: transparent;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            padding-bottom: 12px;
            font-weight: 700;
            font-size: {{ $fontSize + 0.5 }}pt;
            line-height: 1;
            z-index: 10;
            pointer-events: none;
        }

        /* Thin-Bordered Body Frame */
        .exam-body-box {
            flex: 1;
            border-left: 1.2px solid #000000;
            border-right: 1.2px solid #000000;
            border-bottom: 1.2px solid #000000;
            padding: 20px 14px 18px;
            display: flex;
            flex-direction: column;
        }

        .exam-questions-wrap {
            flex: 1;
        }

        .exam-note {
            font-size: {{ max(9, $fontSize - 0.5) }}pt;
            font-style: italic;
            color: #1e293b;
            margin-bottom: 8px;
            padding-{{ $isRtl ? 'left' : 'right' }}: 98px;
        }

        /* Question Block */
        .question-block {
            padding: 4px 0;
            page-break-inside: avoid;
        }

        .question-divider {
            border: none;
            border-top: 1.3px dashed #000000;
            margin: 12px 0;
        }

        .q-header {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 8px;
        }

        .q-header.first-q {
            padding-{{ $isRtl ? 'left' : 'right' }}: 98px;
        }

        .q-title {
            font-weight: 700;
            font-size: {{ $fontSize + 0.5 }}pt;
            color: #000000;
        }

        .q-marks {
            font-weight: 700;
            font-size: {{ $fontSize }}pt;
            color: #000000;
            white-space: nowrap;
        }

        .q-image-wrap {
            text-align: center;
            margin: 8px 0;
        }

        .q-image-wrap img {
            max-width: 100%;
            border: 1px solid #94a3b8;
            border-radius: 4px;
            padding: 3px;
            background: #fff;
            object-fit: contain;
        }

        /* MCQ */
        .mcq-list {
            list-style: none;
            margin: 0;
            padding: 0;
            padding-{{ $isRtl ? 'right' : 'left' }}: 8px;
        }

        .mcq-item {
            margin-bottom: 12px;
        }

        .mcq-stem {
            margin-bottom: 4px;
        }

        .mcq-options {
            padding-{{ $isRtl ? 'right' : 'left' }}: 16px;
            font-weight: 700;
            font-size: {{ $fontSize }}pt;
            color: #000000;
            line-height: 1.6;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            column-gap: 20px;
            row-gap: 4px;
        }

        /* Math Fraction Layout */
        .math-frac {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            vertical-align: middle;
            margin: 0 3px;
            line-height: 1.05;
            font-size: 0.86em;
        }
        .math-frac-num {
            border-bottom: 1.1px solid #000000;
            padding: 0 3px 1px;
        }
        .math-frac-den {
            padding: 1px 3px 0;
        }

        /* Word Bank for Fill in the Blanks */
        .word-bank {
            font-weight: 700;
            font-size: {{ $fontSize }}pt;
            color: #000000;
            line-height: 1.7;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            column-gap: 20px;
            row-gap: 6px;
            margin: 6px 0 12px;
            padding: 0 8px;
        }

        /* True / False */
        .tf-list {
            list-style: none;
            margin: 6px 0 0;
            padding: 0;
            padding-{{ $isRtl ? 'right' : 'left' }}: 8px;
        }

        .tf-item {
            margin-bottom: 14px;
        }

        .tf-num {
            font-weight: 700;
            margin-{{ $isRtl ? 'left' : 'right' }}: 6px;
        }

        /* Code Output Grid */
        .code-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 6px;
            direction: ltr;
            text-align: left;
        }

        .code-card {
            border: 1.2px solid #000000;
            border-radius: 4px;
            background: #ffffff;
            padding: 7px 9px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .code-badge {
            display: inline-block;
            font-weight: 700;
            font-size: {{ max(8.5, $fontSize - 1) }}pt;
            color: #000000;
            border: 1px solid #000000;
            border-radius: 3px;
            padding: 0 6px;
            margin-bottom: 4px;
            width: fit-content;
        }

        .code-pre {
            margin: 0;
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: {{ max(8, $fontSize - 1.5) }}pt;
            line-height: 1.32;
            white-space: pre-wrap;
            word-break: break-word;
            color: #000000;
        }

        .code-output-box {
            margin-top: 8px;
            padding-top: 5px;
            border-top: 1px dashed #000000;
            font-weight: 700;
            font-size: {{ max(9, $fontSize - 0.5) }}pt;
            min-height: 28px;
        }

        /* Sub-Questions (A\, B\) */
        .sub-q-item {
            margin-bottom: 10px;
            padding-{{ $isRtl ? 'right' : 'left' }}: 12px;
        }

        .sub-q-item.extra-spacing-1 {
            margin-bottom: 24px;
        }

        .sub-q-item.extra-spacing-2 {
            margin-bottom: 44px;
        }

        .sub-q-item.extra-spacing-3 {
            margin-bottom: 68px;
        }

        .sub-q-extra-gap-1 {
            height: 32px;
        }

        .sub-q-extra-gap-2 {
            height: 58px;
        }

        .sub-q-extra-gap-3 {
            height: 92px;
        }

        .sub-q-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 10px;
        }

        .sub-q-marks {
            font-weight: 700;
            white-space: nowrap;
        }

        .answer-lines {
            margin-top: 4px;
            padding-{{ $isRtl ? 'right' : 'left' }}: 22px;
        }

        .answer-lines.extra-spacing-1 {
            margin-top: 12px;
        }

        .answer-lines.extra-spacing-2 {
            margin-top: 18px;
        }

        .answer-lines.extra-spacing-3 {
            margin-top: 24px;
        }

        .answer-line {
            height: 22px;
            display: flex;
            align-items: flex-end;
            margin-bottom: 3px;
        }

        .answer-lines.extra-spacing-1 .answer-line {
            height: 32px;
            margin-bottom: 12px;
        }

        .answer-lines.extra-spacing-2 .answer-line {
            height: 44px;
            margin-bottom: 18px;
        }

        .answer-lines.extra-spacing-3 .answer-line {
            height: 58px;
            margin-bottom: 24px;
        }

        /* Matching Plain Text Layout */
        .matching-plain {
            margin-top: 8px;
            padding-{{ $isRtl ? 'right' : 'left' }}: 10px;
        }

        .matching-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 28px;
            margin-bottom: 8px;
            align-items: baseline;
        }

        .matching-heading {
            font-weight: 700;
            margin-bottom: 6px;
        }

        /* Practical / Essay */
        .q-body-text {
            padding-{{ $isRtl ? 'right' : 'left' }}: 10px;
            white-space: pre-line;
            margin-bottom: 6px;
        }

        .practical-steps {
            list-style: none;
            margin: 4px 0 0;
            padding: 0;
            padding-{{ $isRtl ? 'right' : 'left' }}: 18px;
        }

        .practical-steps li {
            margin-bottom: 5px;
        }

        /* Footer */
        .exam-footer {
            margin-top: auto;
            padding-top: 8px;
            page-break-inside: avoid;
        }

        .good-luck {
            text-align: center;
            font-weight: 700;
            font-size: {{ $fontSize + 0.5 }}pt;
            margin: 6px 0 12px;
        }

        .signatures-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            text-align: center;
        }

        .sig-label {
            font-weight: 700;
            margin-bottom: 3px;
        }

        .print-page-border {
            display: none;
        }

        .print-flow-table,
        .print-flow-table > tbody,
        .print-flow-table > tbody > tr,
        .print-flow-table > tbody > tr > td {
            display: contents;
        }

        .print-spacer-head,
        .print-spacer-foot {
            display: none;
        }

        @media print {
            body {
                background: #ffffff;
            }
            .print-toolbar {
                display: none !important;
            }
            .print-page-border {
                display: block;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                border: 1.2px solid #000000;
                pointer-events: none;
                z-index: 999;
            }
            .paper-sheet {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            .exam-frame {
                display: block;
                min-height: auto;
            }
            .exam-body-box {
                display: block;
                border: none;
                padding: 8px 14px 6px;
                overflow: visible;
            }
            .print-flow-table {
                display: table;
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
            }
            .print-flow-table > tbody {
                display: table-row-group;
            }
            .print-flow-table > tbody > tr {
                display: table-row;
            }
            .print-flow-table > tbody > tr > td {
                display: table-cell;
                padding: 0;
                vertical-align: top;
            }
            .print-spacer-head {
                display: table-header-group;
            }
            .print-spacer-foot {
                display: table-footer-group;
            }
            .print-page-spacer-top {
                height: 10px;
            }
            .print-page-spacer-bottom {
                height: 12px;
            }
            .exam-questions-wrap {
                display: block;
            }
            .exam-footer {
                margin-top: var(--print-footer-push, 16px);
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .question-divider.hide-print-divider {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <div class="toolbar-title">
            <span>📄</span>
            <span>{{ $paper->subject_label ?: $subject->name }} — {{ $titleText }}</span>
        </div>
        <div class="toolbar-actions">
            <button type="button" class="tb-btn tb-btn-print" onclick="updatePrintDividers(); window.print();">🖨️ چاپکردن / PDF</button>
            <a href="{{ route('teacher.subject.exam-papers.word', ['subject' => $subject->id, 'examPaper' => $paper->id]) }}" class="tb-btn tb-btn-word">📘 داگرتنی Word</a>
            <a href="{{ route('teacher.subject.exam-papers.edit', ['subject' => $subject->id, 'examPaper' => $paper->id]) }}" class="tb-btn tb-btn-back">↩ گەڕانەوە بۆ دەستکاری</a>
        </div>
    </div>

    <div class="print-page-border" aria-hidden="true"></div>

    <div class="paper-sheet">
        <div class="exam-frame">
            {{-- Thick-Bordered 3-Column Header Box --}}
            <div class="exam-header-box">
                <div class="hdr-col-start">
                    <div class="hdr-line"><bdi>{{ $paper->institute_name }}</bdi></div>
                    <div class="hdr-line">{{ $labels['stage'] }} <bdi>{{ $paper->stage_label ?: '—' }}</bdi></div>
                    <div class="hdr-line hdr-title-line"><bdi>{{ $titleText }}</bdi></div>
                    @if($paper->show_student_info)
                        <div class="hdr-student-row">
                            <span>{{ $labels['name'] }}</span>
                            <span class="hdr-dots-name"></span>
                            <span>{{ $labels['group'] }}</span>
                            <span class="hdr-dots-group"></span>
                        </div>
                    @endif
                </div>

                <div class="hdr-col-center">
                    <img src="{{ $logoUrl }}" alt="PIR Logo" class="hdr-logo" />
                </div>

                <div class="hdr-col-end">
                    <div class="hdr-line">{{ $labels['subject'] }} <bdi>{{ $paper->subject_label ?: $subject->name }}</bdi></div>
                    <div class="hdr-line">{{ $labels['time'] }} <bdi>{{ $locNum($paper->exam_time ?: '1 Hour') }}</bdi></div>
                    <div class="hdr-line">{{ $labels['date'] }} <bdi dir="ltr">{{ $dateStr }}</bdi></div>
                    <div class="hdr-line hdr-year-line">
                        @if($lang === 'en')
                            {{ $labels['year'] }} ({{ $yearSpaced }})
                        @else
                            {{ $labels['year'] }} <bdi dir="ltr">({{ $locNum($yearSpaced) }})</bdi>
                        @endif
                    </div>
                </div>

                {{-- Overlapping Score Circle --}}
                <div class="score-circle">
                    <span>{{ $fmtNum($paper->total_marks) }}</span>
                </div>
            </div>

            {{-- Thin-Bordered Body Frame --}}
            <div class="exam-body-box">
                <table class="print-flow-table">
                    <thead class="print-spacer-head">
                        <tr><td><div class="print-page-spacer-top"></div></td></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                <div class="exam-questions-wrap">
                    @if(trim((string) $paper->note) !== '')
                        <div class="exam-note">
                            <strong>{{ $labels['note'] }}</strong> {{ $paper->note }}
                        </div>
                    @endif

                    @foreach($questions as $qIdx => $q)
                        @php
                            $qType = $q['type'] ?? 'essay';
                            $qMarks = (float) ($q['marks'] ?? 0);
                            $imgUrl = trim((string) ($q['image_url'] ?? ''));
                            $imgScale = max(20, min(100, (int) ($q['image_scale'] ?? 75)));
                            $imgPos = (($q['image_position'] ?? 'below') === 'above') ? 'above' : 'below';
                            $imgMaxH = (int) round(($imgScale / 100) * 320);
                        @endphp

                        @if($qIdx > 0)
                            <div class="question-block">
                                <hr class="question-divider" />
                        @else
                            <div class="question-block">
                        @endif
                            <div class="q-header {{ $qIdx === 0 ? 'first-q' : '' }}">
                                <div class="q-title">{{ $labels['qPrefix'] }}{{ $locNum($qIdx + 1) }}\ {!! $fmtMath($q['title'] ?? '') !!}</div>
                                @if($qMarks > 0)
                                    <div class="q-marks">{{ $marksLabel($qMarks) }}</div>
                                @endif
                            </div>

                            @if($imgUrl !== '' && $imgPos === 'above')
                                <div class="q-image-wrap">
                                    <img src="{{ $imgUrl }}" alt="Question Figure" style="width: {{ $imgScale }}%; max-height: {{ $imgMaxH }}px;" />
                                </div>
                            @endif

                            @if($qType === 'mcq')
                                <ul class="mcq-list">
                                    @foreach(($q['items'] ?? []) as $iIdx => $item)
                                        @php
                                            $opts = array_values(array_filter(array_map('trim', $item['options'] ?? []), fn($v) => $v !== ''));
                                        @endphp
                                        <li class="mcq-item">
                                            <div class="mcq-stem">{{ $locNum($iIdx + 1) }}. {!! $fmtMath($item['text'] ?? '') !!}</div>
                                            @if(!empty($opts))
                                                <div class="mcq-options">
                                                    <span>(</span>
                                                    @foreach($opts as $oIdx => $opt)
                                                        @php $cleanOpt = str_starts_with($opt, '-') ? ltrim(substr($opt, 1)) : $opt; @endphp
                                                        <bdi>{!! $fmtMath($capOptWord($cleanOpt)) !!}</bdi>
                                                        @if($oIdx < count($opts) - 1)
                                                            <span>{{ $isRtl ? '،' : ',' }}</span>
                                                        @endif
                                                    @endforeach
                                                    <span>)</span>
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>

                            @elseif($qType === 'true_false')
                                @php $showBox = !empty($q['show_tf_box']); @endphp
                                <ul class="tf-list">
                                    @foreach(($q['items'] ?? []) as $iIdx => $item)
                                        @php $txt = is_array($item) ? ($item['text'] ?? '') : $item; @endphp
                                        <li class="tf-item">
                                            @if($showBox) ( &nbsp;&nbsp;&nbsp;&nbsp; ) &nbsp; @endif
                                            <span class="tf-num">{{ $locNum($iIdx + 1) }}.</span>{!! $fmtMath($txt) !!}
                                        </li>
                                    @endforeach
                                </ul>

                            @elseif($qType === 'code_output')
                                <div class="code-grid">
                                    @foreach(($q['code_blocks'] ?? []) as $cIdx => $block)
                                        <div class="code-card">
                                            <div>
                                                <span class="code-badge">{{ $locNum($cIdx + 1) }}</span>
                                                <pre class="code-pre">{{ $block['code'] ?? '' }}</pre>
                                            </div>
                                            <div class="code-output-box">
                                                {{ trim((string) ($block['output_label'] ?? '')) ?: 'Output:' }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                            @elseif($qType === 'sub_questions')
                                @foreach(($q['sub_questions'] ?? []) as $sIdx => $sub)
                                    @php
                                        $letter = trim((string) ($sub['label'] ?? '')) ?: ($labels['letters'][$sIdx] ?? ($sIdx + 1));
                                        $subMarks = (float) ($sub['marks'] ?? 0);
                                        $linesCount = max(0, min(15, (int) ($sub['answer_lines'] ?? 0)));
                                        $numberedLines = !empty($sub['numbered_lines']);
                                        $rawSpacing = $sub['extra_spacing'] ?? 0;
                                        $spacingLevel = is_numeric($rawSpacing)
                                            ? max(0, min(3, (int) $rawSpacing))
                                            : (!empty($rawSpacing) ? 1 : 0);
                                    @endphp
                                    <div class="sub-q-item {{ $spacingLevel > 0 ? 'extra-spacing-' . $spacingLevel : '' }}">
                                        <div class="sub-q-row">
                                            <div><strong>{{ $letter }}\</strong> {{ $sub['text'] ?? '' }}</div>
                                            @if($subMarks > 0)
                                                <div class="sub-q-marks">{{ $marksLabel($subMarks) }}</div>
                                            @endif
                                        </div>
                                        @if($linesCount > 0)
                                            <div class="answer-lines {{ $spacingLevel > 0 ? 'extra-spacing-' . $spacingLevel : '' }}">
                                                @for($l = 1; $l <= $linesCount; $l++)
                                                    <div class="answer-line">
                                                        @if($numberedLines) <span>{{ $locNum($l) }}-</span> @endif
                                                    </div>
                                                @endfor
                                            </div>
                                        @elseif($spacingLevel > 0)
                                            <div class="sub-q-extra-gap-{{ $spacingLevel }}"></div>
                                        @endif
                                    </div>
                                @endforeach

                            @elseif($qType === 'fill_blank')
                                @php
                                    $rawWb = $q['word_bank'] ?? '';
                                    $wbWords = is_array($rawWb)
                                        ? array_values(array_filter(array_map('trim', $rawWb), fn($v) => $v !== ''))
                                        : array_values(array_filter(array_map('trim', preg_split('/[,،]+/u', (string) $rawWb) ?: []), fn($v) => $v !== ''));
                                @endphp
                                @if(!empty($wbWords))
                                    <div class="word-bank">
                                        <span>(</span>
                                        @foreach($wbWords as $wIdx => $word)
                                            <bdi>{{ $capEnWords($word) }}</bdi>
                                            @if($wIdx < count($wbWords) - 1)
                                                <span>{{ $isRtl ? '،' : ',' }}</span>
                                            @endif
                                        @endforeach
                                        <span>)</span>
                                    </div>
                                @endif
                                <ul class="tf-list">
                                    @foreach(($q['items'] ?? []) as $iIdx => $item)
                                        @php
                                            $txt = is_array($item) ? ($item['text'] ?? '') : $item;
                                            $txt = (string) preg_replace('/_{11,}/', '__________', (string) $txt);
                                        @endphp
                                        <li class="tf-item"><span class="tf-num">{{ $locNum($iIdx + 1) }}.</span>{!! $fmtMath($txt) !!}</li>
                                    @endforeach
                                </ul>

                            @elseif($qType === 'matching')
                                @php $mLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J']; @endphp
                                <div class="matching-plain">
                                    <div class="matching-row matching-heading">
                                        <div>{{ $labels['colA'] }}</div>
                                        <div>{{ $labels['colB'] }}</div>
                                    </div>
                                    @foreach(($q['pairs'] ?? []) as $pIdx => $pair)
                                        <div class="matching-row">
                                            <div><strong>{{ $locNum($pIdx + 1) }}.</strong> {!! $fmtMath($pair['left'] ?? '') !!}</div>
                                            <div><strong>{{ $mLetters[$pIdx] ?? ($pIdx + 1) }}.</strong> {!! $fmtMath($pair['right'] ?? '') !!}</div>
                                        </div>
                                    @endforeach
                                </div>

                            @elseif($qType === 'practical_task')
                                @if(trim((string) ($q['body'] ?? '')) !== '')
                                    <div class="q-body-text">{!! $fmtMath($q['body']) !!}</div>
                                @endif
                                @if(!empty($q['steps']))
                                    <ol class="practical-steps">
                                        @foreach($q['steps'] as $sIdx => $step)
                                            @php
                                                $stText = is_array($step) ? ($step['text'] ?? '') : $step;
                                                $stMarks = is_array($step) ? (float) ($step['marks'] ?? 0) : 0;
                                            @endphp
                                            <li>
                                                <span class="tf-num">{{ $locNum($sIdx + 1) }}.</span>{!! $fmtMath($stText) !!}
                                                @if($stMarks > 0)
                                                    <strong>{{ $marksLabel($stMarks) }}</strong>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                @endif

                            @else
                                @if(trim((string) ($q['body'] ?? '')) !== '')
                                    <div class="q-body-text">{!! $fmtMath($q['body']) !!}</div>
                                @endif
                                @php $linesCount = max(0, min(15, (int) ($q['answer_lines'] ?? 0))); @endphp
                                @if($linesCount > 0)
                                    <div class="answer-lines">
                                        @for($l = 1; $l <= $linesCount; $l++)
                                            <div class="answer-line"></div>
                                        @endfor
                                    </div>
                                @endif
                            @endif

                            @if($imgUrl !== '' && $imgPos !== 'above')
                                <div class="q-image-wrap">
                                    <img src="{{ $imgUrl }}" alt="Question Figure" style="width: {{ $imgScale }}%; max-height: {{ $imgMaxH }}px;" />
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Footer --}}
                <div class="exam-footer">
                    <hr class="question-divider" />
                    @if(trim((string) $paper->good_luck_text) !== '')
                        <div class="good-luck">{{ $paper->good_luck_text }}</div>
                    @endif
                    <div class="signatures-grid">
                        <div>
                            <div class="sig-label">{{ $paper->examiner_label }}</div>
                            <div>{{ $paper->examiner_name }}</div>
                        </div>
                        <div>
                            <div class="sig-label">{{ $paper->member_label }}</div>
                            <div>{{ $paper->member_name }}</div>
                        </div>
                    </div>
                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="print-spacer-foot">
                        <tr><td><div class="print-page-spacer-bottom"></div></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <script>
        function updatePrintDividers() {
            const probe = document.createElement('div');
            probe.style.cssText = 'position:absolute;visibility:hidden;width:100mm;height:0;padding:0;margin:0;border:0;';
            document.body.appendChild(probe);
            const pxPerMm = probe.getBoundingClientRect().width / 100;
            document.body.removeChild(probe);

            if (!pxPerMm || pxPerMm <= 0) return;

            // A4 height (297mm) minus @page top+bottom margins (8mm * 2 = 16mm)
            const pageHeight = 281 * pxPerMm;
            const headerEl = document.querySelector('.exam-header-box');
            const noteEl = document.querySelector('.exam-note');
            const blocks = Array.from(document.querySelectorAll('.exam-questions-wrap > .question-block'));
            const footerEl = document.querySelector('.exam-footer');

            document.querySelectorAll('.question-divider.hide-print-divider').forEach((hr) => {
                hr.classList.remove('hide-print-divider');
            });
            if (footerEl) {
                footerEl.style.removeProperty('--print-footer-push');
            }

            const headerH = headerEl ? headerEl.getBoundingClientRect().height : 0;
            const noteH = noteEl ? (noteEl.getBoundingClientRect().height + 8) : 0;
            const bodyPadTop = 8;
            const bodyPadBottom = 6;
            const spacerTop = 10;
            const spacerBottom = 12;
            const safety = 18;

            let available = pageHeight - headerH - bodyPadTop - bodyPadBottom - spacerTop - spacerBottom - safety;
            const nextPageAvailable = pageHeight - spacerTop - spacerBottom - safety;
            let used = noteH;

            blocks.forEach((block, idx) => {
                const hr = block.querySelector(':scope > .question-divider');
                const blockH = block.getBoundingClientRect().height;
                const hrH = hr ? (hr.getBoundingClientRect().height + 24) : 0;

                if (idx > 0 && used + blockH > available) {
                    if (hr) hr.classList.add('hide-print-divider');
                    available = nextPageAvailable;
                    used = Math.max(0, blockH - hrH);
                } else {
                    used += blockH;
                }
            });

            if (footerEl) {
                const footerHr = footerEl.querySelector(':scope > .question-divider');
                const baseFooterH = footerEl.getBoundingClientRect().height;
                const minGap = 16;

                if (used + baseFooterH + minGap > available) {
                    if (footerHr) footerHr.classList.add('hide-print-divider');
                    const hrH = footerHr ? (footerHr.getBoundingClientRect().height + 24) : 0;
                    const cleanFooterH = Math.max(0, baseFooterH - hrH);
                    const push = Math.max(minGap, Math.floor(nextPageAvailable - cleanFooterH - 14));
                    footerEl.style.setProperty('--print-footer-push', `${push}px`);
                } else {
                    const push = Math.max(minGap, Math.floor(available - used - baseFooterH - 14));
                    footerEl.style.setProperty('--print-footer-push', `${push}px`);
                }
            }
        }

        window.addEventListener('load', updatePrintDividers);
        window.addEventListener('beforeprint', updatePrintDividers);
    </script>
</body>
</html>
