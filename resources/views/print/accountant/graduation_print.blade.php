<!DOCTYPE html>
<html lang="ku" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>لیستی خوێندکارە دەرچووەکان</title>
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
    padding: 0;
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

.header-titles h2 {
    margin-top: 5px;
    font-weight: normal;
    font-size: 19px;
}


table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 25px;
    page-break-inside: auto;
}

thead {
    display: table-header-group;
}

tr {
    page-break-inside: avoid;
    page-break-after: auto;
}

th, td {
    border: 1px solid #aaa;
    padding: 10px 15px;
    text-align: center;
    vertical-align: middle;
}

th {
    background-color: #3490dc;
    color: black;
    font-weight: 600;
    font-weight: bold;
}

tbody tr:nth-child(even) {
    background-color: #f3f6f9;
}

tbody tr:hover {
    background-color: #d6eaff;
}

.footer {
    text-align: center;
    font-size: 12px;
    color: #666;
    margin-top: 50px;
    border-top: 1px solid #ccc;
    padding-top: 10px;
}

.no-data {
    text-align: center;
    padding: 30px 0;
    color: #999;
    font-style: italic;
}

/* Capitalize Kurdish or just text-transform if needed */
.capitalize {
    text-transform: capitalize;
}
</style>
</head>
<body onload="window.print()">
<header>
    <img src="{{ asset('images/logo/images.png') }}" alt="Logo">
    <div class="header-titles">
        <h1>پەیمانگەی ڕانیەی ناحکومی</h1>
        <h2>لیستی خوێندکارە دەرچووەکان</h2>
    </div>
</header>


    
    @if($graduations->isEmpty())
        <p class="no-data">هیچ تۆمارێک نەدۆزرایەوە</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>سڕیاڵ</th>
                    <th>ناو</th>
                    <th>بەش</th>
                    <th>ژمارەی تۆمار</th>
                    <th>ساڵی دەرچوون</th>
                    <th>تێکڕای نمرە</th>
                    <th>قەرز</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($graduations as $graduation)
                    <tr>
                        <td>{{ $graduation->serial_number }}</td>
                        <td>{{ $graduation->name }}</td>
                        <td class="capitalize">{{ $graduation->department }}</td>
                        <td>{{ $graduation->zh_tomar }}</td>
                        <td>{{ $graduation->graduation_year }}</td>
                        <td>{{ number_format($graduation->average_score, 2) }}</td>
                        <td>
                            @if ($graduation->study_loans == 0)
                                قەرزدار نیە
                            @else
                                {{ number_format($graduation->study_loans, 0) }}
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
