<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="utf-8" />
    <title>ئاگاداری خوێندکارانی نەهاتوو</title>
    <style>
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
            direction: rtl;
            margin: 2%;
            padding: 0;
            background: white;
        }

        @page {
            size: A4;
            margin: 20mm;
        }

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

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 14px;
        }

        th, td {
            border: 1px solid #999;
            padding: 10px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            background-color: #4B5563;
            font-weight: 700;
            color: white;
        }

        tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .text-red {
            color: #d93025;
            font-weight: 700;
        }

        /* Warning level colors */
        .warning-none {
            background-color: #10B981;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
            display: inline-block;
        }

        .warning-first {
            background-color: #3B82F6;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
            display: inline-block;
        }

        .warning-second {
            background-color: #FBBF24;
            color: black;
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
            display: inline-block;
        }

        .warning-third {
            background-color: #EF4444;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
            display: inline-block;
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

        .summary-info {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f0f0f0;
            border-radius: 5px;
        }

        .summary-info p {
            margin: 5px 0;
            font-size: 13px;
        }
    </style>
</head>
<body onload="window.print()">

    <header>
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo" />
        <div class="header-titles">
            <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
            <h2>ئاگاداری خوێندکارانی نەهاتوو</h2>
        </div>
    </header>

    <div class="summary-info">
        <p><strong>کۆی گشتی:</strong> {{ $students->count() }} خوێندکار</p>
        <p><strong>بەرواری چاپکردن:</strong> {{ \Carbon\Carbon::now()->locale('ku')->isoFormat('YYYY/MM/DD - HH:mm') }}</p>
    </div>

    @if($students->isEmpty())
        <p class="no-data">هیچ تۆمارێک نەدۆزرایەوە</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>ناوی خوێندکار</th>
                    <th>قۆناغ</th>
                    <th>گرووپ</th>
                    <th>جۆری ئاگاداری</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($students as $index => $student)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $student->student->name ?? 'N/A' }}</td>
                        <td>{{ $student->class->class_name ?? 'N/A' }}</td>
                        <td>{{ $student->student->group ?? 'N/A' }}</td>
                        <td>
                            @if ($student->warning_level == 1)
                                <span class="warning-first">⚠️ ئاگاداری یەکەم</span>
                            @elseif ($student->warning_level == 2)
                                <span class="warning-second">⚠️ ئاگاداری دووەم</span>
                            @elseif ($student->warning_level >= 3)
                                <span class="warning-third">⚠️ ئاگاداری سێیەم</span>
                            @else
                                <span class="warning-none">✔ ئاگاداری نییە</span>
                            @endif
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
