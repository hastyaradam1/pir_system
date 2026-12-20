<?php

namespace App\Exports;

use App\Models\Mark;
use App\Models\Scopes\DepartmentScope;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class AdminMarksExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths
{
    protected $subjectId;
    protected $filters;
    protected $rowNumber = 0;

    public function __construct($subjectId, $filters = [])
    {
        $this->subjectId = $subjectId;
        $this->filters = $filters;
    }

  public function collection()
{
    $query = Mark::withoutGlobalScope(DepartmentScope::class)
        ->select('marks.*')
        ->join('students', 'marks.student_id', '=', 'students.id')
        ->with(['student.class', 'subject', 'teacher.user'])
        ->where('marks.subject_id', $this->subjectId);

    // Apply filters
    if (!empty($this->filters['class_id'])) {
        $query->where('marks.class_id', $this->filters['class_id']);
    }

    if (!empty($this->filters['education_year'])) {
        $query->where('marks.education_year', $this->filters['education_year']);
    }

    if (!empty($this->filters['group'])) {
        $query->where('students.group', $this->filters['group']);
    }

    return $query->orderBy('marks.class_id')
        ->orderBy('students.group')
        ->orderBy('students.sort_name')
        ->get();
}


    public function headings(): array
    {
        return [
            '#',
            'ناوی قوتابی',
            'پۆل',
            'گرووپ',
            'ساڵی خوێندن',
            // Season 1
            'ڕۆژانە و١',
            'پراکتیکی و١',
            'تیۆری و١',
            'چالاکی و١',
            'کۆی و١',
            // Season 2
            'ڕۆژانە و٢',
            'پراکتیکی و٢',
            'تیۆری و٢',
            'چالاکی و٢',
            'کۆی و٢',
            // Total
            'تێکڕای (40)',
            'نمرەی سەری ساڵ',
            'نمرەی کۆتایی ساڵ',
            'بڕیاری کۆتایی ساڵ',
            'کۆی خولی ١',
            'یەکە',
            'یەکە × نمرە',
            // Retry
            'بۆردی خولی ٢',
            'بڕیاری خولی ٢',
            'کۆی خولی ٢',
            'یەکە × خولی ٢',
            // Final
            'نمرەی کۆتایی',
        ];
    }

    public function map($mark): array
    {
        $this->rowNumber++;
        
        return [
            $this->rowNumber,
            $mark->student->name ?? '',
            $mark->student->class->class_name ?? '',
            $mark->student->group ?? '',
            $mark->education_year ?? '',
            // Season 1
            $mark->rozhana_s1 ?? 0,
            $mark->practically_s1 ?? 0,
            $mark->theory_s1 ?? 0,
            $mark->chalaky_s1 ?? 0,
            $mark->season1 ?? 0,
            // Season 2
            $mark->rozhana_s2 ?? 0,
            $mark->practically_s2 ?? 0,
            $mark->theory_s2 ?? 0,
            $mark->chalaky_s2 ?? 0,
            $mark->season2 ?? 0,
            // Total
            $mark->total_season ?? 0,
            $mark->n_sary_sal ?? '',
            $mark->n_kotay_sal ?? '',
            $mark->n_bryar_sarysal ?? '',
            ($mark->n_kotay_sal ?? 0) + ($mark->n_bryar_sarysal ?? 0), // sum_kotay_sal
            $mark->sub_unit ?? '',
            $mark->cal_units ?? '',
            // Retry
            $mark->nmray_xwly_2 ?? '',
            $mark->n_bryar_xwly_2 ?? '',
            ($mark->nmray_xwly_2 ?? 0) + ($mark->n_bryar_xwly_2 ?? 0), // sum_xwly_2
            $mark->cal_units_xwly_2 ?? '',
            // Final
            $mark->final_mark ?? '',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Header styling with text wrap (changed to AA)
        $sheet->getStyle('A1:AA1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F2937'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);

        // Set row height for header
        $sheet->getRowDimension(1)->setRowHeight(35);

        // Freeze first row
        $sheet->freezePane('A2');

        // Right-to-left direction
        $sheet->setRightToLeft(true);

        // Center align all data (changed to AA)
        $sheet->getStyle('A2:AA' . ($this->rowNumber + 1))
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        // Add borders to all cells (changed to AA)
        $sheet->getStyle('A1:AA' . ($this->rowNumber + 1))
            ->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ]);

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 4,   // #
            'B' => 22,  // Name
            'C' => 10,   // Class
            'D' => 6,   // Group
            'E' => 10,  // Year
            'F' => 8,   // rozhana_s1
            'G' => 8,   // practically_s1
            'H' => 8,   // theory_s1
            'I' => 8,   // chalaky_s1
            'J' => 8,   // season1
            'K' => 8,   // rozhana_s2
            'L' => 8,   // practically_s2
            'M' => 8,   // theory_s2
            'N' => 8,   // chalaky_s2
            'O' => 8,   // season2
            'P' => 10,  // total_season
            'Q' => 10,  // n_sary_sal
            'R' => 10,  // n_kotay_sal
            'S' => 8,  // n_bryar_sarysal
            'T' => 8,   // sum_kotay_sal
            'U' => 8,   // sub_unit
            'V' => 8,   // cal_units
            'W' => 10,  // nmray_xwly_2
            'X' => 8,  // n_bryar_xwly_2
            'Y' => 8,   // sum_xwly_2
            'Z' => 8,   // cal_units_xwly_2
            'AA' => 10,  // final_mark
        ];
    }
}
