<?php

namespace App\Exports\SuperAdmin;

use App\Models\Ticket;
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

class TicketsExport implements FromArray, WithTitle, WithColumnWidths, WithStyles, WithEvents
{
    protected Request $request;
    protected $tickets;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->tickets = $this->getFilteredTickets();
    }

    protected function getFilteredTickets()
    {
        $query = Ticket::with(['user', 'picAdmin']);

        if ($this->request->filled('search')) {
            $search = $this->request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('ticket_id', 'like', "%{$search}%");
            });
        }

        foreach (['category', 'type', 'priority', 'status', 'pic'] as $field) {
            if ($this->request->filled($field)) {
                $query->where($field, $this->request->{$field});
            }
        }

        if ($this->request->filled('month')) {
            $query->whereMonth('created_at', $this->request->month);
        }

        if ($this->request->filled('year')) {
            $query->whereYear('created_at', $this->request->year);
        }

        return $query->latest()->get();
    }

    public function title(): string
    {
        return 'Tickets Report';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 14, // Ticket ID
            'B' => 36, // Title
            'C' => 22, // Submitted By
            'D' => 16, // Category
            'E' => 14, // Type
            'F' => 14, // Priority
            'G' => 14, // Status
            'H' => 22, // PiC
            'I' => 16, // Date Created
        ];
    }

    public function array(): array
    {
        $rows = [];

        $rows[] = ['TICKETS LIST'];

        $rows[] = [''];

        $rows[] = [
            'Ticket ID',
            'Title',
            'Submitted By',
            'Category',
            'Type',
            'Priority',
            'Status',
            'PiC',
            'Date Created',
        ];

        foreach ($this->tickets as $ticket) {
            $rows[] = [
                $ticket->ticket_id,
                $ticket->title,
                $ticket->user_name ?? $ticket->user?->full_name ?? $ticket->user?->name ?? 'User',
                $ticket->category ?? '-',
                $ticket->type ?? '-',
                $ticket->priority ?? '-',
                $ticket->status ?? '-',
                $ticket->picAdmin?->full_name ?? $ticket->picAdmin?->name ?? $ticket->pic ?? '-',
                !empty($ticket->created_at) ? Carbon::parse($ticket->created_at)->format('d M Y') : '-',
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastCol = 'I';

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
        $lastCol = 'I';
        $lastItemRow = $headerRow + $this->tickets->count();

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

        if ($this->tickets->count() > 0) {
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