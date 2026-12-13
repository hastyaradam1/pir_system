<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <title>ڕاپۆرتی پسووڵەی خوێندکاران</title>

    <style>
        @font-face {
            font-family: 'NRT';
            src: url('{{ public_path("fonts/nrt.ttf") }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        html, body {
            font-family: 'NRT', 'dejavu sans', sans-serif;
            font-size: 13px;
            line-height: 1.5;
            color: #222;
            margin: 2%;
            padding: 10;
            background: white;
        }

        /* Page settings */
        @page {
            size: A4;
            margin:0;
        }

        /* Header container flex */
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
            line-height: 2;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            page-break-inside: auto;
            font-size: 12px; /* Reduced slightly for more columns */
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
            padding: 6px 8px; /* Reduced padding for more space */
            text-align: center;
            vertical-align: middle;
        }

        thead th {
            background-color: #f0f0f0;
            font-weight: 700;
            color: #222;
        }

        tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .text-success {
            color: #1a7f37;
            font-weight: 700;
        }

        .text-danger {
            color: #d93025;
            font-weight: 700;
        }

        /* Payment IDs styling */
        .payment-ids {
            font-size: 11px;
            color: #555;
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
        <img src="{{ asset('images/logo/images.png') }}" alt="Logo">
        <div class="header-titles">
            <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
            <h2 style="margin-top: 5px; font-weight: normal; font-size: 19px;">ڕاپۆرتی خەرجی خوێندکاران</h2>
        </div>
    </header>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>ناوی خوێندکار</th>
                <th>پۆل</th>
                <th>گرووپ</th>
                <th>پسووڵەی خوێندن</th>
                <th>ساڵی خوێندن</th>
                <th>#پسووڵەکان</th> <!-- ADDED COLUMN -->
                <th>پارەی خوێندن</th>
                <th>پارەی دراو</th>
                <th>قەرزی ماوە</th>
                <th>دۆخ</th>
            </tr>
        </thead>
        <tbody>
            @foreach($studentFees as $index => $fee)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $fee->student->name ?? '-' }}</td>
                    <td>{{ $fee->class->class_name ?? '-' }}</td>
                    <td>{{ $fee->student->group ?? '-' }}</td>
                    <td>قۆناغی {{ $fee->school_year }}</td>
                    <td>{{ $fee->education_year }}</td>
                    <!-- ADDED PAYMENT IDS CELL -->
                    <td>
                        @if($fee->payments && $fee->payments->count() > 0)
                            <span class="payment-ids">
                                @foreach($fee->payments as $payment)
                                    {{ $payment->id }}@if(!$loop->last), @endif
                                @endforeach
                            </span>
                        @else
                            <span style="color: #999;">-</span>
                        @endif
                    </td>
                    <td>{{ number_format($fee->amount) }} د.ع</td>
                    <td>{{ number_format($fee->paid_amount) }} د.ع</td>
                    <td>{{ number_format($fee->amount - $fee->paid_amount) }} د.ع</td>
                    <td>
                        @if($fee->status == 'paid')
                            <span class="text-success">هەموو پارەکە دراوە</span>
                        @elseif($fee->status == 'unpaid')
                            <span class="text-danger">هیچ پارەیەک نەدراوە</span>
                        @else
                            <span>پارەکە بەشێک دراوە</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="7">کۆی گشتی</th> <!-- CHANGED from 6 to 7 -->
                <th>{{ number_format($totalAmount) }} د.ع</th>
                <th>{{ number_format($totalPaid) }} د.ع</th>
                <th>{{ number_format($totalRemain) }} د.ع</th>
                <th>-</th>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی
    </div>
</body>
</html>
