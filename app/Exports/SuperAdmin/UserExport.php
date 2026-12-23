<?php

namespace App\Exports\SuperAdmin;

use App\Models\User;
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

class UserExport implements FromArray, WithTitle, WithColumnWidths, WithStyles, WithEvents
{
    protected Request $request;
    protected $users;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->users = $this->getFilteredUsers();
    }

    protected function getFilteredUsers()
    {
        $query = User::with('department');

        if ($this->request->filled('search')) {
            $search = $this->request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('full_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($this->request->filled('department_id')) {
            $query->where('department_id', $this->request->department_id);
        }

        if ($this->request->filled('role')) {
            $query->where('role', $this->request->role);
        }

        if ($this->request->filled('status')) {
            $query->where('user_status', $this->request->status);
        }

        return $query->latest()->get();
    }

    public function title(): string
    {
        return 'Users Report';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 10, // User ID (No)
            'B' => 30, // Full Name
            'C' => 32, // Email Address
            'D' => 24, // Department
            'E' => 22, // Role
            'F' => 14, // Status
            'G' => 16, // Created At
        ];
    }

    public function array(): array
    {
        $rows = [];

        $rows[] = ['USER LIST'];

        $rows[] = [''];

        $rows[] = [
            'User ID',
            'Full Name',
            'Email Address',
            'Department',
            'Role',
            'Status',
            'Created At',
        ];

        foreach ($this->users as $i => $user) {
            $rows[] = [
                $i + 1,
                $user->full_name ?? $user->name ?? '-',
                $user->email,
                $user->department?->department_name ?? 'No Department',
                $user->role,
                $user->user_status ?? 'Active',
                !empty($user->created_at) ? Carbon::parse($user->created_at)->format('d M Y') : '-',
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastCol = 'G';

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
        $lastCol = 'G';
        $lastItemRow = $headerRow + $this->users->count();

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

        if ($this->users->count() > 0) {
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

            $sheet->getStyle("B4:C{$lastItemRow}")
                  ->getAlignment()
                  ->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }

        return [];
    }
}