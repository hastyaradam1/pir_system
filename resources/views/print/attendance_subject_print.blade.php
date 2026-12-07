<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>ڕاپۆرتی ئامادەبوونی خوێندکاران</title>
    <style>
        /* Import NRT font */
        @font-face {
            font-family: 'NRT';
            src: url('{{ public_path("fonts/nrt.ttf") }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        body {
            font-family: 'NRT', 'dejavu sans', Arial, sans-serif;
            direction: rtl;
            text-align: center;
            margin: 20px;
            color: #222;
            background: #fff;
            line-height: 1.8;
            font-size: 20px;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            letter-spacing: 0.03em;
            font-weight: 400;
        }

        /* Header container flex */
        header {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            margin-bottom: 17px;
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
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
            line-height: 1.3;
            letter-spacing: 0.04em;
        }

        .header-titles h2 {
            margin-top: 5px;
            font-weight: 500;
            font-size: 22px;
            color: #000000;
            letter-spacing: 0.02em;
        }


        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 18px;
        }
        th, td {
            border: 1px solid #999;
            padding: 12px 15px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            background-color: #f0f4f8;
            font-weight: 700;
            color: #2c3e50;
            letter-spacing: 0.03em;
        }

        tbody tr:nth-child(even) {
            background-color: #f9fbfd;
        }

        tbody tr:hover {
            background-color: #d6eaff;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 14px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 10px;
            font-weight: 600;
            letter-spacing: 0.03em;
        }
    </style>
</head>
<body onload="window.print()">

    <header>
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" />
        <div class="header-titles">
            <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
            <h2>ڕاپۆرتی ئامادەبوونی خوێندکاران</h2>
        </div>
    </header>

    <p>بابەت: <strong>{{ $subject->name }}</strong> | قۆناغ: <strong>{{ $class->class_name }}</strong></p>
    <p>ناوی مامۆستا: <strong>{{ $subject->teacher->user->name }}</strong></p>
    <p>وەرزی خوێندن: <strong>{{ $selectedSeason == 's1' ? 'وەرزی یەکەم' : 'وەرزی دووەم' }}</strong></p>
    <p>کۆی ژمارەی جارەکانی وەرگرتنی ئامادەبوونی خوێندکاران: <strong>{{ $totalAttendanceDates }}</strong></p>

    <table>
        <thead>
            <tr>
                <th>ناوی خوێندکار</th>
                <th>نەهاتوو</th>
                <th>ژ.غیاب نەبوون</th>
                <th>مۆڵەت</th>
                <th>ژ.ئامادەبوون لەپۆل</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $s)
                <tr>
                    <td>{{ $s['name'] }} ({{ $s['group'] }})</td>
                    <td>{{ $s['absent_count'] }}</td>
                    <td>{{ $s['present_count'] }}</td>
                    <td>{{ $s['permission_count'] }}</td>
                    <td>{{ $s['present_count'] - $s['permission_count'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی
    </div>

</body>
</html>
