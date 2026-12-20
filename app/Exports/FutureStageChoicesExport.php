<?php

namespace App\Exports;

use App\Models\FutureStageChoice;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FutureStageChoicesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithEvents, WithStyles
{
    private int $rowNumber = 0;

    public function __construct(private readonly string $educationYear)
    {
    }

    public function collection()
    {
        return FutureStageChoice::query()
            ->with(['student.class'])
            ->where('education_year', $this->educationYear)
            ->whereHas('student', fn ($query) => $query->where('class_id', 3))
            ->latest()
            ->get();
    }

    public function headings(): array
    {
        return [
            '#',
            'ناوی خوێندکار',
            'ژمارە',
            'گرووپ',
            'قۆناغ',
            'ساڵی خوێندن',
            'هەڵبژاردنی یەکەم',
            'هەڵبژاردنی دووەم',
            'هەڵبژاردنی سێیەم',
            'بەرواری پاشەکەوت',
        ];
    }

    public function map($choice): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $choice->student?->name ?? '-',
            $choice->student?->serial_number ?? '-',
            $choice->student?->group ?? '-',
            $choice->student?->class?->class_name ?? '-',
            $choice->education_year,
            $choice->choiceLabel(1),
            $choice->choiceLabel(2),
            $choice->choiceLabel(3),
            $choice->updated_at?->format('Y-m-d H:i') ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => 'FFFFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF1D4ED8'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();

                $sheet->setRightToLeft(true);
                $sheet->freezePane('A2');
                $sheet->getRowDimension(1)->setRowHeight(25);

                $sheet->getStyle('A1:' . $highestColumn . $highestRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);

                $sheet->getStyle('A1:' . $highestColumn . $highestRow)
                    ->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['argb' => 'FF000000'],
                            ],
                        ],
                    ]);
            },
        ];
    }
}
