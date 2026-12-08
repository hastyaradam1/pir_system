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

    private const MARGIN = 260;          // ~4.6 mm clean margin on all sides
    private const SAFETY_TWIPS = 780;    // ~13.7 mm buffer for Word rendering, trailing paragraph & rounding
    private const ROW_BORDER_TWIPS = 24; // ~1.2 pt per table row for horizontal borders + sub-pixel rounding in Word

    /**
     * 1. Exam Schedule (A3 Landscape, exact 1-page fit)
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

        $contentW = self::A3_W - (2 * self::MARGIN);
        $targetH = self::A3_H - (2 * self::MARGIN) - self::SAFETY_TWIPS;

        // Column widths: Day col = 9%, remaining split equally across grade columns
        $colCount = max(1, count($columns));
        $dayColW = (int) round($contentW * 0.09);
        $remW = $contentW - $dayColW;
        $gradeColW = (int) floor($remW / $colCount);
        $colWidths = [$dayColW];
        for ($i = 0; $i < $colCount; $i++) {
            $colWidths[] = ($i === $colCount - 1) ? ($remW - $gradeColW * ($colCount - 1)) : $gradeColW;
        }

        // 1. Doc header (exact height = 740 twips)
        $body = $this->exactDocHeader([
            ['text' => (string) $schedule->institute_name, 'size' => 16.5, 'line' => 380, 'after' => 20, 'color' => '1E3A5F'],
            ['text' => (string) $schedule->title, 'size' => 12.5, 'line' => 270, 'after' => 70, 'color' => '374151', 'borderBottom' => '1E3A5F'],
        ]);
        $usedH = 760;

        // 2. Table header rows (exact heights)
        $th1H = 460;
        $th2H = $hasSubHeader ? 380 : 0;
        $usedH += $th1H + $th2H;

        // 3. Footer notes box (exact height if present)
        $hasNotes = !empty($notes) || !empty($timeGroups) || !empty($timeNotes);
        $notesBoxH = 0;
        $notesSpacerH = 0;
        $noteFont = 10.0;
        $noteLineH = 250;
        $rightW = (int) round($contentW * 0.58);
        $leftW = $contentW - $rightW;
        if ($hasNotes) {
            $notesSpacerH = 80;
            $rLines = 0;
            foreach ($notes as $n) {
                $rLines += $this->estimateWrappedLines($n, $rightW, $noteFont, 100);
            }
            $lLines = 0;
            if (!empty($timeGroups) || !empty($timeNotes)) {
                $lLines += 1;
                foreach ($timeGroups as $tg) {
                    $label = trim((string) ($tg['label'] ?? ''));
                    if ($label !== '') {
                        $lLines += $this->estimateWrappedLines('■ ' . $label, $leftW, $noteFont, 100);
                    }
                }
                foreach ($timeNotes as $tn) {
                    $lLines += $this->estimateWrappedLines('• ' . $tn, $leftW, $noteFont, 100);
                }
            }
            $maxNoteLines = max(1, $rLines, $lLines);
            $notesBoxH = min(3200, ($maxNoteLines * $noteLineH) + 140);
            $usedH += $notesSpacerH + $notesBoxH;
        }

        // 4. Exact row height for all data rows so table fills the remaining A3 page with zero overflow
        $rowCount = max(1, count($rows));
        $totalTableRows = $rowCount + ($hasSubHeader ? 2 : 1) + ($hasNotes ? 1 : 0);
        $borderOverhead = ($totalTableRows * self::ROW_BORDER_TWIPS) + 120;
        $availBody = max(2000, $targetH - $usedH - $borderOverhead);
        $exactRowH = max(280, (int) floor($availBody / $rowCount));
        $padV = $exactRowH >= 600 ? 28 : ($exactRowH >= 420 ? 18 : 10);
        $padH = 34;
        $maxCellFont = $colCount <= 9 ? 11.5 : ($colCount <= 12 ? 10.5 : 9.5);

        $rowsXml = '';

        // Header Row 1
        $headerCells1 = [
            $this->cellXml(
                $this->pXml('ڕۆژ و بەروار', ['size' => 11, 'line' => 260, 'color' => 'FFFFFF']),
                $colWidths[0],
                ['fill' => '1E3A5F', 'vMerge' => $hasSubHeader ? 'restart' : null, 'padV' => 30, 'padH' => 30]
            ),
        ];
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
            $gTitle = $this->normalizeInlineText((string) ($group['title'] ?? ''));
            [$fPt, $lTw] = $this->fitTextInBox($gTitle, $spanW, $th1H, 11.0, 26, 28, 7.5);
            $headerCells1[] = $this->cellXml(
                $this->pXml($gTitle, ['size' => $fPt, 'line' => $lTw, 'color' => $fg]),
                $spanW,
                [
                    'fill' => $bg,
                    'gridSpan' => $span > 1 ? $span : null,
                    'vMerge' => ($hasSubHeader && $span === 1) ? 'restart' : null,
                    'padV' => 26,
                    'padH' => 28,
                ]
            );
        }
        $rowsXml .= $this->trXml($headerCells1, $th1H, true, true);

        // Header Row 2
        if ($hasSubHeader) {
            $headerCells2 = [
                $this->cellXml('', $colWidths[0], ['fill' => '1E3A5F', 'vMerge' => 'continue']),
            ];
            $colCursor = 1;
            foreach ($groups as $group) {
                $span = max(1, (int) ($group['colspan'] ?? 1));
                if ($span > 1) {
                    foreach ($group['columns'] ?? [] as $subCol) {
                        $w = $colWidths[$colCursor] ?? $gradeColW;
                        $colCursor++;
                        $bg = $this->cleanHex($subCol['header_bg'] ?? null, 'E2E8F0');
                        $fg = $this->cleanHex($subCol['header_text'] ?? null, '1E293B');
                        $label = $this->normalizeInlineText((string) (($subCol['department_label'] ?? '') ?: ($subCol['class_name'] ?? '')));
                        [$fPt, $lTw] = $this->fitTextInBox($label, $w, $th2H, 9.5, 20, 24, 6.5);
                        $headerCells2[] = $this->cellXml(
                            $this->pXml($label, ['size' => $fPt, 'line' => $lTw, 'color' => $fg]),
                            $w,
                            ['fill' => $bg, 'padV' => 20, 'padH' => 24]
                        );
                    }
                } else {
                    $w = $colWidths[$colCursor] ?? $gradeColW;
                    $colCursor++;
                    $bg = $this->cleanHex($group['header_bg'] ?? null, '1E3A5F');
                    $headerCells2[] = $this->cellXml('', $w, ['fill' => $bg, 'vMerge' => 'continue']);
                }
            }
            $rowsXml .= $this->trXml($headerCells2, $th2H, true, true);
        }

        // Data Rows
        foreach ($rows as $row) {
            $cells = [];
            $dayName = $this->normalizeInlineText((string) ($row['day_name'] ?? ''));
            $dateStr = $this->normalizeInlineText((string) ($row['formatted_date'] ?? $row['date'] ?? ''));
            $halfH = (int) floor(($exactRowH - (2 * $padV) - 10) / 2);
            [$dFont, $dLine] = $this->fitTextInBox($dayName, $colWidths[0], $halfH + 20, 10.5, 4, $padH, 7.0);
            [$dtFont, $dtLine] = $this->fitTextInBox($dateStr, $colWidths[0], $halfH + 20, 9.5, 4, $padH, 6.5);

            $dayContent = $this->pXml($dayName, ['size' => $dFont, 'line' => min($halfH, $dLine), 'color' => '1E3A5F'])
                . $this->pXml($dateStr, ['size' => $dtFont, 'line' => min($halfH, $dtLine), 'color' => '334155']);
            $cells[] = $this->cellXml($dayContent, $colWidths[0], ['fill' => 'F1F5F9', 'padV' => $padV, 'padH' => $padH]);

            foreach ($columns as $cIdx => $col) {
                $gKey = (string) ($col['grade_id'] ?? '');
                $subs = $row['cells'][$gKey]['subjects'] ?? [];
                $bg = $this->cleanHex($col['bg_color'] ?? null, 'FFFFFF');
                $w = $colWidths[$cIdx + 1];

                if (count($subs) === 1) {
                    $txt = $this->normalizeInlineText((string) ($subs[0]['name'] ?? ''));
                    [$fPt, $lTw] = $this->fitTextInBox($txt, $w, $exactRowH, $maxCellFont, $padV, $padH, 6.5);
                    $inner = $this->pXml($txt, ['size' => $fPt, 'line' => $lTw, 'color' => '111827']);
                } elseif (count($subs) > 1) {
                    $inner = '';
                    $subSliceH = (int) floor(($exactRowH - (2 * $padV) - 16) / count($subs));
                    foreach ($subs as $sIdx => $sub) {
                        $txt = $this->normalizeInlineText((string) ($sub['name'] ?? ''));
                        [$fPt, $lTw] = $this->fitTextInBox($txt, $w, $subSliceH + 14, max(7.0, $maxCellFont - 1.0), 4, $padH, 6.0);
                        $inner .= $this->pXml($txt, [
                            'size' => $fPt,
                            'line' => $lTw,
                            'color' => '111827',
                            'borderBottom' => $sIdx === 0 ? '94A3B8' : null,
                        ]);
                    }
                } else {
                    $inner = $this->pXml('—', ['size' => 9.5, 'line' => 220, 'color' => '94A3B8']);
                }

                $cells[] = $this->cellXml($inner, $w, ['fill' => $bg, 'padV' => $padV, 'padH' => $padH]);
            }

            $rowsXml .= $this->trXml($cells, $exactRowH, false, true);
        }

        $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');

        // Footer Notes
        if ($hasNotes) {
            $body .= $this->spacerP($notesSpacerH);
            $rightContent = '';
            foreach ($notes as $n) {
                $rightContent .= $this->pXml($n, ['size' => $noteFont, 'line' => $noteLineH, 'color' => '1E293B', 'align' => 'right']);
            }
            $leftContent = '';
            if (!empty($timeGroups) || !empty($timeNotes)) {
                $leftContent .= $this->pXml('تێبینی کاتی تاقیکردنەوە:', ['size' => $noteFont, 'line' => $noteLineH, 'color' => '1E3A5F', 'align' => 'right']);
                foreach ($timeGroups as $tg) {
                    $label = trim((string) ($tg['label'] ?? ''));
                    if ($label !== '') {
                        $leftContent .= $this->pXml('■ ' . $label, ['size' => $noteFont, 'line' => $noteLineH, 'color' => '1E293B', 'align' => 'right']);
                    }
                }
                foreach ($timeNotes as $tn) {
                    $leftContent .= $this->pXml('• ' . $tn, ['size' => $noteFont, 'line' => $noteLineH, 'color' => '1E293B', 'align' => 'right']);
                }
            }
            $notesRow = $this->trXml([
                $this->cellXml($rightContent ?: $this->pXml(''), $rightW, ['fill' => 'F8FAFC', 'padV' => 50, 'padH' => 100, 'valign' => 'top']),
                $this->cellXml($leftContent ?: $this->pXml(''), $leftW, ['fill' => 'EFF6FF', 'padV' => 50, 'padH' => 100, 'valign' => 'top']),
            ], $notesBoxH, false, true);
            $body .= $this->tableXml([$rightW, $leftW], $notesRow, 'CBD5E1', 'CBD5E1');
        }

        return $this->buildDocx($body, self::A3_W, self::A3_H, true, self::MARGIN);
    }

    /**
     * 2. Proctoring Schedule (A3 Landscape, exact 1 page per time slot)
     */
    public function exportProctoringDocx(ExamSchedule $schedule): string
    {
        $data = $schedule->schedule_data ?? [];
        $proctoring = $data['proctoring'] ?? ['tables' => [], 'notes' => []];
        $tables = $proctoring['tables'] ?? [];
        $notes = array_values(array_filter($proctoring['notes'] ?? [], fn ($n) => trim((string) $n) !== ''));

        $contentW = self::A3_W - (2 * self::MARGIN);
        $targetH = self::A3_H - (2 * self::MARGIN) - self::SAFETY_TWIPS;

        if (empty($tables)) {
            $body = $this->pXml('هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە.', ['size' => 13, 'line' => 300]);
            return $this->buildDocx($body, self::A3_W, self::A3_H, true, self::MARGIN);
        }

        $body = '';
        foreach ($tables as $tIdx => $table) {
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

            $body .= $this->exactDocHeader([
                ['text' => (string) $schedule->institute_name, 'size' => 17, 'line' => 390, 'after' => 20, 'color' => '1E3A5F'],
                ['text' => (string) ($table['title'] ?? 'خشتەی چاودێری مامۆستایان'), 'size' => 13.5, 'line' => 290, 'after' => 70, 'color' => '374151', 'borderBottom' => '1E3A5F'],
            ], $tIdx > 0);
            $usedH = 790;

            $thH = 540;
            $usedH += $thH;

            $notesBoxH = 0;
            $notesSpacerH = 0;
            $noteFont = 10.5;
            $noteLineH = 260;
            if (!empty($notes)) {
                $notesSpacerH = 80;
                $notesBoxH = ((count($notes) + 1) * $noteLineH) + 140;
                $usedH += $notesSpacerH + $notesBoxH;
            }

            $totalTableRows = $sectorCount + 1 + (!empty($notes) ? 1 : 0);
            $borderOverhead = ($totalTableRows * self::ROW_BORDER_TWIPS) + 120;
            $availBody = max(2000, $targetH - $usedH - $borderOverhead);
            $exactRowH = max(280, (int) floor($availBody / $sectorCount));
            $padV = $exactRowH >= 600 ? 28 : ($exactRowH >= 420 ? 18 : 10);
            $padH = 30;
            $maxCellFont = $sectorCount <= 10 ? 13.0 : ($sectorCount <= 14 ? 11.5 : 10.0);

            $rowsXml = '';
            $hBg = $this->cleanHex($table['header_bg'] ?? null, '1E3A5F');
            $hFg = $this->cleanHex($table['header_text'] ?? null, $hBg === '1E3A5F' ? 'FFFFFF' : '111827');

            $headerCells = [
                $this->cellXml(
                    $this->pXml('کەرتەکان', ['size' => 11, 'line' => 260, 'color' => 'FFFFFF']),
                    $colWidths[0],
                    ['fill' => '1E3A5F', 'padV' => 30, 'padH' => 24]
                ),
            ];
            foreach ($days as $dIdx => $day) {
                $dn = $this->normalizeInlineText((string) ($day['day_name'] ?? ''));
                $df = $this->normalizeInlineText((string) ($day['formatted_date'] ?? $day['date'] ?? ''));
                $inner = $this->pXml($dn, ['size' => 10.5, 'line' => 240, 'color' => $hFg])
                    . $this->pXml($df, ['size' => 9.5, 'line' => 220, 'color' => $hFg]);
                $headerCells[] = $this->cellXml($inner, $colWidths[$dIdx + 1], ['fill' => $hBg, 'padV' => 25, 'padH' => 20]);
            }
            $rowsXml .= $this->trXml($headerCells, $thH, true, true);

            foreach ($sectors as $sIdx => $sector) {
                $secNum = $sector['number'];
                $rowFill = $sIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                $secLbl = $this->normalizeInlineText((string) ($sector['label'] ?? $secNum));
                [$sFont, $sLine] = $this->fitTextInBox($secLbl, $colWidths[0], $exactRowH, 12.0, $padV, $padH, 7.5);
                $cells = [
                    $this->cellXml(
                        $this->pXml($secLbl, ['size' => $sFont, 'line' => $sLine, 'color' => '1E3A5F']),
                        $colWidths[0],
                        ['fill' => 'F1F5F9', 'padV' => $padV, 'padH' => $padH]
                    ),
                ];

                foreach ($days as $dIdx => $day) {
                    $entries = $table['grid'][$secNum][$day['date']] ?? $table['grid'][(string) $secNum][$day['date']] ?? [];
                    $w = $colWidths[$dIdx + 1];
                    if (count($entries) === 1) {
                        $txt = $this->shortProctorName((string) ($entries[0]['name'] ?? ''));
                        [$fPt, $lTw] = $this->fitTextInBox($txt, $w, $exactRowH, $maxCellFont, $padV, $padH, 7.0);
                        $inner = $this->pXml($txt, ['size' => $fPt, 'line' => $lTw, 'color' => '0F172A']);
                    } elseif (count($entries) > 1) {
                        $inner = '';
                        $subSliceH = (int) floor(($exactRowH - (2 * $padV) - 14) / count($entries));
                        foreach ($entries as $eIdx => $entry) {
                            $txt = $this->shortProctorName((string) ($entry['name'] ?? ''));
                            [$fPt, $lTw] = $this->fitTextInBox($txt, $w, $subSliceH + 14, max(7.5, $maxCellFont - 1.5), 4, $padH, 6.5);
                            $inner .= $this->pXml($txt, [
                                'size' => $fPt,
                                'line' => $lTw,
                                'color' => '0F172A',
                                'borderBottom' => $eIdx === 0 ? '94A3B8' : null,
                            ]);
                        }
                    } else {
                        $inner = $this->pXml('');
                    }
                    $cells[] = $this->cellXml($inner, $w, ['fill' => $rowFill, 'padV' => $padV, 'padH' => $padH]);
                }

                $rowsXml .= $this->trXml($cells, $exactRowH, false, true);
            }

            $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');

            if (!empty($notes)) {
                $body .= $this->spacerP($notesSpacerH);
                $nInner = $this->pXml('تێبینی:', ['size' => $noteFont, 'line' => $noteLineH, 'color' => '1E3A5F', 'align' => 'right']);
                foreach ($notes as $n) {
                    $nInner .= $this->pXml('• ' . $n, ['size' => $noteFont, 'line' => $noteLineH, 'color' => '1E293B', 'align' => 'right']);
                }
                $nRow = $this->trXml([$this->cellXml($nInner, $contentW, ['fill' => 'F8FAFC', 'padV' => 50, 'padH' => 110])], $notesBoxH, false, true);
                $body .= $this->tableXml([$contentW], $nRow, 'CBD5E1', 'CBD5E1');
            }
        }

        return $this->buildDocx($body, self::A3_W, self::A3_H, true, self::MARGIN);
    }

    /**
     * 3. Proctor Booklet Log (A4 Portrait, exact 1 page per day per slot)
     */
    public function exportBookletLogDocx(ExamSchedule $schedule, array $pages): string
    {
        if (empty($pages)) {
            $body = $this->pXml('هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی تۆماری دەفتەر.', ['size' => 12, 'line' => 280]);
            return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN);
        }

        $contentW = self::A4_W - (2 * self::MARGIN);
        $targetH = self::A4_H - (2 * self::MARGIN) - self::SAFETY_TWIPS;
        $colWidths = $this->percentWidths($contentW, [8.5, 31.5, 10, 11, 8, 7.5, 8, 7.5, 8]);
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

        $docHeaderH = 1040;
        $barH = 360;
        $thH = 540;
        $availBase = $targetH - $docHeaderH - $barH - $thH;

        $columnsByGrade = [];
        foreach ($schedule->schedule_data['columns'] ?? [] as $col) {
            $columnsByGrade[(int) ($col['grade_id'] ?? 0)] = $col;
        }

        $body = '';
        $seenSlots = [];
        foreach ($pages as $pIdx => $page) {
            $slotKey = (string) ($page['slot_id'] ?? ($page['slot_index'] ?? $pIdx));
            $isFirstOfSlot = !isset($seenSlots[$slotKey]);
            if ($isFirstOfSlot) {
                $seenSlots[$slotKey] = true;
            }
            $coverBlock = $isFirstOfSlot
                ? $this->buildBookletCoverPageDocx($schedule, $page, $columnsByGrade, $pIdx > 0)
                : ['xml' => '', 'has_cover' => false];
            $body .= $coverBlock['xml'];
            $tablePageBreak = $pIdx > 0 || $coverBlock['has_cover'];

            $sectorRows = $page['rows'] ?? [];
            $defaultLines = !empty($page['subject_lines']) ? $page['subject_lines'] : [['subject' => '—', 'stage' => '—']];

            $totalSubRows = 0;
            foreach ($sectorRows as $sRow) {
                $lines = !empty($sRow['subject_lines']) ? $sRow['subject_lines'] : $defaultLines;
                $totalSubRows += max(1, count($lines));
            }
            $totalSubRows = max(1, $totalSubRows);

            // Subtract per-row border overhead so even 40+ sub-row tables stay strictly on 1 A4 page
            $borderOverhead = (($totalSubRows + 2) * self::ROW_BORDER_TWIPS) + 120;
            $availBody = max(2000, $availBase - $borderOverhead);
            $exactSubRowH = max(190, (int) floor($availBody / $totalSubRows));
            $padV = $exactSubRowH >= 500 ? 22 : ($exactSubRowH >= 340 ? 12 : 6);
            $padH = 26;
            $maxSubFont = $exactSubRowH >= 480 ? 10.0 : ($exactSubRowH >= 350 ? 9.0 : 8.0);
            $maxMetaFont = $exactSubRowH >= 450 ? 10.0 : 9.0;

            $body .= $this->exactDocHeader([
                ['text' => (string) $schedule->institute_name, 'size' => 14.5, 'line' => 340, 'after' => 15, 'color' => '1E3A5F'],
                ['text' => 'تۆماری پێدان و وەرگرتنەوەی دەفتەر لە م.چاودێر – کاتژمێر ( ' . ($page['time'] ?? '') . ' )', 'size' => 11.0, 'line' => 260, 'after' => 15, 'color' => '0F172A'],
                ['text' => (string) $schedule->title, 'size' => 9.5, 'line' => 230, 'after' => 60, 'color' => '475569', 'borderBottom' => '1E3A5F'],
            ], $tablePageBreak);

            $rowsXml = '';

            // Centered Date bar
            $dateBg = $this->cleanHex($page['header_bg'] ?? null, 'F1F5F9');
            $dateFg = $this->cleanHex($page['header_text'] ?? null, $dateBg === 'F1F5F9' ? '1E3A5F' : '111827');
            $dateText = 'ڕۆژ و بەروار/  ' . ($page['day_name'] ?? '') . '  -  ' . ($page['formatted_date'] ?? '');
            $rowsXml .= $this->trXml([
                $this->cellXml(
                    $this->pXml($dateText, ['size' => 10.5, 'line' => 250, 'color' => $dateFg, 'align' => 'center']),
                    $contentW,
                    ['fill' => $dateBg, 'gridSpan' => 9, 'padV' => 30, 'padH' => 60]
                ),
            ], $barH, true, true);

            // Column headers (exact height = 560)
            $hCells = [];
            foreach ($headers as $idx => $hText) {
                $hCells[] = $this->cellXml(
                    $this->multiLineP($hText, ['size' => 8.0, 'line' => 200, 'color' => 'FFFFFF']),
                    $colWidths[$idx],
                    ['fill' => '1E3A5F', 'padV' => 24, 'padH' => 18]
                );
            }
            $rowsXml .= $this->trXml($hCells, $thH, true, true);

            foreach ($sectorRows as $sIdx => $sRow) {
                $lines = !empty($sRow['subject_lines']) ? $sRow['subject_lines'] : $defaultLines;
                $subCount = max(1, count($lines));
                $rowFill = $sIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                $sectorTotalH = $exactSubRowH * $subCount;

                $secText = $this->normalizeInlineText((string) ($sRow['sector_name'] ?? ''));
                $procText = $this->normalizeInlineText((string) (($sRow['proctor_name'] ?? '') ?: '—'));
                [$secFont, $secLine] = $this->fitTextInBox($secText, $colWidths[0], $sectorTotalH, $maxMetaFont, $padV, $padH, 6.5);
                [$procFont, $procLine] = $this->fitTextInBox($procText, $colWidths[3], $sectorTotalH, $maxMetaFont, $padV, $padH, 6.5);

                foreach ($lines as $lIdx => $line) {
                    $isFirst = $lIdx === 0;
                    $isLast = $lIdx === $subCount - 1;
                    $vMerge = $subCount > 1 ? ($isFirst ? 'restart' : 'continue') : null;
                    $subCellOpts = [
                        'fill' => $rowFill,
                        'padV' => $padV,
                        'padH' => $padH,
                        'borderTop' => !$isFirst ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                        'borderBottom' => !$isLast ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                    ];

                    $subText = $this->normalizeInlineText((string) ($line['subject'] ?? ''));
                    $stgText = $this->normalizeInlineText((string) ($line['stage'] ?? ''));
                    [$subFont, $subLine] = $this->fitTextInBox($subText, $colWidths[1], $exactSubRowH, $maxSubFont, $padV, $padH, 5.5);
                    [$stgFont, $stgLine] = $this->fitTextInBox($stgText, $colWidths[2], $exactSubRowH, $maxSubFont, $padV, $padH, 5.5);

                    $cells = [
                        $this->cellXml(
                            $isFirst ? $this->pXml($secText, ['size' => $secFont, 'line' => $secLine, 'color' => '1E3A5F']) : '',
                            $colWidths[0],
                            ['fill' => 'F1F5F9', 'vMerge' => $vMerge, 'padV' => $padV, 'padH' => $padH]
                        ),
                        $this->cellXml(
                            $this->pXml($subText, ['size' => $subFont, 'line' => $subLine, 'color' => '111827']),
                            $colWidths[1],
                            $subCellOpts
                        ),
                        $this->cellXml(
                            $this->pXml($stgText, ['size' => $stgFont, 'line' => $stgLine, 'color' => '1E3A5F']),
                            $colWidths[2],
                            $subCellOpts
                        ),
                        $this->cellXml(
                            $isFirst ? $this->pXml($procText, ['size' => $procFont, 'line' => $procLine, 'color' => '0F172A']) : '',
                            $colWidths[3],
                            ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => $padV, 'padH' => $padH]
                        ),
                        $this->cellXml($this->emptyCellP(), $colWidths[4], $subCellOpts),
                        $this->cellXml($this->emptyCellP(), $colWidths[5], ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => $padV]),
                        $this->cellXml($this->emptyCellP(), $colWidths[6], $subCellOpts),
                        $this->cellXml($this->emptyCellP(), $colWidths[7], ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => $padV]),
                        $this->cellXml($this->emptyCellP(), $colWidths[8], ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => $padV]),
                    ];

                    $rowsXml .= $this->trXml($cells, $exactSubRowH, false, true);
                }
            }

            $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');
        }

        return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN);
    }

    /**
     * 4. Subject Teacher Booklet Log (A4 Landscape, exact 1 page per day)
     */
    public function exportTeacherBookletLogDocx(ExamSchedule $schedule, array $pages): string
    {
        if (empty($pages)) {
            $body = $this->pXml('هیچ ڕۆژێکی تاقیکردنەوە لە خشتەکەدا نییە بۆ دروستکردنی تۆمار.', ['size' => 12, 'line' => 280]);
            return $this->buildDocx($body, self::A4_H, self::A4_W, true, self::MARGIN);
        }

        $contentW = self::A4_H - (2 * self::MARGIN);
        $targetH = self::A4_W - (2 * self::MARGIN) - self::SAFETY_TWIPS;
        $colWidths = $this->percentWidths($contentW, [11, 7, 11, 19, 10, 13, 10, 10, 9]);

        $docHeaderH = 1040;
        $thH = 520;
        $availBase = $targetH - $docHeaderH - $thH;

        $body = '';
        if (!empty($pages)) {
            $body .= $this->buildTeacherBookletCoverPageDocx($schedule);
        }

        foreach ($pages as $pIdx => $page) {
            $entries = $page['entries'] ?? [];
            $entryCount = max(1, count($entries));
            $borderOverhead = (($entryCount + 1) * self::ROW_BORDER_TWIPS) + 100;
            $availBody = max(2000, $availBase - $borderOverhead);
            $exactRowH = max(260, (int) floor($availBody / $entryCount));
            $padV = $exactRowH >= 550 ? 24 : 14;
            $padH = 30;
            $maxCellFont = $exactRowH >= 600 ? 11.0 : ($exactRowH >= 440 ? 10.0 : 9.0);

            $body .= $this->exactDocHeader([
                ['text' => (string) $schedule->institute_name, 'size' => 15.0, 'line' => 350, 'after' => 15, 'color' => '1E3A5F'],
                ['text' => (string) $schedule->title, 'size' => 10.5, 'line' => 240, 'after' => 15, 'color' => '475569'],
                ['text' => 'تۆماری پێدان و وەرگرتنەوەی دەفتەر بەمامۆستای وانە', 'size' => 12.0, 'line' => 260, 'after' => 60, 'color' => '0F172A', 'borderBottom' => '1E3A5F'],
            ], true);

            $rowsXml = '';
            $hCells = [
                $this->cellXml($this->pXml('ڕۆژ و بەروار', ['size' => 9.5, 'line' => 230, 'color' => 'FFFFFF']), $colWidths[0], ['fill' => '1E3A5F', 'padV' => 24, 'padH' => 20]),
                $this->cellXml($this->pXml('قۆناغ', ['size' => 9.5, 'line' => 230, 'color' => 'FFFFFF']), $colWidths[1] + $colWidths[2], ['fill' => '1E3A5F', 'gridSpan' => 2, 'padV' => 24, 'padH' => 20]),
                $this->cellXml($this->pXml('ناوی تاقیکردنەوە', ['size' => 9.5, 'line' => 230, 'color' => 'FFFFFF']), $colWidths[3], ['fill' => '1E3A5F', 'padV' => 24, 'padH' => 20]),
                $this->cellXml($this->multiLineP("ژمارەی دەفتەری\nپێدراو", ['size' => 9.0, 'line' => 210, 'color' => 'FFFFFF']), $colWidths[4], ['fill' => '1E3A5F', 'padV' => 24, 'padH' => 20]),
                $this->cellXml($this->multiLineP("ناوی مامۆستای\nبابەت", ['size' => 9.0, 'line' => 210, 'color' => 'FFFFFF']), $colWidths[5], ['fill' => '1E3A5F', 'padV' => 24, 'padH' => 20]),
                $this->cellXml($this->multiLineP("ئیمزای مامۆستای\nبابەت", ['size' => 9.0, 'line' => 210, 'color' => 'FFFFFF']), $colWidths[6], ['fill' => '1E3A5F', 'padV' => 24, 'padH' => 20]),
                $this->cellXml($this->multiLineP("ژمارەی دەفتەری\nوەرگیراو", ['size' => 9.0, 'line' => 210, 'color' => 'FFFFFF']), $colWidths[7], ['fill' => '1E3A5F', 'padV' => 24, 'padH' => 20]),
                $this->cellXml($this->multiLineP("ئیمزای\nوەرگر", ['size' => 9.0, 'line' => 210, 'color' => 'FFFFFF']), $colWidths[8], ['fill' => '1E3A5F', 'padV' => 24, 'padH' => 20]),
            ];
            $rowsXml .= $this->trXml($hCells, $thH, true, true);

            foreach ($entries as $eIdx => $entry) {
                $rowFill = $eIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                $dayVMerge = $entryCount > 1 ? ($eIdx === 0 ? 'restart' : 'continue') : null;
                $dayContent = $eIdx === 0
                    ? $this->pXml((string) ($page['day_name'] ?? ''), ['size' => 11.5, 'line' => 270, 'color' => '1E3A5F'])
                        . $this->pXml((string) ($page['formatted_date'] ?? ''), ['size' => 10.5, 'line' => 250, 'color' => '334155'])
                    : '';

                $cells = [
                    $this->cellXml($dayContent, $colWidths[0], ['fill' => 'F1F5F9', 'vMerge' => $dayVMerge, 'padV' => $padV, 'padH' => $padH]),
                ];

                if (!empty($entry['is_grouped'])) {
                    $gSpan = (int) ($entry['group_rowspan'] ?? 1);
                    $gVMerge = $gSpan > 1 ? (!empty($entry['is_group_start']) ? 'restart' : 'continue') : null;
                    $stgTxt = $this->normalizeInlineText((string) ($entry['stage_label'] ?? ''));
                    $deptTxt = $this->normalizeInlineText((string) ($entry['dept_label'] ?? ''));
                    [$dFont, $dLine] = $this->fitTextInBox($deptTxt, $colWidths[2], $exactRowH, max(7.5, $maxCellFont - 0.5), $padV, $padH, 6.5);
                    $cells[] = $this->cellXml(
                        !empty($entry['is_group_start']) ? $this->pXml($stgTxt, ['size' => $maxCellFont, 'line' => 250, 'color' => '1E3A5F']) : '',
                        $colWidths[1],
                        ['fill' => 'F8FAFC', 'vMerge' => $gVMerge, 'padV' => $padV, 'padH' => $padH]
                    );
                    $cells[] = $this->cellXml(
                        $this->pXml($deptTxt, ['size' => $dFont, 'line' => $dLine, 'color' => '334155']),
                        $colWidths[2],
                        ['fill' => 'F8FAFC', 'padV' => $padV, 'padH' => $padH]
                    );
                } else {
                    $stgTxt = $this->normalizeInlineText((string) ($entry['stage_label'] ?? ''));
                    [$sFont, $sLine] = $this->fitTextInBox($stgTxt, $colWidths[1] + $colWidths[2], $exactRowH, $maxCellFont, $padV, $padH, 6.5);
                    $cells[] = $this->cellXml(
                        $this->pXml($stgTxt, ['size' => $sFont, 'line' => $sLine, 'color' => '1E3A5F']),
                        $colWidths[1] + $colWidths[2],
                        ['fill' => 'F8FAFC', 'gridSpan' => 2, 'padV' => $padV, 'padH' => $padH]
                    );
                }

                if (!empty($entry['has_exam'])) {
                    $subTxt = $this->normalizeInlineText((string) ($entry['subject_name'] ?? ''));
                    $teaTxt = $this->normalizeInlineText((string) (($entry['teacher_name'] ?? '') ?: '—'));
                    [$subFont, $subLine] = $this->fitTextInBox($subTxt, $colWidths[3], $exactRowH, $maxCellFont, $padV, $padH, 6.5);
                    [$teaFont, $teaLine] = $this->fitTextInBox($teaTxt, $colWidths[5], $exactRowH, $maxCellFont, $padV, $padH, 6.5);
                    $cells[] = $this->cellXml($this->pXml($subTxt, ['size' => $subFont, 'line' => $subLine, 'color' => '111827']), $colWidths[3], ['fill' => $rowFill, 'padV' => $padV, 'padH' => $padH]);
                    $cells[] = $this->cellXml($this->emptyCellP(), $colWidths[4], ['fill' => $rowFill, 'padV' => $padV]);
                    $cells[] = $this->cellXml($this->pXml($teaTxt, ['size' => $teaFont, 'line' => $teaLine, 'color' => '0F172A']), $colWidths[5], ['fill' => $rowFill, 'padV' => $padV, 'padH' => $padH]);
                    $cells[] = $this->cellXml($this->emptyCellP(), $colWidths[6], ['fill' => $rowFill, 'padV' => $padV]);
                    $cells[] = $this->cellXml($this->emptyCellP(), $colWidths[7], ['fill' => $rowFill, 'padV' => $padV]);
                    $cells[] = $this->cellXml($this->emptyCellP(), $colWidths[8], ['fill' => $rowFill, 'padV' => $padV]);
                } else {
                    for ($k = 3; $k <= 8; $k++) {
                        $cells[] = $this->cellXml($this->pXml('-', ['size' => $maxCellFont, 'line' => 240, 'color' => '64748B']), $colWidths[$k], ['fill' => $rowFill, 'padV' => $padV]);
                    }
                }

                $rowsXml .= $this->trXml($cells, $exactRowH, false, true);
            }

            $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');
        }

        return $this->buildDocx($body, self::A4_H, self::A4_W, true, self::MARGIN);
    }

    private function buildTeacherBookletCoverPageDocx(ExamSchedule $schedule): string
    {
        $contentW = self::A4_H - (2 * self::MARGIN);
        $coverFrameH = self::A4_W - (2 * self::MARGIN) - 240;
        $yearText = $this->extractAcademicYearText((string) $schedule->title);

        $logoRel = $this->registerLogoRelationship($schedule);
        $logoXml = $this->logoParagraphXml($logoRel, 85, 85, 40, 80);

        $bandWidth = (int) round($contentW * 0.72);
        $bands = [
            ['text' => (string) $schedule->institute_name, 'fill' => 'D6E2F0', 'color' => '1E3A5F', 'size' => 14.5, 'line' => 310, 'padV' => 55],
            ['text' => 'تاقیـکـردنــەوەی تیۆری نیوەی وەرزی یەکەم', 'fill' => 'DFF0D8', 'color' => '3A6B2A', 'size' => 14.5, 'line' => 310, 'padV' => 55],
        ];
        if ($yearText !== '') {
            $bands[] = ['text' => $yearText, 'fill' => 'FFF2CC', 'color' => '7A5612', 'size' => 14.5, 'line' => 310, 'padV' => 55];
        }
        $bands[] = ['text' => 'پێدان و وەرگرتنەوەی دەفتەر بە مامۆستای بابەت', 'fill' => 'E5E7EB', 'color' => '1E3A5F', 'size' => 14.5, 'line' => 310, 'padV' => 60];

        $bandRowsXml = '';
        foreach ($bands as $b) {
            $p = $this->pXml($b['text'], [
                'size' => $b['size'],
                'line' => $b['line'],
                'color' => $b['color'],
                'align' => 'center',
            ]);
            $c = $this->cellXml($p, $bandWidth, [
                'fill' => $b['fill'],
                'padV' => $b['padV'],
                'padH' => 120,
                'valign' => 'center',
            ]);
            $bandRowsXml .= $this->trXml([$c], $b['line'] + (2 * $b['padV']) + 20, false, true);
        }

        $bandsTableXml = $this->centeredTableXml([$bandWidth], $bandRowsXml, '94A3B8', 'CBD5E1');
        $frameInnerXml = $logoXml . $bandsTableXml;
        $frameCell = $this->cellXml($frameInnerXml, $contentW, [
            'fill' => 'FFFFFF',
            'padV' => 60,
            'padH' => 140,
            'valign' => 'center',
        ]);

        return $this->tableXml([$contentW], $this->trXml([$frameCell], $coverFrameH, false, true), '1E3A5F', '1E3A5F');
    }

    /**
     * 5. Sector Absence Log (A4 Portrait, exact 1 page per sector per slot)
     */
    public function exportSectorAbsenceLogDocx(ExamSchedule $schedule, array $pages): string
    {
        if (empty($pages)) {
            $body = $this->pXml('هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی تۆماری غیاباتی ناو کەرتەکان.', ['size' => 12, 'line' => 280]);
            return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN);
        }

        $contentW = self::A4_W - (2 * self::MARGIN);
        $targetH = self::A4_H - (2 * self::MARGIN) - self::SAFETY_TWIPS;
        $colWidths = $this->percentWidths($contentW, [13, 30, 11, 24, 13, 9]);
        $headers = ['بەروار', 'ناوی بابەت', 'قۆناغ', 'خوێندکاری نەهاتو', 'م.چاودێر', 'واژۆ'];

        $docHeaderH = 1040;
        $barH = 360;
        $thH = 420;
        $badgeH = 420;
        $availBase = $targetH - $docHeaderH - $barH - $thH - $badgeH;

        $body = '';
        foreach ($pages as $pIdx => $page) {
            $dayRows = $page['days'] ?? [];
            $totalSubRows = 0;
            foreach ($dayRows as $dRow) {
                $lines = !empty($dRow['subject_lines']) ? $dRow['subject_lines'] : [['subject' => '—', 'stage' => '—']];
                $totalSubRows += max(1, count($lines));
            }
            $totalSubRows = max(1, $totalSubRows);

            $borderOverhead = (($totalSubRows + 2) * self::ROW_BORDER_TWIPS) + 120;
            $availBody = max(2000, $availBase - $borderOverhead);
            $exactSubRowH = max(190, (int) floor($availBody / $totalSubRows));
            $padV = $exactSubRowH >= 500 ? 22 : ($exactSubRowH >= 340 ? 12 : 6);
            $padH = 26;
            $maxSubFont = $exactSubRowH >= 480 ? 10.0 : ($exactSubRowH >= 350 ? 9.0 : 8.0);
            $maxMetaFont = $exactSubRowH >= 450 ? 10.0 : 9.0;

            $body .= $this->exactDocHeader([
                ['text' => (string) $schedule->institute_name, 'size' => 14.5, 'line' => 340, 'after' => 15, 'color' => '1E3A5F'],
                ['text' => (string) $schedule->title, 'size' => 10.5, 'line' => 250, 'after' => 15, 'color' => '0F172A'],
                ['text' => 'تۆماری غیاباتی ناو کەرتەکان – کاتژمێر ( ' . ($page['time'] ?? '') . ' )', 'size' => 10.0, 'line' => 240, 'after' => 60, 'color' => '475569', 'borderBottom' => '1E3A5F'],
            ], $pIdx > 0);

            $rowsXml = '';

            // Sector bar
            $barBg = $this->cleanHex($page['header_bg'] ?? null, 'F1F5F9');
            $barFg = $this->cleanHex($page['header_text'] ?? null, $barBg === 'F1F5F9' ? '1E3A5F' : '111827');
            $barText = ($page['sector_name'] ?? '') . '  —  کاتژمێر ( ' . ($page['time'] ?? '') . ' )';
            $rowsXml .= $this->trXml([
                $this->cellXml(
                    $this->pXml($barText, ['size' => 11.0, 'line' => 260, 'color' => $barFg, 'align' => 'center']),
                    $contentW,
                    ['fill' => $barBg, 'gridSpan' => 6, 'padV' => 30]
                ),
            ], $barH, true, true);

            // Column headers
            $hCells = [];
            foreach ($headers as $idx => $hText) {
                $hCells[] = $this->cellXml(
                    $this->pXml($hText, ['size' => 9.5, 'line' => 230, 'color' => 'FFFFFF']),
                    $colWidths[$idx],
                    ['fill' => '1E3A5F', 'padV' => 24, 'padH' => 20]
                );
            }
            $rowsXml .= $this->trXml($hCells, $thH, true, true);

            foreach ($dayRows as $dIdx => $dRow) {
                $lines = !empty($dRow['subject_lines']) ? $dRow['subject_lines'] : [['subject' => '—', 'stage' => '—']];
                $subCount = max(1, count($lines));
                $rowFill = $dIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                $dayTotalH = $exactSubRowH * $subCount;

                $dayName = $this->normalizeInlineText((string) ($dRow['day_name'] ?? ''));
                $dateStr = $this->normalizeInlineText((string) ($dRow['formatted_date'] ?? ''));
                $procText = $this->normalizeInlineText((string) (($dRow['proctor_name'] ?? '') ?: '—'));

                $halfDayH = (int) floor(($dayTotalH - (2 * $padV) - 10) / 2);
                [$dFont, $dLine] = $this->fitTextInBox($dayName, $colWidths[0], $halfDayH + 20, $maxMetaFont, 4, $padH, 6.5);
                [$dtFont, $dtLine] = $this->fitTextInBox($dateStr, $colWidths[0], $halfDayH + 20, max(6.5, $maxMetaFont - 0.5), 4, $padH, 6.0);
                [$procFont, $procLine] = $this->fitTextInBox($procText, $colWidths[4], $dayTotalH, $maxMetaFont, $padV, $padH, 6.5);

                foreach ($lines as $lIdx => $line) {
                    $isFirst = $lIdx === 0;
                    $isLast = $lIdx === $subCount - 1;
                    $vMerge = $subCount > 1 ? ($isFirst ? 'restart' : 'continue') : null;
                    $subCellOpts = [
                        'fill' => $rowFill,
                        'padV' => $padV,
                        'padH' => $padH,
                        'borderTop' => !$isFirst ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                        'borderBottom' => !$isLast ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                    ];

                    $subText = $this->normalizeInlineText((string) ($line['subject'] ?? ''));
                    $stgText = $this->normalizeInlineText((string) ($line['stage'] ?? ''));
                    [$subFont, $subLine] = $this->fitTextInBox($subText, $colWidths[1], $exactSubRowH, $maxSubFont, $padV, $padH, 5.5);
                    [$stgFont, $stgLine] = $this->fitTextInBox($stgText, $colWidths[2], $exactSubRowH, $maxSubFont, $padV, $padH, 5.5);

                    $dateContent = $isFirst
                        ? $this->pXml($dayName, ['size' => $dFont, 'line' => min($halfDayH, $dLine), 'color' => '1E3A5F'])
                            . $this->pXml($dateStr, ['size' => $dtFont, 'line' => min($halfDayH, $dtLine), 'color' => '334155'])
                        : '';

                    $cells = [
                        $this->cellXml($dateContent, $colWidths[0], ['fill' => 'F1F5F9', 'vMerge' => $vMerge, 'padV' => $padV, 'padH' => $padH]),
                        $this->cellXml($this->pXml($subText, ['size' => $subFont, 'line' => $subLine, 'color' => '111827']), $colWidths[1], $subCellOpts),
                        $this->cellXml($this->pXml($stgText, ['size' => $stgFont, 'line' => $stgLine, 'color' => '1E3A5F']), $colWidths[2], $subCellOpts),
                        $this->cellXml($this->emptyCellP(), $colWidths[3], $subCellOpts),
                        $this->cellXml(
                            $isFirst ? $this->pXml($procText, ['size' => $procFont, 'line' => $procLine, 'color' => '0F172A']) : '',
                            $colWidths[4],
                            ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => $padV, 'padH' => $padH]
                        ),
                        $this->cellXml($this->emptyCellP(), $colWidths[5], ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => $padV]),
                    ];

                    $rowsXml .= $this->trXml($cells, $exactSubRowH, false, true);
                }
            }

            $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');
            $body .= $this->pXml((string) ($page['sector_name'] ?? ''), [
                'size' => 12.5,
                'line' => 300,
                'color' => '1E3A5F',
                'spaceBefore' => 80,
            ]);
        }

        return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN);
    }

    /**
     * 6. Daily Student Absence Log (A4 Portrait, exact 1 page per day per slot)
     */
    public function exportStudentAbsenceLogDocx(ExamSchedule $schedule, array $pages): string
    {
        if (empty($pages)) {
            $body = $this->pXml('هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی تۆماری نەهاتنی خوێندکاران.', ['size' => 12, 'line' => 280]);
            return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN);
        }

        $contentW = self::A4_W - (2 * self::MARGIN);
        $targetH = self::A4_H - (2 * self::MARGIN) - self::SAFETY_TWIPS;
        $colWidths = $this->percentWidths($contentW, [10, 31, 11, 13, 25, 10]);
        $headers = ['کەرتەکان', 'تاقیکردنەوە', 'قۆناغ', 'م. چاودێر', 'خوێندکاری نەهاتوو', 'واژۆی وەرگر'];

        $docHeaderH = 1040;
        $barH = 360;
        $thH = 420;
        $availBase = $targetH - $docHeaderH - $barH - $thH;

        $body = '';
        if (!empty($pages)) {
            $coverPage = $pages[0];
            foreach ($pages as $p) {
                if (!empty($p['time']) && ((int) ($p['slot_index'] ?? 0)) % 2 === 1) {
                    $coverPage = $p;
                    break;
                }
            }
            $body .= $this->buildStudentAbsenceCoverPageDocx($schedule, $coverPage);
        }

        foreach ($pages as $pIdx => $page) {
            $sectorRows = $page['rows'] ?? [];
            $defaultLines = !empty($page['subject_lines']) ? $page['subject_lines'] : [['subject' => '—', 'stage' => '—']];

            $totalSubRows = 0;
            foreach ($sectorRows as $sRow) {
                $lines = !empty($sRow['subject_lines']) ? $sRow['subject_lines'] : $defaultLines;
                $totalSubRows += max(1, count($lines));
            }
            $totalSubRows = max(1, $totalSubRows);

            $borderOverhead = (($totalSubRows + 2) * self::ROW_BORDER_TWIPS) + 120;
            $availBody = max(2000, $availBase - $borderOverhead);
            $exactSubRowH = max(190, (int) floor($availBody / $totalSubRows));
            $padV = $exactSubRowH >= 500 ? 22 : ($exactSubRowH >= 340 ? 12 : 6);
            $padH = 26;
            $maxSubFont = $exactSubRowH >= 480 ? 10.0 : ($exactSubRowH >= 350 ? 9.0 : 8.0);
            $maxMetaFont = $exactSubRowH >= 450 ? 10.0 : 9.0;

            $subtitle = 'تۆماری نەهاتنی خوێندکاران';
            if (!empty($page['stages_summary'])) {
                $subtitle .= ' قۆناغی (' . $page['stages_summary'] . ')';
            }
            if (!empty($page['time'])) {
                $subtitle .= ' – کاتژمێر ( ' . $page['time'] . ' )';
            }

            $body .= $this->exactDocHeader([
                ['text' => (string) $schedule->institute_name, 'size' => 14.5, 'line' => 340, 'after' => 15, 'color' => '1E3A5F'],
                ['text' => $subtitle, 'size' => 11.0, 'line' => 260, 'after' => 15, 'color' => '0F172A'],
                ['text' => (string) $schedule->title, 'size' => 9.5, 'line' => 230, 'after' => 60, 'color' => '475569', 'borderBottom' => '1E3A5F'],
            ], true);

            $rowsXml = '';

            // Centered Date bar
            $dateBg = $this->cleanHex($page['header_bg'] ?? null, 'F1F5F9');
            $dateFg = $this->cleanHex($page['header_text'] ?? null, $dateBg === 'F1F5F9' ? '1E3A5F' : '111827');
            $dateText = 'ڕۆژ و بەروار/  ' . ($page['day_name'] ?? '') . '  -  (' . ($page['formatted_date_compact'] ?? $page['formatted_date'] ?? '') . ')';
            $rowsXml .= $this->trXml([
                $this->cellXml(
                    $this->pXml($dateText, ['size' => 10.5, 'line' => 250, 'color' => $dateFg, 'align' => 'center']),
                    $contentW,
                    ['fill' => $dateBg, 'gridSpan' => 6, 'padV' => 30, 'padH' => 60]
                ),
            ], $barH, true, true);

            // Column headers
            $hCells = [];
            foreach ($headers as $idx => $hText) {
                $hCells[] = $this->cellXml(
                    $this->pXml($hText, ['size' => 9.5, 'line' => 230, 'color' => 'FFFFFF']),
                    $colWidths[$idx],
                    ['fill' => '1E3A5F', 'padV' => 24, 'padH' => 20]
                );
            }
            $rowsXml .= $this->trXml($hCells, $thH, true, true);

            foreach ($sectorRows as $sIdx => $sRow) {
                $lines = !empty($sRow['subject_lines']) ? $sRow['subject_lines'] : $defaultLines;
                $subCount = max(1, count($lines));
                $rowFill = $sIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                $sectorTotalH = $exactSubRowH * $subCount;

                $secText = $this->normalizeInlineText((string) ($sRow['sector_name'] ?? ''));
                $procText = $this->normalizeInlineText((string) (($sRow['proctor_name'] ?? '') ?: '—'));
                [$secFont, $secLine] = $this->fitTextInBox($secText, $colWidths[0], $sectorTotalH, $maxMetaFont, $padV, $padH, 6.5);
                [$procFont, $procLine] = $this->fitTextInBox($procText, $colWidths[3], $sectorTotalH, $maxMetaFont, $padV, $padH, 6.5);

                foreach ($lines as $lIdx => $line) {
                    $isFirst = $lIdx === 0;
                    $isLast = $lIdx === $subCount - 1;
                    $vMerge = $subCount > 1 ? ($isFirst ? 'restart' : 'continue') : null;
                    $subCellOpts = [
                        'fill' => $rowFill,
                        'padV' => $padV,
                        'padH' => $padH,
                        'borderTop' => !$isFirst ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                        'borderBottom' => !$isLast ? ['val' => 'dashed', 'sz' => 4, 'color' => '94A3B8'] : null,
                    ];

                    $subText = $this->normalizeInlineText((string) ($line['subject'] ?? ''));
                    $stgText = $this->normalizeInlineText((string) ($line['stage'] ?? ''));
                    [$subFont, $subLine] = $this->fitTextInBox($subText, $colWidths[1], $exactSubRowH, $maxSubFont, $padV, $padH, 5.5);
                    [$stgFont, $stgLine] = $this->fitTextInBox($stgText, $colWidths[2], $exactSubRowH, $maxSubFont, $padV, $padH, 5.5);

                    $cells = [
                        $this->cellXml(
                            $isFirst ? $this->pXml($secText, ['size' => $secFont, 'line' => $secLine, 'color' => '1E3A5F']) : '',
                            $colWidths[0],
                            ['fill' => 'F1F5F9', 'vMerge' => $vMerge, 'padV' => $padV, 'padH' => $padH]
                        ),
                        $this->cellXml($this->pXml($subText, ['size' => $subFont, 'line' => $subLine, 'color' => '111827']), $colWidths[1], $subCellOpts),
                        $this->cellXml($this->pXml($stgText, ['size' => $stgFont, 'line' => $stgLine, 'color' => '1E3A5F']), $colWidths[2], $subCellOpts),
                        $this->cellXml(
                            $isFirst ? $this->pXml($procText, ['size' => $procFont, 'line' => $procLine, 'color' => '0F172A']) : '',
                            $colWidths[3],
                            ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => $padV, 'padH' => $padH]
                        ),
                        $this->cellXml($this->emptyCellP(), $colWidths[4], $subCellOpts),
                        $this->cellXml($this->emptyCellP(), $colWidths[5], ['fill' => $rowFill, 'vMerge' => $vMerge, 'padV' => $padV]),
                    ];

                    $rowsXml .= $this->trXml($cells, $exactSubRowH, false, true);
                }
            }

            $body .= $this->tableXml($colWidths, $rowsXml, '1E3A5F', '374151');
        }

        return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN);
    }

    private function buildStudentAbsenceCoverPageDocx(ExamSchedule $schedule, array $firstPage): string
    {
        $margin = 280;
        $contentW = self::A4_W - (2 * $margin);
        $coverFrameH = self::A4_H - (2 * $margin) - 240;

        $yearText = $this->extractAcademicYearText((string) $schedule->title);
        $stagesSummary = trim((string) ($firstPage['stages_summary'] ?? ''));
        $timeRaw = trim((string) ($firstPage['time'] ?? ''));
        $isSecondSlot = ((int) ($firstPage['slot_index'] ?? 0)) % 2 === 1;
        $stageBandFill = $isSecondSlot ? '1E3A5F' : '335224';
        $timeBandFill = $isSecondSlot ? 'C9DCBE' : 'CEE5C1';

        $logoRel = $this->registerLogoRelationship($schedule);
        $logoXml = $this->logoParagraphXml($logoRel, 92, 92, 60, 110);

        $bandWidth = (int) round($contentW * 0.84);
        $bands = [
            ['text' => (string) $schedule->institute_name, 'fill' => 'D6E2F0', 'color' => '1E3A5F', 'size' => 18.0, 'line' => 410, 'padV' => 100],
            ['text' => 'تاقیـکـردنــەوەی تیۆری نیوەی وەرزی یەکەم', 'fill' => 'DFF0D8', 'color' => '3A6B2A', 'size' => 18.0, 'line' => 410, 'padV' => 100],
        ];
        if ($yearText !== '') {
            $bands[] = ['text' => $yearText, 'fill' => 'FFF2CC', 'color' => '7A5612', 'size' => 18.0, 'line' => 410, 'padV' => 100];
        }
        $bands[] = ['text' => 'تۆماری نەهاتنی خوێندکاران', 'fill' => 'D8DEE6', 'color' => '374151', 'size' => 17.5, 'line' => 400, 'padV' => 100];
        if ($stagesSummary !== '') {
            $bands[] = ['text' => 'قۆناغی (' . $stagesSummary . ')', 'fill' => $stageBandFill, 'color' => 'FFFFFF', 'size' => 18.5, 'line' => 420, 'padV' => 110];
        }
        if ($timeRaw !== '') {
            $bands[] = ['text' => 'کاتژمێر   ' . $timeRaw, 'fill' => $timeBandFill, 'color' => '0F172A', 'size' => 18.5, 'line' => 420, 'padV' => 110];
        }

        $bandRowsXml = '';
        foreach ($bands as $b) {
            $p = $this->pXml($b['text'], [
                'size' => $b['size'],
                'line' => $b['line'],
                'color' => $b['color'],
                'align' => 'center',
            ]);
            $c = $this->cellXml($p, $bandWidth, [
                'fill' => $b['fill'],
                'padV' => $b['padV'],
                'padH' => 150,
                'valign' => 'center',
            ]);
            $bandRowsXml .= $this->trXml([$c], $b['line'] + (2 * $b['padV']) + 30, false, true);
        }

        $bandsTableXml = $this->centeredTableXml([$bandWidth], $bandRowsXml, '94A3B8', 'CBD5E1');
        $frameInnerXml = $logoXml . $bandsTableXml;
        $frameCell = $this->cellXml($frameInnerXml, $contentW, [
            'fill' => 'FFFFFF',
            'padV' => 120,
            'padH' => 180,
            'valign' => 'center',
        ]);

        return $this->tableXml([$contentW], $this->trXml([$frameCell], $coverFrameH, false, true), '1E3A5F', '1E3A5F');
    }

    /**
     * 7. Sector Covers — "بەرگی کەرتەکان" (A4 Landscape, exact 1 page per sector)
     */
    public function exportSectorCoversDocx(ExamSchedule $schedule, array $pages): string
    {
        if (empty($pages)) {
            $body = $this->pXml('هیچ خشتەیەکی چاودێری پاشەکەوت نەکراوە بۆ دروستکردنی بەرگی کەرتەکان.', ['size' => 14, 'line' => 320]);
            return $this->buildDocx($body, self::A4_H, self::A4_W, true, self::MARGIN);
        }

        $margin = 460; // ~8 mm clean landscape cover frame margin
        $contentW = self::A4_H - (2 * $margin);
        $frameH = self::A4_W - (2 * $margin) - 520; // Exact height for 1-page A4 landscape cover with zero overflow

        $body = '';

        foreach ($pages as $pIdx => $page) {
            if ($pIdx > 0) {
                $body .= '<w:p><w:pPr><w:pageBreakBefore/><w:bidi/><w:spacing w:before="0" w:after="0" w:line="20" w:lineRule="exact"/></w:pPr></w:p>';
            }

            $grades = $page['grades'] ?? [];
            $gradeCount = count($grades);

            // Distinct clean accent palette per time slot on crisp white background
            $slotPalettes = [
                ['accent' => '1E3A5F', 'tint' => 'EFF6FF', 'border' => '93C5FD'], // Classic Navy (Hour 1)
                ['accent' => '166534', 'tint' => 'F0FDF4', 'border' => '86EFAC'], // Deep Emerald (Hour 2)
                ['accent' => '5B21B6', 'tint' => 'F5F3FF', 'border' => 'C4B5FD'], // Royal Indigo (Hour 3)
                ['accent' => '9A3412', 'tint' => 'FFF7ED', 'border' => 'FDBA74'], // Warm Terracotta (Hour 4)
            ];
            $paletteIdx = abs((int) ($page['slot_index'] ?? $pIdx)) % count($slotPalettes);
            $pal = $slotPalettes[$paletteIdx];
            $accentHex = $pal['accent'];
            $tintHex = $pal['tint'];
            $softBorderHex = $pal['border'];

            // Scale typography cleanly for A4 landscape layout
            $titlePt = $gradeCount <= 3 ? 34.0 : ($gradeCount <= 5 ? 29.0 : 25.0);
            $timePt = $gradeCount <= 3 ? 18.0 : ($gradeCount <= 5 ? 16.0 : 14.5);
            $gradePt = $gradeCount <= 3 ? 16.5 : ($gradeCount <= 5 ? 14.5 : 12.5);
            $totalPt = $gradeCount <= 3 ? 19.0 : ($gradeCount <= 5 ? 17.0 : 15.5);
            $gradePadV = $gradeCount <= 3 ? 70 : ($gradeCount <= 5 ? 48 : 32);

            $inner = '';

            // Top header strip: Wazarat logo (right), Institute + Schedule title (center), Institute logo (left)
            $wazaratRel = $this->registerWazaratLogoRelationship();
            $instituteRel = $this->registerLogoRelationship($schedule);
            $headerW = $contentW - 520;
            $logoColW = 2400;
            $centerColW = max(2000, $headerW - (2 * $logoColW));

            $rightLogoXml = $wazaratRel ? $this->logoParagraphXml($wazaratRel, 36, 23, 0, 0) : $this->emptyCellP();
            $leftLogoXml = $instituteRel ? $this->logoParagraphXml($instituteRel, 20, 20, 0, 0) : $this->emptyCellP();
            $centerHeaderXml = $this->pXml((string) $schedule->institute_name, [
                'size' => 16.0,
                'line' => 350,
                'color' => $accentHex,
                'spaceAfter' => 20,
            ]) . $this->pXml((string) $schedule->title, [
                'size' => 11.0,
                'line' => 250,
                'color' => '475569',
                'spaceAfter' => 20,
            ]);

            $headerBottomBorder = ['val' => 'single', 'sz' => 10, 'color' => $softBorderHex];
            $hRightCell = $this->cellXml($rightLogoXml, $logoColW, [
                'fill' => 'FFFFFF',
                'padV' => 30,
                'padH' => 30,
                'valign' => 'center',
                'borderBottom' => $headerBottomBorder,
            ]);
            $hCenterCell = $this->cellXml($centerHeaderXml, $centerColW, [
                'fill' => 'FFFFFF',
                'padV' => 30,
                'padH' => 60,
                'valign' => 'center',
                'borderBottom' => $headerBottomBorder,
            ]);
            $hLeftCell = $this->cellXml($leftLogoXml, $logoColW, [
                'fill' => 'FFFFFF',
                'padV' => 30,
                'padH' => 30,
                'valign' => 'center',
                'borderBottom' => $headerBottomBorder,
            ]);
            $inner .= $this->borderlessTableXml(
                [$logoColW, $centerColW, $logoColW],
                $this->trXml([$hRightCell, $hCenterCell, $hLeftCell], null, false, false)
            );
            $inner .= $this->spacerP(80);

            // Main Sector Title (e.g. کەرتی یەکەم / کەرتی (Lab 4))
            $inner .= $this->pXml((string) ($page['sector_title'] ?? ''), [
                'size' => $titlePt,
                'line' => (int) round($titlePt * 24),
                'color' => $accentHex,
                'spaceBefore' => 100,
                'spaceAfter' => 100,
            ]);

            // Exam Time pill table
            $timeText = trim((string) ($page['time'] ?? ''));
            if ($timeText !== '') {
                $timeW = (int) round($contentW * 0.32);
                $timeCell = $this->cellXml(
                    $this->pXml('کاتژمێر ' . $timeText, [
                        'size' => $timePt,
                        'line' => (int) round($timePt * 24),
                        'color' => $accentHex,
                    ]),
                    $timeW,
                    ['fill' => $tintHex, 'padV' => 55, 'padH' => 100, 'valign' => 'center']
                );
                $inner .= $this->tableXml([$timeW], $this->trXml([$timeCell], null, false, false), $softBorderHex, $softBorderHex);
                $inner .= $this->spacerP(110);
            }

            // Active stages / departments and their student counts in a clean structured table
            if (!empty($grades)) {
                $tableW = (int) round($contentW * 0.78);
                $countColW = (int) round($tableW * 0.28);
                $nameColW = $tableW - $countColW;
                $gradeRowsXml = '';
                foreach ($grades as $gIdx => $g) {
                    $rowFill = $gIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                    $cName = $this->cellXml(
                        $this->pXml((string) ($g['label'] ?? ''), [
                            'size' => $gradePt,
                            'line' => (int) round($gradePt * 24),
                            'color' => '0F172A',
                            'align' => 'right',
                        ]),
                        $nameColW,
                        ['fill' => $rowFill, 'padV' => $gradePadV, 'padH' => 120, 'valign' => 'center']
                    );
                    $cCount = $this->cellXml(
                        $this->pXml('(' . ($g['count_display'] ?? '٠') . ') خوێندکار', [
                            'size' => $gradePt - 1.0,
                            'line' => (int) round($gradePt * 24),
                            'color' => $accentHex,
                            'align' => 'center',
                        ]),
                        $countColW,
                        ['fill' => $tintHex, 'padV' => $gradePadV, 'padH' => 80, 'valign' => 'center']
                    );
                    $gradeRowsXml .= $this->trXml([$cName, $cCount], null, false, false);
                }
                $inner .= $this->tableXml([$nameColW, $countColW], $gradeRowsXml, 'CBD5E1', 'E2E8F0');
                $inner .= $this->spacerP(130);
            }

            // Total students footer pill
            $totalW = (int) round($contentW * 0.44);
            $totalCell = $this->cellXml(
                $this->pXml('کۆی گشتی (' . ($page['total_display'] ?? '٠') . ') خوێندکار', [
                    'size' => $totalPt,
                    'line' => (int) round($totalPt * 24),
                    'color' => 'FFFFFF',
                ]),
                $totalW,
                ['fill' => $accentHex, 'padV' => 70, 'padH' => 120, 'valign' => 'center']
            );
            $inner .= $this->tableXml([$totalW], $this->trXml([$totalCell], null, false, false), $accentHex, $accentHex);

            $coverCell = $this->cellXml($inner, $contentW, [
                'fill' => 'FFFFFF',
                'padV' => 180,
                'padH' => 260,
                'valign' => 'center',
            ]);

            $rowXml = $this->trXml([$coverCell], $frameH, false, true);
            $body .= $this->tableXml([$contentW], $rowXml, $accentHex, $accentHex);
        }

        return $this->buildDocx($body, self::A4_H, self::A4_W, true, $margin);
    }

    /**
     * Envelope Covers — "بەرگی زەرفەکان" (A4 Portrait, 1 cover per exam subject/stage group + day dividers)
     */
    public function exportEnvelopeCoversDocx(ExamSchedule $schedule, array $pages): string
    {
        if (empty($pages)) {
            $body = $this->pXml('هیچ خشتەیەکی تاقیکردنەوە پاشەکەوت نەکراوە بۆ دروستکردنی بەرگی زەرفەکان.', ['size' => 14, 'line' => 320]);
            return $this->buildDocx($body, self::A4_W, self::A4_H, false, self::MARGIN);
        }

        $margin = 440;
        $contentW = self::A4_W - (2 * $margin);
        $frameH = self::A4_H - (2 * $margin) - 260;
        $yearText = $this->extractAcademicYearText((string) $schedule->title);
        $yearDisplay = $yearText !== '' ? $yearText : '( ٢٠٢٦ – ٢٠٢٧ )';

        $body = '';
        foreach ($pages as $pIdx => $page) {
            if ($pIdx > 0) {
                $body .= '<w:p><w:pPr><w:pageBreakBefore/><w:bidi/><w:spacing w:before="0" w:after="0" w:line="20" w:lineRule="exact"/></w:pPr></w:p>';
            }

            $inner = $this->pXml('تاقیکردنەوەی تیۆری', [
                'size' => 24.0,
                'line' => 540,
                'color' => '1E3A5F',
                'spaceBefore' => 80,
                'spaceAfter' => 30,
            ]);
            $inner .= $this->pXml('نیوەی وەرزی یەکەم', [
                'size' => 20.0,
                'line' => 450,
                'color' => '334155',
                'spaceAfter' => 180,
                'borderBottom' => '94A3B8',
                'borderBottomSz' => 8,
            ]);

            if (($page['type'] ?? 'record') === 'day') {
                $dayTitle = trim((string) ($page['date'] ?? '')) . "\n" . trim((string) ($page['day_name'] ?? ''));
                $inner .= $this->multiLineP($dayTitle, [
                    'size' => 26.0,
                    'line' => 620,
                    'color' => '0F172A',
                    'spaceBefore' => 420,
                    'spaceAfter' => 260,
                ]);
                if (!empty($page['archive'])) {
                    $inner .= $this->pXml('ئەرشیف', [
                        'size' => 38.0,
                        'line' => 860,
                        'color' => '1E3A5F',
                        'spaceBefore' => 240,
                        'spaceAfter' => 320,
                    ]);
                } else {
                    $inner .= $this->spacerP(900);
                }
            } else {
                $fieldRows = [
                    ['بەروار:', (string) ($page['date'] ?? '')],
                    ['ڕۆژ:', (string) ($page['day_name'] ?? '')],
                    ['بابەت:', (string) ($page['subject'] ?? '')],
                    ['قۆناغ:', (string) ($page['stage'] ?? '')],
                    ['کات:', (string) ($page['time'] ?? '')],
                    ['ژمارە:', '( ' . (string) ($page['count'] ?? 0) . ' )'],
                ];

                $labelW = (int) round($contentW * 0.22);
                $valW = $contentW - $labelW - 240;
                $rowsXml = '';
                foreach ($fieldRows as [$lbl, $val]) {
                    $cLbl = $this->cellXml(
                        $this->pXml($lbl, ['size' => 19.0, 'line' => 440, 'color' => '1E3A5F', 'align' => 'right']),
                        $labelW,
                        ['fill' => 'F8FAFC', 'padV' => 70, 'padH' => 80, 'valign' => 'center']
                    );
                    $cVal = $this->cellXml(
                        $this->pXml($val, ['size' => 19.0, 'line' => 440, 'color' => '0F172A', 'align' => 'center']),
                        $valW,
                        ['fill' => 'FFFFFF', 'padV' => 70, 'padH' => 100, 'valign' => 'center']
                    );
                    $rowsXml .= $this->trXml([$cLbl, $cVal], 620, false, false);
                }
                $inner .= $this->spacerP(120) . $this->tableXml([$labelW, $valW], $rowsXml, '94A3B8', 'CBD5E1') . $this->spacerP(160);
            }

            $inner .= $this->pXml('ساڵی خوێندنی ' . $yearDisplay, [
                'size' => 18.0,
                'line' => 420,
                'color' => '334155',
                'spaceBefore' => 140,
                'spaceAfter' => 60,
            ]);

            $coverCell = $this->cellXml($inner, $contentW, [
                'fill' => 'FFFFFF',
                'padV' => 140,
                'padH' => 180,
                'valign' => 'center',
            ]);
            $body .= $this->tableXml([$contentW], $this->trXml([$coverCell], $frameH, false, true), '1E3A5F', '1E3A5F');
        }

        return $this->buildDocx($body, self::A4_W, self::A4_H, false, $margin);
    }

    private function buildBookletCoverPageDocx(ExamSchedule $schedule, array $page, array $columnsByGrade, bool $pageBreakBefore): array
    {
        $examRow = $page['exam_row'] ?? null;
        if (!$examRow || empty($examRow['cells'])) {
            return ['xml' => '', 'has_cover' => false];
        }

        $gradeIds = array_map('intval', $page['grade_ids'] ?? []);
        $stageLabels = [];
        $seenLabels = [];
        foreach ($gradeIds as $gId) {
            if (empty($examRow['cells'][(string) $gId]['subjects'])) {
                continue;
            }
            $col = $columnsByGrade[$gId] ?? null;
            $lbl = $this->formatCoverStageLabel($col);
            if ($lbl !== '' && !isset($seenLabels[$lbl])) {
                $seenLabels[$lbl] = true;
                $stageLabels[] = $lbl;
            }
        }

        if (empty($stageLabels)) {
            return ['xml' => '', 'has_cover' => false];
        }

        $timeRaw = trim((string) ($page['time'] ?? ''));
        $timeText = $timeRaw !== '' ? ('کاتژمێر   ' . $timeRaw) : '';
        $yearText = $this->extractAcademicYearText((string) $schedule->title);
        $hasYear = $yearText !== '';

        $margin = 280;
        $contentW = self::A4_W - (2 * $margin);
        $coverFrameH = self::A4_H - (2 * $margin) - 240;

        $xml = '';
        if ($pageBreakBefore) {
            $xml .= '<w:p><w:pPr><w:pageBreakBefore/><w:bidi/><w:spacing w:before="0" w:after="0" w:line="20" w:lineRule="exact"/></w:pPr></w:p>';
        }

        $logoRel = $this->registerLogoRelationship($schedule);
        $logoXml = $this->logoParagraphXml($logoRel, 92, 92, 60, 110);

        $isSecondSlot = ((int) ($page['slot_index'] ?? 0)) % 2 === 1;
        $stageBandFill = $isSecondSlot ? '1E4B7A' : '335224';
        $timeBandFill = $isSecondSlot ? 'D6E2F0' : 'CEE5C1';

        $bandWidth = (int) round($contentW * 0.84);
        $bands = [
            ['text' => (string) $schedule->institute_name, 'fill' => 'D6E2F0', 'color' => '1E3A5F', 'size' => 17.5, 'line' => 400, 'padV' => 95],
            ['text' => 'تاقیکردنەوەی تیۆری نیوەی وەرزی یەکەم', 'fill' => 'DFF0D8', 'color' => '3A6B2A', 'size' => 17.5, 'line' => 400, 'padV' => 95],
        ];
        if ($hasYear) {
            $bands[] = ['text' => $yearText, 'fill' => 'FFF2CC', 'color' => '7A5612', 'size' => 17.5, 'line' => 400, 'padV' => 95];
        }
        $bands[] = ['text' => 'پێدان و وەرگرتنەوەی دەفتەر بە مامۆستای چاودێر', 'fill' => 'E5E7EB', 'color' => '374151', 'size' => 17.0, 'line' => 390, 'padV' => 95];
        $bands[] = ['text' => 'قۆناغی (' . $this->joinKurdishList($stageLabels) . ')', 'fill' => $stageBandFill, 'color' => 'FFFFFF', 'size' => 18.0, 'line' => 410, 'padV' => 105];
        if ($timeText !== '') {
            $bands[] = ['text' => $timeText, 'fill' => $timeBandFill, 'color' => '0F172A', 'size' => 18.0, 'line' => 410, 'padV' => 105];
        }

        $bandRowsXml = '';
        foreach ($bands as $b) {
            $p = $this->pXml($b['text'], [
                'size' => $b['size'],
                'line' => $b['line'],
                'color' => $b['color'],
                'align' => 'center',
            ]);
            $c = $this->cellXml($p, $bandWidth, [
                'fill' => $b['fill'],
                'padV' => $b['padV'],
                'padH' => 150,
                'valign' => 'center',
            ]);
            $bandRowsXml .= $this->trXml([$c], $b['line'] + (2 * $b['padV']) + 30, false, true);
        }

        $bandsTableXml = $this->centeredTableXml([$bandWidth], $bandRowsXml, '94A3B8', 'CBD5E1');
        $frameInnerXml = $logoXml . $bandsTableXml;
        $frameCell = $this->cellXml($frameInnerXml, $contentW, [
            'fill' => 'FFFFFF',
            'padV' => 120,
            'padH' => 180,
            'valign' => 'center',
        ]);
        $xml .= $this->tableXml([$contentW], $this->trXml([$frameCell], $coverFrameH, false, true), '1E3A5F', '1E3A5F');

        return ['xml' => $xml, 'has_cover' => true];
    }

    private function formatCoverStageLabel(?array $col): string
    {
        if (!$col) {
            return '';
        }
        $text = trim((string) (($col['stage_title'] ?? '') . ' ' . ($col['class_name'] ?? '')));
        $rank = 0;
        if (str_contains($text, 'یەکەم') || preg_match('/\b1\b|١/u', $text)) $rank = 1;
        elseif (str_contains($text, 'دووەم') || preg_match('/\b2\b|٢/u', $text)) $rank = 2;
        elseif (str_contains($text, 'سێیەم') || preg_match('/\b3\b|٣/u', $text)) $rank = 3;
        elseif (str_contains($text, 'چوارەم') || preg_match('/\b4\b|٤/u', $text)) $rank = 4;
        elseif (str_contains($text, 'پێنجەم') || preg_match('/\b5\b|٥/u', $text)) $rank = 5;

        $base = $rank > 0 ? $this->coverRankToWord($rank) : $this->normalizeInlineText((string) preg_replace('/^قۆناغی\s+/u', '', $text));
        if ($base === '') {
            return '';
        }

        $dept = $this->normalizeInlineText((string) ($col['department_label'] ?? ''));
        $isMorning = str_contains(mb_strtolower($dept . ' ' . $text), 'بەیانی') || str_contains(mb_strtolower($dept . ' ' . $text), 'morning');
        if ($dept !== '' && !in_array($dept, ['کۆمپیوتەر', 'زانستی کۆمپیوتەر', 'ئاسایشی سایبەری', 'سایبەر', 'زیرەکی دەستکرد', 'ژیری دەستکرد', 'ژمێریاری و کارگێڕی', 'کارگێڕی'], true)) {
            $cleanDept = trim((string) preg_replace('/\s*[-–]\s*(بەیانی|ئێوارە)\s*$/u', '', $dept));
            if ($cleanDept !== '') {
                $base .= ' - ' . $cleanDept;
            }
        }
        if ($isMorning) {
            $base .= ' / بەیانی';
        }
        return $base;
    }

    private function coverRankToWord(int $rank): string
    {
        return match ($rank) {
            1 => 'یەکەم',
            2 => 'دووەم',
            3 => 'سێیەم',
            4 => 'چوارەم',
            5 => 'پێنجەم',
            default => '',
        };
    }

    private function joinKurdishList(array $items): string
    {
        $items = array_values(array_filter($items, fn ($v) => trim((string) $v) !== ''));
        $cnt = count($items);
        if ($cnt === 0) return '';
        if ($cnt === 1) return $items[0];
        if ($cnt === 2) return $items[0] . ' و ' . $items[1];
        $last = array_pop($items);
        return implode('، ', $items) . ' و ' . $last;
    }

    private function extractAcademicYearText(string $title): string
    {
        if (preg_match('/[٠-٩0-9]{4}\s*[-–—]\s*[٠-٩0-9]{4}/u', $title, $m)) {
            return trim($m[0]);
        }
        return '';
    }

    /** @var array<string, array{id: string, path: string, target: string}> */
    private array $pendingDocxMedia = [];
    private int $drawingIdCounter = 1;

    private function registerLogoRelationship(ExamSchedule $schedule): ?array
    {
        $logoPath = public_path('images/logo/images.png');
        if (!is_file($logoPath)) {
            return null;
        }
        $key = 'sched_' . ($schedule->id ?? '0') . '_logo';
        if (!isset($this->pendingDocxMedia[$key])) {
            $relNum = count($this->pendingDocxMedia) + 3;
            $this->pendingDocxMedia[$key] = [
                'id' => 'rId' . $relNum,
                'path' => $logoPath,
                'target' => 'media/logo_cover.png',
            ];
        }
        return $this->pendingDocxMedia[$key];
    }

    private function registerWazaratLogoRelationship(): ?array
    {
        $logoPath = public_path('images/logo/wazarat_logo.jpg');
        if (!is_file($logoPath)) {
            return null;
        }
        $key = 'wazarat_logo';
        if (!isset($this->pendingDocxMedia[$key])) {
            $relNum = count($this->pendingDocxMedia) + 3;
            $this->pendingDocxMedia[$key] = [
                'id' => 'rId' . $relNum,
                'path' => $logoPath,
                'target' => 'media/wazarat_logo.jpg',
            ];
        }
        return $this->pendingDocxMedia[$key];
    }

    private function borderlessTableXml(array $colWidths, string $rowsXml): string
    {
        $totalW = array_sum($colWidths);
        $grid = '<w:tblGrid>';
        foreach ($colWidths as $w) {
            $grid .= '<w:gridCol w:w="' . $w . '"/>';
        }
        $grid .= '</w:tblGrid>';

        $tblPr = '<w:tblPr>'
            . '<w:bidiVisual/>'
            . '<w:tblW w:w="' . $totalW . '" w:type="dxa"/>'
            . '<w:jc w:val="center"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:bottom w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:left w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:right w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:insideH w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:insideV w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '</w:tblBorders>'
            . '<w:tblLayout w:type="fixed"/>'
            . '</w:tblPr>';

        return '<w:tbl>' . $tblPr . $grid . $rowsXml . '</w:tbl>';
    }

    private function logoParagraphXml(?array $media, int $widthMm, int $heightMm, int $spaceBefore = 0, int $spaceAfter = 0): string
    {
        if (!$media) {
            return '';
        }
        $cx = (int) round($widthMm * 36000);
        $cy = (int) round($heightMm * 36000);
        $rId = $media['id'];
        $docPrId = $this->drawingIdCounter++;
        $picName = basename($media['target'] ?? 'logo.png');

        $drawing = '<w:drawing>'
            . '<wp:inline distT="0" distB="0" distL="0" distR="0" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing">'
            . '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/>'
            . '<wp:effectExtent l="0" t="0" r="0" b="0"/>'
            . '<wp:docPr id="' . $docPrId . '" name="Logo ' . $docPrId . '"/>'
            . '<wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect="1" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"/></wp:cNvGraphicFramePr>'
            . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:nvPicPr><pic:cNvPr id="' . $docPrId . '" name="' . $this->esc($picName) . '"/><pic:cNvPicPr/></pic:nvPicPr>'
            . '<pic:blipFill><a:blip r:embed="' . $rId . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            . '</pic:pic>'
            . '</a:graphicData>'
            . '</a:graphic>'
            . '</wp:inline>'
            . '</w:drawing>';

        return '<w:p><w:pPr><w:bidi/><w:spacing w:before="' . $spaceBefore . '" w:after="' . $spaceAfter . '" w:line="240" w:lineRule="auto"/><w:jc w:val="center"/></w:pPr><w:r>' . $drawing . '</w:r></w:p>';
    }

    private function tintHex(string $hex, float $factor): string
    {
        $clean = $this->cleanHex($hex, 'F8FAFC');
        $r = (int) round(hexdec(substr($clean, 0, 2)) + (255 - hexdec(substr($clean, 0, 2))) * $factor);
        $g = (int) round(hexdec(substr($clean, 2, 2)) + (255 - hexdec(substr($clean, 2, 2))) * $factor);
        $b = (int) round(hexdec(substr($clean, 4, 2)) + (255 - hexdec(substr($clean, 4, 2))) * $factor);
        return sprintf('%02X%02X%02X', min(255, max(0, $r)), min(255, max(0, $g)), min(255, max(0, $b)));
    }

    private function darkenHex(string $hex, float $factor): string
    {
        $clean = $this->cleanHex($hex, '1E3A5F');
        $r = (int) round(hexdec(substr($clean, 0, 2)) * (1.0 - $factor));
        $g = (int) round(hexdec(substr($clean, 2, 2)) * (1.0 - $factor));
        $b = (int) round(hexdec(substr($clean, 4, 2)) * (1.0 - $factor));
        return sprintf('%02X%02X%02X', min(255, max(0, $r)), min(255, max(0, $g)), min(255, max(0, $b)));
    }

    // =========================================================================
    // Exact Text-to-Box Sizing Helpers
    // =========================================================================

    private function centeredTableXml(array $colWidths, string $rowsXml, string $outerBorder = '1E3A5F', string $innerBorder = '374151'): string
    {
        return $this->tableXml($colWidths, $rowsXml, $outerBorder, $innerBorder);
    }

    /**
     * Fit text cleanly inside a fixed-width, fixed-height cell without vertical clipping.
     * Prefers 1 line whenever possible; scales down font if needed to fit the exact row height.
     *
     * @return array{0: float, 1: int} [fontPt, exactLineTwips]
     */
    private function fitTextInBox(
        string $text,
        int $cellWidthTwips,
        int $boxHeightTwips,
        float $maxFontPt,
        int $padV,
        int $padH,
        float $minFontPt = 5.5
    ): array {
        $availH = max(130, $boxHeightTwips - (2 * $padV) - 12);
        $fontPt = $maxFontPt;

        if ($text === '') {
            return [$fontPt, min($availH, (int) round($fontPt * 24))];
        }

        // First try to fit on 1 line with slight font reduction (up to -2.0pt) for cleaner rows
        $singleLineFloor = max($minFontPt, round($maxFontPt - 2.0, 1));
        $tryFont = $maxFontPt;
        while ($tryFont >= $singleLineFloor) {
            $lines = $this->estimateWrappedLines($text, $cellWidthTwips, $tryFont, $padH);
            $lineH = (int) round($tryFont * 20.0 * 1.20);
            if ($lines === 1 && $lineH <= $availH) {
                return [$tryFont, min($availH, (int) round($tryFont * 20.0 * 1.24))];
            }
            $tryFont = round($tryFont - 0.5, 1);
        }

        // Otherwise allow wrapping and pick the largest font whose wrapped height fits in $availH
        $fontPt = $maxFontPt;
        while ($fontPt > $minFontPt) {
            $lines = $this->estimateWrappedLines($text, $cellWidthTwips, $fontPt, $padH);
            $lineH = (int) round($fontPt * 20.0 * 1.14);
            if (($lines * $lineH) <= $availH) {
                return [$fontPt, $lineH];
            }
            $fontPt = round($fontPt - 0.5, 1);
        }

        $lines = $this->estimateWrappedLines($text, $cellWidthTwips, $minFontPt, $padH);
        $lineH = max(110, (int) floor($availH / max(1, $lines)));
        return [$minFontPt, min((int) round($minFontPt * 20.0 * 1.22), $lineH)];
    }

    private function normalizeInlineText(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function estimateWrappedLines(string $text, int $cellWidthTwips, float $fontPt, int $padH): int
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return 1;
        }

        $usableW = max(220, $cellWidthTwips - (2 * $padH) - 45);
        $ptTwips = $fontPt * 20.0;
        $spaceW = 0.34 * $ptTwips;
        $totalLines = 0;

        foreach (explode("\n", $trimmed) as $segment) {
            $seg = trim($segment);
            if ($seg === '') {
                $totalLines++;
                continue;
            }

            $words = preg_split('/\s+/u', $seg, -1, PREG_SPLIT_NO_EMPTY) ?: [$seg];
            $linesForSeg = 1;
            $currentW = 0.0;

            foreach ($words as $word) {
                $len = mb_strlen($word, 'UTF-8');
                $latinCount = (int) preg_match_all('/[A-Za-z0-9&+()\/\-._]/u', $word);
                $otherCount = max(0, $len - $latinCount);
                $wordW = (($latinCount * 0.62) + ($otherCount * 0.54)) * $ptTwips * 1.08;

                if ($currentW <= 0.0) {
                    if ($wordW > $usableW) {
                        $linesForSeg += (int) ceil($wordW / $usableW) - 1;
                        $currentW = fmod($wordW, $usableW);
                    } else {
                        $currentW = $wordW;
                    }
                } elseif ($currentW + $spaceW + $wordW <= $usableW) {
                    $currentW += $spaceW + $wordW;
                } else {
                    $linesForSeg++;
                    if ($wordW > $usableW) {
                        $linesForSeg += (int) ceil($wordW / $usableW) - 1;
                        $currentW = fmod($wordW, $usableW);
                    } else {
                        $currentW = $wordW;
                    }
                }
            }

            $totalLines += max(1, $linesForSeg);
        }

        return max(1, $totalLines);
    }

    // =========================================================================
    // OOXML Building Helpers
    // =========================================================================

    private function exactDocHeader(array $lines, bool $pageBreakBefore = false): string
    {
        $xml = '';
        foreach ($lines as $i => $line) {
            $xml .= $this->pXml((string) ($line['text'] ?? ''), [
                'size' => $line['size'] ?? 12,
                'line' => $line['line'] ?? 280,
                'color' => $line['color'] ?? '1E3A5F',
                'align' => 'center',
                'pageBreakBefore' => $pageBreakBefore && $i === 0,
                'spaceAfter' => $line['after'] ?? 20,
                'borderBottom' => $line['borderBottom'] ?? null,
                'borderBottomSz' => !empty($line['borderBottom']) ? 12 : null,
            ]);
        }
        return $xml;
    }

    private function emptyCellP(): string
    {
        return '<w:p><w:pPr><w:bidi/><w:spacing w:before="0" w:after="0" w:line="120" w:lineRule="exact"/><w:jc w:val="center"/></w:pPr></w:p>';
    }

    private function spacerP(int $heightTwips = 60): string
    {
        return '<w:p><w:pPr><w:bidi/><w:spacing w:before="' . $heightTwips . '" w:after="0" w:line="20" w:lineRule="exact"/></w:pPr></w:p>';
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
        $fontPt = (float) ($opts['size'] ?? 10);
        $sizeHalfPt = (int) round($fontPt * 2);
        $color = $this->cleanHex($opts['color'] ?? null, '111827');
        $spaceBefore = (int) ($opts['spaceBefore'] ?? 0);
        $spaceAfter = (int) ($opts['spaceAfter'] ?? 0);
        $lineVal = max(110, (int) ($opts['line'] ?? round($fontPt * 20.0 * 1.24)));

        $jcMap = ['center' => 'center', 'right' => 'right', 'left' => 'left'];
        $jc = $jcMap[$align] ?? 'center';

        $pPr = '<w:pPr>';
        if (!empty($opts['pageBreakBefore'])) {
            $pPr .= '<w:pageBreakBefore/>';
        }
        if (!empty($opts['borderBottom'])) {
            $bColor = $this->cleanHex($opts['borderBottom'], '94A3B8');
            $bSz = (int) ($opts['borderBottomSz'] ?? 4);
            $pPr .= '<w:pBdr><w:bottom w:val="single" w:sz="' . $bSz . '" w:space="2" w:color="' . $bColor . '"/></w:pBdr>';
        }
        $pPr .= '<w:bidi/>';
        $pPr .= '<w:spacing w:before="' . $spaceBefore . '" w:after="' . $spaceAfter . '" w:line="' . $lineVal . '" w:lineRule="exact"/>';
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
        $padV = (int) ($opts['padV'] ?? 16);
        $padH = (int) ($opts['padH'] ?? 28);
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
            $innerXml = $this->emptyCellP();
        } elseif (str_ends_with($innerXml, '</w:tbl>')) {
            // OOXML spec requires every <w:tc> to end with a <w:p> element after a nested <w:tbl>
            $innerXml .= '<w:p><w:pPr><w:bidi/><w:spacing w:before="0" w:after="0" w:line="20" w:lineRule="exact"/></w:pPr></w:p>';
        }

        return '<w:tc>' . $tcPr . $innerXml . '</w:tc>';
    }

    private function trXml(array $cellsXml, ?int $heightTwips = null, bool $isHeader = false, bool $exact = true): string
    {
        $trPr = '<w:trPr><w:cantSplit/>';
        if ($isHeader) {
            $trPr .= '<w:tblHeader/>';
        }
        if ($heightTwips !== null && $heightTwips > 0) {
            $rule = $exact ? 'exact' : 'atLeast';
            $trPr .= '<w:trHeight w:val="' . $heightTwips . '" w:hRule="' . $rule . '"/>';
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
            . '<w:bidiVisual/>'
            . '<w:tblW w:w="' . $totalW . '" w:type="dxa"/>'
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
        $clean = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text);
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function buildDocx(string $bodyXml, int $pageW, int $pageH, bool $landscape, int $margin): string
    {
        if (str_ends_with($bodyXml, '</w:tbl>')) {
            $bodyXml .= '<w:p><w:pPr><w:bidi/><w:spacing w:before="0" w:after="0" w:line="20" w:lineRule="exact"/></w:pPr><w:r><w:rPr><w:sz w:val="2"/><w:szCs w:val="2"/></w:rPr></w:r></w:p>';
        }

        $orientAttr = $landscape ? ' w:orient="landscape"' : '';
        $sectPr = '<w:sectPr>'
            . '<w:pgSz w:w="' . $pageW . '" w:h="' . $pageH . '"' . $orientAttr . '/>'
            . '<w:pgMar w:top="' . $margin . '" w:right="' . $margin . '" w:bottom="' . $margin . '" w:left="' . $margin . '" w:header="140" w:footer="140" w:gutter="0"/>'
            . '<w:bidi/>'
            . '</w:sectPr>';

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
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
            . '<w:pPrDefault><w:pPr><w:bidi/><w:spacing w:before="0" w:after="0" w:line="220" w:lineRule="exact"/></w:pPr></w:pPrDefault>'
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
            . '<Default Extension="png" ContentType="image/png"/>'
            . '<Default Extension="jpg" ContentType="image/jpeg"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '<Override PartName="/word/settings.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/>'
            . '</Types>';

        $rootRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $extraRels = '';
        foreach ($this->pendingDocxMedia as $m) {
            $extraRels .= '<Relationship Id="' . $m['id'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="' . $m['target'] . '"/>';
        }

        $docRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings" Target="settings.xml"/>'
            . $extraRels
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
        foreach ($this->pendingDocxMedia as $m) {
            if (is_file($m['path'])) {
                $zip->addFromString('word/' . $m['target'], (string) file_get_contents($m['path']));
            }
        }
        $this->pendingDocxMedia = [];
        $this->drawingIdCounter = 1;
        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }
}
