<!DOCTYPE html>
<html lang="ku" dir="rtl">

<head>
    <meta charset="utf-8" />
    <title>ڕاپۆرتی بۆرد - {{ $className }}</title>
    <style>
        @font-face {
            font-family: 'NRT';
            src: url('{{ public_path('fonts/nrt.ttf') }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            font-family: 'NRT', 'dejavu sans', sans-serif;
            font-size: 13px;
            line-height: 1.5;
            color: #222;
            direction: rtl;
            background: white;
        }

        body { padding: 3%; }

        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .no-print {
            text-align: center;
            margin-bottom: 15px;
        }

        .no-print button {
            font-family: 'NRT', sans-serif;
            padding: 10px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            margin: 0 5px;
            transition: all 0.3s;
        }

        .btn-print { background: #16a34a; color: white; }
        .btn-print:hover { background: #15803d; }
        .btn-close { background: #6b7280; color: white; }
        .btn-close:hover { background: #4b5563; }

        header {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            margin-bottom: 20px;
            border-bottom: 3px solid #333;
            padding-bottom: 12px;
            gap: 15px;
        }

        header img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
        }

        .header-titles {
            flex-grow: 1;
            text-align: center;
        }

        .header-titles h1 {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            line-height: 1.6;
        }

        .header-titles h2 {
            font-weight: normal;
            font-size: 18px;
            color: #555;
            margin-top: 3px;
        }

        .header-info {
            margin-top: 5px;
            font-size: 14px;
            color: #666;
        }

        /* Stats Section */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 25px;
        }

        .stat-card {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 14px;
            text-align: center;
        }

        .stat-card .label {
            font-size: 11px;
            color: #666;
            margin-bottom: 4px;
            font-weight: 600;
        }

        .stat-card .value {
            font-size: 28px;
            font-weight: 800;
            line-height: 1.2;
        }

        .stat-card .pct {
            font-size: 12px;
            font-weight: 700;
            margin-top: 2px;
        }

        .stat-total { border-color: #3b82f6; }
        .stat-total .value { color: #1e40af; }

        .stat-pass { border-color: #10b981; }
        .stat-pass .value { color: #059669; }
        .stat-pass .pct { color: #059669; }

        .stat-fail { border-color: #ef4444; }
        .stat-fail .value { color: #dc2626; }
        .stat-fail .pct { color: #dc2626; }

        .stat-none { border-color: #f59e0b; }
        .stat-none .value { color: #d97706; }

        /* Bar */
        .bar-container {
            margin-bottom: 25px;
        }

        .bar-label {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #333;
        }

        .bar-track {
            display: flex;
            height: 28px;
            border-radius: 14px;
            overflow: hidden;
            background: #e5e7eb;
        }

        .bar-pass {
            background: #10b981;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 11px;
            font-weight: 700;
        }

        .bar-fail {
            background: #ef4444;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 11px;
            font-weight: 700;
        }

        .bar-legend {
            display: flex;
            justify-content: space-between;
            margin-top: 5px;
            font-size: 11px;
            color: #666;
        }

        .bar-legend span::before {
            content: '';
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-left: 4px;
            vertical-align: middle;
        }

        .legend-pass::before { background: #10b981; }
        .legend-fail::before { background: #ef4444; }

        /* Section title */
        .section-title {
            font-size: 16px;
            font-weight: 800;
            color: #333;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 2px solid #e5e7eb;
        }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        th, td {
            border: 1px solid #999;
            padding: 6px 8px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            background-color: #e5e7eb !important;
            font-weight: 700;
            color: #1a1a1a;
            font-size: 13px;
        }

        td {
            font-size: 13px;
        }

        tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

        .text-right { text-align: right; padding-right: 10px; }
        .text-left { text-align: left; padding-left: 10px; }

        .bg-green { background-color: #d1fae5 !important; color: #065f46; font-weight: 700; }
        .bg-red { background-color: #fee2e2 !important; color: #991b1b; font-weight: 700; }
        .bg-amber { background-color: #fef3c7 !important; color: #92400e; font-weight: 700; }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 700;
        }

        .badge-green { background: #d1fae5; color: #065f46; }
        .badge-red { background: #fee2e2; color: #991b1b; }

        .medal { font-size: 16px; }

        .failing-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 3px;
            justify-content: flex-start;
        }

        .failing-tag {
            background: #fee2e2;
            color: #991b1b;
            padding: 1px 6px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 600;
        }

        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 8px;
            font-weight: 600;
        }

        .page-break {
            page-break-before: always;
        }

        /* Subject bar */
        .subject-bar-track {
            width: 100%;
            height: 14px;
            background: #e5e7eb;
            border-radius: 7px;
            overflow: hidden;
        }

        .subject-bar-fill {
            height: 100%;
            border-radius: 7px;
        }

        @media print {
            .no-print { display: none !important; }

            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                padding: 2%;
            }

            @page {
                size: A4 portrait;
                margin: 8mm;
            }

            table { page-break-inside: auto; }
            thead { display: table-header-group !important; }
            tbody { display: table-row-group !important; }
            tr { page-break-inside: avoid !important; }

            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="no-print">
        <button class="btn-print" onclick="window.print()">🖨️ چاپکردن</button>
        <button class="btn-close" onclick="window.close()">✕ داخستن</button>
    </div>

    <header>
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" />
        <div class="header-titles">
            <h1>پەیمانگەی کۆمپیوتەری ڕانیەی ناحکومی</h1>
            <h2>ڕاپۆرتی گشتی بۆرد</h2>
            <div class="header-info">
                <strong>{{ $className }}</strong> - {{ $educationYear }}
                &nbsp;|&nbsp; بەرواری چاپ: {{ \Carbon\Carbon::now()->format('Y/m/d') }}
            </div>
        </div>
    </header>

    @if($section === 'subjects')
        @if(count($subjectStats) > 0)
        <div class="section-title">📚 ئامارەی بابەتەکان</div>
        <table>
            <thead>
                <tr>
                    <th style="width:40px">#</th>
                    <th>بابەت</th>
                    <th>مامۆستا</th>
                    <th style="width:60px">دەرچوو</th>
                    <th style="width:60px">کەوتوو</th>
                    <th style="width:50px">کۆ</th>
                    <th style="width:140px">ڕێژەی دەرچوون</th>
                </tr>
            </thead>
            <tbody>
                @foreach($subjectStats as $i => $s)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="text-right" style="font-weight:600">{{ $s['name'] }}</td>
                    <td>{{ $s['teacher_name'] }}</td>
                    <td><span class="badge badge-green">{{ $s['passed'] }}</span></td>
                    <td><span class="badge badge-red">{{ $s['failed'] }}</span></td>
                    <td style="font-weight:600">{{ $s['total'] }}</td>
                    <td>
                        <div style="display:flex; align-items:center; gap:6px;">
                            <div class="subject-bar-track">
                                <div class="subject-bar-fill"
                                     style="width:{{ $s['pass_pct'] }}%; background:{{ $s['pass_pct'] >= 70 ? '#10b981' : ($s['pass_pct'] >= 50 ? '#f59e0b' : '#ef4444') }};">
                                </div>
                            </div>
                            <span style="font-size:11px; font-weight:700; min-width:35px; text-align:left;
                                  color:{{ $s['pass_pct'] >= 70 ? '#059669' : ($s['pass_pct'] >= 50 ? '#d97706' : '#dc2626') }};">
                                {{ $s['pass_pct'] }}%
                            </span>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <p style="text-align:center; padding:30px; color:#999;">هیچ داتایەک نییە</p>
        @endif
    @elseif($section === 'overview')
        <div class="section-title">🏆 ١٠ یەکەمەکانی قۆناغ</div>
        @if(count($topStudents) > 0)
        <table>
            <thead>
                <tr>
                    <th style="width:40px">#</th>
                    <th>ناوی خوێندکار</th>
                    <th style="width:100px">گروپ</th>
                    <th style="width:120px">کۆی نمرە لە ١٠٠</th>
                    <th style="width:140px">کۆی (یەکە × نمرە)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($topStudents as $i => $s)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="text-right" style="font-weight:600">{{ $s->name }}</td>
                    <td>{{ $s->group }}</td>
                    <td style="font-weight:bold; color:#1d4ed8">{{ $s->unit_100 * 100 / $classNumeric }}</td>
                    <td style="font-weight:600">{{ $s->sum_unit_final_mark }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <p style="text-align:center; padding:30px; color:#999;">هیچ داتایەک نییە</p>
        @endif
    @elseif($section === 'failed')
        <div class="section-title">❌ لیستی خوێندکارە کەوتووەکان</div>
        @if(count($failedStudents) > 0)
        <table>
            <thead>
                <tr>
                    <th style="width:40px">#</th>
                    <th>ناوی خوێندکار</th>
                    <th style="width:80px">گروپ</th>
                    <th>بابەتە کەوتووەکان</th>
                   
                </tr>
            </thead>
            <tbody>
                @foreach($failedStudents as $i => $s)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="text-right" style="font-weight:600">{{ $s['name'] }}</td>
                    <td>{{ $s['group'] }}</td>
                    <td class="text-right">
                        <div class="failing-tags">
                            @foreach($s['failing_subjects'] as $subj)
                                @if(!request('subject_id') || $subj['subject_id'] == request('subject_id'))
                                    <span class="failing-tag">{{$subj['subject_name']}}</span>
                                @endif
                            @endforeach
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <p style="text-align:center; padding:30px; color:#999;">هیچ خوێندکارێکی کەوتوو نییە</p>
        @endif
    @endif

    <div class="footer">
        © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی - ڕاپۆرتی گشتی بۆرد
    </div>

</body>
</html>
