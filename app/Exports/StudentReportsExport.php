<?php

namespace App\Exports;

use App\Models\StudentReport;
use App\Models\Scopes\DepartmentScope;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Color;

class StudentReportsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithEvents, WithStyles
{
    protected $filters;

    public function __construct(array $filters)
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $query = StudentReport::withoutGlobalScope(DepartmentScope::class)
            ->with('student', 'class')
            ->whereHas('student');

        if (!empty($this->filters['student_name'])) {
            $query->whereHas('student', fn ($q) => $q->where('name', 'like', '%' . $this->filters['student_name'] . '%'));
        }

        if (!empty($this->filters['class_id']) && $this->filters['class_id'] != 10) {
            $query->where('class_id', $this->filters['class_id']);
        }

        if (!empty($this->filters['subject_id'])) {
            $subject = \App\Models\Subject::find($this->filters['subject_id']);
            if ($subject && $subject->grades->isNotEmpty()) {
                $query->where('class_id', $subject->grades->first()->id)
                    ->where('subjects', 'like', '%' . $subject->name . '%');
            }
        }

        if (!empty($this->filters['warning'])) {
            $level = intval($this->filters['warning']);
            if ($level === 1) $query->where('warning_level', 1);
            if ($level === 2) $query->where('warning_level', 2);
            if ($level === 3) $query->where('warning_level', '>=', 3);
        }

        if (!empty($this->filters['min_absent_days'])) {
            $query->where('absent_days', '>=', $this->filters['min_absent_days']);
        }

        if (!empty($this->filters['education_year'])) {
            $year = $this->filters['education_year'];
            [$startYear, $endYear] = explode('-', $year);
            $startDate = \Carbon\Carbon::createFromDate($startYear, 8, 1)->startOfDay();
            $endDate = \Carbon\Carbon::createFromDate($endYear, 7, 31)->endOfDay();
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }

        return $query->orderBy('absent_count', 'desc')
        ->orderBy('absent_hours', 'desc')
        ->orderBy('absent_days', 'desc');
    }

    public function headings(): array
    {
        return [
            '#',
            'ناوی خوێندکار',
            'قۆناغ',
            'گرووپ',
            'جۆری ئاگاداری'
        ];
    }

    public function map($report): array
    {
        static $index = 0;
        $index++;

        // Determine warning text
        $warningText = '';
        if ($report->warning_level == 1) {
            $warningText = '⚠️ ئاگاداری یەکەم';
        } elseif ($report->warning_level == 2) {
            $warningText = '⚠️ ئاگاداری دووەم';
        } elseif ($report->warning_level == 3) {
            $warningText = '⚠️ ئاگاداری سێیەم';
        } else {
            $warningText = '✔ ئاگاداری نییە';
        }

        return [
            $index,
            $report->student->name ?? 'N/A',
            $report->class->class_name ?? 'N/A',
            $report->student->group ?? 'N/A',
            $warningText
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 13,
                    'color' => ['argb' => 'FFFFFFFF'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF4B5563'], // Gray-600
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                
                // Set RTL direction
                $sheet->setRightToLeft(true);
                
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();
                
                // Apply borders to all cells
                $styleArray = [
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'],
                        ],
                    ],
                ];
                $sheet->getStyle('A1:' . $highestColumn . $highestRow)->applyFromArray($styleArray);
                
                // Center align all cells
                $sheet->getStyle('A1:' . $highestColumn . $highestRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                
                // Apply alternating row colors and conditional warning colors
                for ($row = 2; $row <= $highestRow; $row++) {
                    // Zebra striping
                    if ($row % 2 == 0) {
                        $sheet->getStyle('A' . $row . ':' . $highestColumn . $row)
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setARGB('FFF9FAFB'); // Light gray
                    }
                    
                    // Color code warning level cell (column H)
                    $warningCell = $sheet->getCell('H' . $row);
                    $warningValue = $warningCell->getValue();
                    
                    if (strpos($warningValue, 'یەکەم') !== false) {
                        // First warning - Blue
                        $sheet->getStyle('H' . $row)
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setARGB('FF3B82F6');
                        $sheet->getStyle('H' . $row)->getFont()->getColor()->setARGB('FFFFFFFF');
                    } elseif (strpos($warningValue, 'دووەم') !== false) {
                        // Second warning - Yellow
                        $sheet->getStyle('H' . $row)
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setARGB('FFFBBF24');
                        $sheet->getStyle('H' . $row)->getFont()->getColor()->setARGB('FF000000');
                    } elseif (strpos($warningValue, 'سێیەم') !== false) {
                        // Third warning - Red
                        $sheet->getStyle('H' . $row)
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setARGB('FFEF4444');
                        $sheet->getStyle('H' . $row)->getFont()->getColor()->setARGB('FFFFFFFF');
                    } elseif (strpos($warningValue, 'نییە') !== false) {
                        // No warning - Green
                        $sheet->getStyle('H' . $row)
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setARGB('FF10B981');
                        $sheet->getStyle('H' . $row)->getFont()->getColor()->setARGB('FFFFFFFF');
                    }
                    
                    // Make absent count red
                    $sheet->getStyle('E' . $row . ':G' . $row)
                        ->getFont()
                        ->getColor()
                        ->setARGB('FFDC2626');
                    $sheet->getStyle('E' . $row . ':G' . $row)->getFont()->setBold(true);
                }
                
                // Set row heights
                $sheet->getRowDimension(1)->setRowHeight(28);
                for ($row = 2; $row <= $highestRow; $row++) {
                    $sheet->getRowDimension($row)->setRowHeight(22);
                }
                
                // Wrap text
                $sheet->getStyle('A1:' . $highestColumn . $highestRow)
                    ->getAlignment()
                    ->setWrapText(true);
                
                // Freeze header row
                $sheet->freezePane('A2');
            },
        ];
    }
}
