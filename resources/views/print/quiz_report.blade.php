<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>ڕاپۆرتی گشتی کویزەکان - پەیمانگەی ڕانیەی ناحکومی</title>
    <style>
        @font-face {
            font-family: 'NRT';
            src: url('{{ public_path("fonts/nrt.ttf") }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        @page {
            size: A4 landscape;
            margin: 10mm 8mm;
        }

        html, body {
            font-family: 'NRT', 'dejavu sans', 'Arial', sans-serif;
            font-size: 13px;
            line-height: 1.5;
            color: #1a202c;
            direction: rtl;
            margin: 0;
            padding: 0;
            background: #ffffff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            padding: 15px 20px;
        }

        /* Screen-only action toolbar */
        .no-print {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 10px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 6px;
            font-family: inherit;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: all 0.2s;
        }

        .btn-primary {
            background-color: #2563eb;
            color: #ffffff;
        }

        .btn-primary:hover {
            background-color: #1d4ed8;
        }

        .btn-secondary {
            background-color: #475569;
            color: #ffffff;
        }

        .btn-secondary:hover {
            background-color: #334155;
        }

        /* Header */
        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #334155;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }

        .header-logo {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            object-fit: cover;
        }

        .header-titles {
            flex: 1;
            text-align: center;
            padding: 0 15px;
        }

        .header-titles h1 {
            margin: 0;
            font-size: 22px;
            font-weight: bold;
            color: #0f172a;
        }

        .header-titles h2 {
            margin: 4px 0 0;
            font-size: 18px;
            font-weight: 600;
            color: #334155;
        }

        .header-meta {
            text-align: left;
            font-size: 12px;
            color: #64748b;
        }

        /* Filter & Summary Box */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-right: 4px solid #2563eb;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 14px;
        }

        .info-item {
            font-size: 13px;
        }

        .info-item strong {
            color: #1e293b;
        }

        .info-item span {
            color: #475569;
            font-weight: 600;
        }

        /* Stats Cards */
        .stats-bar {
            display: flex;
            justify-content: space-around;
            gap: 12px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 15px;
            text-align: center;
        }

        .stat-box {
            flex: 1;
        }

        .stat-box .num {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
            display: block;
        }

        .stat-box .label {
            font-size: 11px;
            color: #475569;
        }

        .stat-success .num {
            color: #16a34a;
        }

        .stat-warning .num {
            color: #dc2626;
        }

        .stat-primary .num {
            color: #2563eb;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-bottom: 15px;
        }

        thead {
            display: table-header-group;
        }

        tbody {
            display: table-row-group;
        }

        tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        th, td {
            border: 1px solid #94a3b8;
            padding: 6px 8px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            background-color: #e2e8f0 !important;
            color: #0f172a;
            font-weight: bold;
            font-size: 12px;
        }

        tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        td.text-right {
            text-align: right;
            padding-right: 10px;
        }

        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 11px;
        }

        .badge-green {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .badge-red {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }

        .badge-blue {
            background: #dbeafe;
            color: #1d4ed8;
            border: 1px solid #93c5fd;
        }

        .badge-gray {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .group-pill {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            padding: 2px 6px;
            background: #eef2ff;
            color: #3730a3;
            border: 1px solid #c7d2fe;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            margin: 1px 3px;
            white-space: nowrap;
        }

        /* Signatures Footer */
        .signatures {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 35px;
            padding-top: 10px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .sig-block {
            text-align: center;
            width: 28%;
        }

        .sig-title {
            font-weight: bold;
            font-size: 14px;
            color: #1e293b;
            margin-bottom: 45px;
        }

        .sig-line {
            border-top: 1px dotted #64748b;
            padding-top: 5px;
            font-size: 12px;
            color: #64748b;
        }

        .footer {
            margin-top: 25px;
            text-align: center;
            font-size: 11px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
            table {
                font-size: 11px;
            }
            th, td {
                padding: 4px 6px;
            }
        }
    </style>
</head>
<body onload="window.print()">

    <!-- Screen-only top action bar -->
    <div class="no-print">
        <div style="font-weight: bold; color: #1e293b; font-size: 14px;">
            📄 ڕاپۆرتی کویزەکان (ئامادەکراوە بۆ چاپکردن)
        </div>
        <div style="display: flex; gap: 8px;">
            <button onclick="window.print()" class="btn btn-primary">
                🖨️ چاپکردن
            </button>
            <button onclick="window.close()" class="btn btn-secondary">
                ❌ داخستن
            </button>
        </div>
    </div>

    <!-- Header -->
    <header>
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" class="header-logo" />
        <div class="header-titles">
            <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
            <h2>ڕاپۆرتی گشتی کویزەکانی بابەت و قۆناغەکان</h2>
        </div>
        <div class="header-meta">
            <div>بەروار: {{ now()->format('Y-m-d') }}</div>
            <div>کات: {{ now()->format('H:i') }}</div>
        </div>
    </header>

    <!-- Filter Information Box -->
    <div class="info-grid">
        <div class="info-item">
            <strong>ساڵی خوێندن:</strong>
            <span>{{ $selectedYearLabel }}</span>
        </div>
        <div class="info-item">
            <strong>وەرزی خوێندن:</strong>
            <span>{{ $selectedSeasonLabel }}</span>
        </div>
        <div class="info-item">
            <strong>بەش:</strong>
            <span>{{ $selectedDepartmentName }}</span>
        </div>
        <div class="info-item">
            <strong>قۆناغ:</strong>
            <span>{{ $selectedClassName }}</span>
        </div>
        @if(!empty($filters['max_group_quizzes']) || $filters['max_group_quizzes'] === 0 || $filters['max_group_quizzes'] === '0')
        <div class="info-item">
            <strong>ئاستی کویز:</strong>
            <span>گرووپەکان &le; {{ $filters['max_group_quizzes'] }} کویز</span>
        </div>
        @endif
    </div>

    <!-- Summary KPI Bar -->
    <div class="stats-bar">
        <div class="stat-box stat-primary">
            <span class="num">{{ number_format($summary['total_quizzes']) }}</span>
            <span class="label">کۆی کویزەکان</span>
        </div>
        <div class="stat-box">
            <span class="num">{{ number_format($summary['total_rows']) }}</span>
            <span class="label">کۆی بابەتەکان</span>
        </div>
        <div class="stat-box stat-success">
            <span class="num">{{ number_format($summary['has_quiz_count']) }}</span>
            <span class="label">خاوەن کویز</span>
        </div>
        <div class="stat-box stat-warning">
            <span class="num">{{ number_format($summary['zero_quiz_count']) }}</span>
            <span class="label">بێ کویز (٠ کویز)</span>
        </div>
    </div>

    <!-- Data Table -->
    <table>
        <thead>
            <tr>
                <th style="width: 35px;">#</th>
                <th class="text-right" style="min-width: 170px;">ناوی بابەت</th>
                <th style="width: 55px;">کۆد</th>
                <th style="min-width: 110px;">بەش</th>
                <th style="min-width: 80px;">قۆناغ</th>
                <th style="min-width: 120px;">مامۆستا</th>
                <th style="min-width: 180px;">کویزی گرووپەکان</th>
                <th style="width: 60px;">وەرزی ١</th>
                <th style="width: 60px;">وەرزی ٢</th>
                <th style="width: 75px;">کۆی گشتی</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $r)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="text-right">
                        <strong>{{ $r['subject_name'] }}</strong>
                    </td>
                    <td>{{ $r['subject_code'] }}</td>
                    <td>{{ $r['department_name'] }}</td>
                    <td>{{ $r['class_name'] }}</td>
                    <td>{{ $r['teacher_name'] }}</td>
                    <td>
                        @if(!empty($r['group_counts']))
                            @foreach($r['group_counts'] as $grp => $cnt)
                                <span class="group-pill">
                                    {{ $grp }}={{ $cnt }}
                                </span>
                            @endforeach
                        @else
                            <span class="badge badge-gray">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $r['s1_count'] > 0 ? 'badge-green' : 'badge-gray' }}">
                            {{ $r['s1_count'] }}
                        </span>
                    </td>
                    <td>
                        <span class="badge {{ $r['s2_count'] > 0 ? 'badge-green' : 'badge-gray' }}">
                            {{ $r['s2_count'] }}
                        </span>
                    </td>
                    <td>
                        <span class="badge {{ $r['displayed_count'] > 0 ? 'badge-green' : 'badge-red' }}">
                            {{ $r['displayed_count'] }} کویز
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="padding: 20px; text-align: center; color: #b91c1c;">
                        هیچ زانیاریەک بەپێی ئەم فلتەرانە نەدۆزرایەوە.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Signatures -->
    <div class="signatures">
        <div class="sig-block">
            <div class="sig-title">ئامادەکاری ڕاپۆرت</div>
            <div class="sig-line">واژوو و بەروار</div>
        </div>
        <div class="sig-block">
            <div class="sig-title">سەرۆک بەش</div>
            <div class="sig-line">واژوو و بەروار</div>
        </div>
        <div class="sig-block">
            <div class="sig-title">بەڕێوەبەری پەیمانگە</div>
            <div class="sig-line">
                @if(isset($setting) && $setting->manager)
                    {{ $setting->manager }}
                @else
                    واژوو و بەروار
                @endif
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی | سیستەمی داتابەیسی پەیمانگە
    </div>

</body>
</html>
