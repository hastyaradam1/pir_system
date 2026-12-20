<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="utf-8" />
    <title>ڕاپۆرتی نمرەی سفڕ</title>

    <style>
        @font-face {
            font-family: 'NRT';
            src: url("{{ asset('fonts/nrt.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html, body {
            font-family: 'NRT', 'dejavu sans', sans-serif;
            font-size: 13px;
            line-height: 1.45;
            color: #111827;
            direction: rtl;
            background: #eef2f7;
        }

        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        @media print {
            html, body {
                background: #ffffff;
                font-size: 11px;
                line-height: 1.35;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
                
            }

            .no-print { display: none !important; }

            .container {
                width: 100%;
                max-width: none;
                margin: 0;
                padding: 0;
                background: #ffffff;
                box-shadow: none;
                border-radius: 0;
            }

            table { box-shadow: none; width: 100%; }
            /* This ensures headers (including our new subject header) repeat on new pages */
            thead { display: table-header-group; } 
            tr { page-break-inside: avoid; break-inside: avoid; }
            
            th {
                background: #1f2937 !important;
                color: #ffffff !important;
            }
            .subject-header {
                background: #f1f5f9 !important;
                color: #111827 !important;
                border-bottom: 2px solid #1f2937 !important;
            }
        }

        .container {
            width: min(100%, 980px);
            margin: 0 auto;
            padding: 16px;
            background: #ffffff;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.08);
            border-radius: 12px;
        }

        .toolbar {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            background: #f8fafc;
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            flex: 1 1 100%;
        }

        .btn {
            display: inline-block;
            padding: 7px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            color: #111827;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            transition: 0.15s ease;
        }

        .btn:hover { background: #f1f5f9; border-color: #94a3b8; }
        .btn.active { background: #1f2937; color: #ffffff; border-color: #1f2937; }
        .btn-print { background: #166534; border-color: #166534; color: #ffffff; cursor: pointer; }
        .btn-print:hover { background: #14532d; border-color: #14532d; }

        .toolbar-form { display: flex; flex-wrap: wrap; align-items: end; gap: 10px; width: 100%; }
        .toolbar-field { display: flex; flex-direction: column; gap: 5px; min-width: 170px; }
        .toolbar-field label { font-size: 12px; font-weight: 700; color: #334155; }
        .toolbar-field select {
            min-width: 170px; padding: 7px 10px; border: 1px solid #cbd5e1;
            border-radius: 8px; background: #ffffff; color: #111827;
            font-family: inherit; font-size: 12px; font-weight: 700;
        }
        .toolbar-actions { display: flex; gap: 8px; margin-right: auto; }

        .main-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 3px solid #1f2937;
        }

        .header-right { display: flex; align-items: center; gap: 12px; }
        .main-header img {
            width: 55px; height: 55px; object-fit: cover;
            border-radius: 50%; border: 2px solid #1f2937;
        }
        .header-titles h1 { font-size: 16px; font-weight: 800; color: #111827; margin-bottom: 4px; }
        .header-titles h2 { font-size: 13px; font-weight: 600; color: #475569; }

        .info-box {
            min-width: 250px; padding: 10px 12px; background: #f8fafc;
            border: 1px solid #dbeafe; border-radius: 8px;
        }
        .info-box p { margin: 3px 0; font-size: 12px; color: #334155; font-weight: 600; }
        .info-box span { color: #0f172a; font-weight: 800; }

        .report-section { margin-bottom: 24px;
         }
        
        table {
            width: 100%; border-collapse: collapse;
            border: 1px solid #94a3b8;
        }

        .subject-header {
            background: #f1f5f9;
            color: #0f172a;
            text-align: right;
            padding: 10px 12px;
            font-size: 15px;
            border-bottom: 2px solid #1f2937;
            border-right: 4px solid #1f2937;
        }

        th {
            padding: 8px 6px; background: #1f2937; color: #ffffff;
            border: 1px solid #1f2937; text-align: center;
            font-size: 12px; font-weight: 800;
        }

        td {
            padding: 6px 6px; border: 1px solid #cbd5e1;
            text-align: center; vertical-align: middle; font-size: 13px;
        }

        td:first-child, th:first-child { width: 40px; }
        td:nth-child(2), th:nth-child(2) { width: 42%; text-align: right; }
        td:nth-child(4), th:nth-child(4) { width: 30%; text-align: right; }

        tbody tr:nth-child(even) { background: #f8fafc; }
        .zero-cell { background: #fee2e2; color: #991b1b; font-weight: 800; }

        .main-footer {
            display: flex; justify-content: space-between; align-items: center; gap: 10px;
            margin-top: 20px; padding-top: 10px; border-top: 1px solid #d1d5db;
            color: #64748b; font-size: 11px;
        }

        .no-data {
            text-align: center; padding: 40px 12px; color: #64748b;
            font-size: 15px; font-weight: 700; border: 2px dashed #cbd5e1;
            border-radius: 10px; background: #f8fafc; margin-top: 20px;
        }
    </style>
</head>

<body>
<div class="container">
    @php
        $currentZeroField = $selectedZeroField ?? request('mark_field', 'theory_s1');
        $selectedLabel = ($zeroMarkFields ?? [])[$currentZeroField] ?? $currentZeroField;
        
        // Pre-filter subjects so we know exactly which ones have data before rendering
        $validSubjects = collect();
        foreach($subjects as $subject) {
            $subjectMarks = $marksBySubject->get($subject->id, collect());
            $filtered = $subjectMarks->filter(function ($mark) use ($currentZeroField) {
                return (float) ($mark->{$currentZeroField} ?? 0) == 0;
            })->values();

            if ($filtered->isNotEmpty()) {
                $validSubjects->push((object)[
                    'model' => $subject,
                    'marks' => $filtered
                ]);
            }
        }
    @endphp

    <div class="toolbar no-print">
        <div class="filters">
            @foreach(($zeroMarkFields ?? []) as $field => $label)
                @php
                    $fieldUrl = url()->current() . '?' . http_build_query([
                        'year' => request('year'),
                        'grade_id' => request('grade_id'),
                        'group' => request('group'),
                        'mark_field' => $field,
                    ]);
                @endphp
                <a class="btn {{ $currentZeroField === $field ? 'active' : '' }}" href="{{ $fieldUrl }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form class="toolbar-form" method="GET" action="{{ url()->current() }}">
            <input type="hidden" name="mark_field" value="{{ $currentZeroField }}">
            @if(request()->filled('group'))
                <input type="hidden" name="group" value="{{ request('group') }}">
            @endif

            <div class="toolbar-field">
                <label for="year">ساڵی خوێندن</label>
                <select id="year" name="year">
                    @foreach(($years ?? collect()) as $year)
                        <option value="{{ $year->education_year }}" {{ (string) request('year') === (string) $year->education_year ? 'selected' : '' }}>
                            {{ $year->education_year }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="toolbar-field">
                <label for="grade_id">قۆناغ</label>
                <select id="grade_id" name="grade_id">
                    <option value="">هەموو قۆناغەکان</option>
                    @foreach(($grades ?? collect()) as $grade)
                        <option value="{{ $grade->id }}" {{ (string) request('grade_id') === (string) $grade->id ? 'selected' : '' }}>
                            {{ $grade->class_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="toolbar-actions">
                <button type="submit" class="btn">فلتەرکردن</button>
                <button type="button" class="btn btn-print" onclick="printReport()">چاپکردن</button>
            </div>
        </form>
    </div>

    @if($validSubjects->isNotEmpty())
        <header class="main-header">
            <div class="header-right">
                <img src="{{ asset('images/logo/images.png') }}" alt="Logo" />
                <div class="header-titles">
                    <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
                    <h2>ڕاپۆرتی نمرەی سفڕ بۆ قوتابیان</h2>
                </div>
            </div>

            <div class="info-box">
                <p><span>ساڵی خوێندن:</span> {{ $education_year ?? '-' }}</p>
                <p><span>قۆناغ:</span> {{ $stageLabel ?? 'هەموو قۆناغەکان' }}</p>
                <p><span>جۆری نمرە (فلتەر):</span> {{ $selectedLabel }}</p>
            </div>
        </header>

        @foreach($validSubjects as $data)
            <section class="report-section">
                <table>
                    <thead>
                        <!-- The Subject Header is now INSIDE the thead. -->
                        <!-- If the table breaks to page 2, this row automatically repeats! -->
                        <tr>
                            <th colspan="4" class="subject-header">
                                بابەت: {{ $data->model->name }} &nbsp;|&nbsp; ژمارەی قوتابی: {{ $data->marks->count() }}
                            </th>
                        </tr>
                        <tr>
                            <th>ژ</th>
                            <th>ناوی قوتابی</th>
                            <th>قۆناغ</th>
                            <th>نمرەی سفڕ</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($data->marks as $index => $mark)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ optional($mark->student)->name ?? '-' }}</td>
                            <td>{{ optional(optional($mark->student)->class)->class_name ?? '-' }}</td>
                            <td class="zero-cell">{{ $selectedLabel }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
        @endforeach

        <div class="main-footer">
            <div>بەرواری چاپ: {{ now()->format('Y/m/d - h:i A') }}</div>
            <div>© {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی</div>
        </div>

    @else
        <p class="no-data">هیچ داتایەک نییە لەم فلتەرانەدا</p>
    @endif
</div>

<script>
    function printReport() {
        window.focus();
        window.print();
    }

    if (new URLSearchParams(window.location.search).get('print') === '1') {
        window.addEventListener('load', function () {
            setTimeout(printReport, 300);
        });
    }
</script>
</body>
</html>