<?php

namespace App\Services;

use App\Models\ExamPaper;
use RuntimeException;
use ZipArchive;

class ExamPaperWordExportService
{
    // A4 Portrait in twips (1 mm = 56.692913 twips)
    private const A4_W = 11906;
    private const A4_H = 16838;
    private const MARGIN_X = 520; // 26 pt (~9.2 mm) — matches pgBorders left/right space="26"
    private const MARGIN_Y = 460; // 23 pt (~8.1 mm) — matches pgBorders top/bottom space="23"

    /** @var array<int, array{relId: string, path: string, ext: string, contentType: string, zipPath: string}> */
    private array $images = [];
    private int $imageSeq = 0;

    public function exportDocx(ExamPaper $paper): string
    {
        $this->images = [];
        $this->imageSeq = 0;

        $lang = $paper->language ?: 'en';
        $isRtl = $paper->isRtl();
        $isRtlContent = $isRtl;
        $font = 'Calibri';
        $baseSize = max(9, min(20, (int) ($paper->font_size ?: 14)));
        $contentW = self::A4_W - (2 * self::MARGIN_X);

        // Inner usable width inside the thin-bordered body frame
        $bodyPadX = 180;
        $innerW = $contentW - (2 * $bodyPadX);

        // 1. Thick-Bordered 3-Column Header Table + Overlapping Score Circle
        $headerXml = $this->buildHeaderBoxXml($paper, $contentW, $font, $baseSize, $isRtl, $isRtlContent);
        $scoreCircleRun = $this->scoreCircleVmlRun($this->formatNumber($paper->total_marks, $lang), $font, $baseSize, $isRtlContent, $lang);

        // 2. Build Body Inner Content (Note + Questions as individual non-splitting rows + Footer)
        $noteXml = '';
        $note = trim((string) $paper->note);
        if ($note !== '') {
            $lang = $paper->language ?: 'en';
            $notePrefix = $lang === 'ku' ? 'تێبینی: ' : ($lang === 'ar' ? 'ملاحظة: ' : 'Note: ');
            $noteXml = $this->pXml($notePrefix . $note, [
                'font' => $font,
                'size' => max(9, $baseSize - 0.5),
                'italic' => true,
                'color' => '1E293B',
                'align' => $isRtlContent ? 'right' : 'left',
                'rtl' => $isRtlContent,
                'after' => 80,
                'indentEnd' => 1420,
            ]);
        }

        $questions = is_array($paper->questions) ? array_values($paper->questions) : [];
        $questionRows = [];
        foreach ($questions as $idx => $q) {
            $qXml = ($idx === 0 ? $noteXml : '')
                . $this->buildQuestionXml($q, $idx + 1, $innerW, $font, $baseSize, $isRtl, $paper->language, $idx === 0, $isRtlContent)
                . $this->tinySpacerParagraphXml();
            $questionRows[] = $qXml;
        }
        if (empty($questionRows)) {
            $questionRows[] = $noteXml !== '' ? $noteXml : $this->tinySpacerParagraphXml();
        }

        // Footer pinned to the bottom of the final page via sectPr <w:footerReference w:type="default"/>
        $footerXml = $this->dashedDividerXml()
            . $this->buildFooterXml($paper, $innerW, $font, $baseSize, $isRtl, $isRtlContent)
            . $this->tinySpacerParagraphXml();

        $masterXml = $this->buildMasterFrameTable($headerXml, $scoreCircleRun, $questionRows, $contentW, $bodyPadX, $isRtl);
        // OOXML body should end with a tiny paragraph after a table so Word never creates an extra blank page
        $masterXml .= $this->tinySpacerParagraphXml();

        return $this->packageDocx($masterXml, $footerXml, $contentW, $bodyPadX, $font, $isRtl);
    }

    private function tinySpacerParagraphXml(string $extraRunXml = ''): string
    {
        return '<w:p><w:pPr>'
            . '<w:spacing w:before="0" w:after="0" w:line="20" w:lineRule="exact"/>'
            . '<w:rPr><w:sz w:val="2"/><w:szCs w:val="2"/></w:rPr>'
            . '</w:pPr>' . $extraRunXml . '</w:p>';
    }

    /**
     * @param  array<int, string>  $questionRows
     */
    private function buildMasterFrameTable(string $headerInnerXml, string $scoreCircleRun, array $questionRows, int $contentW, int $bodyPadX, bool $isRtl): string
    {
        // Outer full-page border is drawn by <w:pgBorders> so it always reaches the bottom of every page.
        // Table-level insideH draws the dashed divider ONLY between rows on the same page.
        // OOXML child order matters: bidiVisual, tblW, tblBorders, tblLayout, tblCellMar
        $tblPr = '<w:tblPr>'
            . '<w:tblW w:w="' . $contentW . '" w:type="dxa"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="none"/>'
            . '<w:left w:val="none"/>'
            . '<w:bottom w:val="none"/>'
            . '<w:right w:val="none"/>'
            . '<w:insideH w:val="dashed" w:sz="6" w:space="0" w:color="000000"/>'
            . '<w:insideV w:val="none"/>'
            . '</w:tblBorders>'
            . '<w:tblLayout w:type="fixed"/>'
            . '<w:tblCellMar>'
            . '<w:top w:w="0" w:type="dxa"/><w:left w:w="0" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:right w:w="0" w:type="dxa"/>'
            . '</w:tblCellMar>'
            . '</w:tblPr>';

        $grid = '<w:tblGrid><w:gridCol w:w="' . $contentW . '"/></w:tblGrid>';

        // Row 1: Header cell with thick 3pt (sz=24) black borders on all 4 sides
        $row1Cell = '<w:tc><w:tcPr>'
            . '<w:tcW w:w="' . $contentW . '" w:type="dxa"/>'
            . '<w:tcBorders>'
            . '<w:top w:val="single" w:sz="24" w:space="0" w:color="000000"/>'
            . '<w:left w:val="single" w:sz="24" w:space="0" w:color="000000"/>'
            . '<w:bottom w:val="single" w:sz="24" w:space="0" w:color="000000"/>'
            . '<w:right w:val="single" w:sz="24" w:space="0" w:color="000000"/>'
            . '</w:tcBorders>'
            . '<w:tcMar>'
            . '<w:top w:w="50" w:type="dxa"/><w:left w:w="130" w:type="dxa"/>'
            . '<w:bottom w:w="50" w:type="dxa"/><w:right w:w="130" w:type="dxa"/>'
            . '</w:tcMar>'
            . '</w:tcPr>'
            . $headerInnerXml
            . $this->tinySpacerParagraphXml($scoreCircleRun)
            . '</w:tc>';

        $rowsXml = '<w:tr><w:trPr><w:cantSplit/></w:trPr>' . $row1Cell . '</w:tr>';

        // Question rows: each question in its own cantSplit row so title, word bank, items, and image stay together on one page
        foreach ($questionRows as $idx => $qInnerXml) {
            $padTop = $idx === 0 ? 180 : 100;
            $qCell = '<w:tc><w:tcPr>'
                . '<w:tcW w:w="' . $contentW . '" w:type="dxa"/>'
                . '<w:tcMar>'
                . '<w:top w:w="' . $padTop . '" w:type="dxa"/><w:left w:w="' . $bodyPadX . '" w:type="dxa"/>'
                . '<w:bottom w:w="100" w:type="dxa"/><w:right w:w="' . $bodyPadX . '" w:type="dxa"/>'
                . '</w:tcMar>'
                . '<w:vAlign w:val="top"/>'
                . '</w:tcPr>'
                . $qInnerXml
                . '</w:tc>';

            $rowsXml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>' . $qCell . '</w:tr>';
        }

        return '<w:tbl>' . $tblPr . $grid . $rowsXml . '</w:tbl>';
    }

    private function buildHeaderBoxXml(ExamPaper $paper, int $outerW, string $font, int $baseSize, bool $isRtl, bool $isRtlContent = false): string
    {
        $lang = $paper->language ?: 'en';
        $contentW = $outerW - 260; // account for master row1 left/right padding
        $col1W = (int) round($contentW * 0.42);
        $col2W = (int) round($contentW * 0.16);
        $col3W = $contentW - $col1W - $col2W;

        $typeLabel = $this->typeLabel($paper->exam_type, $lang);
        $titleText = trim((string) $paper->title);
        if ($typeLabel !== '' && ! str_contains(mb_strtolower($titleText), mb_strtolower($typeLabel))) {
            $titleText = $titleText . ' (' . $typeLabel . ')';
        }

        $dateStr = $paper->exam_date ? $this->localizeDigits($paper->exam_date->format('d / m / Y'), $lang) : '___ / ___ / _____';
        $yearStr = trim((string) $paper->academic_year) ?: '2026 – 2027';
        $yearSpaced = (string) preg_replace('/\s*([–\-])\s*/u', ' $1 ', trim($yearStr, " \t\n\r\0\x0B()"));

        $nameDotsCount = $isRtl
            ? max(18, min(29, (int) round(25 * (14 / max(9, $baseSize)))))
            : max(17, min(27, (int) round(23 * (14 / max(9, $baseSize)))));
        if ($lang === 'ar') {
            $nameDotsCount = max(16, $nameDotsCount - 3);
        }
        $nameDots = str_repeat('.', $nameDotsCount);

        if ($lang === 'ku') {
            $lblName = 'ناو:' . $nameDots . ' گرووپ:...';
            $lblStage = 'قۆناغ: ';
            $lblSubject = 'بابەت: ';
            $lblTime = 'کات: ';
            $lblDate = 'بەروار: ';
            $lblYear = 'ساڵی خوێندن: ';
        } elseif ($lang === 'ar') {
            $lblName = 'الاسم:' . $nameDots . ' المجموعة:...';
            $lblStage = 'المرحلة: ';
            $lblSubject = 'المادة: ';
            $lblTime = 'الوقت: ';
            $lblDate = 'التاريخ: ';
            $lblYear = 'السنة الدراسية: ';
        } else {
            $lblName = 'Name:' . $nameDots . ' Group:...';
            $lblStage = 'Stage: ';
            $lblSubject = 'Subject: ';
            $lblTime = 'Time: ';
            $lblDate = 'Date:  ';
            $lblYear = 'Year ';
        }

        $textAlign = $isRtlContent ? 'right' : 'left';

        // Column 1 (Start): Institute, Stage, Exam Title, Name & Group (1.15 line spacing = 276 in OOXML auto)
        $col1Content = $this->pXml((string) $paper->institute_name, [
            'font' => $font, 'size' => $baseSize + 0.5, 'bold' => true, 'align' => $textAlign, 'rtl' => $isRtlContent, 'after' => 15, 'line' => 276,
        ]);
        $col1Content .= $this->pXml($lblStage . (trim((string) $paper->stage_label) ?: '—'), [
            'font' => $font, 'size' => $baseSize + 0.5, 'bold' => true, 'align' => $textAlign, 'rtl' => $isRtlContent, 'after' => 15, 'line' => 276,
        ]);
        $col1Content .= $this->pXml($titleText, [
            'font' => $font, 'size' => $baseSize + 0.5, 'bold' => true, 'align' => $textAlign, 'rtl' => $isRtlContent, 'after' => 15, 'line' => 276,
        ]);
        if ($paper->show_student_info) {
            $nameLineOpts = [
                'font' => $font, 'size' => $baseSize, 'bold' => true, 'align' => $textAlign, 'rtl' => $isRtlContent, 'after' => 10, 'indentEnd' => 0, 'line' => 276,
            ];
            $col1Content .= $this->pXml($lblName, $nameLineOpts);
        }

        // Column 2 (Center): PIR Logo ONLY
        $col2Content = '';
        $logoPath = public_path('images/logo/images.png');
        if (is_file($logoPath)) {
            $imgInfo = $this->registerImage($logoPath);
            if ($imgInfo) {
                // ~112x112 px (~84pt) = 1066800 EMU — fits cleanly inside 16% center column
                $col2Content .= $this->imageParagraphXml($imgInfo['relId'], 1066800, 1066800, 'center', 0);
            }
        }
        if ($col2Content === '') {
            $col2Content = $this->pXml('', ['size' => 6]);
        }

        // Column 3 (End): Subject, Time, Date, Year + Overlapping Score Circle VML Shape
        $yearDisplay = $lang === 'en'
            ? ($lblYear . '(' . $yearSpaced . ')')
            : ($lblYear . '(' . $this->localizeDigits($yearSpaced, $lang) . ')');
        $timeDisplay = $this->localizeDigits(trim((string) $paper->exam_time) ?: '1 Hour', $lang);
        $col3Content = $this->pXml($lblSubject . (trim((string) $paper->subject_label) ?: '—'), [
            'font' => $font, 'size' => $baseSize + 0.5, 'bold' => true, 'align' => $textAlign, 'rtl' => $isRtlContent, 'after' => 15, 'line' => 276,
        ]);
        $col3Content .= $this->pXml($lblTime . $timeDisplay, [
            'font' => $font, 'size' => $baseSize + 0.5, 'bold' => true, 'align' => $textAlign, 'rtl' => $isRtlContent, 'after' => 15, 'line' => 276,
        ]);
        $col3Content .= $this->pXml($lblDate . $dateStr, [
            'font' => $font, 'size' => $baseSize + 0.5, 'bold' => true, 'align' => $textAlign, 'rtl' => $isRtlContent, 'after' => 15, 'line' => 276,
        ]);

        // Reserve end-edge space on the last line so it never collides with the top half of the score circle
        $col3Content .= $this->pXml($yearDisplay, [
            'font' => $font, 'size' => $baseSize + 0.5, 'bold' => true, 'align' => $textAlign, 'rtl' => $isRtlContent, 'after' => 10, 'indentEnd' => 760, 'line' => 276,
        ]);

        // In RTL documents, swap both the content and widths of left & right header columns so
        // Subject/Time/Date/Year appear on the left (40%) and Institute/Stage/Title/Name appear on the right (41%)
        $leftColContent = $isRtlContent ? $col3Content : $col1Content;
        $rightColContent = $isRtlContent ? $col1Content : $col3Content;
        $c1W = $isRtlContent ? $col3W : $col1W;
        $c3W = $isRtlContent ? $col1W : $col3W;

        $c1 = $this->cellXml($leftColContent, $c1W, ['vAlign' => 'center', 'padL' => 20, 'padR' => 60]);
        $c2 = $this->cellXml($col2Content, $col2W, ['vAlign' => 'center', 'padL' => 10, 'padR' => 10]);
        $c3 = $this->cellXml($rightColContent, $c3W, ['vAlign' => 'center', 'padL' => 60, 'padR' => 20]);
        $tblColsXml = $c1 . $c2 . $c3;

        // OOXML child order matters: bidiVisual, tblW, tblBorders, tblLayout, tblCellMar
        $tblPr = '<w:tblPr>'
            . '<w:tblW w:w="' . $contentW . '" w:type="dxa"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
            . '</w:tblBorders>'
            . '<w:tblLayout w:type="fixed"/>'
            . '<w:tblCellMar>'
            . '<w:top w:w="0" w:type="dxa"/><w:left w:w="0" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:right w:w="0" w:type="dxa"/>'
            . '</w:tblCellMar>'
            . '</w:tblPr>';

        $grid = '<w:tblGrid>'
            . '<w:gridCol w:w="' . $c1W . '"/>'
            . '<w:gridCol w:w="' . $col2W . '"/>'
            . '<w:gridCol w:w="' . $c3W . '"/>'
            . '</w:tblGrid>';

        return '<w:tbl>' . $tblPr . $grid . '<w:tr>' . $tblColsXml . '</w:tr></w:tbl>';
    }

    /**
     * Transparent circle straddling the thick bottom border of the header box,
     * anchored in Master Row 1's bottom 1pt spacer paragraph so the thick border
     * cuts dead-center through the circle regardless of font size or text wrapping.
     */
    private function scoreCircleVmlRun(string $totalMarksStr, string $font, int $baseSize, bool $isRtl, string $lang = 'en'): string
    {
        $halfPts = (int) round(($baseSize + 0.5) * 2);
        // Master Row 1 inner text column is 10606 twips (~530.3pt); circle is 58pt wide.
        $horizPos = $isRtl ? 'margin-left:1pt;' : 'margin-left:471pt;';

        return '<w:r><w:pict>'
            . '<v:oval id="ScoreCircle" style="position:absolute;' . $horizPos . 'margin-top:-24pt;width:58pt;height:58pt;z-index:251659264;visibility:visible;mso-position-horizontal-relative:column;mso-position-vertical-relative:line" filled="f" strokecolor="#000000" strokeweight="1pt">'
            . '<v:textbox style="mso-fit-shape-to-text:f" inset="0pt,32pt,0pt,0pt">'
            . '<w:txbxContent>'
            . '<w:p><w:pPr>' . ($isRtl ? '<w:bidi/>' : '') . '<w:spacing w:before="0" w:after="0"/><w:jc w:val="center"/></w:pPr>'
            . '<w:r><w:rPr>'
            . '<w:rFonts w:ascii="' . $this->esc($font) . '" w:hAnsi="' . $this->esc($font) . '" w:cs="' . $this->esc($font) . '" w:eastAsia="' . $this->esc($font) . '"/>'
            . '<w:b/><w:bCs/>'
            . '<w:color w:val="000000"/>'
            . '<w:sz w:val="' . $halfPts . '"/><w:szCs w:val="' . $halfPts . '"/>'
            . ($isRtl ? '<w:rtl/><w:lang w:val="en-US" w:bidi="ar-IQ"/>' : '<w:lang w:val="en-US"/>')
            . '</w:rPr><w:t>' . $this->esc($totalMarksStr) . '</w:t></w:r></w:p>'
            . '</w:txbxContent>'
            . '</v:textbox>'
            . '</v:oval>'
            . '</w:pict></w:r>';
    }

    private function wrapInBodyFrameTable(string $innerXml, int $contentW, int $bodyPadX, bool $isRtl): string
    {
        // Kept for compatibility; master frame handles wrapping directly
        return $innerXml;
    }

    private function buildQuestionXml(array $q, int $qNum, int $contentW, string $font, int $baseSize, bool $isRtl, string $lang, bool $isFirstQuestion = false, bool $isRtlContent = false): string
    {
        $type = (string) ($q['type'] ?? 'essay');
        $title = trim((string) ($q['title'] ?? ''));
        $marks = (float) ($q['marks'] ?? 0);
        $marksText = $this->marksLabel($marks, $lang);
        $qPrefix = $lang === 'ku' ? ('پ' . $this->localizeDigits((string) $qNum, $lang) . '\\ ') : ($lang === 'ar' ? ('س' . $this->localizeDigits((string) $qNum, $lang) . '\\ ') : ('Q' . $qNum . '\\ '));

        $xml = '';

        // Question Header Row: Title on start, (X Marks) on end
        // For Q1, reserve space on the end side of the marks cell so "(16 Marks)" sits cleanly beside the overlapping score circle on one line
        $titleW = (int) round($contentW * 0.70);
        $marksW = $contentW - $titleW;

        $pTitle = $this->pXml($qPrefix . $title, [
            'font' => $font, 'size' => $baseSize + 0.5, 'bold' => true, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'before' => 40, 'after' => 70,
        ]);
        $marksOpts = [
            'font' => $font, 'size' => $baseSize, 'bold' => true, 'align' => $isRtlContent ? 'left' : 'right', 'rtl' => $isRtlContent, 'before' => 40, 'after' => 70,
        ];
        if ($isFirstQuestion) {
            $marksOpts['indentEnd'] = 1360;
        }
        $pMarks = $marks > 0
            ? $this->pXml($marksText, $marksOpts)
            : $this->pXml('', ['size' => 6]);

        $xml .= $this->twoColRowTable($pTitle, $pMarks, $titleW, $marksW, $isRtl);

        $imgUrl = trim((string) ($q['image_url'] ?? ''));
        $imgScale = max(20, min(100, (int) ($q['image_scale'] ?? 75)));
        $imgPos = (($q['image_position'] ?? 'below') === 'above') ? 'above' : 'below';
        $maxImgW = (int) round(4500000 * ($imgScale / 100));
        $maxImgH = (int) round(2800000 * ($imgScale / 100));

        $imageXml = '';
        if ($imgUrl !== '') {
            $localPath = $this->resolvePublicImagePath($imgUrl);
            if ($localPath && is_file($localPath)) {
                $imgInfo = $this->registerImage($localPath);
                if ($imgInfo) {
                    [$wEmu, $hEmu] = $this->fitImageDimensions($localPath, max(900000, $maxImgW), max(600000, $maxImgH));
                    $imageXml = $this->imageParagraphXml($imgInfo['relId'], $wEmu, $hEmu, 'center', 80);
                }
            }
        }

        // Image Above Question Body
        if ($imgPos === 'above') {
            $xml .= $imageXml;
        }

        // Question Body by Type
        if ($type === 'mcq') {
            $items = is_array($q['items'] ?? null) ? $q['items'] : [];
            foreach ($items as $i => $item) {
                $stem = trim((string) ($item['text'] ?? ''));
                $numStr = $this->localizeDigits((string) ($i + 1), $lang);
                $xml .= $this->pXml($numStr . '. ' . $stem, [
                    'font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'indent' => 120, 'after' => 55,
                ]);
                $opts = is_array($item['options'] ?? null) ? array_values(array_filter(array_map('trim', $item['options']), fn ($v) => $v !== '')) : [];
                if (! empty($opts)) {
                    $formattedOpts = array_map(function ($v) use ($lang) {
                        $clean = str_starts_with($v, '-') ? ltrim(substr($v, 1)) : $v;
                        return $this->capitalizeOptionText($clean, $lang);
                    }, $opts);
                    $xml .= $this->buildDelimitedOptionsParagraphXml($formattedOpts, [
                        'font' => $font, 'size' => $baseSize, 'bold' => true, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'indent' => 280, 'after' => 110,
                    ]);
                }
            }
        } elseif ($type === 'true_false') {
            $items = is_array($q['items'] ?? null) ? $q['items'] : [];
            $showBox = (bool) ($q['show_tf_box'] ?? false);
            foreach ($items as $i => $item) {
                $text = is_array($item) ? trim((string) ($item['text'] ?? '')) : trim((string) $item);
                $numStr = $this->localizeDigits((string) ($i + 1), $lang);
                $numPrefix = ($showBox ? '(    )  ' : '') . $numStr . '.  ';
                $xml .= $this->pXmlBoldPrefix($numPrefix, $text, [
                    'font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'indent' => 140, 'after' => 120,
                ]);
            }
        } elseif ($type === 'code_output') {
            $blocks = is_array($q['code_blocks'] ?? null) ? array_values($q['code_blocks']) : [];
            $pairs = array_chunk($blocks, 2);
            $gapW = 160;
            $colW = (int) floor(($contentW - $gapW) / 2);

            foreach ($pairs as $pairIdx => $pair) {
                $leftCell = $this->buildCodeBlockCell($pair[0], ($pairIdx * 2) + 1, $colW, $font, $baseSize);
                if (isset($pair[1])) {
                    $rightCell = $this->buildCodeBlockCell($pair[1], ($pairIdx * 2) + 2, $colW, $font, $baseSize);
                } else {
                    $rightCell = $this->cellXml($this->pXml('', ['size' => 6]), $colW);
                }
                $gapCell = $this->cellXml($this->pXml('', ['size' => 4]), $gapW);

                $tblPr = '<w:tblPr>'
                    . '<w:tblW w:w="' . $contentW . '" w:type="dxa"/>'
                    . '<w:tblBorders>'
                    . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
                    . '</w:tblBorders>'
                    . '<w:tblLayout w:type="fixed"/>'
                    . '</w:tblPr>';
                $grid = '<w:tblGrid><w:gridCol w:w="' . $colW . '"/><w:gridCol w:w="' . $gapW . '"/><w:gridCol w:w="' . $colW . '"/></w:tblGrid>';
                $xml .= '<w:tbl>' . $tblPr . $grid . '<w:tr>' . $leftCell . $gapCell . $rightCell . '</w:tr></w:tbl>';
                $xml .= $this->pXml('', ['size' => 4, 'after' => 40]);
            }
        } elseif ($type === 'sub_questions') {
            $subs = is_array($q['sub_questions'] ?? null) ? array_values($q['sub_questions']) : [];
            $letters = $isRtlContent
                ? ['أ', 'ب', 'ج', 'د', 'هـ', 'و', 'ز', 'ح']
                : ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

            foreach ($subs as $sIdx => $sub) {
                $letter = trim((string) ($sub['label'] ?? '')) ?: ($letters[$sIdx] ?? (string) ($sIdx + 1));
                $text = trim((string) ($sub['text'] ?? ''));
                $subMarks = (float) ($sub['marks'] ?? 0);
                $linesCount = max(0, min(15, (int) ($sub['answer_lines'] ?? 0)));
                $numberedLines = (bool) ($sub['numbered_lines'] ?? false);
                $rawSpacing = $sub['extra_spacing'] ?? 0;
                $spacingLevel = is_numeric($rawSpacing)
                    ? max(0, min(3, (int) $rawSpacing))
                    : (! empty($rawSpacing) ? 1 : 0);

                $subAfter = match ($spacingLevel) {
                    1 => 260,
                    2 => 520,
                    3 => 860,
                    default => 40,
                };
                $lineAfter = match ($spacingLevel) {
                    1 => 240,
                    2 => 440,
                    3 => 700,
                    default => 50,
                };

                $leftW = (int) round($contentW * 0.82);
                $rightW = $contentW - $leftW;

                $pSub = $this->pXmlBoldPrefix($letter . '\\ ', $text, [
                    'font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'indent' => 160, 'after' => $linesCount > 0 ? 60 : $subAfter,
                ]);
                $pSubMarks = $subMarks > 0
                    ? $this->pXml($this->marksLabel($subMarks, $lang), [
                        'font' => $font, 'size' => $baseSize, 'bold' => true, 'align' => $isRtlContent ? 'left' : 'right', 'rtl' => $isRtlContent, 'after' => $linesCount > 0 ? 60 : $subAfter,
                    ])
                    : $this->pXml('', ['size' => 6]);

                $xml .= $this->twoColRowTable($pSub, $pSubMarks, $leftW, $rightW, $isRtl);

                for ($l = 1; $l <= $linesCount; $l++) {
                    $lStr = $this->localizeDigits((string) $l, $lang);
                    $lineText = $numberedLines ? ($lStr . '-') : '';
                    $xml .= $this->pXml($lineText, [
                        'font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'indent' => 380, 'after' => $lineAfter,
                    ]);
                }
            }
        } elseif ($type === 'fill_blank') {
            $rawWb = $q['word_bank'] ?? '';
            $wbWords = is_array($rawWb)
                ? array_values(array_filter(array_map('trim', $rawWb), fn ($v) => $v !== ''))
                : array_values(array_filter(array_map('trim', preg_split('/[,،]+/u', (string) $rawWb) ?: []), fn ($v) => $v !== ''));

            if (! empty($wbWords)) {
                $capWords = array_map(fn ($w) => $this->capitalizeEnglishWords($w, $lang), $wbWords);
                $xml .= $this->buildDelimitedOptionsParagraphXml($capWords, [
                    'font' => $font, 'size' => $baseSize, 'bold' => true, 'align' => 'center', 'rtl' => $isRtlContent, 'before' => 40, 'after' => 140,
                ]);
            }

            $items = is_array($q['items'] ?? null) ? $q['items'] : [];
            foreach ($items as $i => $item) {
                $text = is_array($item) ? trim((string) ($item['text'] ?? '')) : trim((string) $item);
                $text = (string) preg_replace('/_{11,}/', '__________', $text);
                $numStr = $this->localizeDigits((string) ($i + 1), $lang);
                $xml .= $this->pXmlBoldPrefix($numStr . '. ', $text, [
                    'font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'indent' => 140, 'after' => 80,
                ]);
            }
        } elseif ($type === 'matching') {
            $pairs = is_array($q['pairs'] ?? null) ? array_values($q['pairs']) : [];
            $gapW = 360;
            $colW = (int) floor(($contentW - $gapW) / 2);
            $hA = $lang === 'ku' ? 'ستوونی A' : ($lang === 'ar' ? 'العمود A' : 'Column A');
            $hB = $lang === 'ku' ? 'ستوونی B' : ($lang === 'ar' ? 'العمود B' : 'Column B');

            $tblPr = '<w:tblPr>'
                . '<w:tblW w:w="' . $contentW . '" w:type="dxa"/>'
                . '<w:tblBorders>'
                . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
                . '</w:tblBorders>'
                . '<w:tblLayout w:type="fixed"/>'
                . '</w:tblPr>';
            $grid = '<w:tblGrid><w:gridCol w:w="' . $colW . '"/><w:gridCol w:w="' . $gapW . '"/><w:gridCol w:w="' . $colW . '"/></w:tblGrid>';

            $cellHA = $this->cellXml($this->pXml($hA, ['font' => $font, 'size' => $baseSize, 'bold' => true, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'after' => 30]), $colW, ['padL' => 0, 'padR' => 0]);
            $cellGap = $this->cellXml($this->pXml('', ['size' => 6]), $gapW, ['padL' => 0, 'padR' => 0]);
            $cellHB = $this->cellXml($this->pXml($hB, ['font' => $font, 'size' => $baseSize, 'bold' => true, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'after' => 30]), $colW, ['padL' => 0, 'padR' => 0]);

            $rowsXml = '<w:tr>' . ($isRtlContent ? ($cellHB . $cellGap . $cellHA) : ($cellHA . $cellGap . $cellHB)) . '</w:tr>';

            $letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
            foreach ($pairs as $pIdx => $pair) {
                $leftTxt = trim((string) ($pair['left'] ?? ''));
                $rightTxt = trim((string) ($pair['right'] ?? ''));
                $numStr = $this->localizeDigits((string) ($pIdx + 1), $lang);
                $cellA = $this->cellXml($this->pXmlBoldPrefix($numStr . '. ', $leftTxt, ['font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'after' => 45]), $colW, ['padL' => 0, 'padR' => 0]);
                $cellMid = $this->cellXml($this->pXml('', ['size' => 6]), $gapW, ['padL' => 0, 'padR' => 0]);
                $cellB = $this->cellXml($this->pXmlBoldPrefix(($letters[$pIdx] ?? ($pIdx + 1)) . '. ', $rightTxt, ['font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'after' => 45]), $colW, ['padL' => 0, 'padR' => 0]);
                $rowsXml .= '<w:tr>' . ($isRtlContent ? ($cellB . $cellMid . $cellA) : ($cellA . $cellMid . $cellB)) . '</w:tr>';
            }

            $xml .= '<w:tbl>' . $tblPr . $grid . $rowsXml . '</w:tbl>';
        } elseif ($type === 'practical_task') {
            $bodyText = trim((string) ($q['body'] ?? ''));
            if ($bodyText !== '') {
                foreach (preg_split('/\r?\n/', $bodyText) as $line) {
                    $xml .= $this->pXml($line, [
                        'font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'indent' => 140, 'after' => 40,
                    ]);
                }
            }
            $steps = is_array($q['steps'] ?? null) ? array_values($q['steps']) : [];
            foreach ($steps as $sIdx => $step) {
                $stepText = is_array($step) ? trim((string) ($step['text'] ?? '')) : trim((string) $step);
                $stepMarks = is_array($step) ? (float) ($step['marks'] ?? 0) : 0;
                $suffix = $stepMarks > 0 ? ('  ' . $this->marksLabel($stepMarks, $lang)) : '';
                $stepNum = $this->localizeDigits((string) ($sIdx + 1), $lang);
                $xml .= $this->pXmlBoldPrefix($stepNum . '. ', $stepText . $suffix, [
                    'font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'indent' => 300, 'after' => 50,
                ]);
            }
        } else {
            $bodyText = trim((string) ($q['body'] ?? ''));
            if ($bodyText !== '') {
                foreach (preg_split('/\r?\n/', $bodyText) as $line) {
                    $xml .= $this->pXml($line, [
                        'font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'indent' => 140, 'after' => 45,
                    ]);
                }
            }
            $linesCount = max(0, min(15, (int) ($q['answer_lines'] ?? 0)));
            for ($l = 1; $l <= $linesCount; $l++) {
                $xml .= $this->pXml('', [
                    'font' => $font, 'size' => $baseSize, 'align' => $isRtlContent ? 'right' : 'left', 'rtl' => $isRtlContent, 'indent' => 180, 'after' => 55,
                ]);
            }
        }

        // Image Below Question Body (Default)
        if ($imgPos !== 'above') {
            $xml .= $imageXml;
        }

        return $xml;
    }

    private function buildCodeBlockCell(array $block, int $num, int $colW, string $font, int $baseSize): string
    {
        $code = (string) ($block['code'] ?? '');
        $outputLabel = trim((string) ($block['output_label'] ?? '')) ?: 'Output:';
        $codeFont = 'Consolas';
        $codeSize = max(8.5, $baseSize - 2);

        $content = $this->pXml('[' . $num . ']', [
            'font' => $font, 'size' => max(8.5, $baseSize - 1.5), 'bold' => true, 'color' => '000000', 'align' => 'left', 'rtl' => false, 'after' => 20,
        ]);

        foreach (preg_split('/\r?\n/', $code) as $line) {
            $content .= $this->pXml($line === '' ? ' ' : $line, [
                'font' => $codeFont, 'size' => $codeSize, 'align' => 'left', 'rtl' => false, 'after' => 10, 'line' => 200,
            ]);
        }

        $content .= $this->pXml($outputLabel . ' __________________________', [
            'font' => $font, 'size' => max(9, $baseSize - 1), 'bold' => true, 'color' => '000000', 'align' => 'left', 'rtl' => false, 'before' => 60, 'after' => 20,
        ]);

        return $this->cellXml($content, $colW, [
            'borderAll' => '000000',
            'borderAllSz' => 6,
            'padT' => 55, 'padB' => 55, 'padL' => 85, 'padR' => 85,
            'vAlign' => 'top',
        ]);
    }

    private function buildFooterXml(ExamPaper $paper, int $contentW, string $font, int $baseSize, bool $isRtl, bool $isRtlContent = false): string
    {
        $xml = '';
        $goodLuck = trim((string) $paper->good_luck_text);
        if ($goodLuck !== '') {
            $xml .= $this->pXml($goodLuck, [
                'font' => $font, 'size' => $baseSize, 'bold' => true, 'align' => 'center', 'rtl' => $isRtlContent, 'before' => 40, 'after' => 80,
            ]);
        }

        $halfW = (int) floor($contentW / 2);
        $remW = $contentW - $halfW;

        $leftP = $this->pXml((string) $paper->examiner_label, [
            'font' => $font, 'size' => $baseSize, 'bold' => true, 'align' => 'center', 'rtl' => $isRtlContent, 'after' => 25,
        ]) . $this->pXml((string) $paper->examiner_name, [
            'font' => $font, 'size' => $baseSize, 'bold' => false, 'align' => 'center', 'rtl' => $isRtlContent, 'after' => 10,
        ]);

        $rightP = $this->pXml((string) $paper->member_label, [
            'font' => $font, 'size' => $baseSize, 'bold' => true, 'align' => 'center', 'rtl' => $isRtlContent, 'after' => 25,
        ]) . $this->pXml((string) $paper->member_name, [
            'font' => $font, 'size' => $baseSize, 'bold' => false, 'align' => 'center', 'rtl' => $isRtlContent, 'after' => 10,
        ]);

        $xml .= $this->twoColRowTable($leftP, $rightP, $halfW, $remW, $isRtl);

        return $xml;
    }

    private function twoColRowTable(string $startXml, string $endXml, int $startW, int $endW, bool $isRtl): string
    {
        $totalW = $startW + $endW;
        $tblPr = '<w:tblPr>'
            . '<w:tblW w:w="' . $totalW . '" w:type="dxa"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
            . '</w:tblBorders>'
            . '<w:tblLayout w:type="fixed"/>'
            . '</w:tblPr>';
        $cStart = $this->cellXml($startXml, $startW, ['vAlign' => 'top', 'padT' => 15, 'padB' => 15, 'padL' => $isRtl ? 20 : 0, 'padR' => $isRtl ? 0 : 20]);
        $cEnd = $this->cellXml($endXml, $endW, ['vAlign' => 'top', 'padT' => 15, 'padB' => 15, 'padL' => $isRtl ? 0 : 20, 'padR' => $isRtl ? 20 : 0]);

        $twoColCells = $isRtl ? ($cEnd . $cStart) : ($cStart . $cEnd);
        $twoColGrid = $isRtl
            ? ('<w:gridCol w:w="' . $endW . '"/><w:gridCol w:w="' . $startW . '"/>')
            : ('<w:gridCol w:w="' . $startW . '"/><w:gridCol w:w="' . $endW . '"/>');

        return '<w:tbl>' . $tblPr . '<w:tblGrid>' . $twoColGrid . '</w:tblGrid><w:tr>' . $twoColCells . '</w:tr></w:tbl>';
    }

    private function dashedDividerXml(): string
    {
        return '<w:p><w:pPr>'
            . '<w:pBdr><w:bottom w:val="dashed" w:sz="6" w:space="1" w:color="000000"/></w:pBdr>'
            . '<w:spacing w:before="80" w:after="100" w:line="60" w:lineRule="exact"/>'
            . '</w:pPr></w:p>';
    }

    /**
     * Callers specify where the text should sit VISUALLY ('left' or 'right').
     * In OOXML (ECMA-376 / Word compatibilityMode 15), <w:jc> inside a <w:bidi/> paragraph
     * maps 'start' (and legacy 'left') to visual RIGHT and 'end' (and legacy 'right') to visual LEFT.
     */
    private function jcValue(string $align, bool $rtl): string
    {
        if ($align === 'center' || $align === 'both') {
            return $align;
        }
        if ($rtl) {
            return $align === 'right' ? 'start' : 'end';
        }
        return $align === 'right' ? 'end' : 'start';
    }

    private function pXml(string $text, array $opts = []): string
    {
        return $this->pXmlWithExtraRun($text, '', $opts);
    }

    private function hasFractionToken(string $text): bool
    {
        return false;
    }

    /**
     * Builds OOXML runs for a plain text string.
     */
    private function buildMathRunsXml(string $text, string $font, float $size, bool $bold, bool $italic, string $color, bool $isRtl, string $lang): string
    {
        return $this->buildBidiRunsXml($text, $font, $size, $bold, $italic, $color, $isRtl);
    }

    /**
     * Split mixed RTL + embedded Latin/English text into properly tagged OOXML runs so
     * English phrases and parentheses (e.g. "بابەت: Spreadsheet (MS Excel)") never reverse or mirror.
     */
    private function buildBidiRunsXml(string $text, string $font, float $size, bool $bold, bool $italic, string $color, bool $isRtl): string
    {
        if (! $isRtl || $text === '' || ! preg_match('/[A-Za-z]/', $text)) {
            return $this->textRunXml($text, $font, $size, $bold, $italic, $color, $isRtl);
        }

        $segments = $this->splitBidiSegments($text);
        $xml = '';
        foreach ($segments as $seg) {
            if ($seg['text'] === '') {
                continue;
            }
            $xml .= $this->textRunXml($seg['text'], $font, $size, $bold, $italic, $color, $seg['rtl']);
        }

        return $xml !== '' ? $xml : $this->textRunXml($text, $font, $size, $bold, $italic, $color, $isRtl);
    }

    /**
     * @return array<int, array{text: string, rtl: bool}>
     */
    private function splitBidiSegments(string $text): array
    {
        $pattern = '/(?:[\(\[=+\$@#]*[A-Za-z][A-Za-z0-9\s\(\)\[\]\.,:;\/\\\\\-_+*=&%#@\'"!?<>^]*)/u';
        if (! preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
            return [['text' => $text, 'rtl' => true]];
        }

        $segments = [];
        $cursor = 0;
        $totalLen = strlen($text);

        foreach ($matches[0] as [$rawMatch, $offset]) {
            $start = $offset;
            $match = $rawMatch;

            // Trim trailing spaces and sentence-level punctuation that belong to surrounding RTL prose
            while ($match !== '' && preg_match('/[\s,:;.\-]$/u', $match)) {
                $match = substr($match, 0, -1);
            }

            // Keep parentheses/brackets balanced inside the LTR span so outer RTL parens stay RTL
            while ($match !== '' && str_ends_with($match, ')') && substr_count($match, ')') > substr_count($match, '(')) {
                $match = substr($match, 0, -1);
                while ($match !== '' && preg_match('/[\s,:;.\-]$/u', $match)) {
                    $match = substr($match, 0, -1);
                }
            }
            while ($match !== '' && str_ends_with($match, ']') && substr_count($match, ']') > substr_count($match, '[')) {
                $match = substr($match, 0, -1);
                while ($match !== '' && preg_match('/[\s,:;.\-]$/u', $match)) {
                    $match = substr($match, 0, -1);
                }
            }
            while ($match !== '' && str_starts_with($match, '(') && substr_count($match, '(') > substr_count($match, ')')) {
                $match = substr($match, 1);
                $start += 1;
            }
            while ($match !== '' && str_starts_with($match, '[') && substr_count($match, '[') > substr_count($match, ']')) {
                $match = substr($match, 1);
                $start += 1;
            }

            if ($match === '') {
                continue;
            }

            if ($start > $cursor) {
                $segments[] = ['text' => substr($text, $cursor, $start - $cursor), 'rtl' => true];
            }
            $segments[] = ['text' => $match, 'rtl' => false];
            $cursor = $start + strlen($match);
        }

        if ($cursor < $totalLen) {
            $segments[] = ['text' => substr($text, $cursor), 'rtl' => true];
        }

        return $segments;
    }

    /**
     * Build a parenthesized comma-separated option/word-bank paragraph with clean BiDi runs
     * so both Kurdish/Arabic and English items sit neatly inside matching parentheses.
     */
    private function buildDelimitedOptionsParagraphXml(array $items, array $opts = []): string
    {
        $font = $opts['font'] ?? 'Calibri';
        $size = (float) ($opts['size'] ?? 11);
        $bold = ! empty($opts['bold']);
        $italic = ! empty($opts['italic']);
        $color = $opts['color'] ?? '000000';
        $align = $opts['align'] ?? 'left';
        $rtl = ! empty($opts['rtl']);
        $before = (int) ($opts['before'] ?? 0);
        $after = (int) ($opts['after'] ?? 110);
        $indent = (int) ($opts['indent'] ?? 0);

        $pPr = '<w:pPr>'
            . ($rtl ? '<w:bidi/>' : '')
            . '<w:spacing w:before="' . $before . '" w:after="' . $after . '"/>'
            . ($indent > 0 ? '<w:ind w:start="' . $indent . '"/>' : '')
            . '<w:jc w:val="' . $this->jcValue($align, $rtl) . '"/>'
            . '</w:pPr>';

        $sep = $rtl ? '      ،      ' : '      ,      ';
        $runs = $this->textRunXml('(    ', $font, $size, $bold, $italic, $color, $rtl);
        $count = count($items);
        foreach ($items as $idx => $itemText) {
            $runs .= $this->buildBidiRunsXml((string) $itemText, $font, $size, $bold, $italic, $color, $rtl);
            if ($idx < $count - 1) {
                $runs .= $this->textRunXml($sep, $font, $size, $bold, $italic, $color, $rtl);
            }
        }
        $runs .= $this->textRunXml('    )', $font, $size, $bold, $italic, $color, $rtl);

        return '<w:p>' . $pPr . $runs . '</w:p>';
    }

    private function textRunXml(string $text, string $font, float $size, bool $bold, bool $italic, string $color, bool $isRtl): string
    {
        $halfPts = (int) round($size * 2);
        $rPr = '<w:rPr>'
            . '<w:rFonts w:ascii="' . $this->esc($font) . '" w:hAnsi="' . $this->esc($font) . '" w:cs="' . $this->esc($font) . '" w:eastAsia="' . $this->esc($font) . '"/>'
            . ($bold ? '<w:b/><w:bCs/>' : '')
            . ($italic ? '<w:i/><w:iCs/>' : '')
            . '<w:color w:val="' . $color . '"/>'
            . '<w:sz w:val="' . $halfPts . '"/><w:szCs w:val="' . $halfPts . '"/>'
            . ($isRtl ? '<w:rtl/><w:lang w:val="en-US" w:bidi="ar-IQ"/>' : '<w:rtl w:val="0"/><w:lang w:val="en-US"/>')
            . '</w:rPr>';

        return '<w:r>' . $rPr . '<w:t xml:space="preserve">' . $this->esc($text) . '</w:t></w:r>';
    }

    private function pXmlWithExtraRun(string $text, string $extraRunXml, array $opts = []): string
    {
        $font = $opts['font'] ?? 'Calibri';
        $size = (float) ($opts['size'] ?? 11);
        $bold = ! empty($opts['bold']);
        $italic = ! empty($opts['italic']);
        $color = $opts['color'] ?? '000000';
        $align = $opts['align'] ?? 'left';
        $rtl = ! empty($opts['rtl']);
        $before = (int) ($opts['before'] ?? 0);
        $after = (int) ($opts['after'] ?? 30);
        $indent = (int) ($opts['indent'] ?? 0);
        $indentEnd = (int) ($opts['indentEnd'] ?? 0);
        $leftExtend = (int) ($opts['leftExtend'] ?? 0);
        $line = isset($opts['line']) ? (int) $opts['line'] : null;

        // pPr child order: bidi, spacing, ind, jc
        $pPr = '<w:pPr>';
        if ($rtl) {
            $pPr .= '<w:bidi/>';
        }
        $spacingAttr = 'w:before="' . $before . '" w:after="' . $after . '"';
        if ($line !== null) {
            $spacingAttr .= ' w:line="' . $line . '" w:lineRule="auto"';
        }
        $pPr .= '<w:spacing ' . $spacingAttr . '/>';
        $endVal = $indentEnd - $leftExtend;
        if ($indent !== 0 || $endVal !== 0) {
            $pPr .= '<w:ind'
                . ($indent !== 0 ? ' w:start="' . $indent . '"' : '')
                . ($endVal !== 0 ? ' w:end="' . $endVal . '"' : '')
                . '/>';
        }
        $pPr .= '<w:jc w:val="' . $this->jcValue($align, $rtl) . '"/>';
        $pPr .= '</w:pPr>';

        $runsXml = $this->buildBidiRunsXml($text, $font, $size, $bold, $italic, $color, $rtl);

        return '<w:p>' . $pPr . $runsXml . $extraRunXml . '</w:p>';
    }

    private function pXmlBoldPrefix(string $boldPrefix, string $restText, array $opts = []): string
    {
        $font = $opts['font'] ?? 'Calibri';
        $size = (float) ($opts['size'] ?? 11);
        $color = $opts['color'] ?? '000000';
        $align = $opts['align'] ?? 'left';
        $rtl = ! empty($opts['rtl']);
        $before = (int) ($opts['before'] ?? 0);
        $after = (int) ($opts['after'] ?? 50);
        $indent = (int) ($opts['indent'] ?? 0);

        $pPr = '<w:pPr>' . ($rtl ? '<w:bidi/>' : '')
            . '<w:spacing w:before="' . $before . '" w:after="' . $after . '"/>'
            . ($indent > 0 ? '<w:ind w:start="' . $indent . '"/>' : '')
            . '<w:jc w:val="' . $this->jcValue($align, $rtl) . '"/>'
            . '</w:pPr>';

        $r1 = $this->buildBidiRunsXml($boldPrefix, $font, $size, true, false, $color, $rtl);
        $r2 = $this->buildBidiRunsXml($restText, $font, $size, false, false, $color, $rtl);

        return '<w:p>' . $pPr . $r1 . $r2 . '</w:p>';
    }

    private function cellXml(string $innerXml, int $width, array $opts = []): string
    {
        $tcPr = '<w:tcPr><w:tcW w:w="' . $width . '" w:type="dxa"/>';

        if (! empty($opts['borderAll'])) {
            $col = $opts['borderAll'];
            $sz = (int) ($opts['borderAllSz'] ?? 6);
            $tcPr .= '<w:tcBorders>'
                . '<w:top w:val="single" w:sz="' . $sz . '" w:space="0" w:color="' . $col . '"/>'
                . '<w:left w:val="single" w:sz="' . $sz . '" w:space="0" w:color="' . $col . '"/>'
                . '<w:bottom w:val="single" w:sz="' . $sz . '" w:space="0" w:color="' . $col . '"/>'
                . '<w:right w:val="single" w:sz="' . $sz . '" w:space="0" w:color="' . $col . '"/>'
                . '</w:tcBorders>';
        }

        if (! empty($opts['fill'])) {
            $tcPr .= '<w:shd w:val="clear" w:color="auto" w:fill="' . $opts['fill'] . '"/>';
        }

        $padT = (int) ($opts['padT'] ?? 0);
        $padB = (int) ($opts['padB'] ?? 0);
        $padL = (int) ($opts['padL'] ?? 30);
        $padR = (int) ($opts['padR'] ?? 30);
        $tcPr .= '<w:tcMar>'
            . '<w:top w:w="' . $padT . '" w:type="dxa"/>'
            . '<w:left w:w="' . $padL . '" w:type="dxa"/>'
            . '<w:bottom w:w="' . $padB . '" w:type="dxa"/>'
            . '<w:right w:w="' . $padR . '" w:type="dxa"/>'
            . '</w:tcMar>';

        if (! empty($opts['vAlign'])) {
            $tcPr .= '<w:vAlign w:val="' . $opts['vAlign'] . '"/>';
        }

        $tcPr .= '</w:tcPr>';

        return '<w:tc>' . $tcPr . ($innerXml !== '' ? $innerXml : '<w:p/>') . '</w:tc>';
    }

    private function registerImage(string $path): ?array
    {
        if (! is_file($path)) {
            return null;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mimeMap = [
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];
        if (! isset($mimeMap[$ext])) {
            return null;
        }

        $this->imageSeq++;
        $relId = 'rIdImg' . $this->imageSeq;
        $zipPath = 'word/media/image' . $this->imageSeq . '.' . $ext;

        $info = [
            'relId' => $relId,
            'path' => $path,
            'ext' => $ext,
            'contentType' => $mimeMap[$ext],
            'zipPath' => $zipPath,
        ];
        $this->images[] = $info;

        return $info;
    }

    private function fitImageDimensions(string $path, int $maxW, int $maxH): array
    {
        $size = @getimagesize($path);
        if (! $size || empty($size[0]) || empty($size[1])) {
            return [2400000, 1400000];
        }
        $w = $size[0] * 9525;
        $h = $size[1] * 9525;
        $scale = min(1.0, $maxW / $w, $maxH / $h);

        return [(int) round($w * $scale), (int) round($h * $scale)];
    }

    private function imageParagraphXml(string $relId, int $cx, int $cy, string $align = 'center', int $after = 40): string
    {
        $docPrId = 100 + $this->imageSeq;

        return '<w:p><w:pPr><w:jc w:val="' . $align . '"/><w:spacing w:before="0" w:after="' . $after . '"/></w:pPr>'
            . '<w:r><w:drawing>'
            . '<wp:inline distT="0" distB="0" distL="0" distR="0">'
            . '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/>'
            . '<wp:docPr id="' . $docPrId . '" name="Picture ' . $docPrId . '"/>'
            . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:nvPicPr><pic:cNvPr id="' . $docPrId . '" name="Image"/><pic:cNvPicPr/></pic:nvPicPr>'
            . '<pic:blipFill><a:blip r:embed="' . $relId . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm>'
            . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            . '</pic:pic></a:graphicData></a:graphic>'
            . '</wp:inline></w:drawing></w:r></w:p>';
    }

    private function resolvePublicImagePath(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        $path = ltrim($path, '/');

        if (preg_match('#^exam-papers/media/(\d+)/([^/]+)$#', $path, $m)) {
            $rel = 'exam_papers/subject_' . $m[1] . '/' . basename($m[2]);
            $localPath = \Illuminate\Support\Facades\Storage::disk('local')->path($rel);
            if (is_file($localPath)) {
                return $localPath;
            }
            $publicStoragePath = storage_path('app/public/' . $rel);
            if (is_file($publicStoragePath)) {
                return $publicStoragePath;
            }
            $legacyPath = public_path('uploads/' . $rel);
            if (is_file($legacyPath)) {
                return $legacyPath;
            }
        }

        $localDirect = \Illuminate\Support\Facades\Storage::disk('local')->path($path);
        if (is_file($localDirect)) {
            return $localDirect;
        }

        if (str_starts_with($path, 'storage/')) {
            $candidate = storage_path('app/public/' . substr($path, 8));
            if (is_file($candidate)) {
                return $candidate;
            }
        }
        $candidate = public_path($path);
        if (is_file($candidate)) {
            return $candidate;
        }
        $storageCandidate = storage_path('app/public/' . $path);
        return is_file($storageCandidate) ? $storageCandidate : null;
    }

    private function packageDocx(string $bodyXml, string $footerXml, int $contentW, int $bodyPadX, string $font, bool $isRtl): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'exam_paper_');
        if ($tmpPath === false) {
            throw new RuntimeException('Unable to allocate temporary file for Word export.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to open ZipArchive for Word export.');
        }

        $extraTypes = '';
        $addedExts = [];
        foreach ($this->images as $img) {
            if (! isset($addedExts[$img['ext']])) {
                $extraTypes .= '<Default Extension="' . $img['ext'] . '" ContentType="' . $img['contentType'] . '"/>';
                $addedExts[$img['ext']] = true;
            }
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . $extraTypes
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>'
            . '<Override PartName="/word/footer2.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '<Override PartName="/word/settings.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/>'
            . '</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $docRelsItems = '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '<Relationship Id="rIdSettings" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings" Target="settings.xml"/>'
            . '<Relationship Id="rIdFooter1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>'
            . '<Relationship Id="rIdFooterFirst" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer2.xml"/>';
        foreach ($this->images as $img) {
            $target = str_replace('word/', '', $img['zipPath']);
            $docRelsItems .= '<Relationship Id="' . $img['relId'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="' . $target . '"/>';
        }
        $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $docRelsItems
            . '</Relationships>';

        $footerTblPr = '<w:tblPr>'
            . '<w:tblW w:w="' . $contentW . '" w:type="dxa"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
            . '</w:tblBorders>'
            . '<w:tblLayout w:type="fixed"/>'
            . '</w:tblPr>';
        $footerCell = '<w:tc><w:tcPr>'
            . '<w:tcW w:w="' . $contentW . '" w:type="dxa"/>'
            . '<w:tcMar>'
            . '<w:top w:w="0" w:type="dxa"/><w:left w:w="' . $bodyPadX . '" w:type="dxa"/>'
            . '<w:bottom w:w="0" w:type="dxa"/><w:right w:w="' . $bodyPadX . '" w:type="dxa"/>'
            . '</w:tcMar>'
            . '</w:tcPr>' . $footerXml . '</w:tc>';
        $footerDoc = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:tbl>' . $footerTblPr . '<w:tblGrid><w:gridCol w:w="' . $contentW . '"/></w:tblGrid><w:tr>' . $footerCell . '</w:tr></w:tbl>'
            . $this->tinySpacerParagraphXml()
            . '</w:ftr>';

        $firstPageEmptyFooterDoc = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . $this->tinySpacerParagraphXml()
            . '</w:ftr>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults>'
            . '<w:rPrDefault><w:rPr>'
            . '<w:rFonts w:ascii="' . $this->esc($font) . '" w:hAnsi="' . $this->esc($font) . '" w:cs="' . $this->esc($font) . '" w:eastAsia="' . $this->esc($font) . '"/>'
            . '<w:sz w:val="28"/><w:szCs w:val="28"/>'
            . '<w:lang w:val="en-US" w:bidi="ar-IQ"/>'
            . '</w:rPr></w:rPrDefault>'
            . ($isRtl ? '<w:pPrDefault><w:pPr><w:bidi/></w:pPr></w:pPrDefault>' : '')
            . '</w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal">'
            . '<w:name w:val="Normal"/>'
            . ($isRtl ? '<w:pPr><w:bidi/></w:pPr>' : '')
            . '<w:rPr><w:rFonts w:ascii="' . $this->esc($font) . '" w:hAnsi="' . $this->esc($font) . '" w:cs="' . $this->esc($font) . '" w:eastAsia="' . $this->esc($font) . '"/></w:rPr>'
            . '</w:style>'
            . '</w:styles>';

        $settings = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:settings xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:view w:val="print"/>'
            . '<w:zoom w:percent="100"/>'
            . '<w:themeFontLang w:val="en-US" w:bidi="ar-IQ"/>'
            . '<w:compat><w:compatSetting w:name="compatibilityMode" w:uri="http://schemas.microsoft.com/office/word" w:val="15"/></w:compat>'
            . '</w:settings>';

        $pgBorders = '<w:pgBorders w:zOrder="back" w:display="allPages" w:offsetFrom="page">'
            . '<w:top w:val="single" w:sz="8" w:space="23" w:color="000000"/>'
            . '<w:left w:val="single" w:sz="8" w:space="26" w:color="000000"/>'
            . '<w:bottom w:val="single" w:sz="8" w:space="23" w:color="000000"/>'
            . '<w:right w:val="single" w:sz="8" w:space="26" w:color="000000"/>'
            . '</w:pgBorders>';

        $sectPr = '<w:sectPr>'
            . '<w:footerReference w:type="default" r:id="rIdFooter1"/>'
            . '<w:footerReference w:type="first" r:id="rIdFooterFirst"/>'
            . '<w:pgSz w:w="' . self::A4_W . '" w:h="' . self::A4_H . '"/>'
            . '<w:pgMar w:top="' . self::MARGIN_Y . '" w:right="' . self::MARGIN_X . '" w:bottom="' . self::MARGIN_Y . '" w:left="' . self::MARGIN_X . '" w:header="200" w:footer="540" w:gutter="0"/>'
            . $pgBorders
            . '<w:titlePg/>'
            . ($isRtl ? '<w:bidi/>' : '')
            . '</w:sectPr>';

        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
            . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
            . ' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
            . ' xmlns:v="urn:schemas-microsoft-com:vml"'
            . ' xmlns:o="urn:schemas-microsoft-com:office:office">'
            . '<w:body>' . $bodyXml . $sectPr . '</w:body>'
            . '</w:document>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('word/_rels/document.xml.rels', $docRels);
        $zip->addFromString('word/footer1.xml', $footerDoc);
        $zip->addFromString('word/footer2.xml', $firstPageEmptyFooterDoc);
        $zip->addFromString('word/styles.xml', $styles);
        $zip->addFromString('word/settings.xml', $settings);
        $zip->addFromString('word/document.xml', $document);

        foreach ($this->images as $img) {
            $zip->addFile($img['path'], $img['zipPath']);
        }

        $zip->close();

        $binary = file_get_contents($tmpPath);
        @unlink($tmpPath);

        if ($binary === false) {
            throw new RuntimeException('Failed to read generated Word document.');
        }

        return $binary;
    }

    private function typeLabel(string $examType, string $lang): string
    {
        if ($examType === 'practical') {
            return $lang === 'ku' ? 'پڕاکتیکی' : ($lang === 'ar' ? 'عملي' : 'Practical');
        }
        return $lang === 'ku' ? 'تیۆری' : ($lang === 'ar' ? 'نظري' : 'Theory');
    }

    private function marksLabel(float $marks, string $lang): string
    {
        $val = $this->formatNumber($marks, $lang);
        if ($lang === 'ku') {
            return '(' . $val . ' نمرە)';
        }
        if ($lang === 'ar') {
            return '(' . $val . ' درجة)';
        }
        return '(' . $val . ($marks == 1.0 ? ' Mark' : ' Marks') . ')';
    }

    private function capitalizeEnglishWords(string $text, string $lang): string
    {
        if ($lang !== 'en') {
            return $text;
        }
        return (string) preg_replace_callback('/\b([a-zA-Z])/u', fn ($m) => strtoupper($m[1]), $text);
    }

    private function capitalizeOptionText(string $text, string $lang): string
    {
        if ($lang !== 'en') {
            return $text;
        }
        $trimmed = trim($text);
        if (mb_strlen($trimmed, 'UTF-8') === 1 && preg_match('/^[a-zA-Z]$/u', $trimmed)) {
            return (string) preg_replace_callback('/[a-zA-Z]/u', fn ($m) => strtoupper($m[0]), $text);
        }

        return $this->capitalizeEnglishWords($text, $lang);
    }

    private function localizeDigits(string $text, string $lang): string
    {
        if (! in_array($lang, ['ku', 'ar'], true)) {
            return $text;
        }
        return strtr($text, [
            '0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤',
            '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩',
        ]);
    }

    private function formatNumber($num, string $lang = 'en'): string
    {
        $f = (float) $num;
        $raw = fmod($f, 1.0) === 0.0 ? (string) ((int) $f) : rtrim(rtrim(number_format($f, 2, '.', ''), '0'), '.');
        return $this->localizeDigits($raw, $lang);
    }

    private function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
