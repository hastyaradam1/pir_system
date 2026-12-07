<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>پسوڵەی کرێی خۆڕای خوێندکاران</title>
    <style>
        @font-face {
            font-family: 'NRT';
            src: url('/fonts/nrt.ttf') format('truetype');
            font-display: swap;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            color-adjust: exact;
        }

        html {
            font-size: 16px;
        }

        body {
            font-family: 'NRT', 'Tahoma', 'Segoe UI', sans-serif;
            direction: rtl;
            text-align: right;
            line-height: 1.5;
            color: #2c3e50;
            background: #f5f5f5;
        }

        .page {
            background: white;
            width: 210mm;
            min-height: 297mm;
            padding: 5mm;
            margin: 5px auto;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            page-break-after: always;
            page-break-inside: avoid;
        }

        .page:last-child {
            page-break-after: avoid;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }

        header img {
            max-height: 50px;
            width: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
        }

        .header-titles {
            flex-grow: 1;
            text-align: center;
            padding: 0 10px;
        }

        .header-titles h1 {
            margin: 0;
            font-size: 14px;
            color: #667eea;
            font-weight: 700;
        }

        .header-titles h2 {
            margin: 3px 0 0 0;
            font-size: 12px;
            color: #2c3e50;
            font-weight: 600;
        }

        .print-date {
            text-align: center;
            padding: 8px;
            background: #f8f9ff;
            border-radius: 4px;
            margin-bottom: 12px;
            font-size: 10px;
            color: #666;
        }

        .filters-info {
            background: #f0f2ff;
            padding: 10px;
            border-right: 3px solid #667eea;
            border-radius: 4px;
            margin-bottom: 12px;
            font-size: 10px;
        }

        .filters-info p {
            margin: 3px 0;
            display: flex;
            justify-content: space-between;
        }

        .filters-info strong {
            color: #667eea;
            font-weight: 700;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            table-layout: fixed;
        }

        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 5px;
            font-weight: 700;
            text-align: center;
            font-size: 10px;
            border: 1px solid #667eea;
        }

        td {
            padding: 7px 5px;
            border: 1px solid #e0e0e0;
            text-align: center;
            font-size: 11px;
            word-wrap: break-word;
        }
        
        td:nth-child(2),
        td:last-child {
            text-align: right;
        }

        td:last-child {
            font-size: 10px;
        }

        tbody tr:nth-child(odd) {
            background: #f9f9f9;
        }

        tbody tr:hover {
            background: #f0f2ff;
        }

        tfoot tr {
            background: #f0f2ff;
            font-weight: 700;
        }

        tfoot th {
            background: transparent;
            color: #2c3e50;
            padding: 8px;
            text-align: center;
        }

        tfoot th:nth-child(2) {
            color: #667eea;
            font-size: 12px;
        }

        .summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 12px;
            text-align: center;
            font-weight: 700;
        }

        .summary p {
            margin: 3px 0;
            font-size: 11px;
        }

        .footer {
            text-align: center;
            padding-top: 10px;
            border-top: 1px solid #e0e0e0;
            font-size: 9px;
            color: #999;
            margin-top: 10px;
        }

        .footer p {
            margin: 2px 0;
        }

        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }

            .page {
                box-shadow: none;
                margin: 0;
                padding: 10mm;
                width: 210mm;
                min-height: 296mm;
                page-break-inside: avoid;
            }
            
            header, .footer, .summary {
                page-break-inside: avoid;
            }

            tbody tr {
                page-break-inside: avoid;
            }

            @page {
                size: A4;
                margin: 0;
            }
        }
    </style>
</head>
<body onload="window.print()">
    @php
        $perPage = 25; 
        $pages = $studentFreeFees->chunk($perPage);
    @endphp

    @foreach ($pages as $pageIndex => $pageData)
    <div class="page">
        <header>
            <img src="{{ asset('images/logo/images.png') }}" alt="Logo">
            <div class="header-titles">
                <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
                <h2>ڕاپۆرتی کرێی خۆڕای خوێندکاران</h2>
            </div>
            <div style="width:50px"></div>
        </header>

        <div class="print-date">
            بەرواری چاپکردن: {{ now()->format('Y/m/d H:i') }}
        </div>

        @if ($pageIndex === 0 && !empty($filters) && collect($filters)->filter()->count() > 0)
        <div class="filters-info">
            <p style="font-weight: bold; color: #667eea; margin-bottom: 5px;">پاڵاوتنەکان:</p>
            @if (!empty($filters['search']))
                <p><strong>خوێندکار:</strong> {{ $filters['search'] }}</p>
            @endif
            @if (!empty($filters['school_year']))
                <p><strong>قۆناغ:</strong> قۆناغی {{ $filters['school_year'] }}</p>
            @endif
            @if (!empty($filters['education_year']))
                <p><strong>ساڵی خوێندن:</strong> {{ $filters['education_year'] }}</p>
            @endif
            @if (!empty($filters['reason']))
                <p><strong>هۆکار:</strong> {{ $filters['reason'] }}</p>
            @endif
        </div>
        @endif

        <table>
            <thead>
                <tr>
                    <th style="width: 4%;">ژ.</th>
                    <th style="width: 20%;">👤 خوێندکار</th>
                    <th style="width: 14%;">📌 هۆکار</th>
                    <th style="width: 10%;">📚 قۆناغ</th>
                    <th style="width: 12%;">📅 ساڵی خوێندن</th>
                    <th style="width: 15%;">💵 بڕی بەخشین</th>
                    <th style="width: 25%;">📝 تێبینی</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pageData as $index => $fee)
                <tr>
                    <td>{{ ($pageIndex * $perPage) + $loop->iteration }}</td>
                    <td style="text-align: right;">{{ $fee->student->name ?? '-' }}</td>
                    <td>{{ $fee->reason }}</td>
                    <td>قۆناغی {{ $fee->school_year }}</td>
                    <td>{{ $fee->education_year }}</td>
                    <td style="font-weight: 600; color: #667eea;">{{ number_format($fee->amount) }}</td>
                    <td style="text-align: right;">{{ $fee->notes ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" style="text-align: center;">کۆی پارەی ئەم پەڕەیە:</th>
                    <th style="color: #667eea;">{{ number_format($pageData->sum('amount')) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>

        @if ($pageIndex === $pages->count() - 1)
        <div class="summary">
            <p>کۆی گشتی پارەی بەخشراو</p>
            <p style="font-size: 13px; margin-top: 5px;">{{ number_format($totalAmount) }} دینار</p>
            <p style="font-size: 10px; margin-top: 3px;">کۆی گشتی: {{ $studentFreeFees->count() }} تۆمار</p>
        </div>
        @endif

        <div class="footer">
            <p><strong>© {{ date('Y') }} - پەیمانگەی ڕانیەی ناحکومی</strong></p>
            <p>ڕانیە/ ڕێگای سەرەکی ڕانیە - تەنیشت گەراجی سلێمانی</p>
            <p>📞 0771 199 6060 - 0750 117 2204</p>
            <p style="margin-top: 5px; font-size: 10px;">پەڕەی {{ $pageIndex + 1 }} لە {{ $pages->count() }}</p>
        </div>
    </div>
    @endforeach
</body>
</html>
