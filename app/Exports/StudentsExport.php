<?php

namespace App\Exports;

use App\Models\Student;
use App\Models\Department;
use App\Models\Grade;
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

class StudentsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithEvents, WithStyles
{
    protected $filters;

    public function __construct(array $filters)
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $query = Student::with('class', 'user', 'department')
            ->filter($this->filters);

        if (!empty($this->filters['department_id'])) {
            $query->where('department_id', $this->filters['department_id']);
        } elseif (!empty($this->filters['department'])) {
            $query->where('department_id', $this->filters['department']);
        }

        return $query
            ->orderBy('class_id')
            ->orderBy('group')
            ->orderBy('sort_name');
    }

    public function fileName(): string
    {
        $parts = ['students'];

        $departmentId = $this->filters['department_id']
            ?? $this->filters['department']
            ?? session('selected_department_id');

        $departmentName = null;
        if ($departmentId) {
            $departmentName = Department::find($departmentId)?->name;
        }

        if (!$departmentName) {
            $departmentName = Student::with('department')
                ->filter($this->filters)
                ->first()?->department?->name;
        }

        if ($departmentName) {
            $parts[] = $departmentName;
        }

        if (!empty($this->filters['class'])) {
            $className = Grade::find($this->filters['class'])?->class_name;
            if ($className) {
                $parts[] = $className;
            }
        }

        if (!empty($this->filters['group'])) {
            $parts[] = 'group_' . $this->filters['group'];
        }

        return implode('_', $parts) . '.xlsx';
    }

   public function headings(): array
{
    return [
        '#',
        'ناو',           // Name
        'قۆناغ',        // Class Name
        'گرووپ',        // Group
    ];
}

public function map($student): array
{
    static $index = 0;
    $index++;
    
    return [
        $index,
        $student->name,
        $student->class->class_name ?? '-',
        $student->group,
    ];
}


    /**
     * Apply styles to the worksheet
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Style the first row (header) as bold with larger font
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['argb' => 'FFFFFFFF'], // White text
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF4472C4'], // Blue background
                ],
            ],
        ];
    }

    /**
     * Register events for advanced styling
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                
                // Set sheet direction to RTL (Right to Left)
                $sheet->setRightToLeft(true);
                
                // Get the highest row number
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();
                
                // Apply borders to all cells with data
                $styleArray = [
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'], // Black borders
                        ],
                    ],
                ];
                $sheet->getStyle('A1:' . $highestColumn . $highestRow)->applyFromArray($styleArray);
                
                // Center align all cells
                $sheet->getStyle('A1:' . $highestColumn . $highestRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                
                // Add alternating row colors (zebra striping) for data rows
                for ($row = 2; $row <= $highestRow; $row++) {
                    if ($row % 2 == 0) {
                        // Even rows - light gray background
                        $sheet->getStyle('A' . $row . ':' . $highestColumn . $row)
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setARGB('FFF2F2F2');
                    }
                }
                
                // Set row height for header
                $sheet->getRowDimension(1)->setRowHeight(25);
                
                // Set minimum row height for data rows
                for ($row = 2; $row <= $highestRow; $row++) {
                    $sheet->getRowDimension($row)->setRowHeight(20);
                }
                
                // Wrap text for all cells
                $sheet->getStyle('A1:' . $highestColumn . $highestRow)
                    ->getAlignment()
                    ->setWrapText(true);
                
                // Freeze the header row
                $sheet->freezePane('A2');
            },
        ];
    }
}