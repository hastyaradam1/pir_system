<?php

namespace App\Exports;

use App\Models\Mark;
use App\Models\Student;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class MarksExport implements FromQuery, WithHeadings, WithMapping, WithEvents, WithStyles
{
    protected $filters;

    public function __construct(array $filters)
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $today = Carbon::today();
        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1);
            $endDate = Carbon::create($today->year + 1, 7, 30);
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1);
            $endDate = Carbon::create($today->year, 7, 30);
        }
        $educationYear = $startDate->format('Y') . '-' . $endDate->format('Y');
        
        $query = Mark::with(['student.class', 'subject', 'teacher.user', 'grade'])
            ->when(!empty($this->filters['subject_id']), function ($q) {
                $q->where('subject_id', $this->filters['subject_id']);
            })
            ->when(!empty($this->filters['teacher_id']), function ($q) {
                $q->where('teacher_id', $this->filters['teacher_id']);
            })
            ->when(!empty($this->filters['group']), function ($q) {
                $q->whereHas('student', function ($sub) {
                    $sub->where('group', $this->filters['group']);
                });
            })
            ->when(!empty($this->filters['search']), function ($q) {
                $q->whereHas('student', function ($sub) {
                    $sub->where('name', 'like', $this->filters['search'] . '%');
                });
            })
            ->where('education_year', $educationYear)
            ->orderBy(
                Student::select('group')
                    ->whereColumn('students.id', 'marks.student_id')
                    ->limit(1)
            )
            ->orderBy(
                Student::select('sort_name')
                    ->whereColumn('students.id', 'marks.student_id')
                    ->limit(1)
            );

        return $query;
    }

    public function headings(): array
    {
        return [
            '#',
            'ناوی خوێندکار',
            'پۆل',
            'گرووپ',
            'ڕۆژانە (1)',
            'پراکتیکی (1)',
            'تیۆری (1)',
            'کۆی (1)',
            'ڕۆژانە (2)',
            'پراکتیکی (2)',
            'تیۆری (2)',
            'کۆی (2)',
            'تێکڕای وەرزەکان',
            'تێبینی خوێندکار',
        ];
    }

    public function map($mark): array
    {
        static $index = 0;
        $index++;
        return [
            $index,
            $mark->student->name ?? '-',
            $mark->student->class->class_name ?? '-',
            $mark->student->group ?? '',
            $mark->rozhana_s1 ?? 0,
            $mark->practically_s1 ?? 0,
            $mark->theory_s1 ?? 0,
            $mark->season1 ?? 0,
            $mark->rozhana_s2 ?? 0,
            $mark->practically_s2 ?? 0,
            $mark->theory_s2 ?? 0,
            $mark->season2 ?? 0,
            $mark->total_season ?? 0,
            $mark->student_notes ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 10,
                    'color' => ['argb' => 'FFFFFFFF'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF4472C4'],
                ],
            ],
        ];
    }

   public function registerEvents(): array
{
    return [
        AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $sheet->setRightToLeft(true);
            $highestRow = $sheet->getHighestRow();
            $highestColumn = $sheet->getHighestColumn();

            // Set all columns width to 8
            foreach (range('A', $highestColumn) as $column) {
                $sheet->getColumnDimension($column)->setWidth(8);
            }

            // Calculate proper width for column B (student names) without excessive padding
            $maxLength = 0;
            for ($row = 1; $row <= $highestRow; $row++) {
                $cellValue = $sheet->getCell('B' . $row)->getValue();
                $length = mb_strlen($cellValue);
                if ($length > $maxLength) {
                    $maxLength = $length;
                }
            }
            // Set width with minimal padding (adjust multiplier as needed)
            $sheet->getColumnDimension('B')->setWidth($maxLength * 1.2 + 2);

            $styleArray = [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['argb' => 'FF000000'],
                    ],
                ],
            ];

            $sheet->getStyle('A1:' . $highestColumn . $highestRow)->applyFromArray($styleArray);
            $sheet->getStyle('A1:' . $highestColumn . $highestRow)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            // Apply blue background to columns H and L (کۆی (1) and کۆی (2))
            $sheet->getStyle('H2:H' . $highestRow)
                ->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setARGB('FFB5D0FF');

            $sheet->getStyle('L2:L' . $highestRow)
                ->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setARGB('FFB5D0FF');

            for ($row = 2; $row <= $highestRow; $row++) {
                if ($row % 2 == 0) {
                    $sheet->getStyle('A' . $row . ':G' . $row)
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB('FFF2F2F2');
                    
                    $sheet->getStyle('I' . $row . ':K' . $row)
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB('FFF2F2F2');
                    
                    $sheet->getStyle('M' . $row . ':' . $highestColumn . $row)
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB('FFF2F2F2');
                }
            }

            $sheet->getRowDimension(1)->setRowHeight(25);
            for ($row = 2; $row <= $highestRow; $row++) {
                $sheet->getRowDimension($row)->setRowHeight(20);
            }

            $sheet->getStyle('A1:' . $highestColumn . $highestRow)
                ->getAlignment()
                ->setWrapText(true);

            $sheet->freezePane('A2');
        },
    ];
}


}
