<?php

namespace App\Services;

use App\Models\ExamSchedule;
use RuntimeException;
use ZipArchive;

class ExamWordExportService
{
    private const FONT = 'NRT Reg';

    // Page dimensions in twips (1 mm = 56.692913 twips)
    private const A4_W = 11906;
    private const A4_H = 16838;
    private const A3_W = 23811;
    private const A3_H = 16838;

    private const MARGIN_STD = 340; // ~6 mm

    /**
     * 1. Exam Schedule (A3 Landscape, 1 page)
     */
    public function exportScheduleDocx(ExamSchedule $schedule): string
    {
        $data = $schedule->schedule_data ?? [];
        $columns = $data['columns'] ?? [];
        $headerGroups = $data['header_groups'] ?? ['has_sub_header' => false, 'groups' => []];
        $hasSubHeader = (bool) ($headerGroups['has_sub_header'] ?? false);
        $groups = $headerGroups['groups'] ?? [];
        $rows = $data['rows'] ?? [];
        $notes = array_values(array_filter($data['notes'] ?? [], fn ($n) => trim((string) $n) !== ''));
        $timeNotes = array_values(array_filter($data['time_notes'] ?? [], fn ($n) => trim((string) $n) !== ''));
        $timeGroups = array_values(array_filter($data['time_groups'] ?? [], fn ($tg) => !empty($tg['grade_ids'])));

        $contentW = self::A3_W - (2 * self::MARGIN_STD);
        $contentH = self::A3_H - (2 * self::MARGIN_STD);

        $body = '';
        $body .= $this->docHeaderBlock([
            ['text' => $schedule->institute_name, 'size' => 17, 'color' => '1E3A5F'],
            ['text' => $schedule->title, 'size' => 13, 'color' => '374151'],
        ]);

        // Column widths: Day col = 9%, remaining split equally across grade columns
        $colCount = max(1, count($columns));
        $dayColW = (int) round($contentW * 0.09);
        $remW = $contentW - $dayColW;
        $gradeColW = (int) floor($remW / $colCount);
        $colWidths = [$dayColW];
        for ($i = 0; $i < $colCount; $i++) {
            $colWidths[] = ($i === $colCount - 1) ? ($remW - $gradeColW * ($colCount - 1)) : $gradeColW;
        }

        // Calculate row height dynamically so everything fits on 1 A3 page
        $rowCount = max(1, count($rows));
        $notesLines = max(count($notes), count($timeGroups) + count($timeNotes) + (count($timeGroups) || count($timeNotes) ? 1 : 0));
        $reservedNotesTwips = $notesLines > 0 ? min(3200, max(1200, $notesLines * 340 + 420)) : 0;
        $reservedHeaderTwips = $hasSubHeader ? 2350 : 1850;
        $availBodyTwips = max(5500, $contentH - $reservedHeaderTwips - $reservedNotesTwips);
        $rowHeightTwips = max(480, min(920, (int) floor($availBodyTwips / $rowCount)));
        $cellFontPt = $colCount <= 9 ? 11 : ($colCount <= 12 ? 10 : 9);

        $rowsXml = '';

        // Header Row 1
        $headerCells1 = [];
        $headerCells1[] = $this->cellXml(
            $this->pXml('ڕۆژ و بەروار', ['bold' => true, 'size' => 11.5, 'color' => 'FFFFFF']),
            $colWidths[0],
            ['fill' => '1E3A5F', 'vMerge' => $hasSubHeader ? 'restart' : null, 'padV' => 70]
        );
        $colCursor = 1;
        foreach ($groups as $group) {
            $span = max(1, (int) ($group['colspan'] ?? 1));
            $spanW = 0;
            for ($k = 0; $k < $span; $k++) {
                $spanW += $colWidths[$colCursor + $k] ?? $gradeColW;
            }
            $colCursor += $span;
            $bg = $this->cleanHex($group['header_bg'] ?? null, '1E3A5F');
            $fg = $this->cleanHex($group['header_text'] ?? null, $bg === '1E3A5F' ? 'FFFFFF' : '111827');
            $headerCells1[] = $this->cellXml(
                $this->pXml((string) ($group['title'] ?? ''), ['bold' => true, 'size' => 11.5, 'color' => $fg]),
                $spanW,
                [
                    'fill' => $bg,
                    'gridSpan' => $span > 1 ? $span : null,
                    'vMerge' => ($hasSubHeader && $span === 1) ? 'restart' : null,
                    'padV' => 70,
                ]
            );
        }
        $rowsXml .= $this->trXml($headerCells1, 460, true);

        // Header Row 2 (sub-headers for multi-department stages)
        if ($hasSubHeader) {
            $headerCells2 = [];
            $headerCells2[] = $this->cellXml('', $colWidths[0], ['fill' => '1E3A5F', 'vMerge' => 'continue']);
            $colCursor = 1;
            foreach ($groups as $group) {
                $span = max(1, (int) ($group['colspan'] ?? 1));
                if ($span > 1) {
                    foreach ($group['columns'] ?? [] as $subCol) {
                        $w = $colWidths[$colCursor] ?? $gradeColW;
                        $colCursor++;
                        $bg = $this->cleanHex($subCol['header_bg'] ?? null, 'E2E8F0');
                        $fg = $this->cleanHex($subCol['header_text'] ?? null, '1E293B');
                        $label = (string) (($subCol['department_label'] ?? '') ?: ($subCol['class_name'] ?? ''));
                        $headerCells2[] = $this->cellXml(
                            $this->pXml($label, ['bold' => true, 'size' => 10, 'color' => $fg]),
                            $w,
                            ['fill' => $bg, 'padV' => 55]
                        );
                    }
                } else {
                    $w = $colWidths[$colCursor] ?? $gradeColW;
                    $colCursor++;
                    $bg = $this->cleanHex($group['header_bg'] ?? null, '1E3A5F');
                    $headerCells2[] = $this->cellXml('', $w, ['fill' => $bg, 'vMerge' => 'continue']);
                }
            }
            $rowsXml .= $this->trXml($headerCells2, 380, true);
        }

        // Data Rows
        foreach ($rows as $row) {
            $cells = [];
            $dayContent = $this->pXml((string) ($row['day_name'] ?? ''), ['bold' => true, 'size' => 10.5, 'color' => '1E3A5F'])
                . $this->pXml((string) ($row['formatted_date'] ?? $row['date'] ?? ''), ['bold' => true, 'size' => 9.5, 'color' => '334155']);
            $cells[] = $this->cellXml($dayContent, $colWidths[0], ['fill' => 'F1F5F9', 'padV' => 35]);

            foreach ($columns as $cIdx => $col) {
                $gKey = (string) ($col['grade_id'] ?? '');
                $cell = $row['cells'][$gKey] ?? null;
                $subs = $cell['subjects'] ?? [];
                $bg = $this->cleanHex($col['bg_color'] ?? null, 'FFFFFF');

                if (count($subs) === 1) {
                    $inner = $this->pXml((string) ($subs[0]['name'] ?? ''), ['bold' => true, 'size' => $cellFontPt, 'color' => '111827']);
                } elseif (count($subs) > 1) {
                    $inner = '';
                    foreach ($subs as $sIdx => $sub) {
                        $inner .= $this->pXml(
                            (string) ($sub['name'] ?? ''),
                            [
                                'bold' => true,
                                'size' => max(8.5, $cellFontPt - 0.5),
                                'color' => '111827',
                                'borderBottom' => $sIdx === 0 ? '94A3B8' : null,
                            ]
                        );
                    }
                } else {
                    $inner = $this->pXml('—', ['size' => 9.5, 'color' => '94A3B8']);
                }

                $cells[] = $this->cellXml($inner, $colWidths[$cIdx + 1], ['fill' => $bg, 'padV' => 30]);
            }

            $rowsXml .= $this->trXml($cells, $rowHeightTwips);
        }

        $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');

        // Footer Notes
        if (!empty($notes) || !empty($timeGroups) || !empty($timeNotes)) {
            $body .= $this->spacerP(80);
            $rightW = (int) round($contentW * 0.58);
            $leftW = $contentW - $rightW;

            $rightContent = '';
            foreach ($notes as $n) {
                $rightContent .= $this->pXml($n, ['bold' => true, 'size' => 10, 'color' => '1E293B', 'align' => 'right']);
            }

            $leftContent = '';
            if (!empty($timeGroups) || !empty($timeNotes)) {
                $leftContent .= $this->pXml('تێبینی کاتی تاقیکردنەوە:', ['bold' => true, 'size' => 10.5, 'color' => '1E3A5F', 'align' => 'right']);
                foreach ($timeGroups as $tg) {
                    $label = (string) ($tg['label'] ?? '');
                    if ($label !== '') {
                        $swatchColor = $this->cleanHex($tg['bg_color'] ?? null, 'CBD5E1');
                        $leftContent .= $this->pXml('■ ' . $label, ['bold' => true, 'size' => 10, 'color' => '1E293B', 'align' => 'right', 'highlightColor' => $swatchColor]);
                    }
                }
                foreach ($timeNotes as $tn) {
                    $leftContent .= $this->pXml('• ' . $tn, ['bold' => true, 'size' => 9.5, 'color' => '1E293B', 'align' => 'right']);
                }
            }

            $notesRow = $this->trXml([
                $this->cellXml($rightContent ?: $this->pXml(''), $rightW, ['fill' => 'F8FAFC', 'padV' => 70, 'padH' => 110, 'valign' => 'top']),
                $this->cellXml($leftContent ?: $this->pXml(''), $leftW, ['fill' => 'EFF6FF', 'padV' => 70, 'padH' => 110, 'valign' => 'top']),
            ]);
            $body .= $this->tableXml([$rightW, $leftW], $notesRow, 'CBD5E1', 'CBD5E1');
        }

        return $this->buildDocx($body, self::A3_W, self::A3_H, true, self::MARGIN_STD);
    }

    /**
     * 2. Proctoring Schedule (A3 Landscape, 1 page per time slot)
     */
    public function exportProctoringDocx(ExamSchedule $schedule): string
    {
        $data = $schedule->schedule_data ?? [];
        $proctoring = $data['proctoring'] ?? ['tables' => [], 'notes' => []];
        $tables = $proctoring['tables'] ?? [];
        $notes = array_values(array_filter($proctoring['notes'] ?? [], fn ($n) => trim((string) $n) !== ''));

        $contentW = self::A3_W - (2 * self::MARGIN_STD);
        $contentH = self::A3_H - (2 * self::MARGIN_STD);
        $body = '';

        if (empty($tables)) {
            $body .= $this->pXml('هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە.', ['bold' => true, 'size' => 13]);
            return $this->buildDocx($body, self::A3_W, self::A3_H, true, self::MARGIN_STD);
        }

        foreach ($tables as $tIdx => $table) {
            $body .= $this->docHeaderBlock([
                ['text' => $schedule->institute_name, 'size' => 18, 'color' => '1E3A5F'],
                ['text' => (string) ($table['title'] ?? 'خشتەی چاودێری مامۆستایان'), 'size' => 14, 'color' => '374151'],
            ], $tIdx > 0);

            $days = $table['days'] ?? [];
            $sectors = $table['sectors'] ?? [];
            $dayCount = max(1, count($days));
            $sectorCount = max(1, count($sectors));

            $secColW = (int) round($contentW * 0.07);
            $remW = $contentW - $secColW;
            $dayColW = (int) floor($remW / $dayCount);
            $colWidths = [$secColW];
            for ($i = 0; $i < $dayCount; $i++) {
                $colWidths[] = ($i === $dayCount - 1) ? ($remW - $dayColW * ($dayCount - 1)) : $dayColW;
            }

            $notesReserve = !empty($notes) ? (count($notes) * 340 + 680) : 0;
            $availBody = max(5500, $contentH - 2100 - $notesReserve);
            $rowHeightTwips = max(460, min(1050, (int) floor($availBody / $sectorCount)));
            $cellFontPt = $sectorCount <= 10 ? 12.5 : ($sectorCount <= 14 ? 11 : 10);
            if ($dayCount > 13) {
                $cellFontPt = min($cellFontPt, 11);
            }

            $rowsXml = '';
            $hBg = $this->cleanHex($table['header_bg'] ?? null, '1E3A5F');
            $hFg = $this->cleanHex($table['header_text'] ?? null, $hBg === '1E3A5F' ? 'FFFFFF' : '111827');

            $headerCells = [
                $this->cellXml(
                    $this->pXml('کەرتەکان', ['bold' => true, 'size' => 11.5, 'color' => 'FFFFFF']),
                    $colWidths[0],
                    ['fill' => '1E3A5F', 'padV' => 70]
                ),
            ];
            foreach ($days as $dIdx => $day) {
                $inner = $this->pXml((string) ($day['day_name'] ?? ''), ['bold' => true, 'size' => 11, 'color' => $hFg])
                    . $this->pXml((string) ($day['formatted_date'] ?? $day['date'] ?? ''), ['bold' => true, 'size' => 9.5, 'color' => $hFg]);
                $headerCells[] = $this->cellXml($inner, $colWidths[$dIdx + 1], ['fill' => $hBg, 'padV' => 55]);
            }
            $rowsXml .= $this->trXml($headerCells, 540, true);

            foreach ($sectors as $sIdx => $sector) {
                $secNum = $sector['number'];
                $rowFill = $sIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                $cells = [
                    $this->cellXml(
                        $this->pXml((string) ($sector['label'] ?? $secNum), ['bold' => true, 'size' => 12, 'color' => '1E3A5F']),
                        $colWidths[0],
                        ['fill' => 'F1F5F9', 'padV' => 35]
                    ),
                ];

                foreach ($days as $dIdx => $day) {
                    $entries = $table['grid'][$secNum][$day['date']] ?? $table['grid'][(string) $secNum][$day['date']] ?? [];
                    if (count($entries) === 1) {
                        $inner = $this->pXml($this->shortProctorName((string) ($entries[0]['name'] ?? '')), ['bold' => true, 'size' => $cellFontPt, 'color' => '0F172A']);
                    } elseif (count($entries) > 1) {
                        $inner = '';
                        foreach ($entries as $eIdx => $entry) {
                            $inner .= $this->pXml($this->shortProctorName((string) ($entry['name'] ?? '')), [
                                'bold' => true,
                                'size' => max(9.5, $cellFontPt - 1),
                                'color' => '0F172A',
                                'borderBottom' => $eIdx === 0 ? '94A3B8' : null,
                            ]);
                        }
                    } else {
                        $inner = $this->pXml('');
                    }
                    $cells[] = $this->cellXml($inner, $colWidths[$dIdx + 1], ['fill' => $rowFill, 'padV' => 30]);
                }
                $rowsXml .= $this->trXml($cells, $rowHeightTwips);
            }

            $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');

            if (!empty($notes)) {
                $body .= $this->spacerP(80);
                $nInner = $this->pXml('تێبینی:', ['bold' => true, 'size' => 11, 'color' => '1E3A5F', 'align' => 'right']);
                foreach ($notes as $n) {
                    $nInner .= $this->pXml('• ' . $n, ['bold' => true, 'size' => 10.5, 'color' => '1E293B', 'align' => 'right']);
                }
                $nRow = $this->trXml([$this->cellXml($nInner, $contentW, ['fill' => 'F8FAFC', 'padV' => 70, 'padH' => 120])]);
                $body .= $this->tableXml([$contentW], $nRow, 'CBD5E1', 'CBD5E1');
            }
        }

        return $this->buildDocx($body, self::A3_W, self::A3_H, true, self::MARGIN_STD);
    }

    /**
     * 3. Proctor Booklet Log (A4 Portrait, 1 page per day per slot)
     */
    public function exportBookletLogDocx(ExamSchedule $schedule, array $pages): string
    {
        $contentW = self::A4_W - (2 * self::MARGIN_STD);
        $contentH = self::A4_H - (2 * self::MARGIN_STD);
        $colWidths = $this->percentWidths($contentW, [9, 24, 10, 12, 9, 9, 9, 9, 9]);
        $body = '';

        if (empty($pages)) {
            $body .= $this->pXml('هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی تۆماری دەفتەر.', ['bold' => true, 'size' => 12]);
            return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN_STD);
        }

        foreach ($pages as $pIdx => $page) {
            $body .= $this->docHeaderBlock([
                ['text' => $schedule->institute_name, 'size' => 14.5, 'color' => '1E3A5F'],
                ['text' => 'تۆماری پێدان و وەرگرتنەوەی دەفتەر لە م.چاودێر – کاتژمێر ( ' . ($page['time'] ?? '') . ' )', 'size' => 11.5, 'color' => '0F172A'],
                ['text' => $schedule->title, 'size' => 10, 'color' => '475569'],
            ], $pIdx > 0);

            $sectorRows = $page['rows'] ?? [];
            $defaultLines = !empty($page['subject_lines']) ? $page['subject_lines'] : [['subject' => '—', 'stage' => '—']];

            // Compute total physical sub-rows on this page to guarantee 1-page A4 fit
            $totalSubRows = 0;
            foreach ($sectorRows as $sRow) {
                $lines = !empty($sRow['subject_lines']) ? $sRow['subject_lines'] : $defaultLines;
                $totalSubRows += max(1, count($lines));
            }
            $totalSubRows = max(1, $totalSubRows);
            $availBody = $contentH - 2850; // header + date bar + table thead + safety margin
            $subRowH = max(210, min(680, (int) floor($availBody / $totalSubRows)));

            $rowsXml = '';

            // Date bar as full-width top row
            $dateBg = $this->cleanHex($page['header_bg'] ?? null, 'F1F5F9');
            $dateFg = $this->cleanHex($page['header_text'] ?? null, $dateBg === 'F1F5F9' ? '1E3A5F' : '111827');
            $dateText = 'ڕۆژ و بەروار/  ' . ($page['day_name'] ?? '') . '  -  ' . ($page['formatted_date'] ?? '');
            $rowsXml .= $this->trXml([
                $this->cellXml(
                    $this->pXml($dateText, ['bold' => true, 'size' => 11, 'color' => $dateFg, 'align' => 'center']),
                    $contentW,
                    ['fill' => $dateBg, 'gridSpan' => 9, 'padV' => 60, 'padH' => 100]
                ),
            ], 400, true);

            // Column headers
            $headers = [
                'کەرتەکان',
                'بابەت',
                'قۆناغ',
                'م.چاودێر',
                "ژ.دەفتەری\nپێدراو",
                "واژۆی\nم.چاودێر",
                "ژ.دەفتەری\nوەرگیراو",
                "واژۆی\nم.وەرگر",
                "ژ.خوێندکاری\nنەهاتو",
            ];
            $hCells = [];
            foreach ($headers as $idx => $hText) {
                $hCells[] = $this->cellXml(
                    $this->multiLineP($hText, ['bold' => true, 'size' => 9, 'color' => 'FFFFFF']),
                    $colWidths[$idx],
                    ['fill' => '1E3A5F', 'padV' => 55]
                );
            }
            $rowsXml .= $this->trXml($hCells, 520, true);

            // Sector rows with subject sub-rows
            foreach ($sectorRows as $sIdx => $sRow) {
                $lines = !empty($sRow['subject_lines']) ? $sRow['subject_lines'] : $defaultLines;
                $subCount = max(1, count($lines));
                $subFontPt = $subCount <= 2 ? 9.5 : ($subCount <= 4 ? 8.5 : 7.5);
                if ($totalSubRows > 32) {
                    $subFontPt = min($subFontPt, 8);
                }
                $rowFill = $sIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';

                foreach ($lines as $lIdx => $line) {
                    $isFirst = $lIdx === 0;
                    $isLast = $lIdx === $subCount - 1;
                    $vMerge = $subCount > 1 ? ($isFirst ? 'restart' : 'continue') : null;
                    $subCellOpts = [
                        'fill' => $rowFill,
                        'padV' => 22,
                        'padH' => 35,
                        'borderTop' => !$isFirst ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                        'borderBottom' => !$isLast ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                    ];

                    $cells = [
                        $this->cellXml(
                            $isFirst ? $this->pXml((string) ($sRow['sector_name'] ?? ''), ['bold' => true, 'size' => 9.5, 'color' => '1E3A5F']) : '',
                            $colWidths[0],
                            ['fill' => 'F1F5F9', 'vMerge' => $vMerge, 'padV' => 25]
                        ),
                        $this->cellXml(
                            $this->pXml((string) ($line['subject'] ?? ''), ['bold' => true, 'size' => $subFontPt, 'color' => '111827']),
                            $colWidths[1],
                            $subCellOpts
                        ),
                        $this->cellXml(
                            $this->pXml((string) ($line['stage'] ?? ''), ['bold' => true, 'size' => $subFontPt, 'color' => '1E3A5F']),
                            $colWidths[2],
                            $subCellOpts
                        ),
                        $this->cellXml(
                            $isFirst ? $this->pXml((string) (($sRow['proctor_name'] ?? '') ?: '—'), ['bold' => true, 'size' => 9.5, 'color' => '0F172A']) : '',
                            $colWidths[3],
                            ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => 25]
                        ),
                        $this->cellXml($this->pXml(''), $colWidths[4], $subCellOpts),
                        $this->cellXml($this->pXml(''), $colWidths[5], ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => 25]),
                        $this->cellXml($this->pXml(''), $colWidths[6], $subCellOpts),
                        $this->cellXml($this->pXml(''), $colWidths[7], ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => 25]),
                        $this->cellXml($this->pXml(''), $colWidths[8], ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => 25]),
                    ];

                    $rowsXml .= $this->trXml($cells, $subRowH);
                }
            }

            $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');
        }

        return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN_STD);
    }

    /**
     * 4. Subject Teacher Booklet Log (A4 Landscape, 1 page per day)
     */
    public function exportTeacherBookletLogDocx(ExamSchedule $schedule, array $pages): string
    {
        $contentW = self::A4_H - (2 * self::MARGIN_STD);
        $contentH = self::A4_W - (2 * self::MARGIN_STD);
        $colWidths = $this->percentWidths($contentW, [11, 7, 11, 19, 10, 13, 10, 10, 9]);
        $body = '';

        if (empty($pages)) {
            $body .= $this->pXml('هیچ ڕۆژێکی تاقیکردنەوە لە خشتەکەدا نییە بۆ دروستکردنی تۆمار.', ['bold' => true, 'size' => 12]);
            return $this->buildDocx($body, self::A4_H, self::A4_W, true, self::MARGIN_STD);
        }

        foreach ($pages as $pIdx => $page) {
            $body .= $this->docHeaderBlock([
                ['text' => $schedule->institute_name, 'size' => 15.5, 'color' => '1E3A5F'],
                ['text' => $schedule->title, 'size' => 11, 'color' => '475569'],
                ['text' => 'تۆماری پێدان و وەرگرتنەوەی دەفتەر بەمامۆستای وانە', 'size' => 12.5, 'color' => '0F172A'],
            ], $pIdx > 0);

            $entries = $page['entries'] ?? [];
            $entryCount = max(1, count($entries));
            $availBody = $contentH - 2550;
            $rowH = max(460, min(1100, (int) floor($availBody / $entryCount)));
            $fontPt = $entryCount <= 8 ? 11 : ($entryCount <= 11 ? 10 : 9);

            $rowsXml = '';

            // Header row (col 2 & 3 merged as قۆناغ)
            $hCells = [
                $this->cellXml($this->pXml('ڕۆژ و بەروار', ['bold' => true, 'size' => 10, 'color' => 'FFFFFF']), $colWidths[0], ['fill' => '1E3A5F', 'padV' => 65]),
                $this->cellXml($this->pXml('قۆناغ', ['bold' => true, 'size' => 10, 'color' => 'FFFFFF']), $colWidths[1] + $colWidths[2], ['fill' => '1E3A5F', 'gridSpan' => 2, 'padV' => 65]),
                $this->cellXml($this->pXml('ناوی تاقیکردنەوە', ['bold' => true, 'size' => 10, 'color' => 'FFFFFF']), $colWidths[3], ['fill' => '1E3A5F', 'padV' => 65]),
                $this->cellXml($this->multiLineP("ژمارەی دەفتەری\nپێدراو", ['bold' => true, 'size' => 9.5, 'color' => 'FFFFFF']), $colWidths[4], ['fill' => '1E3A5F', 'padV' => 65]),
                $this->cellXml($this->multiLineP("ناوی مامۆستای\nبابەت", ['bold' => true, 'size' => 9.5, 'color' => 'FFFFFF']), $colWidths[5], ['fill' => '1E3A5F', 'padV' => 65]),
                $this->cellXml($this->multiLineP("ئیمزای مامۆستای\nبابەت", ['bold' => true, 'size' => 9.5, 'color' => 'FFFFFF']), $colWidths[6], ['fill' => '1E3A5F', 'padV' => 65]),
                $this->cellXml($this->multiLineP("ژمارەی دەفتەری\nوەرگیراو", ['bold' => true, 'size' => 9.5, 'color' => 'FFFFFF']), $colWidths[7], ['fill' => '1E3A5F', 'padV' => 65]),
                $this->cellXml($this->multiLineP("ئیمزای\nوەرگر", ['bold' => true, 'size' => 9.5, 'color' => 'FFFFFF']), $colWidths[8], ['fill' => '1E3A5F', 'padV' => 65]),
            ];
            $rowsXml .= $this->trXml($hCells, 560, true);

            foreach ($entries as $eIdx => $entry) {
                $rowFill = $eIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                $dayVMerge = $entryCount > 1 ? ($eIdx === 0 ? 'restart' : 'continue') : null;
                $dayContent = $eIdx === 0
                    ? $this->pXml((string) ($page['day_name'] ?? ''), ['bold' => true, 'size' => 12, 'color' => '1E3A5F'])
                        . $this->pXml((string) ($page['formatted_date'] ?? ''), ['bold' => true, 'size' => 10.5, 'color' => '334155'])
                    : '';

                $cells = [
                    $this->cellXml($dayContent, $colWidths[0], ['fill' => 'F1F5F9', 'vMerge' => $dayVMerge, 'padV' => 35]),
                ];

                if (!empty($entry['is_grouped'])) {
                    $gSpan = (int) ($entry['group_rowspan'] ?? 1);
                    $gVMerge = $gSpan > 1 ? (!empty($entry['is_group_start']) ? 'restart' : 'continue') : null;
                    $cells[] = $this->cellXml(
                        !empty($entry['is_group_start']) ? $this->pXml((string) ($entry['stage_label'] ?? ''), ['bold' => true, 'size' => $fontPt, 'color' => '1E3A5F']) : '',
                        $colWidths[1],
                        ['fill' => 'F8FAFC', 'vMerge' => $gVMerge, 'padV' => 30]
                    );
                    $cells[] = $this->cellXml(
                        $this->pXml((string) ($entry['dept_label'] ?? ''), ['bold' => true, 'size' => max(8.5, $fontPt - 0.5), 'color' => '334155']),
                        $colWidths[2],
                        ['fill' => 'F8FAFC', 'padV' => 30]
                    );
                } else {
                    $cells[] = $this->cellXml(
                        $this->pXml((string) ($entry['stage_label'] ?? ''), ['bold' => true, 'size' => $fontPt, 'color' => '1E3A5F']),
                        $colWidths[1] + $colWidths[2],
                        ['fill' => 'F8FAFC', 'gridSpan' => 2, 'padV' => 30]
                    );
                }

                if (!empty($entry['has_exam'])) {
                    $cells[] = $this->cellXml($this->pXml((string) ($entry['subject_name'] ?? ''), ['bold' => true, 'size' => $fontPt, 'color' => '111827']), $colWidths[3], ['fill' => $rowFill, 'padV' => 30]);
                    $cells[] = $this->cellXml($this->pXml(''), $colWidths[4], ['fill' => $rowFill, 'padV' => 30]);
                    $cells[] = $this->cellXml($this->pXml((string) (($entry['teacher_name'] ?? '') ?: '—'), ['bold' => true, 'size' => $fontPt, 'color' => '0F172A']), $colWidths[5], ['fill' => $rowFill, 'padV' => 30]);
                    $cells[] = $this->cellXml($this->pXml(''), $colWidths[6], ['fill' => $rowFill, 'padV' => 30]);
                    $cells[] = $this->cellXml($this->pXml(''), $colWidths[7], ['fill' => $rowFill, 'padV' => 30]);
                    $cells[] = $this->cellXml($this->pXml(''), $colWidths[8], ['fill' => $rowFill, 'padV' => 30]);
                } else {
                    for ($k = 3; $k <= 8; $k++) {
                        $cells[] = $this->cellXml($this->pXml('-', ['bold' => true, 'size' => $fontPt, 'color' => '64748B']), $colWidths[$k], ['fill' => $rowFill, 'padV' => 30]);
                    }
                }

                $rowsXml .= $this->trXml($cells, $rowH);
            }

            $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');
        }

        return $this->buildDocx($body, self::A4_H, self::A4_W, true, self::MARGIN_STD);
    }

    /**
     * 5. Sector Absence Log (A4 Portrait, 1 page per sector per slot)
     */
    public function exportSectorAbsenceLogDocx(ExamSchedule $schedule, array $pages): string
    {
        $contentW = self::A4_W - (2 * self::MARGIN_STD);
        $contentH = self::A4_H - (2 * self::MARGIN_STD);
        $colWidths = $this->percentWidths($contentW, [14, 24, 11, 29, 13, 9]);
        $body = '';

        if (empty($pages)) {
            $body .= $this->pXml('هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی تۆماری غیاباتی ناو کەرتەکان.', ['bold' => true, 'size' => 12]);
            return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN_STD);
        }

        foreach ($pages as $pIdx => $page) {
            $body .= $this->docHeaderBlock([
                ['text' => $schedule->institute_name, 'size' => 14.5, 'color' => '1E3A5F'],
                ['text' => $schedule->title, 'size' => 11, 'color' => '0F172A'],
                ['text' => 'تۆماری غیاباتی ناو کەرتەکان – کاتژمێر ( ' . ($page['time'] ?? '') . ' )', 'size' => 10.5, 'color' => '475569'],
            ], $pIdx > 0);

            $dayRows = $page['days'] ?? [];
            $totalSubRows = 0;
            foreach ($dayRows as $dRow) {
                $lines = !empty($dRow['subject_lines']) ? $dRow['subject_lines'] : [['subject' => '—', 'stage' => '—']];
                $totalSubRows += max(1, count($lines));
            }
            $totalSubRows = max(1, $totalSubRows);
            $availBody = $contentH - 3250; // header + bar + thead + footer badge + safety
            $subRowH = max(205, min(660, (int) floor($availBody / $totalSubRows)));

            $rowsXml = '';

            // Sector bar
            $barBg = $this->cleanHex($page['header_bg'] ?? null, 'F1F5F9');
            $barFg = $this->cleanHex($page['header_text'] ?? null, $barBg === 'F1F5F9' ? '1E3A5F' : '111827');
            $barText = ($page['sector_name'] ?? '') . '  —  کاتژمێر ( ' . ($page['time'] ?? '') . ' )';
            $rowsXml .= $this->trXml([
                $this->cellXml(
                    $this->pXml($barText, ['bold' => true, 'size' => 11.5, 'color' => $barFg]),
                    $contentW,
                    ['fill' => $barBg, 'gridSpan' => 6, 'padV' => 60]
                ),
            ], 400, true);

            // Column headers
            $headers = ['بەروار', 'ناوی بابەت', 'قۆناغ', 'خوێندکاری نەهاتو', 'م.چاودێر', 'واژۆ'];
            $hCells = [];
            foreach ($headers as $idx => $hText) {
                $hCells[] = $this->cellXml(
                    $this->pXml($hText, ['bold' => true, 'size' => 10, 'color' => 'FFFFFF']),
                    $colWidths[$idx],
                    ['fill' => '1E3A5F', 'padV' => 60]
                );
            }
            $rowsXml .= $this->trXml($hCells, 460, true);

            foreach ($dayRows as $dIdx => $dRow) {
                $lines = !empty($dRow['subject_lines']) ? $dRow['subject_lines'] : [['subject' => '—', 'stage' => '—']];
                $subCount = max(1, count($lines));
                $subFontPt = $subCount <= 2 ? 9.5 : ($subCount <= 4 ? 8.5 : 7.5);
                if ($totalSubRows > 32) {
                    $subFontPt = min($subFontPt, 8);
                }
                $rowFill = $dIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';

                foreach ($lines as $lIdx => $line) {
                    $isFirst = $lIdx === 0;
                    $isLast = $lIdx === $subCount - 1;
                    $vMerge = $subCount > 1 ? ($isFirst ? 'restart' : 'continue') : null;
                    $subCellOpts = [
                        'fill' => $rowFill,
                        'padV' => 22,
                        'padH' => 35,
                        'borderTop' => !$isFirst ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                        'borderBottom' => !$isLast ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                    ];

                    $dateContent = $isFirst
                        ? $this->pXml((string) ($dRow['day_name'] ?? ''), ['bold' => true, 'size' => 9.5, 'color' => '1E3A5F'])
                            . $this->pXml((string) ($dRow['formatted_date'] ?? ''), ['bold' => true, 'size' => 9, 'color' => '334155'])
                        : '';

                    $cells = [
                        $this->cellXml($dateContent, $colWidths[0], ['fill' => 'F1F5F9', 'vMerge' => $vMerge, 'padV' => 25]),
                        $this->cellXml($this->pXml((string) ($line['subject'] ?? ''), ['bold' => true, 'size' => $subFontPt, 'color' => '111827']), $colWidths[1], $subCellOpts),
                        $this->cellXml($this->pXml((string) ($line['stage'] ?? ''), ['bold' => true, 'size' => $subFontPt, 'color' => '1E3A5F']), $colWidths[2], $subCellOpts),
                        $this->cellXml($this->pXml(''), $colWidths[3], $subCellOpts),
                        $this->cellXml(
                            $isFirst ? $this->pXml((string) (($dRow['proctor_name'] ?? '') ?: '—'), ['bold' => true, 'size' => 9.5, 'color' => '0F172A']) : '',
                            $colWidths[4],
                            ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => 25]
                        ),
                        $this->cellXml($this->pXml(''), $colWidths[5], ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => 25]),
                    ];

                    $rowsXml .= $this->trXml($cells, $subRowH);
                }
            }

            $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');
            $body .= $this->pXml((string) ($page['sector_name'] ?? ''), ['bold' => true, 'size' => 13, 'color' => '1E3A5F', 'spaceBefore' => 100]);
        }

        return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN_STD);
    }

    /**
     * 6. Daily Student Absence Log (A4 Portrait, 1 page per day per slot)
     */
    public function exportStudentAbsenceLogDocx(ExamSchedule $schedule, array $pages): string
    {
        $contentW = self::A4_W - (2 * self::MARGIN_STD);
        $contentH = self::A4_H - (2 * self::MARGIN_STD);
        $colWidths = $this->percentWidths($contentW, [11, 25, 11, 14, 29, 10]);
        $body = '';

        if (empty($pages)) {
            $body .= $this->pXml('هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی تۆماری نەهاتنی خوێندکاران.', ['bold' => true, 'size' => 12]);
            return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN_STD);
        }

        foreach ($pages as $pIdx => $page) {
            $subtitle = 'تۆماری نەهاتنی خوێندکاران';
            if (!empty($page['stages_summary'])) {
                $subtitle .= ' قۆناغی (' . $page['stages_summary'] . ')';
            }
            if (!empty($page['time'])) {
                $subtitle .= ' – کاتژمێر ( ' . $page['time'] . ' )';
            }

            $body .= $this->docHeaderBlock([
                ['text' => $schedule->institute_name, 'size' => 14.5, 'color' => '1E3A5F'],
                ['text' => $subtitle, 'size' => 11.5, 'color' => '0F172A'],
                ['text' => $schedule->title, 'size' => 10, 'color' => '475569'],
            ], $pIdx > 0);

            $sectorRows = $page['rows'] ?? [];
            $defaultLines = !empty($page['subject_lines']) ? $page['subject_lines'] : [['subject' => '—', 'stage' => '—']];

            $totalSubRows = 0;
            foreach ($sectorRows as $sRow) {
                $lines = !empty($sRow['subject_lines']) ? $sRow['subject_lines'] : $defaultLines;
                $totalSubRows += max(1, count($lines));
            }
            $totalSubRows = max(1, $totalSubRows);
            $availBody = $contentH - 2850;
            $subRowH = max(210, min(680, (int) floor($availBody / $totalSubRows)));

            $rowsXml = '';

            // Date bar
            $dateBg = $this->cleanHex($page['header_bg'] ?? null, 'F1F5F9');
            $dateFg = $this->cleanHex($page['header_text'] ?? null, $dateBg === 'F1F5F9' ? '1E3A5F' : '111827');
            $dateText = 'ڕۆژ و بەروار/  ' . ($page['day_name'] ?? '') . '  -  (' . ($page['formatted_date_compact'] ?? $page['formatted_date'] ?? '') . ')';
            $rowsXml .= $this->trXml([
                $this->cellXml(
                    $this->pXml($dateText, ['bold' => true, 'size' => 11, 'color' => $dateFg, 'align' => 'right']),
                    $contentW,
                    ['fill' => $dateBg, 'gridSpan' => 6, 'padV' => 60, 'padH' => 100]
                ),
            ], 400, true);

            // Column headers
            $headers = ['کەرتەکان', 'تاقیکردنەوە', 'قۆناغ', 'م. چاودێر', 'خوێندکاری نەهاتوو', 'واژۆی وەرگر'];
            $hCells = [];
            foreach ($headers as $idx => $hText) {
                $hCells[] = $this->cellXml(
                    $this->pXml($hText, ['bold' => true, 'size' => 10, 'color' => 'FFFFFF']),
                    $colWidths[$idx],
                    ['fill' => '1E3A5F', 'padV' => 60]
                );
            }
            $rowsXml .= $this->trXml($hCells, 460, true);

            foreach ($sectorRows as $sIdx => $sRow) {
                $lines = !empty($sRow['subject_lines']) ? $sRow['subject_lines'] : $defaultLines;
                $subCount = max(1, count($lines));
                $subFontPt = $subCount <= 2 ? 9.5 : ($subCount <= 4 ? 8.5 : 7.5);
                if ($totalSubRows > 32) {
                    $subFontPt = min($subFontPt, 8);
                }
                $rowFill = $sIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';

                foreach ($lines as $lIdx => $line) {
                    $isFirst = $lIdx === 0;
                    $isLast = $lIdx === $subCount - 1;
                    $vMerge = $subCount > 1 ? ($isFirst ? 'restart' : 'continue') : null;
                    $subCellOpts = [
                        'fill' => $rowFill,
                        'padV' => 22,
                        'padH' => 35,
                        'borderTop' => !$isFirst ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                        'borderBottom' => !$isLast ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                    ];

                    $cells = [
                        $this->cellXml(
                            $isFirst ? $this->pXml((string) ($sRow['sector_name'] ?? ''), ['bold' => true, 'size' => 10, 'color' => '1E3A5F']) : '',
                            $colWidths[0],
                            ['fill' => 'F1F5F9', 'vMerge' => $vMerge, 'padV' => 25]
                        ),
                        $this->cellXml($this->pXml((string) ($line['subject'] ?? ''), ['bold' => true, 'size' => $subFontPt, 'color' => '111827']), $colWidths[1], $subCellOpts),
                        $this->cellXml($this->pXml((string) ($line['stage'] ?? ''), ['bold' => true, 'size' => $subFontPt, 'color' => '1E3A5F']), $colWidths[2], $subCellOpts),
                        $this->cellXml(
                            $isFirst ? $this->pXml((string) (($sRow['proctor_name'] ?? '') ?: '—'), ['bold' => true, 'size' => 9.5, 'color' => '0F172A']) : '',
                            $colWidths[3],
                            ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => 25]
                        ),
                        $this->cellXml($this->pXml(''), $colWidths[4], $subCellOpts),
                        $this->cellXml($this->pXml(''), $colWidths[5], ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => 25]),
                    ];

                    $rowsXml .= $this->trXml($cells, $subRowH);
                }
            }

            $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');
        }

        return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN_STD);
    }

    // =========================================================================
    // OOXML Building Helpers
    // =========================================================================

    private function docHeaderBlock(array $lines, bool $pageBreakBefore = false): string
    {
        $xml = '';
        $lastIdx = count($lines) - 1;
        foreach ($lines as $i => $line) {
            $opts = [
                'bold' => true,
                'size' => $line['size'] ?? 12,
                'color' => $line['color'] ?? '1E3A5F',
                'align' => 'center',
                'pageBreakBefore' => $pageBreakBefore && $i === 0,
                'spaceAfter' => $i === $lastIdx ? 90 : 25,
                'borderBottom' => $i === $lastIdx ? '1E3A5F' : null,
                'borderBottomSz' => $i === $lastIdx ? 12 : null,
            ];
            $xml .= $this->pXml((string) ($line['text'] ?? ''), $opts);
        }
        return $xml;
    }

    private function spacerP(int $heightTwips = 60): string
    {
        return '<w:p><w:pPr><w:bidi/><w:spacing w:before="' . $heightTwips . '" w:after="0" w:line="40" w:lineRule="exact"/></w:pPr></w:p>';
    }

    private function multiLineP(string $text, array $opts = []): string
    {
        $parts = explode("\n", $text);
        $xml = '';
        foreach ($parts as $part) {
            $xml .= $this->pXml($part, $opts);
        }
        return $xml;
    }

    private function pXml(string $text, array $opts = []): string
    {
        $align = $opts['align'] ?? 'center';
        $sizeHalfPt = (int) round(($opts['size'] ?? 10) * 2);
        $color = $this->cleanHex($opts['color'] ?? null, '111827');
        $spaceBefore = (int) ($opts['spaceBefore'] ?? 0);
        $spaceAfter = (int) ($opts['spaceAfter'] ?? 0);

        $jcMap = ['center' => 'center', 'right' => 'right', 'left' => 'left'];
        $jc = $jcMap[$align] ?? 'center';

        $pPr = '<w:pPr>';
        if (!empty($opts['pageBreakBefore'])) {
            $pPr .= '<w:pageBreakBefore/>';
        }
        $pPr .= '<w:bidi/>';
        if (!empty($opts['borderBottom'])) {
            $bColor = $this->cleanHex($opts['borderBottom'], '94A3B8');
            $bSz = (int) ($opts['borderBottomSz'] ?? 4);
            $pPr .= '<w:pBdr><w:bottom w:val="single" w:sz="' . $bSz . '" w:space="2" w:color="' . $bColor . '"/></w:pBdr>';
        }
        $pPr .= '<w:spacing w:before="' . $spaceBefore . '" w:after="' . $spaceAfter . '" w:line="220" w:lineRule="auto"/>';
        $pPr .= '<w:jc w:val="' . $jc . '"/>';
        $pPr .= '</w:pPr>';

        if ($text === '') {
            return '<w:p>' . $pPr . '</w:p>';
        }

        $rPr = '<w:rPr>';
        $rPr .= '<w:rFonts w:ascii="' . self::FONT . '" w:hAnsi="' . self::FONT . '" w:cs="' . self::FONT . '" w:eastAsia="' . self::FONT . '"/>';
        $rPr .= '<w:color w:val="' . $color . '"/>';
        $rPr .= '<w:sz w:val="' . $sizeHalfPt . '"/><w:szCs w:val="' . $sizeHalfPt . '"/>';
        $rPr .= '<w:rtl/>';
        $rPr .= '</w:rPr>';

        return '<w:p>' . $pPr . '<w:r>' . $rPr . '<w:t xml:space="preserve">' . $this->esc($text) . '</w:t></w:r></w:p>';
    }

    private function cellXml(string $innerXml, int $widthTwips, array $opts = []): string
    {
        $tcPr = '<w:tcPr>';
        $tcPr .= '<w:tcW w:w="' . $widthTwips . '" w:type="dxa"/>';
        if (!empty($opts['gridSpan']) && (int) $opts['gridSpan'] > 1) {
            $tcPr .= '<w:gridSpan w:val="' . (int) $opts['gridSpan'] . '"/>';
        }
        if (!empty($opts['vMerge'])) {
            if ($opts['vMerge'] === 'restart') {
                $tcPr .= '<w:vMerge w:val="restart"/>';
            } else {
                $tcPr .= '<w:vMerge/>';
            }
        }
        if (!empty($opts['borderTop']) || !empty($opts['borderBottom'])) {
            $tcPr .= '<w:tcBorders>';
            if (!empty($opts['borderTop'])) {
                $b = $opts['borderTop'];
                $tcPr .= '<w:top w:val="' . $b['val'] . '" w:sz="' . $b['sz'] . '" w:space="0" w:color="' . $b['color'] . '"/>';
            }
            if (!empty($opts['borderBottom'])) {
                $b = $opts['borderBottom'];
                $tcPr .= '<w:bottom w:val="' . $b['val'] . '" w:sz="' . $b['sz'] . '" w:space="0" w:color="' . $b['color'] . '"/>';
            }
            $tcPr .= '</w:tcBorders>';
        }
        if (!empty($opts['fill']) && strtoupper((string) $opts['fill']) !== 'FFFFFF') {
            $tcPr .= '<w:shd w:val="clear" w:color="auto" w:fill="' . $this->cleanHex($opts['fill'], 'FFFFFF') . '"/>';
        }
        $padV = (int) ($opts['padV'] ?? 30);
        $padH = (int) ($opts['padH'] ?? 45);
        $tcPr .= '<w:tcMar>'
            . '<w:top w:w="' . $padV . '" w:type="dxa"/>'
            . '<w:bottom w:w="' . $padV . '" w:type="dxa"/>'
            . '<w:left w:w="' . $padH . '" w:type="dxa"/>'
            . '<w:right w:w="' . $padH . '" w:type="dxa"/>'
            . '</w:tcMar>';
        $valign = $opts['valign'] ?? 'center';
        $tcPr .= '<w:vAlign w:val="' . $valign . '"/>';
        $tcPr .= '</w:tcPr>';

        if ($innerXml === '') {
            $innerXml = '<w:p><w:pPr><w:bidi/><w:spacing w:before="0" w:after="0" w:line="200" w:lineRule="auto"/></w:pPr></w:p>';
        }

        return '<w:tc>' . $tcPr . $innerXml . '</w:tc>';
    }

    private function trXml(array $cellsXml, ?int $heightTwips = null, bool $isHeader = false): string
    {
        $trPr = '<w:trPr><w:cantSplit/>';
        if ($isHeader) {
            $trPr .= '<w:tblHeader/>';
        }
        if ($heightTwips !== null && $heightTwips > 0) {
            $trPr .= '<w:trHeight w:val="' . $heightTwips . '" w:hRule="atLeast"/>';
        }
        $trPr .= '</w:trPr>';

        return '<w:tr>' . $trPr . implode('', $cellsXml) . '</w:tr>';
    }

    private function tableXml(array $colWidths, string $rowsXml, string $outerColor = '1E3A5F', string $innerColor = '374151'): string
    {
        $totalW = array_sum($colWidths);
        $grid = '<w:tblGrid>';
        foreach ($colWidths as $w) {
            $grid .= '<w:gridCol w:w="' . $w . '"/>';
        }
        $grid .= '</w:tblGrid>';

        $tblPr = '<w:tblPr>'
            . '<w:tblW w:w="' . $totalW . '" w:type="dxa"/>'
            . '<w:bidiVisual/>'
            . '<w:jc w:val="center"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="12" w:space="0" w:color="' . $outerColor . '"/>'
            . '<w:bottom w:val="single" w:sz="12" w:space="0" w:color="' . $outerColor . '"/>'
            . '<w:left w:val="single" w:sz="12" w:space="0" w:color="' . $outerColor . '"/>'
            . '<w:right w:val="single" w:sz="12" w:space="0" w:color="' . $outerColor . '"/>'
            . '<w:insideH w:val="single" w:sz="6" w:space="0" w:color="' . $innerColor . '"/>'
            . '<w:insideV w:val="single" w:sz="6" w:space="0" w:color="' . $innerColor . '"/>'
            . '</w:tblBorders>'
            . '<w:tblLayout w:type="fixed"/>'
            . '</w:tblPr>';

        return '<w:tbl>' . $tblPr . $grid . $rowsXml . '</w:tbl>';
    }

    private function percentWidths(int $totalW, array $percents): array
    {
        $widths = [];
        $used = 0;
        $last = count($percents) - 1;
        foreach ($percents as $i => $pct) {
            if ($i === $last) {
                $widths[] = max(100, $totalW - $used);
            } else {
                $w = (int) round($totalW * ($pct / 100));
                $widths[] = $w;
                $used += $w;
            }
        }
        return $widths;
    }

    private function shortProctorName(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return '';
        }
        $prefix = '';
        if (preg_match('/^(م\.|د\.|پ\.|م\s+|د\s+)\s*(.+)$/u', $trimmed, $m)) {
            $raw = trim($m[1]);
            $prefix = str_ends_with($raw, '.') ? $raw : ($raw . '.');
            $trimmed = trim($m[2]);
        }
        $parts = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY);
        $first = $parts[0] ?? $trimmed;
        return $prefix . $first;
    }

    private function cleanHex(?string $color, string $fallback): string
    {
        if (!$color) {
            return $fallback;
        }
        $hex = ltrim(trim($color), '#');
        if (strlen($hex) === 3 && ctype_xdigit($hex)) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return (strlen($hex) === 6 && ctype_xdigit($hex)) ? strtoupper($hex) : $fallback;
    }

    private function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function buildDocx(string $bodyXml, int $pageW, int $pageH, bool $landscape, int $margin): string
    {
        $orientAttr = $landscape ? ' w:orient="landscape"' : '';
        $sectPr = '<w:sectPr>'
            . '<w:pgSz w:w="' . $pageW . '" w:h="' . $pageH . '"' . $orientAttr . '/>'
            . '<w:pgMar w:top="' . $margin . '" w:right="' . $margin . '" w:bottom="' . $margin . '" w:left="' . $margin . '" w:header="180" w:footer="180" w:gutter="0"/>'
            . '<w:bidi/>'
            . '</w:sectPr>';

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<w:body>' . $bodyXml . $sectPr . '</w:body>'
            . '</w:document>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults>'
            . '<w:rPrDefault><w:rPr>'
            . '<w:rFonts w:ascii="' . self::FONT . '" w:hAnsi="' . self::FONT . '" w:cs="' . self::FONT . '" w:eastAsia="' . self::FONT . '"/>'
            . '<w:sz w:val="20"/><w:szCs w:val="20"/>'
            . '<w:lang w:val="en-US" w:bidi="ar-IQ"/>'
            . '</w:rPr></w:rPrDefault>'
            . '<w:pPrDefault><w:pPr><w:bidi/><w:spacing w:before="0" w:after="0" w:line="220" w:lineRule="auto"/></w:pPr></w:pPrDefault>'
            . '</w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal">'
            . '<w:name w:val="Normal"/>'
            . '<w:pPr><w:bidi/></w:pPr>'
            . '<w:rPr><w:rFonts w:ascii="' . self::FONT . '" w:hAnsi="' . self::FONT . '" w:cs="' . self::FONT . '" w:eastAsia="' . self::FONT . '"/></w:rPr>'
            . '</w:style>'
            . '</w:styles>';

        $settingsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:settings xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:view w:val="print"/>'
            . '<w:zoom w:percent="100"/>'
            . '<w:themeFontLang w:val="en-US" w:bidi="ar-IQ"/>'
            . '<w:compat><w:compatSetting w:name="compatibilityMode" w:uri="http://schemas.microsoft.com/office/word" w:val="15"/></w:compat>'
            . '</w:settings>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '<Override PartName="/word/settings.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/>'
            . '</Types>';

        $rootRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $docRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings" Target="settings.xml"/>'
            . '</Relationships>';

        $tmpFile = tempnam(sys_get_temp_dir(), 'docx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Unable to create temporary file for DOCX export.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Unable to open temporary ZIP archive for DOCX export.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $rootRelsXml);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->addFromString('word/styles.xml', $stylesXml);
        $zip->addFromString('word/settings.xml', $settingsXml);
        $zip->addFromString('word/_rels/document.xml.rels', $docRelsXml);
        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }
}
