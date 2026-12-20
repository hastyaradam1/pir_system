<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <title>ڕاپۆرتی خەرجەکان</title>

    <style>
        @font-face {
            font-family: 'NRT';
            src: url('{{ public_path("fonts/nrt.ttf") }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        html, body {
            font-family: 'NRT', sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #222;
            margin: 5mm;
            background: white;
        }

        @page {
            size: A4;
            margin: 5mm;
        }

        header {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            margin-bottom: 10px;
            border-bottom: 2px solid #444;
            padding-bottom: 5px;
            gap: 10px;
        }

        header img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }

        .header-titles {
            flex-grow: 1;
            text-align: center;
        }

        .header-titles h1 {
            margin: 0;
            font-size: 16px;
            font-weight: bold;
        }

        .header-titles h2 {
            margin: 2px 0;
            font-size: 14px;
            font-weight: normal;
        }

        .header-titles h3 {
            margin: 2px 0;
            font-size: 12px;
            font-weight: normal;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 12px;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        th, td {
            border: 1px solid #999;
            padding: 4px 6px;
            text-align: center;
            vertical-align: middle;
        }

        thead th {
            background-color: #f0f0f0;
            font-weight: bold;
        }

        tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 4px;
        }
    </style>
</head>
<body onload="window.print()">

    <header>
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo">
        <div class="header-titles">
            <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
            <h2>ڕاپۆرتی خەرجەکان</h2>
            <h3>ساڵی خوێندن: {{ $educationYear }}</h3>
        </div>
    </header>

<table>
    <thead>
        <tr>
            <th>#</th>
            <th>ژماره‌ی پسووڵە</th>
            <th>جۆری خەرجی</th>
            <th>بڕ</th>
            <th>ناونیشان</th>
            <th>کڕیار</th>
            <th>تێبینی</th>
            <th>ڕێکەوت</th>
        </tr>
    </thead>
    <tbody>
        @foreach($expenses as $index => $expense)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $expense->receipt_number ?? '-' }}</td>
                <td>{{ $expense->type->name ?? '-' }}</td>
                <td>{{ number_format($expense->amount) }} د.ع</td>
                <td>{{ $expense->location ?? '-' }}</td>
                <td>{{ $expense->customer ?? '-' }}</td>
                <td>{{ $expense->description ?? '-' }}</td>
                <td>{{ $expense->expense_date }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

{{-- 🔹 Grouped totals --}}
<h3 style="margin-top:15px;">کۆی خەرجەکان بەپێی جۆر:</h3>
<table>
    <thead>
        <tr>
            <th>جۆری خەرجی</th>
            <th>بەدانە</th>
            <th>بڕی پارەکە</th>
        </tr>
    </thead>
    <tbody>
        @foreach($groupedSums as $sum)
        <tr>
 
                <td>{{ $sum['type'] }}</td>
                               <td>{{ $sum['count'] }}</td>
                <td>{{ number_format($sum['total']) }} د.ع</td>
            </tr>
        @endforeach
        <tr  style="font-weight:bold; background:#f0f0f0;">
            <td>کۆی گشتی هەموو خەرجەکان</td>
            <td>{{ $grandCount }} دانە</td>
            <td>{{ number_format($grandTotal) }} د.ع</td>
        </tr>
    </tbody>
</table>


    <div class="footer">
        © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی
    </div>

</body>
</html>
