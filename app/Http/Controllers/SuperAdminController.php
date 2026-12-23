<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Ticket;
use App\Models\Inventory;
use App\Models\Department;
use App\Models\TicketReply;
use App\Models\Notification;
use App\Services\MicrosoftGraphMailService;
use App\Exports\SuperAdmin\UserExport;
use App\Exports\SuperAdmin\TicketsExport;
use App\Exports\SuperAdmin\InventoryExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SuperAdminController extends Controller
{
    public function usersExport(Request $request)
    {
        $fileName = 'user_list_' . date('Y_m_d_His') . '.xlsx';
        return Excel::download(new UserExport($request), $fileName);
    }

    public function dashboard(Request $request)
    {
        $ticketStats = [
            'new'        => Ticket::where('status', 'New')->count(),
            'processing' => Ticket::where('status', 'Processing')->count(),
            'pending'    => Ticket::where('status', 'Pending')->count(),
            'close'      => Ticket::whereIn('status', ['Close', 'Closed'])->count(),
            'total'      => Ticket::count(),
        ];

        $inventoryStats = [
            'active'   => Inventory::where('item_status', 'Active')->count(),
            'inactive' => Inventory::where('item_status', 'Inactive')->count(),
            'total'    => Inventory::count(),
        ];

        $userStats = [
            'total'       => User::count(),
            'admins'      => User::whereIn('role', ['Admin', 'Super Admin'])->count(),
            'user'        => User::where('role', 'Authentication User')->count(),
            'departments' => Department::count(),
        ];

        $departments = Department::all();

        // ==========================================
        // GRAPH DATA: TICKETS BY DEPARTMENT (BY YEAR)
        // ==========================================
        $currentYear = Carbon::now()->year;
        $selectedYear = (int) $request->get('chart_year', $currentYear);

        $dbYears = Ticket::selectRaw('YEAR(created_at) as year')
            ->whereNotNull('created_at')
            ->distinct()
            ->pluck('year')
            ->toArray();

        $availableYears = collect(array_merge($dbYears, [$currentYear, $currentYear - 1]))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        if (!$availableYears->contains($selectedYear)) {
            $selectedYear = $currentYear;
        }

        $chartLabels = [];
        $monthNumbers = range(1, 12);
        foreach ($monthNumbers as $m) {
            $chartLabels[] = Carbon::createFromDate($selectedYear, $m, 1)->format('F');
        }

        $palette = [
            ['border' => '#0f5156', 'bg' => 'rgba(15, 81, 86, 0.12)'],  
            ['border' => '#9f121b', 'bg' => 'rgba(159, 18, 27, 0.12)'],  
            ['border' => '#f97316', 'bg' => 'rgba(249, 115, 22, 0.12)'], 
            ['border' => '#2563eb', 'bg' => 'rgba(37, 99, 235, 0.12)'],  
            ['border' => '#7c3aed', 'bg' => 'rgba(124, 58, 237, 0.12)'], 
            ['border' => '#059669', 'bg' => 'rgba(5, 150, 105, 0.12)'],  
        ];

        $rawCounts = Ticket::select(
                'department_id',
                DB::raw('MONTH(created_at) as month_num'),
                DB::raw('COUNT(*) as total')
            )
            ->whereYear('created_at', $selectedYear)
            ->groupBy('department_id', 'month_num')
            ->get()
            ->groupBy('department_id');

        $chartDatasets = [];
        $deptSummaries = [];

        foreach ($departments as $index => $dept) {
            $color = $palette[$index % count($palette)];
            $deptData = [];
            $deptTotal = 0;

            $deptRecords = $rawCounts->get($dept->department_id, collect())->keyBy('month_num');

            foreach ($monthNumbers as $mNum) {
                $count = isset($deptRecords[$mNum]) ? (int) $deptRecords[$mNum]->total : 0;
                $deptData[] = $count;
                $deptTotal += $count;
            }

            $chartDatasets[] = [
                'label'                => $dept->department_name,
                'data'                 => $deptData,
                'borderColor'          => $color['border'],
                'backgroundColor'      => $color['bg'],
                'pointBackgroundColor' => $color['border'],
                'pointBorderColor'     => '#ffffff',
                'pointBorderWidth'     => 2,
                'pointRadius'          => 5,
                'pointHoverRadius'     => 7,
                'borderWidth'          => 2.2,
                'tension'              => 0.45,
                'fill'                 => true,
            ];

            $deptSummaries[] = [
                'name'  => $dept->department_name,
                'total' => $deptTotal,
                'color' => $color['border'],
            ];
        }

        // ==========================================
        // UNASSIGNED TICKETS TABLE & FILTER
        // ==========================================
        $unassignedQuery = Ticket::with('department')->where(function ($q) {
            $q->whereNull('pic')->orWhere('pic', '');
        });

        if ($request->filled('search')) {
            $search = trim($request->search);
            $cleanId = str_ireplace(['#TC-', '#'], '', $search);

            $unassignedQuery->where(function ($q) use ($search, $cleanId) {
                $q->where('ticket_id', 'like', "%{$cleanId}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhere('user_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department')) {
            $unassignedQuery->where('department_id', $request->department);
        }

        if ($request->filled('category')) {
            $unassignedQuery->where('category', $request->category);
        }

        if ($request->filled('type')) {
            $unassignedQuery->where('type', $request->type);
        }

        if ($request->filled('priority')) {
            $unassignedQuery->where('priority', $request->priority);
        }

        $recentTickets = $unassignedQuery->latest()
            ->paginate(10)
            ->withQueryString();

        return view('superadmin.dashboard', compact(
            'ticketStats',
            'inventoryStats',
            'userStats',
            'recentTickets',
            'departments',
            'chartLabels',
            'chartDatasets',
            'deptSummaries',
            'availableYears',
            'selectedYear'
        ));
    }

    // ==========================================
    // USERS MANAGEMENT
    // ==========================================
    public function usersIndex(Request $request)
    {
        $query = User::with('department');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nmuc_id', 'like', "%{$search}%")
                ->orWhere('full_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            $query->where('user_status', $request->status);
        }

        $users = $query->latest()->paginate(10)->withQueryString();
        $departments = Department::all();

        return view('superadmin.users.index', compact('users', 'departments'));
    }

    public function usersCreate()
    {
        $departments = Department::all();
        $roles = ['Authentication User', 'Admin', 'Super Admin'];

        return view('superadmin.users.create', compact('departments', 'roles'));
    }

    public function usersStore(Request $request)
    {
        $request->validate([
            'nmuc_id'       => 'required|string|max:50|unique:users,nmuc_id',
            'full_name'     => 'required|string|max:255',
            'email'         => 'required|email|unique:users,email',
            'password'      => 'required|string|min:6',
            'role'          => 'required|string',
            'department_id' => 'nullable',
        ]);

        User::create([
            'nmuc_id'       => $request->nmuc_id,
            'full_name'     => $request->full_name,
            'email'         => $request->email,
            'password'      => Hash::make($request->password),
            'role'          => $request->role,
            'department_id' => $request->department_id,
        ]);

        return redirect()->route('superadmin.users.index')->with('success', 'User created successfully!');
    }

    public function usersDestroy($id)
    {
        $user = User::where('user_id', $id)
                    ->orWhere('nmuc_id', $id)
                    ->firstOrFail();

        $user->delete();

        return redirect()->route('superadmin.users.index')
            ->with('success', 'User account deleted successfully!');
    }

    public function usersEdit($id)
    {
        $user = User::where('user_id', $id)
                    ->orWhere('nmuc_id', $id)
                    ->firstOrFail();

        $departments = Department::all();

        return view('superadmin.users.edit', compact('user', 'departments'));
    }

   public function usersUpdate(Request $request, $id)
    {

        $user = User::where('user_id', $id)
                    ->orWhere('nmuc_id', $id)
                    ->firstOrFail();

        $primaryKey = $user->user_id;

        $request->validate([
            'full_name'     => 'required|string|max:255',
            'email'         => 'required|email|unique:users,email,' . $primaryKey . ',user_id',
            'role'          => 'required|string',
            'department_id' => 'nullable',
            'user_status'   => 'required|in:Active,Inactive',
            'password'      => 'nullable|string|min:6|confirmed',
        ]);

        $dataToUpdate = [
            'full_name'     => $request->full_name,
            'email'         => $request->email,
            'role'          => $request->role,
            'department_id' => $request->department_id,
            'user_status'   => $request->user_status,
        ];

        if ($request->filled('nmuc_id')) {
            $dataToUpdate['nmuc_id'] = $request->nmuc_id;
        }

        if ($request->filled('password')) {
            $dataToUpdate['password'] = \Illuminate\Support\Facades\Hash::make($request->password);
        }

        $user->update($dataToUpdate);

        return redirect()->route('superadmin.users.index')
            ->with('success', 'User account updated successfully!');
    }

    // ==========================================
    // DEPARTMENT MANAGEMENT
    // ==========================================
    public function departmentsIndex()
    {
        $departments = Department::latest()->get();
        return view('superadmin.departments.index', compact('departments'));
    }

    public function departmentsStore(Request $request)
    {
        $request->validate([
            'department_name' => 'required|string|max:255|unique:departments,department_name',
            'code'            => 'nullable|string|max:50',
        ]);

        Department::create([
            'department_name' => $request->department_name,
            'code'            => strtoupper($request->code),
        ]);

        return redirect()->route('superadmin.departments.index')
            ->with('success', 'Department added successfully!');
    }

    public function departmentsDestroy($id)
    {
        $dept = Department::findOrFail($id);
        $dept->delete();

        return redirect()->route('superadmin.departments.index')
            ->with('success', 'Department deleted successfully!');
    }

    // ==========================================
    // TICKETS MODULE (SUPER ADMIN)
    // ==========================================

    public function ticketsExport(Request $request)
    {
        return Excel::download(new TicketsExport($request), 'tickets_list_' . date('Y_m_d_His') . '.xlsx');
    }
        
    public function ticketsIndex(Request $request)
    {
        $query = Ticket::with(['user', 'department', 'picAdmin']);

        if ($request->filled('search')) {
            $search = str_replace('#TC-', '', $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('ticket_id', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhere('user_name', 'like', "%{$search}%")
                ->orWhereHas('user', function ($userQ) use ($search) {
                    $userQ->where('full_name', 'like', "%{$search}%");
                })
                ->orWhereHas('picAdmin', function ($picQ) use ($search) {
                    $picQ->where('full_name', 'like', "%{$search}%");
                });
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('status')) {
            if (in_array($request->status, ['Close', 'Closed'])) {
                $query->whereIn('status', ['Close', 'Closed']);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('month')) {
            $query->where(function ($q) use ($request) {
                $q->whereMonth('date', $request->month)
                ->orWhereMonth('created_at', $request->month);
            });
        }

        if ($request->filled('year')) {
            $query->where(function ($q) use ($request) {
                $q->whereYear('date', $request->year)
                ->orWhereYear('created_at', $request->year);
            });
        }

        $tickets = $query->latest('date')->paginate(10)->withQueryString();
        $departments = Department::all();

        return view('superadmin.tickets.index', compact('tickets', 'departments'));
    }

    public function ticketsCreate()
    {
        $departments = Department::pluck('department_name', 'department_id');
        $types       = ['Incident', 'Request'];
        $categories  = ['Hardware', 'Software', 'Network', 'Facility', 'Others'];
        $priorities  = ['Low', 'Medium', 'High', 'Urgent'];

        return view('superadmin.tickets.create', compact('departments', 'types', 'categories', 'priorities'));
    }

    public function ticketsStore(Request $request)
    {
        $request->validate([
            'title'         => 'required|string|max:255',
            'description'   => 'required|string',
            'user_name'     => 'required|string|max:255',
            'user_email'    => 'nullable|email|max:255',
            'department_id' => 'required',
            'type'          => 'required|string',
            'category'      => 'required|string',
            'priority'      => 'required|string',
            'location'      => 'required|string',
            'image'         => 'nullable|image|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('tickets', 'public');
        }

       Ticket::create([
            'ticket_id'     => 'TC-' . strtoupper(uniqid()),
            'user_id'       => Auth::id(),
            'user_name'     => $request->user_name,
            'user_email'    => $request->user_email,
            'department_id' => $request->department_id,
            'title'         => $request->title,
            'description'   => $request->description,
            'type'          => $request->type,
            'category'      => $request->category,
            'priority'      => $request->priority,
            'location'      => $request->location,
            'status'        => 'New',
            'date'          => now(),
            'image'         => $imagePath,
        ]);

        return redirect()->route('superadmin.tickets.index')
            ->with('success', 'New ticket created successfully!');
    }

    public function ticketsDestroy($id)
    {
        $ticket = Ticket::where('ticket_id', $id)->firstOrFail();
        
        if ($ticket->image && Storage::disk('public')->exists($ticket->image)) {
            Storage::disk('public')->delete($ticket->image);
        }

        $ticket->delete();

        return redirect()->route('superadmin.tickets.index')
            ->with('success', 'Ticket deleted successfully!');
    }

    public function messagesIndex(Request $request)
    {
        $query = Ticket::with(['user', 'replies']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                ->orWhere('ticket_id', 'like', "%{$search}%")
                ->orWhere('user_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status == 'Open') {
                $query->whereIn('status', ['New', 'Processing', 'Pending']);
            } elseif ($request->status == 'Closed') {
                $query->whereIn('status', ['Close', 'Closed']);
            }
        }

        if ($request->get('sort') === 'oldest') {
            $query->oldest();
        } else {
            $query->latest(); 
        }

        $conversations = $query->get();

        $selectedId = $request->ticket_id ?? ($conversations->first()->ticket_id ?? null);
        $activeTicket = $selectedId 
            ? Ticket::with(['user', 'replies'])->where('ticket_id', $selectedId)->first() 
            : null;

        return view('superadmin.messages.index', compact('conversations', 'activeTicket'));
    }

    public function messagesReply(Request $request, $ticketId, MicrosoftGraphMailService $graphMail)
    {
        $request->validate([
            'message'    => 'required|string',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        $ticket = Ticket::where('ticket_id', $ticketId)->firstOrFail();
        $user = Auth::user();
        $senderName = $user->full_name ?? $user->name ?? 'Super Admin';

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('replies', 'public');
        }

        $ticket->replies()->create([
            'user_id'     => Auth::id(),
            'sender_name' => $senderName,
            'sender_role' => 'Super Admin',
            'message'     => $request->message,
            'attachment'  => $attachmentPath,
        ]);

        $displayTicketNo = (str_starts_with($ticket->ticket_id, '#') ? '' : '#TC-') . $ticket->ticket_id;

        if ($ticket->user_id && $ticket->user_id != Auth::id()) {
            $ticketOwner = User::where('user_id', $ticket->user_id)->first();
            $ownerLink = route('messages.index', ['ticket_id' => $ticket->ticket_id]);

            if ($ticketOwner) {
                if ($ticketOwner->role === 'Super Admin') {
                    $ownerLink = route('superadmin.my-messages.index', ['ticket_id' => $ticket->ticket_id]);
                } elseif ($ticketOwner->role === 'Admin') {
                    $ownerLink = route('admin.my-messages.index', ['ticket_id' => $ticket->ticket_id]);
                }
            }

            Notification::create([
                'user_id'              => $ticket->user_id,
                'notification_type'    => 'admin_reply',
                'notification_title'   => 'New Reply on ' . $displayTicketNo,
                'notification_message' => $senderName . ' replied: ' . Str::limit(strip_tags($request->message), 60),
                'notification_link'    => $ownerLink,
            ]);
        }

        if (!empty($ticket->user_email)) {
            $fullAttachmentPath = $attachmentPath ? storage_path('app/public/' . $attachmentPath) : null;
            $cleanMessage = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $request->message)));
            $htmlMessage  = nl2br(e($cleanMessage));

            $ccEmails = array_unique(array_filter([$user->email ?? null]));
            if (!empty($ticket->pic)) {
                $picUser = User::where('user_id', $ticket->pic)->first();
                if ($picUser && !empty($picUser->email) && !in_array($picUser->email, $ccEmails)) {
                    $ccEmails[] = $picUser->email;
                }
            }

            $replyEmailBody = "
            <div style='font-family: Arial, Helvetica, sans-serif; color: #1e293b; line-height: 1.6;'>
                <p style='margin: 0 0 12px 0;'>Greetings <strong>" . e($ticket->user_name) . "</strong>,</p>
                <p style='margin: 0 0 12px 0;'><strong>" . e($senderName) . "</strong> replied to your ticket (<strong>[{$displayTicketNo}]</strong>):</p>
                <p style='margin: 0 0 20px 0; color: #0f172a;'>{$htmlMessage}</p>
                <p style='margin: 0; font-size: 12px; color: #64748b;'>
                    -----------------------------------------<br>
                    Please reply directly to this email or through system to respond to the ticket.
                </p>
            </div>";

            $graphMail->sendMail(
                $ticket->user_email,
                "Re: [{$displayTicketNo}] {$ticket->title}",
                $replyEmailBody,
                $fullAttachmentPath,
                $ccEmails
            );
        }

        return redirect()->route('superadmin.messages.index', ['ticket_id' => $ticketId])
            ->with('success', 'Reply sent successfully!');
    }

    public function ticketsEdit($id)
    {
        $ticket = Ticket::with(['user', 'replies', 'department'])->where('ticket_id', $id)->firstOrFail();

        $categories = ['Hardware', 'Software', 'Network', 'Facility', 'Others'];
        $types      = ['Incident', 'Request'];
        $statuses   = ['New', 'Processing', 'Pending', 'Close'];
        $priorities = ['Low', 'Medium', 'High', 'Urgent'];

        $departments = Department::all();
        $adminsInDept = User::whereIn('role', ['Admin', 'Super Admin'])
                    ->where(function ($query) use ($ticket) {
                        $query->where('user_status', 'Active')
                            ->orWhere('user_id', $ticket->pic);
                    })
                    ->get();

        return view('superadmin.tickets.edit', compact(
            'ticket', 
            'categories', 
            'types', 
            'statuses', 
            'priorities', 
            'departments',
            'adminsInDept'
        ));
    }

    public function ticketsUpdate(Request $request, $id, MicrosoftGraphMailService $graphMail)
    {
        $ticket = Ticket::with(['user', 'department'])->where('ticket_id', $id)->firstOrFail();

        $oldStatus = $ticket->status;
        $newStatus = $request->status;
        $oldPic    = $ticket->pic;

        $ticket->update([
            'category'      => $request->category,
            'type'          => $request->type,
            'status'        => $request->status,
            'priority'      => $request->priority,
            'location'      => $request->location,
            'department_id' => $request->department_id,
            'pic'           => $request->pic,
            'due_date'      => $request->due_date,
            'closed_at'     => $closedAt,
        ]);

        $ticket->refresh();

        $displayTicketNo = str_starts_with($ticket->ticket_id, '#') ? $ticket->ticket_id : '#TC-' . $ticket->ticket_id;

        if ($request->filled('pic') && $oldPic != $request->pic) {
            $picUser = User::where('user_id', $request->pic)->first();
            $picName = $picUser ? ($picUser->full_name ?? $picUser->name) : 'Admin';

            TicketReply::create([
                'ticket_id'   => $ticket->ticket_id,
                'user_id'     => Auth::id(),
                'sender_name' => Auth::user()->full_name ?? 'Super Admin',
                'sender_role' => Auth::user()->role ?? 'Super Admin',
                'message'     => 'PIC_CHANGE:' . $picName,
            ]);

            if ($picUser) {
                $roleName = strtolower($picUser->role ?? $picUser->user_role ?? '');
                $picLink = in_array($roleName, ['super admin', 'superadmin'])
                    ? route('superadmin.messages.index', ['ticket_id' => $ticket->ticket_id])
                    : route('admin.messages.index', ['ticket_id' => $ticket->ticket_id]);

                Notification::create([
                    'user_id'              => $picUser->user_id,
                    'notification_type'    => 'pic_assigned',
                    'notification_title'   => 'New Ticket Assigned (' . $displayTicketNo . ')',
                    'notification_message' => 'You have been assigned to ticket: ' . $ticket->title,
                    'notification_link'    => $picLink,
                    'is_read'              => 0,
                ]);

                if (!empty($picUser->email)) {
                    $superAdminEmails = User::where('role', 'Super Admin')->pluck('email')->toArray();

                    $ccEmails = array_unique(array_filter(array_merge(
                        $superAdminEmails,
                        [
                            Auth::user()->email ?? null,
                            $ticket->user_email ?? null,
                        ]
                    )));

                    $ccEmails = array_values(array_diff($ccEmails, [$picUser->email]));

                    $departmentName  = $ticket->department->department_name ?? 'Information Technology';
                    $plainIssueDesc  = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '<hr>'], "\n", $ticket->description)));
                    $htmlIssueDesc   = nl2br(e($plainIssueDesc));
                    $openingDate = !empty($ticket->created_at)
                        ? \Carbon\Carbon::parse($ticket->created_at)->format('Y-m-d H:i')
                        : ($ticket->date ?? '-');

                    $statusBg    = '#d1fae5';
                    $statusColor = '#047857';
                    if ($ticket->status === 'Processing') {
                        $statusBg    = '#dbeafe';
                        $statusColor = '#1d4ed8';
                    } elseif ($ticket->status === 'Pending') {
                        $statusBg    = '#fef3c7';
                        $statusColor = '#b45309';
                    } elseif (in_array($ticket->status, ['Close'])) {
                        $statusBg    = '#fee2e2';
                        $statusColor = '#b91c1c';
                    }

                    $picEmailBody = "
                    <div style='font-family: Arial, Helvetica, sans-serif; color: #1e293b; max-width: 640px; margin: 0 auto; line-height: 1.5;'>
                        <p style='margin-bottom: 16px;'>Greetings <strong>" . e($picName) . "</strong>,</p>
                        <p style='margin-bottom: 20px;'>Ticket <strong>[{$displayTicketNo}]</strong> (<strong>" . e($ticket->title) . "</strong>) has been assigned to you as <strong>PIC</strong>. Below are the complete ticket details:</p>

                        <div style='border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; background-color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                            <div style='background-color: #f97316; color: #ffffff; padding: 14px 20px; font-weight: bold; font-size: 15px;'>
                                Ticket Assigned ({$displayTicketNo})
                            </div>

                            <table style='width: 100%; border-collapse: collapse; font-size: 13px;'>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; width: 35%; background-color: #f8fafc;'>Ticket ID</td>
                                    <td style='padding: 10px 20px; color: #0f172a; font-weight: bold;'>{$displayTicketNo}</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Opening Date</td>
                                    <td style='padding: 10px 20px; color: #0f172a;'>{$openingDate}</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Submitted By</td>
                                    <td style='padding: 10px 20px; color: #0f172a;'>" . e($ticket->user_name) . " (" . e($ticket->user_email) . ")</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Assigned PIC</td>
                                    <td style='padding: 10px 20px; color: #0f172a; font-weight: bold;'>" . e($picName) . "</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Department</td>
                                    <td style='padding: 10px 20px; color: #0f172a;'>" . e($departmentName) . "</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Type</td>
                                    <td style='padding: 10px 20px; color: #0f172a;'>" . e($ticket->type) . "</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Category</td>
                                    <td style='padding: 10px 20px; color: #0f172a;'>" . e($ticket->category) . "</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Priority</td>
                                    <td style='padding: 10px 20px; color: #0f172a;'>" . e($ticket->priority) . "</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Location</td>
                                    <td style='padding: 10px 20px; color: #0f172a;'>" . e($ticket->location ?? '-') . "</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Status</td>
                                    <td style='padding: 10px 20px;'>
                                        <span style='background-color: {$statusBg}; color: {$statusColor}; padding: 3px 10px; border-radius: 999px; font-weight: bold; font-size: 12px;'>" . e($ticket->status) . "</span>
                                    </td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Title</td>
                                    <td style='padding: 10px 20px; color: #0f172a; font-weight: bold;'>" . e($ticket->title) . "</td>
                                </tr>
                                <tr>
                                    <td style='padding: 12px 20px; font-weight: bold; color: #475569; background-color: #f8fafc; vertical-align: top;'>Issue Description</td>
                                    <td style='padding: 12px 20px; color: #334155;'>{$htmlIssueDesc}</td>
                                </tr>
                            </table>
                        </div>

                        <div style='margin-top: 20px; padding-top: 14px; border-top: 1px dashed #cbd5e1; font-size: 12px; color: #64748b;'>
                            -----------------------------------------<br>
                            Please reply directly to this email or through system to respond to the ticket.
                        </div>
                    </div>";

                    $rawPath = !empty($ticket->image) ? storage_path('app/public/' . $ticket->image) : null;
                    $attachmentFullPath = ($rawPath && file_exists($rawPath)) ? $rawPath : null;

                    $graphMail->sendMail(
                        $picUser->email,
                        "Re: [{$displayTicketNo}] {$ticket->title}",
                        $picEmailBody,
                        $attachmentFullPath,
                        $ccEmails
                    );
                }
            }
        }

        if ($request->filled('status') && $oldStatus != $newStatus) {
            TicketReply::create([
                'ticket_id'   => $ticket->ticket_id,
                'user_id'     => Auth::id(),
                'sender_name' => Auth::user()->full_name ?? 'Super Admin',
                'sender_role' => Auth::user()->role ?? 'Super Admin',
                'message'     => 'STATUS_CHANGE:' . $newStatus,
            ]);

            if ($ticket->user_id && $ticket->user_id != Auth::id()) {
                $ticketOwner = User::where('user_id', $ticket->user_id)->first();
                $ownerLink = route('messages.index', ['ticket_id' => $ticket->ticket_id]);

                if ($ticketOwner) {
                    if ($ticketOwner->role === 'Super Admin') {
                        $ownerLink = route('superadmin.my-messages.index', ['ticket_id' => $ticket->ticket_id]);
                    } elseif ($ticketOwner->role === 'Admin') {
                        $ownerLink = route('admin.my-messages.index', ['ticket_id' => $ticket->ticket_id]);
                    }
                }

                Notification::create([
                    'user_id'              => $ticket->user_id,
                    'notification_type'    => 'status_update',
                    'notification_title'   => 'Ticket ' . $displayTicketNo . ' Status Updated',
                    'notification_message' => 'Your ticket status has been updated to ' . $newStatus . '.',
                    'notification_link'    => $ownerLink,
                ]);
            }

            if (in_array($newStatus, ['Close', 'Closed']) && !in_array($oldStatus, ['Close', 'Closed'])) {
                $recipientEmail = trim((string) ($ticket->user_email ?? $ticket->user->email ?? ''));
                $recipientName  = $ticket->user_name ?? $ticket->user->full_name ?? $ticket->user->name ?? 'User';
                $closedByName   = Auth::user()->full_name ?? Auth::user()->name ?? 'Helpdesk Support';
                $closedAt       = now()->format('d M Y, h:i A');

                if (!empty($recipientEmail) && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                    $superAdminEmails = User::where('role', 'Super Admin')->pluck('email')->toArray();
                    $ccEmails = array_values(array_diff(
                        array_unique(array_filter(array_merge($superAdminEmails, [Auth::user()->email ?? null]))),
                        [strtolower($recipientEmail)]
                    ));

                    $closedEmailBody = "
                    <div style='font-family: Arial, Helvetica, sans-serif; color: #1e293b; max-width: 640px; margin: 0 auto; line-height: 1.5;'>
                        <p style='margin-bottom: 16px;'>Greetings <strong>" . e($recipientName) . "</strong>,</p>
                        <p style='margin-bottom: 20px;'>Your support ticket in <strong>NMUC Helpdesk</strong> has been marked as <strong>Closed</strong>.</p>

                        <div style='border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; background-color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                            <div style='background-color: #ef4444; color: #ffffff; padding: 14px 20px; font-weight: bold; font-size: 15px;'>
                                Ticket Closed ({$displayTicketNo})
                            </div>

                            <table style='width: 100%; border-collapse: collapse; font-size: 13px;'>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; width: 35%; background-color: #f8fafc;'>Ticket ID</td>
                                    <td style='padding: 10px 20px; color: #0f172a; font-weight: bold;'>{$displayTicketNo}</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Title</td>
                                    <td style='padding: 10px 20px; color: #0f172a; font-weight: bold;'>" . e($ticket->title) . "</td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Status</td>
                                    <td style='padding: 10px 20px;'>
                                        <span style='background-color: #fee2e2; color: #b91c1c; padding: 3px 10px; border-radius: 999px; font-weight: bold; font-size: 12px;'>" . e($newStatus) . "</span>
                                    </td>
                                </tr>
                                <tr style='border-bottom: 1px solid #e2e8f0;'>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Closed By</td>
                                    <td style='padding: 10px 20px; color: #0f172a;'>" . e($closedByName) . "</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Closed Date</td>
                                    <td style='padding: 10px 20px; color: #0f172a;'>{$closedAt}</td>
                                </tr>
                            </table>
                        </div>

                        <div style='margin-top: 20px; padding-top: 14px; border-top: 1px dashed #cbd5e1; font-size: 12px; color: #64748b;'>
                            -----------------------------------------<br>
                            If you still require further assistance regarding this matter, please submit a new ticket in NMUC Helpdesk via Email or system.
                        </div>
                    </div>";

                    $graphMail->sendMail(
                        $recipientEmail,
                        "Re: [{$displayTicketNo}] {$ticket->title}",
                        $closedEmailBody,
                        null,
                        $ccEmails
                    );
                }
            }
        }

        return redirect()->back()->with('success', 'Ticket information updated successfully!');
    }

    public function myMessages(Request $request)
    {
        $user = Auth::user();
        $currentUserId = $user->user_id ?? $user->id;
        $filter = $request->query('status');
        $sort = $request->query('sort', 'newest');

        $query = Ticket::with(['user', 'replies', 'picAdmin'])
                       ->where('user_id', $currentUserId);

        if ($filter == 'Open') {
            $query->whereIn('status', ['New', 'Processing', 'Pending']);
        } elseif ($filter == 'Closed') {
            $query->whereIn('status', ['Close', 'Closed']);
        }

        if ($sort == 'oldest') {
            $query->oldest();
        } else {
            $query->latest();
        }

        $conversations = $query->get();

        $selectedId = $request->query('ticket_id');
        $activeTicket = null;

        if ($selectedId) {
            $activeTicket = Ticket::with(['user', 'replies', 'picAdmin'])
                                  ->where('user_id', $currentUserId)
                                  ->where('ticket_id', $selectedId)
                                  ->first();
        } elseif ($conversations->isNotEmpty()) {
            $activeTicket = $conversations->first();
        }

        return view('superadmin.my-messages.index', compact('conversations', 'activeTicket'))
            ->with('tickets', $conversations);
    }

    public function replyMyMessage(Request $request, $ticketId)
    {
        $request->validate([
            'message'    => 'required|string',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048'
        ]);

        $user = Auth::user();
        $currentUserId = $user->user_id ?? $user->id;

        $ticket = Ticket::where('ticket_id', $ticketId)
                        ->where('user_id', $currentUserId)
                        ->firstOrFail();

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('chat_attachments', 'public');
        }

        $senderName = $user->full_name ?? $user->name ?? 'Super Admin';

        TicketReply::create([
            'ticket_id'   => $ticketId,
            'user_id'     => $currentUserId,
            'sender_name' => $senderName,
            'sender_role' => 'Super Admin',
            'message'     => $request->message,
            'attachment'  => $attachmentPath,
        ]);

        $displayTicketNo = (str_starts_with($ticket->ticket_id, '#') ? '' : '#TC-') . $ticket->ticket_id;

        if (!empty($ticket->pic) && $ticket->pic != $currentUserId) {
            $picUser = User::where('user_id', $ticket->pic)->first();
            if ($picUser) {
                $picLink = ($picUser->role === 'Super Admin')
                    ? route('superadmin.messages.index', ['ticket_id' => $ticket->ticket_id])
                    : route('admin.messages.index', ['ticket_id' => $ticket->ticket_id]);

                Notification::create([
                    'user_id'              => $picUser->user_id,
                    'notification_type'    => 'user_reply',
                    'notification_title'   => 'New Reply on ' . $displayTicketNo,
                    'notification_message' => $senderName . ' replied: ' . Str::limit(strip_tags($request->message), 60),
                    'notification_link'    => $picLink,
                ]);
            }
        }

        return redirect()->route('superadmin.my-messages.index', ['ticket_id' => $ticketId])
            ->with('success', 'Message sent successfully.');
    }

    // ==========================================
    // INVENTORY MODULE (SUPER ADMIN)
    // ==========================================

    public function inventoryExport(Request $request)
    {
        return Excel::download(new InventoryExport($request), 'inventory_list_' . date('Y_m_d_His') . '.xlsx');
    }

    public function inventoryIndex(Request $request)
    {
        $deptQuery = Department::query();

        if ($request->filled('search') && !$request->filled('department')) {
            $deptQuery->where('department_name', 'like', '%' . $request->search . '%')
                    ->orWhere('code', 'like', '%' . $request->search . '%');
        }

        $departments = $deptQuery->get();

        $query = Inventory::query();

        if ($request->filled('search')) {
            $search = $request->search;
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

        if ($request->filled('type')) {
            $type = $request->type;
            $query->where(function ($q) use ($type) {
            $q->where('item_type', 'like', "%{$type}%")
              ->orWhere('item_name', 'like', "%{$type}%");
        });
    }

        if ($request->filled('status')) {
            $query->where('item_status', $request->status);
        }

        $inventories = $query->latest('item_id')->paginate(10)->withQueryString();

        return view('superadmin.inventory.index', compact('inventories', 'departments'));
    }

    public function inventoryCreate()
    {
        $departments = Department::pluck('department_name')->toArray();
        return view('superadmin.inventory.create', compact('departments'));
    }

    public function inventoryStore(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'items'                     => 'required|array|min:1',
            'items.*.item_name'         => 'required|string|max:255',
            'items.*.serial_number'     => 'required|string|max:255',
            'items.*.item_manufacturer' => 'required|string|max:255',
            'items.*.item_type'         => 'required|string|max:255',
            'items.*.item_category'     => 'required|string|max:255',
            'items.*.item_model'        => 'required|string|max:255',
            'items.*.item_status'       => 'required|in:Active,Inactive',
            'items.*.item_location'     => 'required|string|max:255',
            'items.*.item_attachment'   => 'nullable|image|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        $createdCount = 0;

        foreach ($request->items as $index => $itemData) {
            $attachmentPath = null;

            if ($request->hasFile("items.{$index}.item_attachment")) {
                $attachmentPath = $request->file("items.{$index}.item_attachment")->store('inventories', 'public');
            }

            Inventory::create([
                'item_name'         => $itemData['item_name'],
                'serial_number'     => $itemData['serial_number'],
                'item_manufacturer' => $itemData['item_manufacturer'],
                'item_type'         => $itemData['item-type'],
                'item_category'     => $itemData['item_category'],
                'item_model'        => $itemData['item_model'],
                'item_status'       => $itemData['item_status'],
                'item_location'     => $itemData['item_location'],
                'item_attachment'   => $attachmentPath,
                'user_id'           => $user->user_id ?? $user->id,
                'department_id'     => $user->department_id,
            ]);

            $createdCount++;
        }

        return redirect()->route('superadmin.inventory.index')
            ->with('success', "A total of {$createdCount} new inventory assets registered successfully!");
    }

    public function inventoryDestroy($id)
    {
        $item = Inventory::where('item_id', $id)->orWhere('id', $id)->firstOrFail();

        if ($item->item_attachment && Storage::disk('public')->exists($item->item_attachment)) {
            Storage::disk('public')->delete($item->item_attachment);
        }

        $item->delete();

        return redirect()->route('superadmin.inventory.index')
            ->with('success', 'Inventory asset deleted successfully!');
    }

    public function inventoryEdit($id)
    {
        $item = Inventory::where('item_id', $id)->orWhere('id', $id)->firstOrFail();
        $departments = Department::all();

        return view('superadmin.inventory.edit', compact('item', 'departments'));
    }
}