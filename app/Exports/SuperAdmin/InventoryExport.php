<?php

namespace App\Exports\SuperAdmin;

use App\Models\Inventory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InventoryExport implements FromArray, WithTitle, WithColumnWidths, WithStyles, WithEvents
{
    protected Request $request;
    protected $items;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->items = $this->getFilteredInventory();
    }

    protected function getFilteredInventory()
    {
        $query = Inventory::with('user');

        if ($this->request->filled('search')) {
            $search = $this->request->search;
            $query->where(function ($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%")
                  ->orWhere('item_type', 'like', "%{$search}%")
                  ->orWhere('item_manufacturer', 'like', "%{$search}%")
                  ->orWhere('item_model', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhere('item_location', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($userQuery) use ($search) {
                      $userQuery->where('full_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($this->request->filled('status')) {
            $query->where('item_status', $this->request->status);
        }

        return $query->latest('item_id')->get();
    }

    public function title(): string
    {
        return 'Inventory Report';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,  // No
            'B' => 28, // Name
            'C' => 16, // Type
            'D' => 18, // Manufacturer
            'E' => 18, // Model
            'F' => 20, // Serial Number
            'G' => 18, // Location
            'H' => 14, // Status
            'I' => 24, // Registered By
            'J' => 16, // Date Created
        ];
    }

    public function array(): array
    {
        $rows = [];

        $rows[] = ['INVENTORY LIST'];

        $rows[] = [''];

        $rows[] = [
            'No',
            'Name',
            'Type',
            'Manufacturer',
            'Model',
            'Serial Number',
            'Location',
            'Status',
            'Registered By',
            'Date Created',
        ];

        foreach ($this->items as $i => $item) {
            $rows[] = [
                $i + 1,
                $item->name ?? $item->item_name ?? '-',
                $item->item_type ?? $item->type ?? '-',
                $item->item_manufacturer ?? $item->manufacturer ?? '-',
                $item->item_model ?? $item->model ?? '-',
                $item->serial_number ?? '-',
                $item->item_location ?? $item->location ?? '-',
                $item->item_status ?? $item->status ?? '-',
                $item->user?->full_name ?? '-',
                !empty($item->created_at) ? Carbon::parse($item->created_at)->format('d M Y') : '-',
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastCol = 'J';

                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
                $pageSetup->setFitToPage(true);
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);

                $pageMargins = $sheet->getPageMargins();
                $pageMargins->setLeft(0.4);
                $pageMargins->setRight(0.4);
                $pageMargins->setTop(0.5);
                $pageMargins->setBottom(0.5);

                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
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
        $headerRow = 3;
        $lastCol = 'J';
        $lastItemRow = $headerRow + $this->items->count();

        $sheet->getRowDimension($headerRow)->setRowHeight(22);
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F8FAFC'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        if ($this->items->count() > 0) {
            $sheet->getStyle("A{$headerRow}:{$lastCol}{$lastItemRow}")->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);

            $sheet->getStyle("B4:B{$lastItemRow}")
                  ->getAlignment()
                  ->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }

        return [];
    }
}