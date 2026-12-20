<!DOCTYPE html>
<html lang="ckb" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>باجی خوێندکاران — {{ $options['institute_name'] }}</title>
    <style>
        @font-face {
            font-family: 'NRT';
            src: url("{{ asset('fonts/nrt.ttf') }}") format('truetype'),
                 url("{{ asset('fonts/nrt-webfont.woff2') }}") format('woff2'),
                 url("{{ asset('fonts/nrt-webfont.woff') }}") format('woff');
            font-weight: normal;
            font-style: normal;
        }

        @font-face {
            font-family: 'NRT';
            src: url("{{ asset('fonts/nrt.ttf') }}") format('truetype'),
                 url("{{ asset('fonts/nrt-webfont.woff2') }}") format('woff2'),
                 url("{{ asset('fonts/nrt-webfont.woff') }}") format('woff');
            font-weight: bold;
            font-style: normal;
        }

        @page {
            size: A4 portrait;
            margin: 6mm;
        }

        * {
            box-sizing: border-box;
            font-family: 'NRT', 'Tahoma', sans-serif;
        }

        html, body {
            margin: 0;
            padding: 0;
            direction: rtl;
            background: #e2e8f0;
            color: #0f172a;
        }

        .toolbar {
            max-width: 198mm;
            margin: 12px auto;
            padding: 10px 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.08);
        }

        .toolbar-info {
            font-size: 13px;
            color: #334155;
        }

        .toolbar-actions {
            display: flex;
            gap: 8px;
        }

        .btn {
            border: none;
            border-radius: 8px;
            padding: 8px 18px;
            font-size: 13px;
            cursor: pointer;
            font-family: 'NRT', 'Tahoma', sans-serif;
        }

        .btn-primary {
            background: #0f2a4a;
            color: #ffffff;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #1e293b;
        }

        .sheet {
            width: 198mm;
            min-height: 283mm;
            margin: 0 auto 14px;
            background: #ffffff;
            padding: 5mm;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
            display: grid;
            justify-content: center;
            align-content: start;
            page-break-after: always;
            break-after: page;
        }

        .sheet:last-child {
            page-break-after: auto;
            break-after: auto;
            margin-bottom: 18px;
        }

        /* Size Grids */
        .sheet.size-cr80 {
            grid-template-columns: repeat(3, 56mm);
            gap: 5.5mm 6mm;
        }

        .sheet.size-medium {
            grid-template-columns: repeat(3, 60mm);
            gap: 8mm 5mm;
        }

        .sheet.size-large {
            grid-template-columns: repeat(2, 84mm);
            gap: 7mm 10mm;
        }

        /* Landscape Size Grids (MasterCard / CR80 Horizontal) */
        .sheet.is-landscape.size-cr80 {
            grid-template-columns: repeat(2, 88mm);
            gap: 4mm 6mm;
        }

        .sheet.is-landscape.size-medium {
            grid-template-columns: repeat(2, 95mm);
            gap: 5mm 4mm;
        }

        .sheet.is-landscape.size-large {
            grid-template-columns: repeat(1, 130mm);
            gap: 8mm;
        }

        .card-slot {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* Subtle Cut Marks */
        .has-cut-marks .card-slot {
            padding: 1.5mm;
            border: 0.4pt dashed #94a3b8;
            border-radius: 3mm;
        }

        /* Badge Card */
        .id-card {
            position: relative;
            isolation: isolate;
            width: 100%;
            background: #ffffff;
            border-radius: 4mm;
            border: 1.3pt solid var(--primary);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
        }

        .size-cr80 .id-card {
            width: 54mm;
            height: 85.6mm;
        }

        .size-medium .id-card {
            width: 60mm;
            height: 94mm;
        }

        .size-large .id-card {
            width: 82mm;
            height: 128mm;
            border-radius: 5mm;
            border-width: 1.8pt;
        }

        /* Landscape Card Dimensions (MasterCard CR80 = 85.6mm x 54mm) */
        .is-landscape.size-cr80 .id-card {
            width: 85.6mm;
            height: 54mm;
            border-radius: 3.4mm;
        }

        .is-landscape.size-medium .id-card {
            width: 94mm;
            height: 60mm;
            border-radius: 3.8mm;
        }

        .is-landscape.size-large .id-card {
            width: 128mm;
            height: 82mm;
            border-radius: 4.5mm;
            border-width: 1.8pt;
        }

        .is-landscape .id-card {
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.12);
        }

        .is-landscape .ls-edge-stripe {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 0.9mm;
            background: linear-gradient(180deg, var(--accent-light) 0%, var(--accent) 55%, var(--primary-dark) 100%);
            z-index: 4;
            pointer-events: none;
        }

        .is-landscape .card-header {
            padding: 1.6mm 2.8mm;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 2mm;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 55%, var(--primary-dark) 100%);
        }

        .is-landscape .header-logo {
            border: 0.5pt solid var(--accent);
        }

        .is-landscape .ls-header-center {
            flex: 1;
            min-width: 0;
            text-align: center;
        }

        .is-landscape .ls-header-year {
            font-size: 5.6pt;
            margin-top: 0.6mm;
            padding: 0.3mm 2.2mm;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.13);
            border: 0.5pt solid rgba(255, 255, 255, 0.28);
            display: inline-flex;
            align-items: center;
            gap: 1mm;
            opacity: 0.96;
        }

        .is-landscape .ls-header-year strong {
            color: var(--accent-light);
        }

        .is-landscape .card-body {
            padding: 2mm 2.8mm;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            gap: 2.5mm;
        }

        .is-landscape .ls-info-col {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 1.5mm;
        }

        .is-landscape .photo-frame {
            width: 18mm;
            height: 21mm;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.14), 0 0 0 0.8pt rgba(197, 155, 39, 0.35);
        }

        .is-landscape.size-medium .photo-frame {
            width: 20mm;
            height: 23.5mm;
        }

        .is-landscape.size-large .photo-frame {
            width: 27mm;
            height: 31.5mm;
        }

        .photo-col {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1mm;
            flex-shrink: 0;
        }

        .serial-chip {
            width: 100%;
            text-align: center;
            font-family: 'Segoe UI', Arial, sans-serif;
            font-weight: 800;
            font-size: 5.5pt;
            letter-spacing: 0.4px;
            color: var(--primary);
            background: var(--tint);
            border: 0.5pt solid var(--border-soft);
            border-radius: 1.2mm;
            padding: 0.35mm 1mm;
            line-height: 1.2;
        }

        .size-large .serial-chip {
            font-size: 7.5pt;
            padding: 0.5mm 1.5mm;
        }

        .is-landscape .blood-strip {
            padding: 1mm 2mm;
            margin-top: 0.4mm;
            background: linear-gradient(90deg, #ffffff 0%, var(--tint) 100%);
        }

        .is-landscape .card-footer {
            padding: 1.3mm 2.8mm;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        .is-landscape .ls-expiry-wrap {
            display: flex;
            align-items: center;
            gap: 1.2mm;
        }

        .is-landscape .ls-expiry-wrap .expiry-date {
            background: rgba(255, 255, 255, 0.1);
            padding: 0.25mm 1.5mm;
            border-radius: 1mm;
        }

        .is-landscape .ls-brand-wrap {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            line-height: 1;
        }

        .is-landscape .ls-brand-row {
            display: flex;
            align-items: center;
            gap: 1.2mm;
        }

        .is-landscape .ls-brand-line {
            width: 3mm;
            height: 0.3mm;
            background: linear-gradient(90deg, transparent, var(--accent));
        }

        .is-landscape .ls-brand-code {
            font-family: Georgia, 'Times New Roman', serif;
            font-weight: 800;
            font-size: 8.2pt;
            letter-spacing: 1.5px;
            color: var(--accent-light);
            line-height: 1;
        }

        .is-landscape .ls-brand-subtext {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 3.9pt;
            letter-spacing: 0.55px;
            color: rgba(255, 255, 255, 0.82);
            text-transform: uppercase;
            margin-top: 0.45mm;
            line-height: 1;
        }

        /* Watermark */
        .id-card::after {
            content: "";
            position: absolute;
            inset: 0;
            background: center 58% / 62% auto no-repeat url("{{ asset('images/logo/images.png') }}");
            opacity: 0.045;
            pointer-events: none;
            z-index: 0;
        }

        /* Subtle decorative corner glow */
        .id-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 15% 80%, var(--tint) 0%, transparent 55%);
            opacity: 0.7;
            pointer-events: none;
            z-index: 0;
        }

        /* 1. Top Header Band + ساڵی خوێندن */
        .card-header {
            position: relative;
            z-index: 2;
            background: linear-gradient(145deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: #ffffff;
            padding: 2.3mm 2.8mm 2.6mm;
            text-align: center;
            border-bottom: 1.8pt solid var(--accent);
        }

        .header-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5mm;
            margin-bottom: 1.4mm;
        }

        .header-logo {
            width: 6.2mm;
            height: 6.2mm;
            object-fit: contain;
            background: #ffffff;
            border-radius: 50%;
            padding: 0.45mm;
            flex-shrink: 0;
        }

        .header-logo.is-wazarat {
            border-radius: 1.2mm;
        }

        .inst-name {
            flex: 1;
            font-size: 6.9pt;
            line-height: 1.25;
            letter-spacing: 0.1px;
            color: #ffffff;
            text-align: center;
        }

        .year-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 1.4mm;
            background: rgba(255, 255, 255, 0.14);
            border: 0.6pt solid rgba(255, 255, 255, 0.32);
            border-radius: 999px;
            padding: 0.5mm 3mm;
            font-size: 6.6pt;
            color: #ffffff;
            line-height: 1.25;
        }

        .year-pill strong {
            font-weight: normal;
            color: var(--accent-light);
        }

        /* 2. Main Body */
        .card-body {
            position: relative;
            z-index: 2;
            flex: 1;
            padding: 2.8mm 2.8mm 2mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 2mm;
        }

        /* Hero Row: Right = ناو + بەش | Left = وێنە */
        .hero-row {
            display: flex;
            align-items: stretch;
            justify-content: space-between;
            gap: 2.2mm;
        }

        .info-col {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 2mm;
        }

        .field-block {
            display: flex;
            flex-direction: column;
            gap: 0.4mm;
            border-right: 1.8pt solid var(--accent);
            padding-right: 1.8mm;
        }

        .field-label {
            font-size: 5.8pt;
            color: #64748b;
            line-height: 1.15;
        }

        .field-value {
            font-size: 8pt;
            color: #0f172a;
            line-height: 1.28;
            word-break: break-word;
        }

        .field-value.is-dept {
            font-size: 7.4pt;
            color: var(--primary);
        }

        /* Photo Box [] */
        .photo-frame {
            width: 17.5mm;
            height: 22mm;
            flex-shrink: 0;
            border-radius: 2.4mm;
            border: 1.2pt solid var(--primary);
            padding: 0.6mm;
            background: #ffffff;
            box-shadow: 0 1.5px 5px rgba(15, 23, 42, 0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 1.6mm;
            display: block;
        }

        .photo-placeholder {
            width: 100%;
            height: 100%;
            border-radius: 1.6mm;
            background: linear-gradient(180deg, #f8fafc 0%, #e2e8f0 100%);
            border: 0.6pt dashed #94a3b8;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #64748b;
            font-size: 5.5pt;
            gap: 0.8mm;
        }

        .photo-placeholder svg {
            width: 6.5mm;
            height: 6.5mm;
            opacity: 0.55;
        }

        /* 3. Blood Group Strip (گروپی خوێن) */
        .blood-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--tint);
            border: 0.75pt solid var(--border-soft);
            border-radius: 2.4mm;
            padding: 1.2mm 2.4mm;
        }

        .blood-label-wrap {
            display: flex;
            align-items: center;
            gap: 1.2mm;
            font-size: 6.6pt;
            color: var(--primary);
        }

        .blood-drop {
            width: 3mm;
            height: 3mm;
            color: #b91c1c;
            flex-shrink: 0;
        }

        .blood-value {
            direction: ltr;
            unicode-bidi: isolate;
            font-family: 'Segoe UI', 'Arial', sans-serif;
            font-weight: 800;
            font-size: 8.2pt;
            color: #991b1b;
            background: #ffffff;
            border: 0.75pt solid #fecaca;
            border-radius: 1.8mm;
            padding: 0.3mm 2.6mm;
            min-width: 11mm;
            text-align: center;
            letter-spacing: 0.4px;
        }

        /* 4. Centerpiece Brand Mark (PIR) */
        .brand-center {
            text-align: center;
            padding: 1mm 0 0.5mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .brand-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2.2mm;
            width: 100%;
        }

        .brand-line {
            flex: 1;
            height: 0.7pt;
            background: linear-gradient(90deg, transparent, var(--accent), transparent);
        }

        .brand-code {
            direction: ltr;
            unicode-bidi: isolate;
            font-family: 'Georgia', 'Times New Roman', serif;
            font-weight: 800;
            font-size: 20pt;
            line-height: 1;
            letter-spacing: 3.5px;
            color: var(--primary);
            padding-left: 3.5px;
        }

        .brand-subtext {
            direction: ltr;
            unicode-bidi: isolate;
            font-family: 'Segoe UI', 'Arial', sans-serif;
            font-size: 4.4pt;
            letter-spacing: 1.3px;
            color: #64748b;
            margin-top: 0.7mm;
            text-transform: uppercase;
        }

        /* 5. Bottom Footer (بەرواری بەسەرچوون) */
        .card-footer {
            position: relative;
            z-index: 2;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-top: 1.4pt solid var(--accent);
            color: #ffffff;
            padding: 1.7mm 2.8mm;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 6.4pt;
        }

        .expiry-label {
            color: rgba(255, 255, 255, 0.88);
        }

        .expiry-date {
            color: var(--accent-light);
            font-size: 7pt;
            unicode-bidi: isolate;
        }

        /* Medium Size Scaling */
        .size-medium .header-logo { width: 7mm; height: 7mm; }
        .size-medium .inst-name { font-size: 7.5pt; }
        .size-medium .year-pill { font-size: 7pt; padding: 0.6mm 3.4mm; }
        .size-medium .photo-frame { width: 19.5mm; height: 24.5mm; }
        .size-medium .field-label { font-size: 6.2pt; }
        .size-medium .field-value { font-size: 8.8pt; }
        .size-medium .field-value.is-dept { font-size: 8pt; }
        .size-medium .blood-label-wrap { font-size: 7.2pt; }
        .size-medium .blood-value { font-size: 9pt; }
        .size-medium .brand-code { font-size: 22pt; }
        .size-medium .brand-subtext { font-size: 4.8pt; }
        .size-medium .card-footer { font-size: 7pt; padding: 2mm 3.2mm; }
        .size-medium .expiry-date { font-size: 7.6pt; }

        /* Large Size Scaling */
        .size-large .card-header { padding: 3.4mm 4mm 3.8mm; }
        .size-large .header-logo { width: 9.5mm; height: 9.5mm; }
        .size-large .inst-name { font-size: 10pt; }
        .size-large .year-pill { font-size: 9.2pt; padding: 0.8mm 4.8mm; }
        .size-large .card-body { padding: 4.2mm 4.2mm 3mm; gap: 3.2mm; }
        .size-large .photo-frame { width: 26mm; height: 33mm; border-radius: 3.2mm; }
        .size-large .field-block { border-right-width: 2.4pt; padding-right: 2.4mm; }
        .size-large .field-label { font-size: 8pt; }
        .size-large .field-value { font-size: 11.8pt; }
        .size-large .field-value.is-dept { font-size: 10.6pt; }
        .size-large .blood-strip { padding: 2mm 3.6mm; border-radius: 3mm; }
        .size-large .blood-drop { width: 4.2mm; height: 4.2mm; }
        .size-large .blood-label-wrap { font-size: 9.5pt; }
        .size-large .blood-value { font-size: 12pt; min-width: 15mm; padding: 0.5mm 3.8mm; }
        .size-large .brand-code { font-size: 31pt; letter-spacing: 5px; }
        .size-large .brand-subtext { font-size: 6.4pt; letter-spacing: 2px; }
        .size-large .card-footer { font-size: 9.2pt; padding: 2.8mm 4.2mm; }
        .size-large .expiry-date { font-size: 10pt; }

        @media print {
            @page {
                size: A4 portrait;
                margin: 6mm;
            }

            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .toolbar {
                display: none !important;
            }

            .sheet {
                width: 100% !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 2mm 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }

            .id-card,
            .card-header,
            .year-pill,
            .blood-strip,
            .blood-value,
            .card-footer,
            .photo-placeholder {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .id-card {
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>
    @php
        $cleanDeptName = function (?string $name): string {
            $raw = trim((string) $name);
            if ($raw === '') {
                return 'بەشی زانستی';
            }
            $cleaned = preg_replace('/\s*[-–—]\s*(بەیانی|ئێوارە)\s*$/u', '', $raw);
            $cleaned = preg_replace('/\s+(بەیانی|ئێوارە)\s*$/u', '', (string) $cleaned);
            $cleaned = trim((string) $cleaned);
            return $cleaned !== '' ? $cleaned : $raw;
        };

        $palettes = [
            'navy' => [
                'primary' => '#0f2a4a',
                'primary_dark' => '#07172b',
                'accent' => '#c59b27',
                'accent_light' => '#fde68a',
                'tint' => '#f0f5fb',
                'border_soft' => '#cbd9ec',
            ],
            'emerald' => [
                'primary' => '#0b4635',
                'primary_dark' => '#05271d',
                'accent' => '#c59b27',
                'accent_light' => '#fde68a',
                'tint' => '#eefaf5',
                'border_soft' => '#b9e4d3',
            ],
            'royal' => [
                'primary' => '#1e1b4b',
                'primary_dark' => '#0f0d2e',
                'accent' => '#38bdf8',
                'accent_light' => '#bae6fd',
                'tint' => '#f1f3ff',
                'border_soft' => '#c7d2fe',
            ],
            'crimson' => [
                'primary' => '#6b1229',
                'primary_dark' => '#3d0816',
                'accent' => '#c59b27',
                'accent_light' => '#fde68a',
                'tint' => '#fdf2f4',
                'border_soft' => '#f3c6cf',
            ],
        ];
        $palette = $palettes[$options['theme']] ?? $palettes['navy'];
        $isLandscape = ($options['orientation'] ?? 'portrait') === 'landscape';
        if ($isLandscape) {
            $perPage = match ($options['card_size']) {
                'large' => 3,
                'medium' => 8,
                default => 10,
            };
            $sizeLabel = match ($options['card_size']) {
                'large' => 'ئاسۆیی گەورە (٣ باج لە پەڕە)',
                'medium' => 'ئاسۆیی مامناوەند (٨ باج لە پەڕە)',
                default => 'ئاسۆیی ماستەرکارت CR80 (١٠ باج لە پەڕە)',
            };
        } else {
            $perPage = match ($options['card_size']) {
                'large' => 4,
                'medium' => 6,
                default => 9,
            };
            $sizeLabel = match ($options['card_size']) {
                'large' => 'گەورە (٤ باج لە پەڕە)',
                'medium' => 'مامناوەند (٦ باج لە پەڕە)',
                default => 'ستاندارد CR80 (٩ باج لە پەڕە)',
            };
        }
        $chunks = $students->chunk($perPage);
    @endphp

    <div class="toolbar">
        <div class="toolbar-info">
            باجی خوێندکارانی قۆناغی یەکەم — ژمارە: <strong>{{ $students->count() }}</strong> | قەبارە: <strong>{{ $sizeLabel }}</strong>
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">پرێنتکردن (A4)</button>
            <button type="button" class="btn btn-secondary" onclick="window.close()">داخستن</button>
        </div>
    </div>

    @forelse($chunks as $chunk)
        <div class="sheet size-{{ $options['card_size'] }} {{ $isLandscape ? 'is-landscape' : '' }} {{ $options['show_cut_marks'] ? 'has-cut-marks' : '' }}">
            @foreach($chunk as $student)
                <div class="card-slot">
                    <div
                        class="id-card"
                        style="--primary: {{ $palette['primary'] }}; --primary-dark: {{ $palette['primary_dark'] }}; --accent: {{ $palette['accent'] }}; --accent-light: {{ $palette['accent_light'] }}; --tint: {{ $palette['tint'] }}; --border-soft: {{ $palette['border_soft'] }};"
                    >
                        @if($isLandscape)
                            <!-- LANDSCAPE CARD -->
                            <div class="ls-edge-stripe"></div>
                            <div class="card-header">
                                @if($options['show_logos'])
                                    <img src="{{ asset('images/logo/wazarat_logo.png') }}" alt="لۆگۆی وەزارەت" class="header-logo is-wazarat" />
                                @endif
                                <div class="ls-header-center">
                                    <div class="inst-name">{{ $options['institute_name'] }}</div>
                                    <div class="ls-header-year">
                                        <span>ساڵی خوێندن:</span>
                                        <strong dir="ltr" style="font-family: 'Segoe UI', Arial, sans-serif; letter-spacing: 0.4px;">{{ $options['academic_year'] }}</strong>
                                    </div>
                                </div>
                                @if($options['show_logos'])
                                    <img src="{{ asset('images/logo/images.png') }}" alt="لۆگۆی پەیمانگە" class="header-logo" />
                                @endif
                            </div>

                            <div class="card-body">
                                <div class="ls-info-col">
                                    <div class="field-block">
                                        <span class="field-label">ناو</span>
                                        <span class="field-value">{{ $student->name }}</span>
                                    </div>
                                    <div class="field-block">
                                        <span class="field-label">بەش</span>
                                        <span class="field-value is-dept">{{ $cleanDeptName($student->department?->name) }}</span>
                                    </div>
                                    <div class="blood-strip">
                                        <div class="blood-label-wrap">
                                            <svg class="blood-drop" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12 2.25c-.45 0-.87.22-1.13.59C9.1 5.36 5.25 10.75 5.25 14.5a6.75 6.75 0 0013.5 0c0-3.75-3.85-9.14-5.62-11.66a1.38 1.38 0 00-1.13-.59z" />
                                            </svg>
                                            <span>گروپی خوێن</span>
                                        </div>
                                        <span class="blood-value">{{ $student->blood_group ?: '—' }}</span>
                                    </div>
                                </div>

                                <div class="photo-col">
                                    <div class="photo-frame">
                                        @if(!empty($student->badge_photo))
                                            <img src="{{ \App\Http\Controllers\StudentBadgeController::badgePhotoUrl($student) }}" alt="{{ $student->name }}" />
                                        @else
                                            <div class="photo-placeholder">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z" />
                                                </svg>
                                                <span>وێنە</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="serial-chip" dir="ltr">ID: {{ $student->serial_number ?: '—' }}</div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <div class="ls-expiry-wrap" style="gap: 2mm;">
                                    <span style="display: inline-flex; align-items: center; gap: 0.8mm;">
                                        <span class="expiry-label" style="font-size: 5pt;">دەرچوون:</span>
                                        <span class="expiry-date" dir="ltr" style="font-family: 'Segoe UI', Arial, sans-serif; font-size: 5.3pt; color: #ffffff; letter-spacing: 0.3px; background: rgba(255,255,255,0.1); padding: 0.2mm 1.2mm; border-radius: 1mm;">{{ $options['issue_date'] }}</span>
                                    </span>
                                    <span style="display: inline-flex; align-items: center; gap: 0.8mm;">
                                        <span class="expiry-label" style="font-size: 5pt;">بەسەرچوون:</span>
                                        <span class="expiry-date" dir="ltr" style="font-family: 'Segoe UI', Arial, sans-serif; font-size: 5.3pt; letter-spacing: 0.3px; background: rgba(255,255,255,0.1); padding: 0.2mm 1.2mm; border-radius: 1mm;">{{ $options['expiry_date'] }}</span>
                                    </span>
                                </div>
                                @if($options['brand_subtext'] !== '')
                                    <span class="ls-brand-subtext" dir="ltr" style="margin-top: 0; font-size: 4.5pt; color: rgba(255,255,255,0.9);">{{ $options['brand_subtext'] }}</span>
                                @endif
                            </div>
                        @else
                        <!-- 1. Top Header + ساڵی خوێندن -->
                        <div class="card-header">
                            <div class="header-top-row">
                                @if($options['show_logos'])
                                    <img src="{{ asset('images/logo/wazarat_logo.png') }}" alt="لۆگۆی وەزارەت" class="header-logo is-wazarat" />
                                @endif
                                <div class="inst-name">{{ $options['institute_name'] }}</div>
                                @if($options['show_logos'])
                                    <img src="{{ asset('images/logo/images.png') }}" alt="لۆگۆی پەیمانگە" class="header-logo" />
                                @endif
                            </div>
                            <div class="year-pill">
                                <span>ساڵی خوێندن:</span>
                                <strong dir="ltr" style="font-family: 'Segoe UI', Arial, sans-serif; letter-spacing: 0.5px;">{{ $options['academic_year'] }}</strong>
                            </div>
                        </div>

                        <!-- 2. Body -->
                        <div class="card-body">
                            <!-- Hero: Right (ناو + بەش) | Left (وێنە []) -->
                            <div class="hero-row">
                                <div class="info-col">
                                    <div class="field-block">
                                        <span class="field-label">ناو</span>
                                        <span class="field-value">{{ $student->name }}</span>
                                    </div>
                                    <div class="field-block">
                                        <span class="field-label">بەش</span>
                                        <span class="field-value is-dept">{{ $cleanDeptName($student->department?->name) }}</span>
                                    </div>
                                </div>

                                <div class="photo-col">
                                    <div class="photo-frame">
                                        @if(!empty($student->badge_photo))
                                            <img src="{{ \App\Http\Controllers\StudentBadgeController::badgePhotoUrl($student) }}" alt="{{ $student->name }}" />
                                        @else
                                            <div class="photo-placeholder">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z" />
                                                </svg>
                                                <span>وێنە</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="serial-chip" dir="ltr">ID: {{ $student->serial_number ?: '—' }}</div>
                                </div>
                            </div>

                            <!-- Blood Group: گروپی خوێن -->
                            <div class="blood-strip">
                                <div class="blood-label-wrap">
                                    <svg class="blood-drop" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M12 2.25c-.45 0-.87.22-1.13.59C9.1 5.36 5.25 10.75 5.25 14.5a6.75 6.75 0 0013.5 0c0-3.75-3.85-9.14-5.62-11.66a1.38 1.38 0 00-1.13-.59z" />
                                    </svg>
                                    <span>گروپی خوێن</span>
                                </div>
                                <span class="blood-value">{{ $student->blood_group ?: '—' }}</span>
                            </div>

                            <!-- Centerpiece Monogram: PIR -->
                            <div class="brand-center">
                                <div class="brand-row">
                                    <span class="brand-line"></span>
                                    <span class="brand-code">{{ $options['brand_code'] }}</span>
                                    <span class="brand-line"></span>
                                </div>
                                @if($options['brand_subtext'] !== '')
                                    <div class="brand-subtext">{{ $options['brand_subtext'] }}</div>
                                @endif
                            </div>
                        </div>

                        <!-- 3. Bottom Footer: بەرواری دەرچوون + بەسەرچوون -->
                        <div class="card-footer" style="padding: 1.4mm 2.4mm;">
                            <div style="display: flex; flex-direction: column; align-items: flex-start; line-height: 1.2;">
                                <span class="expiry-label" style="font-size: 4.6pt;">بەرواری دەرچوون</span>
                                <span class="expiry-date" dir="ltr" style="font-family: 'Segoe UI', Arial, sans-serif; font-size: 5.6pt; color: #ffffff; letter-spacing: 0.4px;">{{ $options['issue_date'] }}</span>
                            </div>
                            <div style="display: flex; flex-direction: column; align-items: flex-end; line-height: 1.2;">
                                <span class="expiry-label" style="font-size: 4.6pt;">بەرواری بەسەرچوون</span>
                                <span class="expiry-date" dir="ltr" style="font-family: 'Segoe UI', Arial, sans-serif; font-size: 5.6pt; letter-spacing: 0.4px;">{{ $options['expiry_date'] }}</span>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="sheet size-large">
            <div style="grid-column: 1 / -1; text-align: center; padding: 24mm 8mm; color: #475569; font-size: 14pt;">
                هیچ خوێندکارێک بۆ پرێنتکردن هەڵنەبژێردراوە.
            </div>
        </div>
    @endforelse
</body>
</html>
