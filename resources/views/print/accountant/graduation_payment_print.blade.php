<!DOCTYPE html>
<html lang="ku">
<head>
    <meta charset="UTF-8">
    <title>پسوڵەی پارەدانی خوێندکاران</title>
    <style>
        @font-face {
            font-family: 'NRT';
            src: url('/fonts/nrt.ttf') format('truetype');
            font-display: swap;
        }

        @page {
            size: A5;
            margin: 5mm;
        }

        body {
            font-family: 'NRT', sans-serif;
            direction: rtl;
            text-align: right;
            font-size: 12px;
            line-height: 1.5;
            color: #222;
            margin: 0;
            padding: 0;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            border-bottom: 2px solid #444;
            padding-bottom: 5px;
        }

        header img {
            max-height: 50px;
            width: auto;
        }

        .header-titles {
            flex-grow: 1;
            text-align: center;
        }

        .header-titles h1 {
            margin: 0;
            font-size: 14px;
            color: #333;
        }

        .info {
            margin-bottom: 15px;
            background-color: #f9f9f9;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .info p {
            margin: 4px 0;
            font-size: 12px;
        }

        .info strong {
            display: inline-block;
            min-width: 100px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table, th, td {
            border: 1px solid #444;
        }

        th, td {
            padding: 6px;
            font-size: 11px;
            text-align: center;
        }

        th {
            background-color: #e0e0e0;
            font-weight: bold;
        }

        tfoot tr {
            background-color: #f0f0f0;
            font-weight: bold;
        }

        tfoot tr th {
            padding: 6px;
            font-size: 12px;
        }

        .signature-section {
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-left: 5%;
            margin-top: 15%;
        }

        .signature-text {
            font-size: 12px;
            font-weight: bold;
        }

        .footer {
            margin-top: 15px;
            text-align: center;
            font-size: 10px;
            color: #555;
        }

        .rounded-circle {
            border-radius: 50%;
            object-fit: cover;
            width: 50px;
            height: 50px;
            display: block;
        }
    </style>
</head>

<body onload="window.print()">

<header>
    <img src="{{ asset('images/logo/images.png') }}" alt="Logo" class="rounded-circle">
    <div class="header-titles">
        <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
        <h1>پسوڵەی پارەدانی خوێندکارە دەرچووەکان</h1>
    </div>
    <div style="text-align: left; font-size: 10px; color: #7f8c8d; direction: ltr;">
        <div>{{ now()->format('Y-m-d') }}</div>
        <div>{{ now()->format('h:i A') }}</div>
    </div>
</header>

<div class="info">
    <p><strong>ژمارەی سڕیاڵ:</strong> {{ $graduation->serial_number }}</p>
    <p><strong>ناوی خوێندکار:</strong> {{ $graduation->name }}</p>
    <p><strong>بەش:</strong> {{ $graduation->department }}</p>
    <p><strong>ژمارەی تۆمار:</strong> {{ $graduation->zh_tomar }}</p>
    <p><strong>ساڵی دەرچوون:</strong> {{ $graduation->graduation_year }}</p>
    <p><strong>تێکڕای نمرە:</strong> {{ number_format($graduation->average_score, 2) }}</p>
    <p><strong>قەرزی خوێندکار:</strong> {{ number_format($graduation->study_loans) }} دینار</p>
    @php $remainingLoan = $graduation->study_loans - $graduation->pay_loans; @endphp
    @if($remainingLoan > 0)
        <p><strong>💵 قەرزی ماوە:</strong> {{ number_format($remainingLoan) }} دینار</p>
    @endif
</div>

<p><strong>ژمارەی پسووڵە:</strong> {{ $graduation->id }}</p>

<table>
    <thead>
        <tr>
            <th>#</th>
            <th>بەروار</th>
            <th>پارەی دراو</th>
            <th>تێبینی</th>
        </tr>
    </thead>
    <tbody>
        @forelse($graduation->payments as $index => $payment)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>{{ \Carbon\Carbon::parse($payment->payment_date)->format('Y/m/d') }}</td>
            <td>{{ number_format($payment->amount, 0) }} دینار</td>
            <td>{{ $payment->note ?? '-' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="4" style="text-align: center;">هیچ پارەدانێک نییە</td>
        </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="2" style="text-align:center;">کۆی گشتی پارەی دراو</th>
            <th>{{ !is_null($graduation->pay_loans) && $graduation->pay_loans != 0
                ? number_format($graduation->pay_loans, 0) . ' دینار' : '0 دینار' }}</th>
            <th></th>
        </tr>
    </tfoot>
</table>

<div class="signature-section">
    <div class="signature-text ">
        ژمێریار: {{ auth()->user()->name }}
    </div>
</div>

<div class="footer">
    © {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی
</div>

</body>
</html>
