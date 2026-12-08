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
            margin: 7mm;
        }

        * {
            box-sizing: border-box;
            font-family: 'NRT', 'NRT Reg', 'Tahoma', sans-serif;
            font-weight: normal;
        }

        html, body {
            font-family: 'NRT', 'NRT Reg', 'Tahoma', sans-serif;
            direction: rtl;
            color: #0f172a;
            background: #e2e8f0;
            margin: 0;
            padding: 0;
        }

        .page-wrapper {
            width: 100%;
            max-width: 286mm;
            margin: 0 auto;
            padding: 12px 8px 24px;
        }

        .print-actions {
            text-align: center;
            margin-bottom: 14px;
            padding: 10px 14px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }

        .btn-print {
            background: #1e3a5f;
            color: #ffffff;
            border: none;
            padding: 8px 22px;
            border-radius: 7px;
            cursor: pointer;
            font-family: 'NRT', sans-serif;
            font-size: 13.5px;
            margin: 0 4px;
        }

        .btn-close {
            background: #e2e8f0;
            color: #1e293b;
            border: none;
            padding: 8px 18px;
            border-radius: 7px;
            cursor: pointer;
            font-family: 'NRT', sans-serif;
            font-size: 13.5px;
            margin: 0 4px;
        }

        .cover-page {
            position: relative;
            isolation: isolate;
            width: 100%;
            height: 194mm;
            min-height: 194mm;
            max-height: 194mm;
            background: #ffffff;
            border: 2.5pt solid var(--accent, #1e3a5f);
            border-radius: 6px;
            padding: 8mm 14mm;
            margin-bottom: 18px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            text-align: center;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.10);
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .cover-page::before {
            content: "";
            position: absolute;
            inset: 3.5mm;
            border: 1pt solid var(--accent-soft-border, #cbd5e1);
            border-radius: 3px;
            pointer-events: none;
            z-index: 1;
        }

        .cover-page::after {
            content: "";
            position: absolute;
            inset: 0;
            background: center / 118mm auto no-repeat url("{{ asset('images/logo/images.png') }}");
            opacity: 0.055;
            pointer-events: none;
            z-index: 0;
        }

        .cover-page:last-of-type {
            margin-bottom: 0;
        }

        .cover-page-break {
            page-break-before: always;
            break-before: page;
        }

        .cover-top-strip {
            position: relative;
            z-index: 2;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 0 6mm 3.5mm;
            border-bottom: 1.5pt solid var(--accent-soft-border, #cbd5e1);
        }

        .cover-logo-box {
            width: 150px;
            height: 78px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cover-logo-box.is-wazarat {
            justify-content: flex-start;
        }

        .cover-logo-box.is-wazarat img {
            width: auto;
            height: 76px;
            max-width: 148px;
            object-fit: contain;
        }

        .cover-logo-box.is-institute {
            justify-content: flex-end;
        }

        .cover-logo-box.is-institute img {
            width: 64px;
            height: 64px;
            object-fit: contain;
        }

        .cover-header-text {
            flex: 1;
            text-align: center;
        }

        .cover-institute {
            font-size: 20pt;
            color: var(--accent, #1e3a5f);
            margin: 0;
            line-height: 1.25;
        }

        .cover-schedule-title {
            font-size: 13.5pt;
            color: #475569;
            margin: 2px 0 0;
            line-height: 1.3;
        }

        .cover-center {
            position: relative;
            z-index: 2;
            width: 100%;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3mm 0;
        }

        .cover-sector-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            margin-bottom: 4mm;
        }

        .sector-ornament {
            width: 34px;
            height: 2px;
            background: var(--accent, #1e3a5f);
            opacity: 0.45;
            border-radius: 2px;
        }

        .cover-sector {
            font-size: 48pt;
            color: var(--accent, #1e3a5f);
            margin: 0;
            line-height: 1.15;
            letter-spacing: 0.2px;
        }

        .cover-time-pill {
            display: inline-block;
            background: var(--accent-tint, #eff6ff);
            color: var(--accent, #1e3a5f);
            border: 1.2pt solid var(--accent-soft-border, #bfdbfe);
            border-radius: 999px;
            padding: 5px 34px;
            font-size: 23pt;
            line-height: 1.3;
            margin-bottom: 5mm;
        }

        .cover-grades-card {
            width: 84%;
            max-width: 215mm;
            background: rgba(255, 255, 255, 0.88);
            border: 1pt solid #cbd5e1;
            border-radius: 8px;
            overflow: hidden;
        }

        .cover-grade-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 3mm 8mm;
            border-bottom: 0.75pt solid #e2e8f0;
            font-size: 22pt;
            line-height: 1.35;
            color: #0f172a;
        }

        .cover-grade-row:nth-child(even) {
            background: #f8fafc;
        }

        .cover-grade-row:last-child {
            border-bottom: none;
        }

        .grade-name {
            text-align: right;
            color: #0f172a;
        }

        .grade-count-badge {
            background: var(--accent-tint, #eff6ff);
            color: var(--accent, #1e3a5f);
            border: 0.75pt solid var(--accent-soft-border, #bfdbfe);
            border-radius: 6px;
            padding: 2px 18px;
            font-size: 20pt;
            white-space: nowrap;
        }

        .cover-footer {
            position: relative;
            z-index: 2;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding-top: 2.5mm;
        }

        .cover-total-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            background: var(--accent, #1e3a5f);
            color: #ffffff;
            border-radius: 8px;
            padding: 6px 40px;
            font-size: 24pt;
            line-height: 1.3;
        }

        /* Dense scaling for sectors with 4+ or 6+ grades */
        .dense-4 .cover-sector { font-size: 40pt; }
        .dense-4 .cover-sector-wrap { margin-bottom: 2.5mm; }
        .dense-4 .cover-time-pill { font-size: 19.5pt; padding: 4px 28px; margin-bottom: 3.5mm; }
        .dense-4 .cover-grade-row { font-size: 18.5pt; padding: 2mm 7mm; }
        .dense-4 .grade-count-badge { font-size: 17pt; padding: 1px 15px; }
        .dense-4 .cover-total-pill { font-size: 21pt; padding: 5px 34px; }

        .dense-6 .cover-sector { font-size: 33pt; }
        .dense-6 .cover-sector-wrap { margin-bottom: 2mm; }
        .dense-6 .cover-time-pill { font-size: 17pt; padding: 3px 22px; margin-bottom: 2.5mm; }
        .dense-6 .cover-grade-row { font-size: 15.5pt; padding: 1.5mm 6mm; }
        .dense-6 .grade-count-badge { font-size: 14.5pt; padding: 1px 12px; }
        .dense-6 .cover-total-pill { font-size: 18.5pt; padding: 4px 28px; }

        @media print {
            html, body {
                background: #ffffff !important;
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
                box-shadow: none !important;
                height: 194mm;
                min-height: 194mm;
                max-height: 194mm;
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
                ['accent' => '#1e3a5f', 'tint' => '#eff6ff', 'softBorder' => '#93c5fd'], // Classic Navy (Hour 1)
                ['accent' => '#166534', 'tint' => '#f0fdf4', 'softBorder' => '#86efac'], // Deep Emerald (Hour 2)
                ['accent' => '#5b21b6', 'tint' => '#f5f3ff', 'softBorder' => '#c4b5fd'], // Royal Indigo (Hour 3)
                ['accent' => '#9a3412', 'tint' => '#fff7ed', 'softBorder' => '#fdba74'], // Warm Terracotta (Hour 4)
            ];
            $tIdx = abs((int) ($page['slot_index'] ?? $pIdx)) % count($slotThemes);
            $theme = $slotThemes[$tIdx];
        @endphp
        <div
            class="cover-page {{ $densityClass }} @if(!$loop->first) cover-page-break @endif"
            style="--accent: {{ $theme['accent'] }}; --accent-tint: {{ $theme['tint'] }}; --accent-soft-border: {{ $theme['softBorder'] }};"
        >
            <div class="cover-top-strip">
                <div class="cover-logo-box is-wazarat">
                    <img src="{{ asset('images/logo/wazarat_logo.png') }}" alt="لۆگۆی وەزارەت" />
                </div>
                <div class="cover-header-text">
                    <h1 class="cover-institute">{{ $schedule->institute_name }}</h1>
                    <p class="cover-schedule-title">{{ $schedule->title }}</p>
                </div>
                <div class="cover-logo-box is-institute">
                    <img src="{{ asset('images/logo/images.png') }}" alt="لۆگۆی پەیمانگە" />
                </div>
            </div>

            <div class="cover-center">
                <div class="cover-sector-wrap">
                    <span class="sector-ornament"></span>
                    <div class="cover-sector">{{ $page['sector_title'] }}</div>
                    <span class="sector-ornament"></span>
                </div>

                @if(!empty($page['time']))
                <div class="cover-time-pill">کاتژمێر {{ $page['time'] }}</div>
                @endif

                @if(!empty($grades))
                <div class="cover-grades-card">
                    @foreach($grades as $g)
                    <div class="cover-grade-row">
                        <span class="grade-name">{{ $g['label'] }}</span>
                        <span class="grade-count-badge">({{ $g['count_display'] }}) خوێندکار</span>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            <div class="cover-footer">
                <div class="cover-total-pill">کۆی گشتی ({{ $page['total_display'] }}) خوێندکار</div>
            </div>
        </div>
        @empty
            <p style="text-align: center; padding: 40px; background: #ffffff; border-radius: 8px;">
                هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی بەرگی کەرتەکان.
            </p>
        @endforelse
    </div>
</body>
</html>
