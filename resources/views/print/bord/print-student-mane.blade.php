<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="utf-8" />
    <title>لیستی خوێندکاران</title>
    {{-- هەمان style ی خوارەوە بەکارهێنە و گۆڕانکاری بکە بەپێی حاجەتت --}}
    <style>
        @font-face {
            font-family: 'NRT';
            src: url('{{ public_path('fonts/nrt.ttf') }}') format('truetype');
        }
        html, body {
            font-family: 'NRT','dejavu sans',sans-serif;
            font-size: 14px;
            line-height: 1.6;
            direction: rtl;
            margin: 2%;
        }
        @page { size: A4; margin: 20mm; }
        header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
            gap: 15px;
        }
        header img {
            width: 70px; height: 70px; border-radius: 50%; object-fit: cover;
        }
        .header-titles { flex-grow: 1; text-align: center; }
        .header-titles h1 { margin: 0; font-size: 20px; font-weight: bold; }
        .header-titles h2 { margin-top: 5px; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th,td { border: 1px solid #999; padding: 8px; text-align: center; vertical-align: middle; }
        th { background-color: #f0f0f0; font-weight: 700; }
        tbody tr:nth-child(even){ background-color:#f9f9f9; }
        .no-data { text-align: center; padding:30px 0; color:#999; font-style:italic; }
        .footer { margin-top:30px; text-align:center; font-size:11px; color:#666; border-top:1px solid #ccc; padding-top:8px; font-weight:600; }
        .text-green{color:#15803d;font-weight:700;}
        .text-red{color:#d93025;font-weight:700;}
    </style>
</head>
<body onload="window.print()">

<header>
    <img src="{{ asset('images/logo/images.png') }}" alt="Logo" />
    <div class="header-titles">
        <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
        <h2>لیستی ڕێگەدان بۆ پیشاندانی ئەنجام</h2>
    </div>
</header>

@if ($students->isEmpty())
    <p class="no-data">هیچ خوێندکارێک نەدۆزرایەوە</p>
@else
    <table>
        <thead>
        <tr>
            <th>👤 ناو</th>
            <th>سڕیاڵ</th>
            <th>🏫 قۆناغ</th>
            <th>👥 گرووپ</th>
            <th>⏱ کاتی پیشاندان</th>
            <th>📌 دۆخی فیدباک</th>
            <th>📌 دۆخی کارت</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($students as $s)
            <tr>
                <td>{{ $s->name }}</td>
                <td>{{ $s->serial_number }}</td>
                <td>{{ optional($s->class)->class_name ?? 'نەدراوە' }}</td>
                <td>{{ $s->group ?? 'نەدراوە' }}</td>
                <td>
                    @if ($s->show_result_at)
                        {{ \Carbon\Carbon::parse($s->show_result_at)->format('Y-m-d h:i A') }}
                    @else
                        نەبینراوە
                    @endif
                </td>
                <td class="{{ $s->allow_show_result ? 'text-green' : 'text-red' }}">
                    {{ $s->allow_show_result ? 'ڕێگەپێدراو' : 'ڕێگەپێنەدراوە' }}
                </td>
                <td class="{{ $s->permition_result_view ? 'text-green' : 'text-red' }}">
                    {{ $s->permition_result_view ? 'ڕێگەپێدراو' : 'ڕێگەپێنەدراوە' }}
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
