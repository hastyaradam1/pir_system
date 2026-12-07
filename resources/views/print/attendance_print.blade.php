<!DOCTYPE html>
<html lang="ku" dir="rtl">

<head>
    <meta charset="utf-8" />
    <title>ئاماری ئامادەبوون</title>
    <style>
        /* Import NRT font */
        @font-face {
            font-family: 'NRT';
            src: url("{{ public_path('fonts/nrt.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        html,
        body {
            font-family: 'NRT', 'dejavu sans', sans-serif;
            font-size: 14px;
            line-height: 1.6;
            color: #222;
            direction: rtl;
            margin: 2%;
            padding: 0;
            background: white;
        }

        /* Page size and margin for print */
        @page {
            size: A4;
            margin: 20mm 20mm 20mm 20mm;
        }

        /* Header styles */
        header {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            margin-bottom: 20px;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
            gap: 15px;
        }

        header img {
            width: 70px;
            height: 70px;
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
            line-height: 1.8;
        }

        .header-titles h2 {
            margin-top: 5px;
            font-weight: normal;
            font-size: 18px;
            color: #555;
        }

        /* Table styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 14px;
        }

        th,
        td {
            border: 1px solid #999;
            padding: 8px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            background-color: #f0f0f0;
            font-weight: 700;
            color: #222;
        }

        tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tbody tr:hover {
            background-color: #d6eaff;
        }

        .text-red {
            color: #d93025;
            font-weight: 700;
        }

        .no-data {
            text-align: center;
            padding: 30px 0;
            color: #999;
            font-style: italic;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 11px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 8px;
            font-weight: 600;
        }
    </style>
</head>

<body onload="window.print()">

    <header>
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" />
        <div class="header-titles">
            <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
            <h2>ئاماری ئامادەبوون</h2>
        </div>
    </header>

    @if ($attendances->isEmpty())
        <p class="no-data">هیچ تۆمارێک نەدۆزرایەوە</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>ناوی خوێندکار</th>
                    <th>ناوی مامۆستا</th>
                    <th>قۆناغ</th>
                    <th>بابەت</th>
                    <th>گرووپ</th>
                    <th>وانە</th>
                    <th>بەروار</th>
                    <th>وەرزی</th>
                    <th>دۆخ</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($attendances as $attendance)
                    <tr>
                        <td>{{ optional($attendance->student)->name ?? 'نەدراوە' }}</td>
                        <td>{{ optional($attendance->teacher->user)->name ?? 'نەدراوە' }}</td>
                        <td>{{ optional($attendance->class)->class_name ?? 'نەدراوە' }}</td>
                        <td>{{ optional($attendance->subject)->name ?? 'نەدراوە' }}</td>
                        @php

                            $groups = [];

                            if ($attendance->group) {
                                // Try decoding JSON
                                $decoded = json_decode($attendance->group, true);

                                if (is_array($decoded)) {
                                    $groups = $decoded; // It's JSON array: ["A","B"]
                                } else {
                                    $groups = [$attendance->group]; // It's a plain string: "A"
                                }
                            }
                        @endphp

                        <td>{{ !empty($groups) ? implode(', ', $groups) : 'نەدراوە' }}</td>

                        <td>
                            @if ($attendance->lesson_duration && $attendance->lesson_numbers)
                                {{ implode(', ', json_decode($attendance->lesson_numbers)) }} |
                                {{ $attendance->lesson_duration }} خ
                            @elseif($attendance->lesson_duration)
                                {{ $attendance->lesson_duration }} خ
                            @elseif($attendance->lesson_numbers)
                                {{ implode(', ', json_decode($attendance->lesson_numbers)) }}
                            @else
                                نەدراوە
                            @endif
                        </td>
                        <td>{{ $attendance->date ?? 'نەدراوە' }}</td>
                        <td>{{ $attendance->season }}</td>      
                        <td class="{{ $attendance->status === 'absent' ? 'text-red' : '' }}">
                            {{ $attendance->status === 'absent' ? 'نەهاتوو' : 'ئامادە' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی
    </div>

</body>

</html>