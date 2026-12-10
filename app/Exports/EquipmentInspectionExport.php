<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Carbon\Carbon;

class EquipmentInspectionExport implements FromArray, WithTitle, WithColumnWidths, WithStyles, WithEvents, WithDrawings
{
    protected $session;
    protected $items;

    public function __construct($session, $items)
    {
        $this->session = $session;
        $this->items = $items;
    }

    public function title(): string
    {
        return substr($this->session->doc_id, 0, 31);
    }

    public function drawings()
    {
        $logoPath = public_path('img/logo_nmuc_2.png');

        if (!file_exists($logoPath)) {
            return [];
        }

        $drawing = new Drawing();
        $drawing->setName('NMUC Logo');
        $drawing->setDescription('Netherlands Maritime University College');
        $drawing->setPath($logoPath);
        $drawing->setHeight(95);

        if ($this->session->type === 'SERVER ROOM') {

            $drawing->setCoordinates('D1');
            $drawing->setOffsetX(210);
            $drawing->setOffsetY(2);
        } else {
            $drawing->setCoordinates('I1');
            $drawing->setOffsetX(65);
            $drawing->setOffsetY(2);
        }

        return [$drawing];
    }

    public function columnWidths(): array
    {
        if ($this->session->type === 'SERVER ROOM') {
            return [
                'A' => 16, 
                'B' => 52,
                'C' => 20, 
                'D' => 45, 
            ];
        }

        return [
            'A' => 15, 
            'B' => 32, 
            'C' => 22, 
            'D' => 22,
            'E' => 28, 
            'F' => 10,
            'G' => 10, 
            'H' => 16, 
            'I' => 28, 
        ];
    }

    public function array(): array
    {
        $rows = [];
        $timeStr = Carbon::parse($this->session->inspection_time)->format('H:i');
        if (!empty($this->session->end_time)) {
            $timeStr .= ' - ' . Carbon::parse($this->session->end_time)->format('H:i');
        }

        if ($this->session->type === 'SERVER ROOM') {

            $rows[] = ['Doc ID', $this->session->doc_id, 'Inspection Date', Carbon::parse($this->session->inspection_date)->format('d/m/Y')];
            $rows[] = ['Revision', $this->session->revision, 'Time', $timeStr];
            $rows[] = ['Doc Date', Carbon::parse($this->session->doc_date)->format('d/m/Y'), 'Location', $this->session->location];
        } else {
            $rows[] = ['Doc ID', $this->session->doc_id, '', 'Inspection Date', Carbon::parse($this->session->inspection_date)->format('d/m/Y')];
            $rows[] = ['Revision', $this->session->revision, '', 'Time', $timeStr];
            $rows[] = ['Doc Date', Carbon::parse($this->session->doc_date)->format('d/m/Y'), '', 'Location', $this->session->location];
        }

        $rows[] = [''];

        $bannerTitle = ($this->session->type === 'SERVER ROOM' ? 'EQUIPMENT INSPECTION' : 'RENTAL EQUIPMENT INSPECTION') . ' (' . $this->session->type . ')';
        $rows[] = [$bannerTitle];

        $rows[] = [''];

        if ($this->session->type === 'SERVER ROOM') {
            $rows[] = ['NO', 'EQUIPMENT INSPECTION', 'STATUS', 'REMARKS'];

            foreach ($this->items as $i => $item) {
                $rows[] = [
                    $i + 1,
                    $item->item_name,
                    $item->lan_connectivity ? '/' : 'X',
                    $item->condition ?? '-',
                ];
            }
        } else {
            $rows[] = [
                'NO',
                'ITEM NAME',
                'SERIAL NUMBER',
                'LAN CONNECTIVITY',
                'KEYBOARD',
                'MOUSE',
                'CABLE',
                'CONDITION',
                'REMARKS',
            ];

            foreach ($this->items as $i => $item) {
                $rows[] = [
                    $i + 1,
                    $item->item_name,
                    $item->serial_number ?? '-',
                    $item->lan_connectivity ? '/' : 'X',
                    $item->keyboard ? '/' : 'X',
                    $item->mouse ? '/' : 'X',
                    $item->cable ? '/' : 'X',
                    $item->condition ?? '-',
                    $item->remarks,
                ];
            }
        }

        $rows[] = [''];
        $rows[] = [''];
        $rows[] = [''];
        $rows[] = [''];

        $inspectedDate = !empty($this->session->inspection_date) ? Carbon::parse($this->session->inspection_date)->format('d/m/Y') : '-';
        $checkedDate = !empty($this->session->checked_at) ? Carbon::parse($this->session->checked_at)->format('d/m/Y') : '-';
        $verifiedDate = !empty($this->session->verified_at) ? Carbon::parse($this->session->verified_at)->format('d/m/Y') : '-';

        if ($this->session->type === 'SERVER ROOM') {
            $rows[] = [
                'Inspected By',
                $this->session->inspector_name,
                'Checked By',
                $this->session->checker_name ?? '-',
            ];
            $rows[] = [
                'Date',
                $inspectedDate,
                'Date',
                $checkedDate,
            ];
            $rows[] = [''];
            $rows[] = [
                'Verified By',
                $this->session->verifier_name ?? 'PENDING SUPER ADMIN',
            ];
            $rows[] = [
                'Date',
                $verifiedDate,
            ];
        } else {
            $rows[] = [
                'Inspected By',
                $this->session->inspector_name,
                '',
                'Checked By',
                $this->session->checker_name ?? '-',
                '',
                '',
                'Verified By',
                $this->session->verifier_name ?? 'PENDING SUPER ADMIN',
            ];

            $rows[] = [
                'Date',
                $inspectedDate,
                '',
                'Date',
                $checkedDate,
                '',
                '',
                'Date',
                $verifiedDate,
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastCol = $this->session->type === 'SERVER ROOM' ? 'D' : 'I';

                $sheet->getRowDimension(1)->setRowHeight(23);
                $sheet->getRowDimension(2)->setRowHeight(23);
                $sheet->getRowDimension(3)->setRowHeight(23);

                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
                $pageSetup->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
                $pageSetup->setFitToPage(true);
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);

                $pageMargins = $sheet->getPageMargins();
                $pageMargins->setLeft(0.4);
                $pageMargins->setRight(0.4);
                $pageMargins->setTop(0.5);
                $pageMargins->setBottom(0.5);

                $sheet->mergeCells("A5:{$lastCol}5");
                $sheet->getRowDimension(5)->setRowHeight(28);
                $sheet->getStyle("A5:{$lastCol}5")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 11,
                        'color' => ['rgb' => '1E293B'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F1F5F9'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'outline' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000'],
                        ],
                    ],
                ]);
            },
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $headerRow = 7;
        $isServer = $this->session->type === 'SERVER ROOM';
        $lastCol = $isServer ? 'D' : 'I';
        $lastItemRow = $headerRow + count($this->items);
        $footerRow1 = $lastItemRow + 5;
        $footerRow2 = $footerRow1 + 1;

        $sheet->getStyle('A1:A3')->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('B1:B3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);

        if ($isServer) {
            $sheet->getStyle('C1:C3')->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('D1:D3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        } else {
            $sheet->getStyle('D1:D3')->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('E1:E3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        }

        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        if (count($this->items) > 0) {
            $sheet->getStyle("A{$headerRow}:{$lastCol}{$lastItemRow}")->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);
        }

        if ($isServer) {
            $footerRow3 = $footerRow2 + 2;
            $footerRow4 = $footerRow3 + 1;
            $sheet->getStyle("A{$footerRow1}")->getFont()->setBold(true);
            $sheet->getStyle("C{$footerRow1}")->getFont()->setBold(true);
            $sheet->getStyle("A{$footerRow3}")->getFont()->setBold(true);
            $sheet->getStyle("A{$footerRow1}:D{$footerRow4}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        } else {
            $sheet->getStyle("A{$footerRow1}")->getFont()->setBold(true);
            $sheet->getStyle("D{$footerRow1}")->getFont()->setBold(true);
            $sheet->getStyle("H{$footerRow1}")->getFont()->setBold(true);

            $sheet->getStyle("A{$footerRow1}:I{$footerRow2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }

        return [];
    }
}