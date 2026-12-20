<!DOCTYPE html>
<html lang="ku" dir="rtl">

<head>
    <meta charset="utf-8" />
    <title>خشتەی کاری نمرەکان - {{ $className }}</title>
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

        html,
        body {
            font-family: 'NRT', 'dejavu sans', sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #222;
            direction: rtl;
            background: white;
        }

        body {
            padding: 2%;
        }

        @page {
            size: A3 landscape;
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
        }

        .btn-print {
            background: #16a34a;
            color: white;
        }

        .btn-close {
            background: #6b7280;
            color: white;
        }

        header {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            margin-bottom: 15px;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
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
            margin: 0;
            font-size: 20px;
            font-weight: bold;
            color: #333;
            line-height: 1.6;
        }

        .header-titles h2 {
            margin-top: 3px;
            font-weight: normal;
            font-size: 18px;
            color: #555;
        }

        .header-info {
            margin-top: 5px;
            font-size: 14px;
            color: #666;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        thead {
            display: table-header-group !important;
        }

        th,
        td {
            border: 1px solid #555;
            padding: 5px 3px;
            text-align: center;
            vertical-align: middle;
        }

        td {
            font-size: 18px;
        }

        th {
            background-color: #e5e7eb !important;
            font-weight: 700;
            color: #1a1a1a;
            font-size: 14px;
        }

        tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

        .student-name {
            text-align: right;
            padding-right: 8px;
            font-weight: 600;
            font-size: 14px;
        }

        .bg-green {
            background-color: #d1fae5 !important;
            color: #065f46;
            font-weight: 700;
        }

        .bg-red {
            background-color: #fee2e2 !important;
            color: #991b1b;
            font-weight: 700;
        }

        .bg-gray {
            background-color: #e5e7eb !important;
            color: #6b7280;
            font-weight: 400;
        }

        .vertical-text {
            writing-mode: vertical-rl;
            text-orientation: mixed;
            transform: rotate(180deg);
            white-space: nowrap;
            font-size: 14px;
            padding: 3px;
            display: inline-block;
            text-align: center;
            font-weight: 600;
        }

        .no-data {
            text-align: center;
            padding: 30px 0;
            color: #999;
            font-style: italic;
            font-size: 14px;
        }

        .footer {
            margin-top: 15px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 8px;
            font-weight: 600;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body,
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }

            @page {
                size: A3 landscape;
                margin: 5mm;
            }

            tr,
            th {
                page-break-inside: avoid !important;
            }
        }
    </style>
</head>

<body onload="window.print()">
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">چاپکردن</button>
        <button class="btn-close" onclick="window.close()">داخستن</button>
    </div>

    <header>
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" />
        <div class="header-titles">
            <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
            <h2>خشتەی کاری نمرەکان</h2>
            <div class="header-info">
                <strong>{{ $className }}</strong> - {{ $educationYear }} - فلتەری نمرە: <strong>{{ $markLabel }}</strong>
                @if($group !== 'all')
                    - گرووپ: <strong>{{ $group }}</strong>
                @endif
            </div>
        </div>
    </header>

    @php
        $visibleSubjects = [];
        if ($markFilter === 'practically_sary_sal' || $markFilter === 'pract_and_n_sary_sal') {
            foreach ($subjects as $subject) {
                if ((int)($subject['practically'] ?? 0) > 0) {
                    $visibleSubjects[] = $subject;
                }
            }
        } else {
            $visibleSubjects = $subjects;
        }
    @endphp

    @if(empty($students))
        <p class="no-data">هیچ تۆمارێک نەدۆزرایەوە</p>
    @else
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 35px;">#</th>
                        <th style="width: 250px;">ناوی خوێندکار</th>
                        @foreach($visibleSubjects as $subject)
                            <th style="min-width: 28px; padding: 3px;">
                                <div class="vertical-text" dir="ltr">{{ $subject['name'] }}</div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($students as $index => $student)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="student-name">{{ $student['name'] }} ({{ $student['group'] }})</td>

                            @foreach($visibleSubjects as $subject)
                                @php
                                    $mark = $student['marks'][$subject['id']] ?? null;
                                    
                                    if ($markFilter === 'empty') {
                                        $formattedValue = '';
                                        $bgClass = '';
                                    } else {
                                        if (!$mark) {
                                            $value = 0;
                                            if ($markFilter === 'pract_and_n_sary_sal') {
                                                $formattedValue = '<span style="color: blue; font-weight: bold;" dir="ltr">0</span> <span style="color: #666;">-</span> <span style="color: red; font-weight: bold;" dir="ltr">0</span>';
                                            } else {
                                                $formattedValue = '0';
                                            }
                                        } elseif ($markFilter === 'sum_kotay_sal') {
                                            $value = min(100, floatval($mark['n_kotay_sal'] ?? 0) + floatval($mark['n_bryar_sarysal'] ?? 0));
                                            $formattedValue = floor($value) == $value ? number_format($value, 0) : rtrim(rtrim(number_format($value, 2), '0'), '.');
                                        } elseif ($markFilter === 'sum_xwly_2') {
                                            $value = floatval($mark['theory_xwly_2'] ?? 0) + floatval($mark['practically_xwly_2'] ?? 0);
                                            $formattedValue = floor($value) == $value ? number_format($value, 0) : rtrim(rtrim(number_format($value, 2), '0'), '.');
                                        } elseif ($markFilter === 'pract_and_n_sary_sal') {
                                            $pract = floatval($mark['practically_sary_sal'] ?? 0);
                                            $n_sary = floatval($mark['n_sary_sal'] ?? 0);
                                            $value = $n_sary;
                                            $f_pract = floor($pract) == $pract ? number_format($pract, 0) : rtrim(rtrim(number_format($pract, 2), '0'), '.');
                                            $f_n_sary = floor($n_sary) == $n_sary ? number_format($n_sary, 0) : rtrim(rtrim(number_format($n_sary, 2), '0'), '.');
                                            $formattedValue = '<span style="color: blue; font-weight: bold;" dir="ltr">' . $f_pract . '</span> <span style="color: #666;">-</span> <span style="color: red; font-weight: bold;" dir="ltr">' . $f_n_sary . '</span>';
                                        } else {
                                            $value = floatval($mark[$markFilter] ?? 0);
                                            $formattedValue = floor($value) == $value ? number_format($value, 0) : rtrim(rtrim(number_format($value, 2), '0'), '.');
                                        }
                                        
                                        if ($value >= 50) {
                                            $bgClass = 'bg-green';
                                        } elseif ($value > 0) {
                                            $bgClass = 'bg-black';
                                        } else {
                                            $bgClass = 'bg-gray';
                                        }
                                    }
                                @endphp
                                <td class="{{ $bgClass }}">
                                    {!! $formattedValue !!}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="footer">
        © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی - خشتەی کاری نمرەکان
    </div>
</body>

</html>
