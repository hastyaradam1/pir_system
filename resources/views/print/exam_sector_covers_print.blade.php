<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>بەرگی کەرتەکان - {{ $schedule->institute_name }}</title>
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
            size: A4 landscape;
            margin: 8mm;
        }

        * {
            box-sizing: border-box;
            font-family: 'NRT', 'NRT Reg', 'Tahoma', sans-serif;
            font-weight: normal;
        }

        html, body {
            font-family: 'NRT', 'NRT Reg', 'Tahoma', sans-serif;
            direction: rtl;
            color: #111827;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }

        .page-wrapper {
            width: 100%;
            max-width: 297mm;
            margin: 0 auto;
            padding: 8px;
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
            margin: 0 4px;
        }

        .cover-page {
            width: 100%;
            min-height: 192mm;
            border: 2.5pt solid #1e3a5f;
            border-radius: 4px;
            padding: 10mm 16mm;
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            page-break-inside: avoid;
            break-inside: avoid;
            background: #f8fafc;
        }

        .cover-page:last-of-type {
            margin-bottom: 0;
        }

        .cover-page-break {
            page-break-before: always;
            break-before: page;
        }

        .cover-institute {
            font-size: 16pt;
            color: #1e3a5f;
            margin: 0 0 12px 0;
            padding-bottom: 8px;
            border-bottom: 1.5pt solid #cbd5e1;
            width: 75%;
            font-weight: normal;
        }

        .cover-sector {
            font-size: 34pt;
            color: #1e3a5f;
            margin: 8px 0 10px 0;
            line-height: 1.25;
            font-weight: normal;
        }

        .cover-time {
            font-size: 21pt;
            color: #0f172a;
            margin: 0 0 14px 0;
            line-height: 1.25;
            font-weight: normal;
        }

        .cover-grades {
            width: 100%;
            margin: 2px 0 10px 0;
        }

        .cover-grade-line {
            font-size: 18pt;
            color: #111827;
            margin: 0 0 6px 0;
            line-height: 1.3;
            font-weight: normal;
        }

        .cover-total {
            font-size: 22pt;
            color: #1e3a5f;
            margin: 10px 0 0 0;
            padding-top: 8px;
            border-top: 1.5pt dashed #cbd5e1;
            width: 60%;
            line-height: 1.25;
            font-weight: normal;
        }

        .dense-4 .cover-sector { font-size: 29pt; }
        .dense-4 .cover-time { font-size: 18.5pt; margin-bottom: 10px; }
        .dense-4 .cover-grade-line { font-size: 15.5pt; margin-bottom: 4px; }
        .dense-4 .cover-total { font-size: 19pt; }

        .dense-6 .cover-sector { font-size: 25pt; }
        .dense-6 .cover-time { font-size: 16.5pt; margin-bottom: 8px; }
        .dense-6 .cover-grade-line { font-size: 13.5pt; margin-bottom: 3px; }
        .dense-6 .cover-total { font-size: 17pt; }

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
            .cover-page {
                margin-bottom: 0 !important;
                height: 192mm;
                min-height: 192mm;
                max-height: 192mm;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .cover-page-break {
                page-break-before: always !important;
                break-before: page !important;
            }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="print-actions">
            <button class="btn-print" onclick="window.print()">پرێنتکردنی بەرگی کەرتەکان (A4 پانی) — {{ count($pages) }} پەڕە</button>
            <button class="btn-close" onclick="window.close()">داخستن</button>
        </div>

        @forelse($pages as $pIdx => $page)
        @php
            $grades = $page['grades'] ?? [];
            $gCount = count($grades);
            $densityClass = $gCount > 5 ? 'dense-6' : ($gCount > 3 ? 'dense-4' : '');

            $slotThemes = [
                ['bg' => '#fef9c3', 'border' => '#ca8a04', 'accent' => '#854d0e'], // Soft yellow
                ['bg' => '#e0f2fe', 'border' => '#0284c7', 'accent' => '#075985'], // Soft sky blue
                ['bg' => '#dcfce7', 'border' => '#16a34a', 'accent' => '#166534'], // Soft mint green
                ['bg' => '#f3e8ff', 'border' => '#9333ea', 'accent' => '#6b21a8'], // Soft lavender
                ['bg' => '#ffe4e6', 'border' => '#e11d48', 'accent' => '#9f1239'], // Soft rose
            ];
            $tIdx = abs((int) ($page['slot_index'] ?? $pIdx)) % count($slotThemes);
            $theme = $slotThemes[$tIdx];
            $rawBg = trim((string) ($page['header_bg'] ?? ''));
            $hasCustomBg = $rawBg !== '' && strtolower($rawBg) !== '#ffffff' && strtolower($rawBg) !== '#f8fafc';
            $bgCss = $hasCustomBg ? $rawBg : $theme['bg'];
            $borderCss = $hasCustomBg ? $rawBg : $theme['border'];
            $accentCss = $hasCustomBg ? '#1e3a5f' : $theme['accent'];
        @endphp
        <div
            class="cover-page {{ $densityClass }} @if(!$loop->first) cover-page-break @endif"
            style="background-color: {{ $bgCss }}; border-color: {{ $borderCss }};"
        >
            <h1 class="cover-institute" style="color: {{ $accentCss }}; border-bottom-color: {{ $borderCss }};">{{ $schedule->institute_name }}</h1>

            <div class="cover-sector" style="color: {{ $accentCss }};">{{ $page['sector_title'] }}</div>

            @if(!empty($page['time']))
            <div class="cover-time">کاتژمێر {{ $page['time'] }}</div>
            @endif

            <div class="cover-grades">
                @foreach($grades as $g)
                <div class="cover-grade-line">{{ $g['label'] }} ({{ $g['count_display'] }}) خوێندکار</div>
                @endforeach
            </div>

            <div class="cover-total" style="color: {{ $accentCss }}; border-top-color: {{ $borderCss }};">کۆی گشتی ({{ $page['total_display'] }})</div>
        </div>
        @empty
            <p style="text-align: center; padding: 40px;">
                هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی بەرگی کەرتەکان.
            </p>
        @endforelse
    </div>
</body>
</html>
