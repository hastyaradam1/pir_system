<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>ئاماری ئامادەبوون - {{ $subject->name }}</title>
    <style>
        /* NRT Font */
        @font-face {
            font-family: 'NRT';
            src: url('{{ public_path("fonts/nrt.ttf") }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        html, body {
            font-family: 'NRT', 'dejavu sans', sans-serif;
            font-size: 14px;
            line-height: 1.6;
            color: #222;
            background: white;
            margin: 2%;
        }

        /* Print Page Setup */
        @page {
            size: A4;
            margin: 20mm;
        }

        /* Header */
        header {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
            margin-bottom: 20px;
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
        }

        .header-titles h2 {
            margin: 5px 0 0;
            font-size: 18px;
            color: #555;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 14px;
        }

        th, td {
            border: 1px solid #999;
            padding: 8px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            background-color: #f0f0f0;
            font-weight: bold;
        }

        tbody tr:nth-child(even) {
            background-color: #fafafa;
        }

        tbody tr:hover {
            background-color: #d6eaff;
        }

        .text-center {
            text-align: center;
            font-style: italic;
            color: #888;
        }

        /* Footer */
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 8px;
        }
    </style>
</head>
<body onload="window.print()">

    <header>
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo">
        <div class="header-titles">
            <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
            <h2>ئاماری ئامادەبوون - {{ $subject->name }}</h2>
        </div>
    </header>

    <p><strong>بەرواری:</strong> {{ now()->toFormattedDateString() }}</p>

    <table>
        <thead>
            <tr>
                <th>خوێندکار</th>
                <th>بەروار</th>
                <th>بابەت</th>
                <th>قۆناغ</th>
                <th>وانە</th>
                <th>گرووپ</th>

                <th>وەرزی</th>
                <th>دۆخ</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $attendance)
                <tr>
                    <td>{{ optional($attendance->student)->name ?? 'N/A' }}</td>
                    <td>{{ $attendance->date ?? 'N/A' }}</td>
                    <td>{{ optional($attendance->subject)->name ?? 'N/A' }}</td>
                    <td>{{ optional($attendance->class)->class_name ?? 'N/A' }}</td>
                    <td>
                        @if(!empty($attendance->lesson_numbers) && !empty($attendance->lesson_duration))
                            {{ implode(', ', json_decode($attendance->lesson_numbers, true)) }} | {{ $attendance->lesson_duration }} خ
                        @elseif(!empty($attendance->lesson_numbers))
                            {{ implode(', ', json_decode($attendance->lesson_numbers, true)) }}
                        @elseif(!empty($attendance->lesson_duration))
                            {{ $attendance->lesson_duration }} خ
                        @else
                            N/A
                        @endif
                    </td>
                    <td>
                        {{ is_array(json_decode($attendance->group, true)) ? implode(', ', json_decode($attendance->group, true)) : $attendance->group }}
                    </td>

                    <td>
                        {{ $attendance->season }}
                    </td>
                    <td>
                    {{ $attendance->status === 'absent' ? 'نەهاتوو' : ($attendance->status === 'present' ? 'ئامادەبوو' : 'N/A') }}
                </td>

                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">هیچ ئامارێکی ئامادەبوون نییە</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        © {{ date('Y') }} - ڕاپۆرتی ئامادەبوون لەلایەن سیستەمەوە دروستکراوە
    </div>

</body>
</html>
