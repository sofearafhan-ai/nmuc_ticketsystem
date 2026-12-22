<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Inventory;
use App\Models\TicketReply;
use App\Models\User;
use App\Models\Department;
use App\Models\Notification;
use App\Exports\TicketsExport;
use App\Exports\InventoryExport;
use App\Services\MicrosoftGraphMailService;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function exportTickets(Request $request)
    {
        $fileName = 'tickets_report_' . date('Y_m_d_His') . '.xlsx';
        return Excel::download(new TicketsExport($request), $fileName);
    }

    public function exportInventory(Request $request)
    {
        $fileName = 'inventory_report_' . date('Y_m_d_His') . '.xlsx';
        return Excel::download(new InventoryExport($request), $fileName);
    }

    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $adminDept = $user->department ?? 'IT';
        $currentAdminId = $user->user_id ?? $user->id;
        $deptId = $user->department_id;

        $deptTicketQuery = Ticket::query();
        $deptInventoryQuery = Inventory::query();

        if ($user->role !== 'Super Admin') {
            $deptTicketQuery->where('department_id', $deptId);
            $deptInventoryQuery->where('department_id', $deptId);
        }

        $deptTicketStats = [
            'new'        => (clone $deptTicketQuery)->where('status', 'New')->count(),
            'processing' => (clone $deptTicketQuery)->where('status', 'Processing')->count(),
            'pending'    => (clone $deptTicketQuery)->where('status', 'Pending')->count(),
            'close'      => (clone $deptTicketQuery)->whereIn('status', ['Close', 'Closed'])->count(),
            'total'      => (clone $deptTicketQuery)->count(),
        ];

        $inventoryStats = [
            'active'   => (clone $deptInventoryQuery)->where('item_status', 'Active')->count(),
            'inactive' => (clone $deptInventoryQuery)->where('item_status', 'Inactive')->count(),
            'total'    => (clone $deptInventoryQuery)->count(),
        ];

        $myTicketQuery = Ticket::query();
        if ($user->role !== 'Super Admin') {
            $myTicketQuery->where('pic', $currentAdminId);
        }

        $myTicketStats = [
            'new'        => (clone $myTicketQuery)->where('status', 'New')->count(),
            'processing' => (clone $myTicketQuery)->where('status', 'Processing')->count(),
            'pending'    => (clone $myTicketQuery)->where('status', 'Pending')->count(),
            'close'      => (clone $myTicketQuery)->whereIn('status', ['Close', 'Closed'])->count(),
            'total'      => (clone $myTicketQuery)->count(),
        ];

        $currentYear = date('Y');
        $activeMonthly = [];
        $inactiveMonthly = [];
        $ticketsMonthly = [];

        for ($month = 1; $month <= 12; $month++) {
            $activeCount = (clone $deptInventoryQuery)
                ->where('item_status', 'Active')
                ->whereYear('created_at', $currentYear)
                ->whereMonth('created_at', $month)
                ->count();

            $inactiveCount = (clone $deptInventoryQuery)
                ->where('item_status', 'Inactive')
                ->whereYear('created_at', $currentYear)
                ->whereMonth('created_at', $month)
                ->count();

            $ticketCount = (clone $deptTicketQuery)
                ->whereYear('created_at', $currentYear)
                ->whereMonth('created_at', $month)
                ->count();

            $activeMonthly[] = $activeCount > 0 ? $activeCount : null;
            $inactiveMonthly[] = $inactiveCount > 0 ? $inactiveCount : null;
            $ticketsMonthly[] = $ticketCount > 0 ? $ticketCount : null;
        }

        $unassignedQuery = Ticket::query()->where(function($q) {
            $q->whereNull('pic')->orWhere('pic', '');
        });

        if ($user->role !== 'Super Admin') {
            $unassignedQuery->where('department_id', $deptId);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $cleanId = str_ireplace(['#TC-', '#'], '', $search);

            $unassignedQuery->where(function ($q) use ($search, $cleanId) {
                $q->where('ticket_id', 'like', "%{$cleanId}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%");
            });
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

        $hasFilter = $request->hasAny(['search', 'category', 'type', 'priority']) &&
                     collect($request->only(['search', 'category', 'type', 'priority']))->filter()->isNotEmpty();

        $recentTickets = $unassignedQuery->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.dashboard', compact(
            'deptTicketStats',
            'myTicketStats',
            'inventoryStats',
            'adminDept',
            'recentTickets',
            'activeMonthly',
            'inactiveMonthly',
            'ticketsMonthly'
        ));
    }

    public function tickets(Request $request)
    {
        $user = Auth::user();
        $adminDept = $user->department ?? 'IT';

        $query = Ticket::with(['user', 'picAdmin']);

        if ($user->role !== 'Super Admin') {
            $query->where('department_id', $user->department_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                ->orWhere('ticket_id', 'like', "%{$search}%")
                ->orWhere('user_name', 'like', "%{$search}%");
            });
        }


        if ($request->filled('category')) { $query->where('category', $request->category); }
        if ($request->filled('type')) { $query->where('type', $request->type); }
        if ($request->filled('priority')) { $query->where('priority', $request->priority); }

        if ($request->filled('status')) {
            $statusVal = $request->status;
            if ($statusVal == 'Closed') {
                $query->whereIn('status', ['Close', 'Closed']);
            } else {
                $query->where('status', $statusVal);
            }
        }

        if ($request->filled('pic')) {
            if ($request->pic === 'unassigned') {
                $query->where(function($q) {
                    $q->whereNull('pic')->orWhere('pic', '');
                });
            } else {
                $query->where('pic', $request->pic);
            }
        }

        if ($request->filled('month')) { $query->whereMonth('created_at', $request->month); }
        if ($request->filled('year')) { $query->whereYear('created_at', $request->year); }

        $tickets = $query->latest()->paginate(10)->withQueryString();

        $admins = User::whereIn('role', ['Admin', 'Super Admin'])
            ->when($user->role !== 'Super Admin', function($q) use ($user) {
                return $q->where('department_id', $user->department_id);
            })->get();

        return view('admin.tickets.index', compact('tickets', 'adminDept', 'admins'));
    }

    public function destroyTicket($id)
    {
        $ticket = Ticket::where('ticket_id', $id)->firstOrFail();
        $ticket->delete();

        return redirect()->route('admin.tickets.index')
            ->with('success', 'Ticket successfully deleted!');
    }

    public function createTicket()
    {
        $user = Auth::user();
        $adminDept = $user->department ?? 'IT';

        $departments = Department::all();

        $types = ['Incident', 'Request'];
        $categories = ['Hardware', 'Software', 'Network', 'Facility', 'Others'];
        $priorities = ['Low', 'Medium', 'High', 'Urgent'];

        return view('admin.tickets.create', compact('adminDept', 'departments', 'types', 'categories', 'priorities'));
    }

    public function editTicket($id)
    {
        $user = Auth::user();
        $adminDept = $user->department ?? 'IT';

        $ticket = Ticket::with(['replies', 'user', 'picAdmin'])->where('ticket_id', $id)->firstOrFail();

        $departments = Department::all();
        $adminsInDept = User::whereIn('role', ['Admin', 'Super Admin'])
                    ->where(function ($query) use ($ticket) {
                        $query->where('user_status', 'Active')
                            ->orWhere('user_id', $ticket->pic);
                    })
                    ->get();

        $categories = ['Hardware', 'Software', 'Network', 'Facility', 'Others'];
        $types      = ['Incident', 'Request'];
        $statuses   = ['New', 'Processing', 'Pending', 'Close'];
        $priorities = ['Low', 'Medium', 'High', 'Urgent'];

        return view('admin.tickets.edit', compact(
            'ticket', 
            'adminDept',
            'departments',
            'adminsInDept', 
            'categories', 
            'types', 
            'statuses', 
            'priorities'
        ));
    }

    public function updateTicket(Request $request, $id, MicrosoftGraphMailService $graphMail)
    {
        $request->validate([
            'category'      => 'required|string',
            'type'          => 'required|string',
            'status'        => 'required|in:New,Processing,Pending,Close',
            'priority'      => 'required|string',
            'location'      => 'required|string',
            'department_id' => 'nullable|exists:departments,department_id',
            'pic'           => 'nullable|exists:users,user_id',
            'due_date'      => 'nullable|date',
        ]);

        $ticket = Ticket::with(['replies', 'user', 'department'])->where('ticket_id', $id)->firstOrFail();

        $oldStatus = $ticket->status;
        $newStatus = $request->status;
        $oldPic    = $ticket->pic;
        $newPic    = $request->pic;

        $closedAt = $ticket->closed_at;
        if (in_array($newStatus, ['Close', 'Closed']) && !in_array($oldStatus, ['Close', 'Closed'])) {
            $closedAt = now();
        } elseif (!in_array($newStatus, ['Close', 'Closed'])) {
            $closedAt = null;
        }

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

        $displayTicketNo = (str_starts_with($ticket->ticket_id, '#') ? '' : '#TC-') . $ticket->ticket_id;

        if ($oldPic != $newPic && !empty($newPic)) {
            $assignedUser = User::where('user_id', $newPic)->first();

            $picName = $assignedUser ? ($assignedUser->full_name ?? $assignedUser->name) : 'Admin';

            TicketReply::create([
                'ticket_id'   => $ticket->ticket_id,
                'user_id'     => Auth::id(),
                'sender_name' => 'System',
                'sender_role' => 'System',
                'message'     => 'PIC_CHANGE:' . $picName,
            ]);

            if ($assignedUser) {
                $roleName = strtolower($assignedUser->role ?? $assignedUser->user_role ?? '');
                $picLink = in_array($roleName, ['super admin', 'superadmin'])
                    ? route('superadmin.messages.index', ['ticket_id' => $ticket->ticket_id])
                    : route('admin.messages.index', ['ticket_id' => $ticket->ticket_id]);

                Notification::create([
                    'user_id'              => $assignedUser->user_id,
                    'notification_type'    => 'pic_assigned',
                    'notification_title'   => 'Ticket Assigned (' . $displayTicketNo . ')',
                    'notification_message' => 'You have been assigned to ticket: ' . $ticket->title,
                    'notification_link'    => $picLink,
                    'is_read'              => 0,
                ]);

                $picEmail = trim((string) ($assignedUser->email ?? ''));

                if (!empty($picEmail) && filter_var($picEmail, FILTER_VALIDATE_EMAIL)) {
                    $superAdminEmails = User::where('role', 'Super Admin')->pluck('email')->toArray();

                    $ccEmails = array_unique(array_filter(array_merge(
                        $superAdminEmails,
                        [
                            Auth::user()->email ?? null,
                            $ticket->user_email ?? null,
                        ]
                    )));

                    $ccEmails = array_values(array_diff($ccEmails, [$picEmail]));

                    $departmentName = $ticket->department->department_name ?? 'Information Technology';
                    $plainIssueDesc = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '<hr>'], "\n", $ticket->description)));
                    $htmlIssueDesc  = nl2br(e($plainIssueDesc));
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
                    } elseif (in_array($ticket->status, ['Close', 'Closed'])) {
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
                            Please reply all to this email to communicate directly with the user. Your reply will automatically sync to the helpdesk system.
                        </div>
                    </div>";

                    $rawPath = !empty($ticket->image) ? storage_path('app/public/' . $ticket->image) : null;
                    $attachmentFullPath = ($rawPath && file_exists($rawPath)) ? $rawPath : null;

                    $graphMail->sendMail(
                        $picEmail,
                        "Re: [{$displayTicketNo}] {$ticket->title}",
                        $picEmailBody,
                        $attachmentFullPath,
                        $ccEmails
                    );
                }
            }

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
                    'notification_type'    => 'pic_assigned',
                    'notification_title'   => 'PIC Assigned on ' . $displayTicketNo,
                    'notification_message' => $picName . ' has taken over your ticket.',
                    'notification_link'    => $ownerLink,
                ]);
            }
        }

        if ($oldStatus !== $newStatus) {
            TicketReply::create([
                'ticket_id'   => $ticket->ticket_id,
                'user_id'     => Auth::id(),
                'sender_name' => 'System',
                'sender_role' => 'System',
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
                $closedAt       = $ticket->closed_at
                    ? \Carbon\Carbon::parse($ticket->closed_at)->format('d M Y, h:i A')
                    : now()->format('d M Y, h:i A');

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
                            If you still require further assistance regarding this matter, please submit a new ticket in NMUC Helpdesk.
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

        return redirect()->back()->with('success', 'Ticket Information updated successfully!');
    }

    public function showConversation($id)
    {
        return $this->messages(request(), $id);
    }

    public function storeTicket(Request $request)
    {
        $request->validate([
            'title'         => 'required|string|max:255',
            'description'   => 'required|string',
            'user_name'     => 'required|string|max:255',
            'user_email'    => 'required|email|max:255',
            'type'          => 'required|string',
            'category'      => 'required|string',
            'priority'      => 'required|string',
            'location'      => 'required|string|max:255',
            'department_id' => 'required|exists:departments,department_id',
            'image'         => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        $user = Auth::user();

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('tickets', 'public');
        }

        $ticket = Ticket::create([
            'user_id'       => $user->user_id ?? $user->id,
            'user_name'     => $request->user_name,
            'user_email'    => $request->user_email,
            'title'         => $request->title,
            'description'   => $request->description,
            'type'          => $request->type,
            'category'      => $request->category,
            'priority'      => $request->priority,
            'location'      => $request->location,
            'department_id' => $request->department_id,
            'status'        => 'New',
            'date'          => now()->format('Y-m-d'),
            'image'         => $imagePath,
        ]);

        $recipients = \App\Models\User::where('role', 'Super Admin')
            ->orWhere(function ($q) use ($ticket) {
                $q->where('role', 'Admin')
                ->where('department_id', $ticket->department_id);
            })
            ->get();

        foreach ($recipients as $recipient) {
            $recipientId = $recipient->user_id ?? $recipient->id;

            if ($recipientId != \Illuminate\Support\Facades\Auth::id()) {
                $link = ($recipient->role === 'Super Admin')
                    ? route('superadmin.tickets.edit', $ticket->ticket_id)
                    : route('admin.tickets.edit', $ticket->ticket_id);

                \App\Models\Notification::create([
                    'user_id'              => $recipientId,
                    'notification_type'    => 'new_ticket',
                    'notification_title'   => 'New Ticket #TC-' . $ticket->ticket_id,
                    'notification_message' => ($ticket->user_name ?? 'A user') . ' submitted: ' . $ticket->title,
                    'notification_link'    => $link,
                ]);
            }
        }

        TicketReply::create([
            'ticket_id'   => $ticket->ticket_id,
            'user_id'     => $user->user_id ?? $user->id,
            'sender_name' => 'System',
            'sender_role' => 'System',
            'message'     => 'STATUS_CHANGE:New',
        ]);

        return redirect()->route('admin.tickets.index')
            ->with('success', 'New support ticket created successfully!');
    }

    public function messages(Request $request, $ticketId = null)
    {
        $user = Auth::user();
        $currentAdminId = $user->user_id ?? $user->id;
        $adminDept = $user->department ?? 'IT';
        $filter = $request->query('status');
        $sort = $request->query('sort', 'newest');

        $query = Ticket::with(['user', 'replies', 'picAdmin']);

        if ($user->role !== 'Super Admin') {
            $query->where('pic', $currentAdminId);
        }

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

        $selectedId = $ticketId ?? $request->query('ticket_id');

        $activeTicket = null;
        if ($selectedId) {
            $activeTicket = Ticket::with(['user', 'replies', 'picAdmin'])->where('ticket_id', $selectedId)->first();
        } else if ($conversations->isNotEmpty()) {
            $activeTicket = $conversations->first();
        }

        return view('admin.messages.index', compact('adminDept', 'conversations', 'activeTicket'))
            ->with('tickets', $conversations);
    }

    public function replyMessage(Request $request, $ticketId, MicrosoftGraphMailService $graphMail)
    {
        $request->validate([
            'message'    => 'required|string',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048'
        ]);

        $ticket = Ticket::where('ticket_id', $ticketId)->firstOrFail();
        $user = Auth::user();

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('chat_attachments', 'public');
        }

        $senderName = $user->full_name ?? $user->name ?? 'Admin Support';

        TicketReply::create([
            'ticket_id'   => $ticketId,
            'user_id'     => $user->user_id ?? $user->id,
            'sender_name' => $senderName,
            'sender_role' => $user->role ?? 'Admin',
            'message'     => $request->message,
            'attachment'  => $attachmentPath,
        ]);

        $displayTicketNo = (str_starts_with($ticket->ticket_id, '#') ? '' : '#TC-') . $ticket->ticket_id;

        if ($ticket->user_id && $ticket->user_id != ($user->user_id ?? $user->id)) {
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

            $superAdminEmails = User::where('role', 'Super Admin')->pluck('email')->toArray();
            $ccEmails = array_unique(array_filter(array_merge($superAdminEmails, [$user->email ?? null])));

            if (!empty($ticket->pic)) {
                $picUser = User::where('user_id', $ticket->pic)->first();
                if ($picUser && !empty($picUser->email) && !in_array($picUser->email, $ccEmails)) {
                    $ccEmails[] = $picUser->email;
                }
            }

            $cleanMessage = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $request->message)));
            $htmlMessage  = nl2br(e($cleanMessage));

            $replyEmailBody = "
            <div style='font-family: Arial, Helvetica, sans-serif; color: #1e293b; line-height: 1.6;'>
                <p style='margin: 0 0 12px 0;'>Greetings <strong>" . e($ticket->user_name) . "</strong>,</p>
                <p style='margin: 0 0 12px 0;'><strong>" . e($senderName) . "</strong> replied to your ticket <strong>[{$displayTicketNo}]</strong>:</p>
                <p style='margin: 0 0 20px 0; color: #0f172a;'>{$htmlMessage}</p>
                <p style='margin: 0; font-size: 12px; color: #64748b;'>
                    -----------------------------------------<br>
                    Please reply directly to this email or through system to respond to your ticket.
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

        return redirect()->route('admin.messages.index', ['ticket_id' => $ticketId])
            ->with('success', 'Message sent successfully.');
    }

    public function myMessages(Request $request)
    {
        $user = Auth::user();
        $currentAdminId = $user->user_id ?? $user->id;
        $adminDept = $user->department ?? 'IT';
        $filter = $request->query('status');
        $sort = $request->query('sort', 'newest');

        $query = Ticket::with(['user', 'replies', 'picAdmin'])
                       ->where('user_id', $currentAdminId);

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
                                  ->where('user_id', $currentAdminId)
                                  ->where('ticket_id', $selectedId)
                                  ->first();
        } elseif ($conversations->isNotEmpty()) {
            $activeTicket = $conversations->first();
        }

        return view('admin.my-messages.index', compact('adminDept', 'conversations', 'activeTicket'))
            ->with('tickets', $conversations);
    }

    public function replyMyMessage(Request $request, $ticketId)
    {
        $request->validate([
            'message'    => 'required|string',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048'
        ]);

        $user = Auth::user();
        $currentAdminId = $user->user_id ?? $user->id;

        $ticket = Ticket::where('ticket_id', $ticketId)
                        ->where('user_id', $currentAdminId)
                        ->firstOrFail();

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('chat_attachments', 'public');
        }

        $senderName = $user->full_name ?? $user->name ?? 'Admin';

        TicketReply::create([
            'ticket_id'   => $ticketId,
            'user_id'     => $currentAdminId,
            'sender_name' => $senderName,
            'sender_role' => $user->role ?? 'Admin',
            'message'     => $request->message,
            'attachment'  => $attachmentPath,
        ]);

        $displayTicketNo = (str_starts_with($ticket->ticket_id, '#') ? '' : '#TC-') . $ticket->ticket_id;

        if (!empty($ticket->pic) && $ticket->pic != $currentAdminId) {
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

        return redirect()->route('admin.my-messages.index', ['ticket_id' => $ticketId])
            ->with('success', 'Message sent successfully.');
    }

    public function inventory(Request $request)
    {
        $user = Auth::user();
        $adminDept = $user->department ?? 'IT';

        $query = Inventory::with('user');

        if ($user->role !== 'Super Admin') {
            $query->where('department_id', $user->department_id);
        }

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

        return view('admin.inventory.index', compact('inventories', 'adminDept'));
    }

    public function createInventory()
    {
        $user = Auth::user();
        $adminDept = $user->department ?? 'IT';

        return view('admin.inventory.create', compact('adminDept'));
    }

    public function editInventory(Request $request, $id)
    {
        $user = Auth::user();
        $adminDept = $user->department ?? 'IT';

        $item = Inventory::where('item_id', $id)->firstOrFail();
        $rowNum = $request->query('row_num', $item->item_id);

        return view('admin.inventory.edit', compact('item', 'adminDept', 'rowNum'));
    }

    public function updateInventory(Request $request, $id)
    {
        $request->validate([
            'item_name'         => 'required|string|max:255',
            'item_type'         => 'required|string|max:255',
            'item_manufacturer' => 'required|string|max:255',
            'item_model'        => 'required|string|max:255',
            'serial_number'     => 'required|string|max:255',
            'item_status'       => 'required|in:Active,Inactive',
            'item_location'     => 'required|string|max:255',
            'item_attachment'   => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048', 
        ]);

        $item = Inventory::where('item_id', $id)->firstOrFail();

        $dataToUpdate = [
            'item_name'         => $request->item_name,
            'item_type'         => $request->item_type,
            'item_manufacturer' => $request->item_manufacturer,
            'item_model'        => $request->item_model,
            'serial_number'     => $request->serial_number,
            'item_status'       => $request->item_status,
            'item_location'     => $request->item_location,
        ];

        if ($request->hasFile('item_attachment')) {
            if ($item->item_attachment && Storage::disk('public')->exists($item->item_attachment)) {
                Storage::disk('public')->delete($item->item_attachment);
            }

            $dataToUpdate['item_attachment'] = $request->file('item_attachment')->store('inventories', 'public');
        }

        $item->update($dataToUpdate);

        return redirect()->route('admin.inventory.index')
            ->with('success', 'Inventory assets have been successfully updated!');
    }

    public function deleteAttachment($id)
    {
        $item = Inventory::where('item_id', $id)->firstOrFail();

        if ($item->item_attachment && Storage::disk('public')->exists($item->item_attachment)) {
            Storage::disk('public')->delete($item->item_attachment);
        }

        $item->update(['item_attachment' => null]);

        return redirect()->back()->with('success', 'Attachment deleted successfully!');
    }

    public function destroyInventory($id)
    {
        $item = Inventory::findOrFail($id);
        $item->delete();

        return redirect()->route('admin.inventory.index')
            ->with('success', 'Inventory asset successfully deleted!');
    }

    public function storeInventory(Request $request)
    {
        $user = Auth::user();

        $request->validate([
        'items'                     => 'required|array|min:1',
        'items.*.item_name'         => 'required|string|max:255',
        'items.*.item_type'         => 'required|string|max:255',
        'items.*.item_manufacturer' => 'required|string|max:255',
        'items.*.item_model'        => 'required|string|max:255',
        'items.*.serial_number'     => 'required|string|max:255',
        'items.*.item_location'     => 'required|string|max:255',
        'items.*.item_attachment'   => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
    ]);

        foreach ($request->items as $index => $itemData) {
        $attachmentPath = null;

        if ($request->hasFile("items.{$index}.item_attachment")) {
            $attachmentPath = $request->file("items.{$index}.item_attachment")
                                      ->store('inventories', 'public');
        }

            Inventory::create([
                'user_id'           => $user->user_id ?? $user->id, 
                'department_id'     => $user->department_id,         
                'item_name'         => $itemData['item_name'],
                'item_type'         => $itemData['item_type'],
                'item_manufacturer' => $itemData['item_manufacturer'],
                'item_model'        => $itemData['item_model'],
                'serial_number'     => $itemData['serial_number'],
                'item_location'     => $itemData['item_location'],
                'item_status'       => $itemData['item_status'],
                'item_attachment'   => $attachmentPath,
            ]);
        }

        return redirect()->route('admin.inventory.index')->with('success', 'New inventory asset(s) successfully registered!');
    }

    public function updateStatusFromPowerAutomate(Request $request)
    {
        $request->validate([
            'ticket_id' => 'required|string',
            'status'    => 'required|string',
        ]);

        $cleanId = trim(str_ireplace(['#TC-', '#'], '', $request->ticket_id));

        $ticket = Ticket::where('ticket_id', $request->ticket_id)
            ->orWhere('ticket_id', $cleanId)
            ->orWhere('ticket_id', '#TC-' . $cleanId)
            ->first();

        if (!$ticket) {
            return response()->json(['message' => 'Ticket not found'], 404);
        }

        $incomingStatus = strtolower(trim($request->status));

        if (in_array($incomingStatus, ['completed', 'complete', 'cancelled', 'canceled', 'close', 'closed'])) {
            $ticket->update([
                'status' => 'Close',
            ]);

            TicketReply::create([
                'ticket_id'   => $ticket->ticket_id,
                'sender_name' => 'System (Power Automate)',
                'sender_role' => 'System',
                'message'     => 'STATUS_CHANGE:Close',
            ]);
        }

        return response()->json([
            'success'    => true,
            'ticket_id'  => $ticket->ticket_id,
            'new_status' => $ticket->status,
        ]);
    }
}