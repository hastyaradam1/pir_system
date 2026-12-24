<!DOCTYPE html>
<html lang="ckb" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>بەرگی زەرفەکان - {{ $schedule->institute_name }}</title>
    <style>
        @font-face {
            font-family: 'NRT';
            src: url("{{ asset('fonts/nrt-webfont.woff2') }}") format('woff2'),
                 url("{{ asset('fonts/nrt-webfont.woff') }}") format('woff'),
                 url("{{ asset('fonts/nrt.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        @page {
            size: A4 portrait;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            font-family: 'NRT', 'NRT Reg', 'Tahoma', sans-serif;
            font-weight: normal;
        }

        html, body {
            margin: 0;
            min-height: 100%;
            background: #e2e8f0;
            color: #0f172a;
            direction: rtl;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            background: rgba(241, 245, 249, 0.96);
            border-bottom: 1px solid #cbd5e1;
        }

        .toolbar select,
        .toolbar button,
        .toolbar a {
            border: 1px solid #1e3a5f;
            border-radius: 6px;
            background: #ffffff;
            color: #0f172a;
            font-size: 14px;
            padding: 8px 14px;
            cursor: pointer;
            text-decoration: none;
        }

        .toolbar select {
            min-width: 200px;
        }

        .toolbar .btn-print {
            background: #1e3a5f;
            color: #ffffff;
        }

        .toolbar .btn-word {
            background: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
        }

        .page {
            position: relative;
            isolation: isolate;
            display: flex;
            flex-direction: column;
            width: 210mm;
            height: 297mm;
            margin: 12mm auto;
            padding: 10mm 20mm;
            overflow: hidden;
            background: #ffffff;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.14);
        }

        .page::before,
        .page::after {
            content: "";
            position: absolute;
            pointer-events: none;
        }

        .page::before {
            inset: 8mm;
            border: 2pt solid #1e3a5f;
            border-radius: 4px;
            z-index: 2;
        }

        .page::after {
            inset: 0;
            z-index: 0;
            background: center / 130mm auto no-repeat url("{{ asset('images/logo/images.png') }}");
            opacity: 0.08;
        }

        .page-content {
            position: relative;
            z-index: 1;
            display: flex;
            flex: 1;
            flex-direction: column;
            min-height: 0;
        }

        .header,
        .footer,
        .day-date,
        .archive-title {
            text-align: center;
        }

        .header {
            margin-top: 8mm;
            padding-bottom: 4mm;
            border-bottom: 1.5pt solid #cbd5e1;
        }

        .institute-line {
            font-size: 14pt;
            color: #1e3a5f;
            margin: 0 0 2mm;
        }

        .title {
            margin: 0;
            font-size: 28pt;
            color: #0f172a;
            line-height: 1.2;
        }

        .subtitle {
            margin: 1.5mm 0 0;
            font-size: 22pt;
            color: #334155;
            line-height: 1.25;
        }

        .fields {
            flex: 1;
            display: flex;
            flex-direction: column;
            margin: 6mm auto;
            width: 100%;
            max-width: 166mm;
        }

        .field-row {
            flex: 1;
            display: grid;
            grid-template-columns: 30mm minmax(0, 1fr);
            align-items: center;
            padding: 2mm 3mm;
            border-bottom: 1px solid #e2e8f0;
            font-size: 22pt;
            line-height: normal;
        }

        .field-row:last-child {
            border-bottom: none;
        }

        .field-value {
            text-align: center;
            color: #0f172a;
            white-space: pre-wrap;
            overflow-wrap: break-word;
            word-break: normal;
            line-height: normal;
        }

        .field-value.stage-value {
            line-height: normal;
        }

        .field-label {
            text-align: left;
            padding-left: 3mm;
            color: #1e3a5f;
            white-space: nowrap;
        }

        .day-date {
            margin-top: 38mm;
            font-size: 36pt;
            color: #0f172a;
            line-height: 1.45;
        }

        .middle-slot {
            display: grid;
            flex: 1;
            place-items: center;
        }

        .archive-title {
            margin: 0;
            font-size: 56pt;
            color: #1e3a5f;
            line-height: 1.2;
        }

        .footer {
            margin: auto 0 3mm;
            padding-top: 3mm;
            border-top: 1pt solid #cbd5e1;
            font-size: 19pt;
            color: #334155;
            line-height: 1.35;
        }

        .empty-message {
            margin: 40px auto;
            max-width: 600px;
            background: #ffffff;
            padding: 24px;
            border-radius: 8px;
            text-align: center;
            font-size: 18px;
            color: #334155;
        }

        [data-editable] {
            cursor: pointer;
            border-radius: 4px;
        }

        [data-editable]:hover {
            background: #f1f5f9;
        }

        [data-editable][contenteditable] {
            outline: 2px dashed #2563eb;
            background: rgba(37, 99, 235, 0.06);
            cursor: text;
        }

        @media print {
            html, body {
                width: 210mm;
                background: #ffffff;
            }

            .toolbar {
                display: none !important;
            }

            .page {
                margin: 0;
                box-shadow: none;
                break-inside: avoid;
                page-break-inside: avoid;
                break-after: page;
                page-break-after: always;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .page:last-child {
                break-after: auto;
                page-break-after: auto;
            }

            [data-editable] {
                outline: none !important;
                background: transparent !important;
            }
        }
    </style>
</head>
<body>
    @php
        $yearDisplay = '( ٢٠٢٦ – ٢٠٢٧ )';
        if (preg_match('/[٠-٩0-9]{4}\s*[-–—]\s*[٠-٩0-9]{4}/u', (string) $schedule->title, $ym)) {
            $yearDisplay = '( ' . trim($ym[0]) . ' )';
        }
    @endphp

    <div class="toolbar">
        <select id="dateFilter" aria-label="بەرواری تاقیکردنەوە">
            <option value="all">هەموو بەروارەکان</option>
            @foreach($dates as $d)
                <option value="{{ $d['date'] }}" @if($selectedDate === $d['date']) selected @endif>
                    {{ $d['date'] }} — {{ $d['day_name'] }}
                </option>
            @endforeach
        </select>
        <button id="showAllButton" type="button">هەموو بەروارەکان</button>
        <button id="printButton" class="btn-print" type="button">چاپ (A4)</button>
        <a id="wordDownloadLink" class="btn-word" href="{{ route('exam-schedule.envelope-covers.word', ['examSchedule' => $schedule->id, 'date' => $selectedDate ?: 'all']) }}">
            داگرتن بە وۆرد
        </a>
        <button type="button" onclick="window.close()">داخستن</button>
    </div>

    <main id="pages" aria-label="پەڕەکانی بەرگی زەرفەکان"></main>

    <script>
        const envelopePages = @json($pages);
        const instituteName = @json($schedule->institute_name);
        const examTypeTitle = @json('تاقیکردنەوەی ' . $schedule->examTypeLabel());
        const yearDisplay = @json($yearDisplay);
        const wordBaseUrl = @json(route('exam-schedule.envelope-covers.word', $schedule->id));

        const pagesEl = document.getElementById('pages');
        const dateFilterEl = document.getElementById('dateFilter');
        const wordLinkEl = document.getElementById('wordDownloadLink');

        function el(tag, className = '', text = '') {
            const node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== '') node.textContent = text;
            return node;
        }

        function markEditable(node) {
            node.dataset.editable = '';
            node.title = 'بۆ دەستکاریکردن دوو کلیک بکە';
        }

        function buildShell() {
            const page = el('section', 'page');
            const content = el('div', 'page-content');
            const header = el('header', 'header');
            header.append(
                el('p', 'institute-line', instituteName),
                el('p', 'title', examTypeTitle),
                el('p', 'subtitle', 'نیوەی وەرزی یەکەم')
            );
            content.append(header);
            page.append(content);
            return { page, content };
        }

        function appendFooter(content) {
            const footer = el('footer', 'footer', 'ساڵی خوێندنی ');
            const years = el('bdi', '', yearDisplay);
            years.dir = 'ltr';
            footer.append(years);
            content.append(footer);
        }

        function buildDayPage(item) {
            const { page, content } = buildShell();
            const block = el('div', 'day-date');
            const dBdi = el('bdi', '', item.date || '');
            dBdi.dir = 'ltr';
            block.append(dBdi, document.createElement('br'), item.day_name || '');
            markEditable(block);

            const middle = el('div', 'middle-slot');
            if (item.archive) {
                middle.append(el('p', 'archive-title', 'ئەرشیف'));
            }

            content.append(block, middle);
            appendFooter(content);
            return page;
        }

        function buildRecordPage(item) {
            const { page, content } = buildShell();
            const fields = el('div', 'fields');
            const rows = [
                ['بەروار:', item.date || ''],
                ['ڕۆژ:', item.day_name || ''],
                ['بابەت:', item.subject || ''],
                ['قۆناغ:', item.stage || ''],
                ['کات:', item.time || ''],
                ['ژمارە:', `( ${item.count ?? 0} )`],
            ];

            rows.forEach(([labelText, valueText]) => {
                const row = el('div', 'field-row');
                const valNode = el('div', 'field-value', valueText);
                const isStage = labelText === 'قۆناغ:';
                valNode.dir = isStage ? 'rtl' : 'auto';
                if (isStage) {
                    valNode.classList.add('stage-value');
                }
                const strLen = String(valueText).length;
                if (strLen > 45) {
                    valNode.style.fontSize = '18pt';
                } else if (strLen > 32) {
                    valNode.style.fontSize = '20pt';
                }
                markEditable(valNode);
                const labelNode = el('div', 'field-label', labelText);
                row.append(labelNode, valNode);
                fields.append(row);
            });

            content.append(fields);
            appendFooter(content);
            return page;
        }

        function render(filterVal) {
            const val = filterVal || 'all';
            wordLinkEl.href = `${wordBaseUrl}?date=${encodeURIComponent(val)}`;

            const filtered = val === 'all'
                ? envelopePages
                : envelopePages.filter((p) => p.date === val);

            const frag = document.createDocumentFragment();
            if (!filtered.length) {
                frag.append(el('p', 'empty-message', 'هیچ زانیارییەک بۆ بەرگی زەرفەکان نەدۆزرایەوە.'));
                pagesEl.replaceChildren(frag);
                return;
            }

            filtered.forEach((item) => {
                frag.append(item.type === 'day' ? buildDayPage(item) : buildRecordPage(item));
            });

            pagesEl.replaceChildren(frag);
        }

        dateFilterEl.addEventListener('change', () => render(dateFilterEl.value));
        document.getElementById('showAllButton').addEventListener('click', () => {
            dateFilterEl.value = 'all';
            render('all');
        });
        document.getElementById('printButton').addEventListener('click', () => window.print());

        pagesEl.addEventListener('dblclick', (e) => {
            const target = e.target.closest('[data-editable]');
            if (!target) return;
            target.setAttribute('contenteditable', 'plaintext-only');
            target.focus();
            const sel = window.getSelection();
            if (!sel) return;
            const range = document.createRange();
            range.selectNodeContents(target);
            sel.removeAllRanges();
            sel.addRange(range);
        });

        pagesEl.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.isComposing && e.target.matches('[data-editable][contenteditable]')) {
                e.preventDefault();
                e.target.blur();
            }
        });

        pagesEl.addEventListener('focusout', (e) => {
            if (e.target.matches('[data-editable][contenteditable]')) {
                e.target.removeAttribute('contenteditable');
            }
        });

        render(dateFilterEl.value);
    </script>
</body>
</html>
