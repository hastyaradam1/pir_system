<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class AttendanceReportExport implements FromCollection, WithEvents, WithColumnWidths, WithTitle
{
    private $students;
    private $subject;
    private $class;
    private $totalAttendanceDates;
    private $selectedGroup;
    private $selectedSeason;
    private $scoreInput;

    // Row numbers
    private int $rowTitle1 = 1;
    private int $rowTitle2 = 2;
    private int $rowInfoStart = 4;      // info rows: 4..8 (5 rows)
    private int $rowTableHeader = 10;   // table header row
    private int $rowDataStart = 11;     // first data row

    public function __construct($students, $subject, $class, $totalAttendanceDates, $selectedGroup, $selectedSeason, $scoreInput = 10)
    {
        $this->students = $students;
        $this->subject = $subject;
        $this->class = $class;
        $this->totalAttendanceDates = $totalAttendanceDates;
        $this->selectedGroup = $selectedGroup;
        $this->selectedSeason = $selectedSeason;
        $this->scoreInput = $scoreInput;
    }

    public function collection()
    {
        $rows = collect();

        $seasonName = $this->selectedSeason === 's1' ? 'وەرزی یەکەم' : 'وەرزی دووەم';

        // Row 1-2: Titles
        $rows->push(['پەیمانگەی ڕانیەی ناحکومی', '', '', '', '']);
        $rows->push(['ڕاپۆرتی ئامادەبوونی خوێندکاران', '', '', '', '']);

        // Row 3: Empty
        $rows->push(['', '', '', '', '']);

        // Row 4-8: Info (one line per row, full width via merge in AfterSheet)
        $rows->push(['بابەت: ' . ($this->subject->name ?? ''), '', '', '', '']);
        $rows->push(['قۆناغ: ' . ($this->class->class_name ?? ''), '', '', '', '']);
        $rows->push(['ناوی مامۆستا: ' . ($this->subject->teacher->user->name ?? ''), '', '', '', '']);
        $rows->push(['وەرزی خوێندن: ' . $seasonName . ' | گرووپ: ' . $this->selectedGroup, '', '', '', '']);
        $rows->push(['کۆی ژمارەی جارەکانی وەرگرتنی ئامادەبوونی خوێندکاران: ' . $this->totalAttendanceDates, '', '', '', '']);

        // Row 9: Empty
        $rows->push(['', '', '', '', '']);

        // Row 10: Table header
        $rows->push(['ناوی خوێندکار', 'نەهاتوو', 'ژ.غیاب نەبوون', 'مۆڵەت', 'ژ.ئامادەبوون لەپۆل', 'نمرە']);
        $students = collect($this->students)
        ->sortBy('sort_name', SORT_NATURAL | SORT_FLAG_CASE)
        ->values();

        foreach ($students as $s) {
            $notAbsent = $s['present_count'] ?? 0;
            $score = $this->totalAttendanceDates > 0 ? ceil(($notAbsent / $this->totalAttendanceDates) * $this->scoreInput) : 0;

            $rows->push([
                ($s['name'] ?? '') . ' (' . ($s['group'] ?? '') . ')',
                $s['absent_count'] ?? 0,
                $s['present_count'] ?? 0,
                $s['permission_count'] ?? 0,
                ($s['present_count'] ?? 0) - ($s['permission_count'] ?? 0),
                $score,
            ]);
        }

        // Footer (2 rows)
        $rows->push(['', '', '', '', '']);
        $rows->push(['© ' . date('Y') . ' - پەیمانگەی ڕانیەی ناحکومی', '', '', '', '']);

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();

                // RTL + wrap + center everywhere [web:86][web:96]
                $sheet->setRightToLeft(true);
                $sheet->getStyle("A1:F{$lastRow}")->getAlignment()->setWrapText(true);
                $sheet->getStyle("A1:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A1:F{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                // Merge titles
                $sheet->mergeCells("A{$this->rowTitle1}:F{$this->rowTitle1}");
                $sheet->mergeCells("A{$this->rowTitle2}:F{$this->rowTitle2}");

                // Merge ALL info rows so they can be truly centered
                for ($r = $this->rowInfoStart; $r <= $this->rowInfoStart + 4; $r++) {
                    $sheet->mergeCells("A{$r}:F{$r}");
                }

                // Footer merge
                $footerRow = $lastRow;
                $sheet->mergeCells("A{$footerRow}:F{$footerRow}");

                // Title styles
                $sheet->getStyle("A{$this->rowTitle1}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => '2C3E50']],
                ]);
                $sheet->getStyle("A{$this->rowTitle2}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '000000']],
                ]);
                $sheet->getRowDimension($this->rowTitle1)->setRowHeight(28);
                $sheet->getRowDimension($this->rowTitle2)->setRowHeight(24);

                // Info block style (now covers 5 rows)
                $sheet->getStyle("A{$this->rowInfoStart}:F" . ($this->rowInfoStart + 4))->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F3F6FA'],
                    ],
                ]);

                // Table header style
                $sheet->getStyle("A{$this->rowTableHeader}:F{$this->rowTableHeader}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '2C3E50']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F0F4F8'],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '999999'],
                        ],
                    ],
                ]);
                $sheet->getRowDimension($this->rowTableHeader)->setRowHeight(22);

                // Data end row (exclude last 2 footer rows)
                $dataEndRow = $lastRow - 2;
                if ($dataEndRow < $this->rowDataStart) {
                    $dataEndRow = $this->rowDataStart;
                }

                // Borders for table range
                $sheet->getStyle("A{$this->rowTableHeader}:F{$dataEndRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '999999'],
                        ],
                    ],
                ]);

                // Zebra rows for data
                for ($r = $this->rowDataStart; $r <= $dataEndRow; $r++) {
                    $sheet->getStyle("A{$r}:F{$r}")->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => ($r % 2 === 0) ? 'F9FBFD' : 'FFFFFF'],
                        ],
                        'font' => ['size' => 12],
                    ]);
                    $sheet->getRowDimension($r)->setRowHeight(20);
                }

                // Footer style (top border like Blade footer)
                $sheet->getStyle("A{$footerRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '666666']],
                    'borders' => [
                        'top' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CCCCCC'],
                        ],
                    ],
                ]);

                // Print setup: A4 + fit to width [web:87]
                $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
                $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
                $sheet->getPageSetup()->setFitToWidth(1);
                $sheet->getPageSetup()->setFitToHeight(0);
            }
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 55, // wider for centered info lines + student names
            'B' => 12,
            'C' => 16,
            'D' => 10,
            'E' => 22,
            'F' => 12, // Score column
        ];
    }

    public function title(): string
    {
        return 'Attendance - ' . ($this->selectedSeason === 's1' ? 'S1' : 'S2');
    }
}
