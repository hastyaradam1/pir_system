<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class QuizStatisticsExport implements FromCollection, WithStyles, WithEvents, WithColumnWidths, WithTitle
{
    protected $groupedData;
    protected $totalQuizMarks;
    protected $subject;
    protected $grade;
    protected $teacher;
    protected $totalScoreInput;
    protected $seasonFilter;

    public function __construct($groupedData, $totalQuizMarks, $subject, $grade, $teacher, $totalScoreInput = 5, $seasonFilter = 's1')
    {
        $this->groupedData = $groupedData;
        $this->totalQuizMarks = $totalQuizMarks;
        $this->subject = $subject;
        $this->grade = $grade;
        $this->teacher = $teacher;
        $this->totalScoreInput = $totalScoreInput;
        $this->seasonFilter = $seasonFilter;
    }

    public function collection()
    {
        $rows = collect();
        
        // Header - Institute Name
        $rows->push(['پەیمانگەی کۆمپیوتەری ڕانیەی ناحکومی', '', '', '', '', '']);
        $rows->push(['هەڵسەنگاندنی کویزەکانی قوتابیان', '', '', '', '', '']);
        $rows->push(['', '', '', '', '', '']); // Empty row
        
        // Info Section
        $rows->push(['مامۆستا:', $this->teacher->user->name ?? '', '', 'پۆل:', $this->grade->class_name ?? '', '']);
        $rows->push(['بابەت:', $this->subject->name ?? '', '', 'بەروار:', date('Y-m-d'), '']);
        
        // Season info
        $seasonName = $this->seasonFilter === 's1' ? 'وەرزی یەکەم' : 'وەرزی دووەم';
        $rows->push(['وەرز:', $seasonName, '', '', '', '']);
        $rows->push(['', '', '', '', '', '']);
        
        // Total Quiz Marks Section
        if ($this->seasonFilter === 's1') {
            $rows->push(['کۆی نمرەکانی کویزەکان - وەرزی یەکەم', '', '', '', '', '']);
            $rows->push(['کۆی گشتی:', ($this->totalQuizMarks['season1'] ?? 0) . ' نمرە', '', '', '', '']);
        } else {
            $rows->push(['کۆی نمرەکانی کویزەکان - وەرزی دووەم', '', '', '', '', '']);
            $rows->push(['کۆی گشتی:', ($this->totalQuizMarks['season2'] ?? 0) . ' نمرە', '', '', '', '']);
        }
        $rows->push(['نمرەی کۆتایی:', $this->totalScoreInput ?? 0, '', '', '', '']);
        $rows->push(['', '', '', '', '', '']); // Empty row
        
        // Loop through each group
        foreach ($this->groupedData as $groupName => $groupData) {
            // Group Header
            $rows->push(['گرووپ ' . ($groupName ?? 'N/A'), '', '', '', '', '']);
            $rows->push(['ژمارەی قوتابیان: ' . ($groupData['student_count'] ?? 0), '', '', '', '', '']);
            $rows->push(['', '', '', '', '', '']); // Empty row
            
            // Season 1 or Season 2 based on filter
            if ($this->seasonFilter === 's1') {
                $rows->push(['وەرزی یەکەم', '', '', '', '', '']);
                $rows->push([
                    'ژمارە',
                    'ناوی قوتابی',
                    'ژ.کویز',
                    'نمرەی بەدەستهاتوو',
                    'ڕێژە %',
                    'نمرەی کۆتایی'
                ]);
                
                foreach ($groupData['students'] as $index => $studentStat) {
                    $percentage = $studentStat['season1']['percentage_of_total_quiz_marks'] ?? 0;
                    $finalScore = ($percentage / 100) * $this->totalScoreInput;
                    
                    $rows->push([
                        $index + 1,
                        $studentStat['student']->name ?? 'N/A',
                        $studentStat['season1']['count'] ?? 0,
                        $studentStat['season1']['total_marks'] ?? 0,
                        number_format($percentage, 2) . '%',
                        $finalScore > 0 ? number_format($finalScore, 2) : '0.00'
                    ]);
                }
            } else {
                $rows->push(['وەرزی دووەم', '', '', '', '', '']);
                $rows->push([
                    'ژمارە',
                    'ناوی قوتابی',
                    'ژ.کویز',
                    'نمرەی بەدەستهاتوو',
                    'ڕێژە %',
                    'نمرەی کۆتایی'
                ]);
                
                foreach ($groupData['students'] as $index => $studentStat) {
                    $percentage = $studentStat['season2']['percentage_of_total_quiz_marks'] ?? 0;
                    $finalScore = ($percentage / 100) * $this->totalScoreInput;
                    
                    $rows->push([
                        $index + 1,
                        $studentStat['student']->name ?? 'N/A',
                        $studentStat['season2']['count'] ?? 0,
                        $studentStat['season2']['total_marks'] ?? 0,
                        number_format($percentage, 2) . '%',
                        $finalScore > 0 ? number_format($finalScore, 2) : '0.00'
                    ]);
                }
            }
            
            $rows->push(['', '', '', '', '', '']); // Empty row
            $rows->push(['', '', '', '', '', '']); // Extra spacing between groups
        }
        
        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Title (Row 1-2)
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 18,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4A5568']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ],
            2 => [
                'font' => [
                    'bold' => true,
                    'size' => 14,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '2D3748']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ],
            // Info rows (4-6)
            4 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0']
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ],
            5 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0']
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ],
            6 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0']
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ],
            // Total section (8-10)
            8 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F59E0B']
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ],
            9 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FDE68A']
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ],
            10 => [
                'font' => ['bold' => true, 'size' => 11],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FDE68A']
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                
                // Set RTL (Right to Left)
                $sheet->setRightToLeft(true);
                
                // Set default font
                $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial');
                $sheet->getParent()->getDefaultStyle()->getFont()->setSize(11);
                
                // Merge cells for title
                $sheet->mergeCells('A1:F1');
                $sheet->mergeCells('A2:F2');
                $sheet->mergeCells('A8:F8');
                
                // Set row heights
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getRowDimension(2)->setRowHeight(25);
                
                // **CENTER ALIGN ALL CELLS**
                $sheet->getStyle('A1:F' . $lastRow)->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'readOrder' => Alignment::READORDER_RTL
                    ]
                ]);
                
                // Determine season color
                $seasonColor = $this->seasonFilter === 's1' ? '3B82F6' : '10B981';
                $seasonHeaderColor = $this->seasonFilter === 's1' ? '60A5FA' : '34D399';
                
                // Find and style all header rows
                for ($row = 1; $row <= $lastRow; $row++) {
                    $cellValue = $sheet->getCell('A' . $row)->getValue();
                    
                    // Group headers
                    if (strpos($cellValue, 'گرووپ') === 0) {
                        $sheet->mergeCells('A' . $row . ':F' . $row);
                        $sheet->getStyle('A' . $row)->applyFromArray([
                            'font' => [
                                'bold' => true,
                                'size' => 14,
                                'color' => ['rgb' => 'FFFFFF']
                            ],
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => '7C3AED']
                            ],
                            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
                        ]);
                    }
                    
                    // Student count row
                    if (strpos($cellValue, 'ژمارەی قوتابیان') === 0) {
                        $sheet->mergeCells('A' . $row . ':F' . $row);
                        $sheet->getStyle('A' . $row)->applyFromArray([
                            'font' => ['bold' => true, 'size' => 11],
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'DDD6FE']
                            ],
                            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
                        ]);
                    }
                    
                    // Season headers
                    if (strpos($cellValue, 'وەرزی یەکەم') !== false || strpos($cellValue, 'وەرزی دووەم') !== false) {
                        $sheet->mergeCells('A' . $row . ':F' . $row);
                        $sheet->getStyle('A' . $row)->applyFromArray([
                            'font' => [
                                'bold' => true,
                                'size' => 13,
                                'color' => ['rgb' => 'FFFFFF']
                            ],
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => $seasonColor]
                            ],
                            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
                        ]);
                        
                        // Style the table headers (next row)
                        $sheet->getStyle('A' . ($row + 1) . ':F' . ($row + 1))->applyFromArray([
                            'font' => [
                                'bold' => true,
                                'color' => ['rgb' => 'FFFFFF']
                            ],
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => $seasonHeaderColor]
                            ],
                            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                            'borders' => [
                                'allBorders' => [
                                    'borderStyle' => Border::BORDER_THIN,
                                    'color' => ['rgb' => '000000']
                                ]
                            ]
                        ]);
                    }
                    
                    // Apply zebra striping to data rows
                    if (is_numeric($cellValue) && $cellValue >= 0) {
                        $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray([
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => ($row % 2 == 0) ? 'F9FAFB' : 'FFFFFF']
                            ],
                            'borders' => [
                                'allBorders' => [
                                    'borderStyle' => Border::BORDER_THIN,
                                    'color' => ['rgb' => 'E5E7EB']
                                ]
                            ],
                            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
                        ]);
                    }
                }
                
                // Add borders to entire sheet
                $sheet->getStyle('A1:F' . $lastRow)->applyFromArray([
                    'borders' => [
                        'outline' => [
                            'borderStyle' => Border::BORDER_MEDIUM,
                            'color' => ['rgb' => '000000']
                        ]
                    ]
                ]);
            }
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,   // Number
            'B' => 30,  // Student Name
            'C' => 15,  // Quiz Count
            'D' => 20,  // Marks Obtained
            'E' => 15,  // Percentage
            'F' => 18,  // Final Score
        ];
    }

    public function title(): string
    {
        $seasonName = $this->seasonFilter === 's1' ? 'Season 1' : 'Season 2';
        return 'Quiz Stats - ' . $seasonName;
    }
}
