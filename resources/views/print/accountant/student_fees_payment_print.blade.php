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
            size: A5 portrait;
            margin: 0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'NRT', sans-serif;
            direction: rtl;
            text-align: right;
            font-size: 11px;
            line-height: 1.4;
            color: #2c3e50;
            margin: 0;
            padding: 0;
            width: 148mm;
            height: 210mm;
            overflow: hidden;
        }

        .receipt-container {
            background: white;
            width: 148mm;
            height: 210mm;
            padding: 10mm;
            position: relative;
            overflow: hidden;
            page-break-inside: avoid;
            page-break-after: avoid;
            page-break-before: avoid;
        }

        .receipt-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
            page-break-inside: avoid;
        }

        header img {
            max-height: 50px;
            width: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
            box-shadow: 0 3px 6px rgba(102, 126, 234, 0.2);
        }

        .header-titles {
            flex-grow: 1;
            text-align: center;
            padding: 0 10px;
        }

        .header-titles h1 {
            margin: 0;
            font-size: 13px;
            color: #2c3e50;
            font-weight: 700;
            line-height: 1.3;
        }

        .header-titles h1:first-child {
            color: #667eea;
            margin-bottom: 4px;
        }

        .receipt-number {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6px 10px;
            border-radius: 5px;
            margin-bottom: 12px;
            font-weight: bold;
            text-align: center;
            font-size: 11px;
            box-shadow: 0 3px 8px rgba(102, 126, 234, 0.3);
            page-break-inside: avoid;
        }

        .info {
            margin-bottom: 6px;
            background: linear-gradient(135deg, #f8f9ff 0%, #f0f2ff 100%);
            padding: 10px;
            border-radius: 6px;
            border-right: 3px solid #667eea;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
            page-break-inside: avoid;
        }

        .info p {
            margin: 5px 0;
            font-size: 11px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .info strong {
            color: #667eea;
            font-weight: 700;
            min-width: 90px;
        }

        .info span {
            color: #2c3e50;
            flex: 1;
            text-align: right;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 12px;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
            page-break-inside: avoid;
        }

        th, td {
            padding: 8px 6px;
            font-size: 10px;
            text-align: center;
            border-bottom: 1px solid #e8e8e8;
        }

        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 0.3px;
        }

        tbody tr {
            page-break-inside: avoid;
        }

        tbody tr:hover {
            background-color: #f8f9ff;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tfoot tr {
            background: linear-gradient(135deg, #f8f9ff 0%, #f0f2ff 100%);
            font-weight: 700;
            page-break-inside: avoid;
        }

        tfoot th {
            padding: 8px 6px;
            font-size: 11px;
            color: #2c3e50;
            background: transparent;
        }

        tfoot th:nth-child(2) {
            color: #667eea;
            font-size: 12px;
        }

        .signature-section {
            margin-top: 15px;
            display: flex;
            justify-content: left;
            align-items: left;
            padding-top: 12px;
            border-top: 2px dashed #e0e0e0;
            page-break-inside: avoid;
        }

        .signature-box {
            text-align: center;
        }

        .signature-line {
            width: 120px;
            height: 1px;
            background: #ccc;
            margin-bottom: 6px;
        }

        .signature-text {
            font-size: 10px;
            font-weight: 600;
            color: #667eea;
        }

        .footer {
            position: absolute;
            bottom: 12mm;
            left: 12mm;
            right: 12mm;
            text-align: center;
            font-size: 10px;
            color: #7f8c8d;
            padding-top: 10px;
            border-top: 1px solid #e8e8e8;
            page-break-inside: avoid;
        }

        .footer p {
            margin: 3px 0;
        }

        .footer strong {
            color: #667eea;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            background: #ffeaa7;
            color: #2c3e50;
            border-radius: 15px;
            font-size: 9px;
            font-weight: 600;
        }

        @media print {
            body {
                margin: 0;
                padding: 0;
                width: 148mm;
                height: 210mm;
            }

            .receipt-container {
                box-shadow: none;
                page-break-inside: avoid;
                page-break-after: avoid;
                page-break-before: avoid;
            }

            * {
                page-break-inside: avoid;
            }

            @page {
                size: A5 portrait;
                margin: 0;
            }

            header, .info, .receipt-number, table, tbody tr, tfoot tr, .signature-section, .footer {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }

        @media screen {
            body {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                padding: 15mm;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
        }
    </style>
</head>

<body onload="window.print()">
    <div class="receipt-container">
        <header>
            <img src="{{ asset('images/logo/images.png') }}" alt="Logo">
            <div class="header-titles">
                <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
                <h1>پسوڵەی پارە وەرگرتنی خوێندکار</h1>
            </div>
            <div style="text-align: left; font-size: 10px; color: #7f8c8d; direction: ltr;">
                <div>{{ now()->format('Y-m-d') }}</div>
                <div>{{ now()->format('h:i A') }}</div>
            </div>
        </header>

        @if($latestPaymentId)
        <div class="receipt-number">
            ژمارەی پسووڵە: #{{ $latestPaymentId }}
        </div>
        @else
        <div class="receipt-number" style="background: #e74c3c;">
            هیچ ژمارەی پسووڵە نەدۆزرایەوە
        </div>
        @endif

        <div class="info">
            <p><strong>ناوی خوێندکار:</strong> <span>{{ $studentFee->student->name ?? '-' }}</span></p>
            <p><strong>پۆل:</strong> <span>{{ $studentFee->class->class_name ?? '-' }}</span></p>
            <p><strong>گرووپ:</strong> <span>{{ $studentFee->student->group ?? '-' }}</span></p>
            <p><strong>ساڵی خوێندن:</strong> <span>{{ $studentFee->education_year ?? '-' }}</span></p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>قیست</th>
                    <th>بەروار</th>
                    <th>پارەی دراو</th>
                    <th>تێبینی</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $index => $payment)
                <tr>
                    <td><span class="badge">قیستی {{ $index + 1 }}</span></td>
                    <td>{{ $payment->payment_date }}</td>
                    <td style="font-weight: 600; color: #667eea;">{{ number_format($payment->amount) }} دینار</td>
                    <td>{{ $payment->notes ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2" style="text-align:center;">کۆی گشتی :</th>
                    <th>{{ number_format($payments->sum('amount')) }} دینار</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>

        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-text">
                    ژمێریار:
                    @if(!empty($latestPayment?->user_payment_number))
                        -- {{ $latestPayment->user_payment_number }} -- <bdi>{{ $latestPayment->user?->name ?? auth()->user()?->name }}</bdi>
                    @else
                        <bdi>{{ $latestPayment?->user?->name ?? auth()->user()?->name }}</bdi>
                    @endif
                </div>
            </div>
        </div>

        <div class="footer">
            <p><strong>© {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی</strong></p>
            <p>ڕانیە/ ڕێگای سەرەکی ڕانیە - تەنیشت گەراجی سلێمانی</p>
            <p dir="ltr"><b> 0771 199 6060 - 0750 117 2204 📞</b></p>
        </div>
    </div>
</body>
</html>
