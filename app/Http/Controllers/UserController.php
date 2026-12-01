<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Department;
use App\Models\User;
use App\Models\Notification;
use App\Exports\User\TicketsExport;
use App\Services\MicrosoftGraphMailService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class UserController extends Controller
{
    // ==========================================
    // 1. EXPORT FUNCTION
    // ==========================================
    public function export(Request $request)
    {
        $fileName = 'my_tickets_report_' . date('Y_m_d_His') . '.xlsx';
        return Excel::download(new TicketsExport($request), $fileName);
    }

    public function exportTickets(Request $request)
    {
        return $this->export($request);
    }

    // ==========================================
    // 2. MESSAGES PAGE
    // ==========================================
    public function messagesIndex(Request $request)
    {
        $query = Ticket::with(['replies'])
            ->where('user_id', Auth::id());

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('ticket_id', 'like', "%{$search}%");
            });
        }

        if ($request->status == 'Open') {
            $query->whereIn('status', ['New', 'Processing', 'Pending']);
        } elseif ($request->status == 'Closed') {
            $query->whereIn('status', ['Close', 'Closed']);
        }

        if ($request->sort == 'oldest') {
            $query->oldest();
        } else {
            $query->latest();
        }

        $conversations = $query->get();

        $selectedId = $request->ticket_id ?? ($conversations->first()->ticket_id ?? null);
        $activeTicket = $selectedId
            ? Ticket::with(['replies'])->where('ticket_id', $selectedId)->where('user_id', Auth::id())->first()
            : null;

        $replyName = Auth::user()->name;
        $adminDept = Auth::user()->department ?? null;

        $userTicketQuery = Ticket::where('user_id', Auth::id());

        $userTicketStats = [
            'new'        => (clone $userTicketQuery)->where('status', 'New')->count(),
            'processing' => (clone $userTicketQuery)->where('status', 'Processing')->count(),
            'pending'    => (clone $userTicketQuery)->where('status', 'Pending')->count(),
            'close'      => (clone $userTicketQuery)->whereIn('status', ['Close', 'Closed'])->count(),
            'total'      => (clone $userTicketQuery)->count(),
        ];

        return view('user.messages.index', compact('conversations', 'activeTicket', 'replyName', 'adminDept', 'userTicketStats'));
    }

    public function messagesReply(Request $request, $ticketId, MicrosoftGraphMailService $graphMail)
    {
        $ticket = Ticket::where('ticket_id', $ticketId)->firstOrFail();

        if (in_array($ticket->status, ['Close', 'Closed'])) {
            return redirect()->back()->with('error', 'This ticket is closed and cannot receive replies.');
        }

        $request->validate([
            'message'    => 'required|string',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('replies', 'public');
        }

        $senderName = Auth::user()->full_name ?? Auth::user()->name;

        $ticket->replies()->create([
            'user_id'     => Auth::id(),
            'sender_name' => $senderName,
            'sender_role' => Auth::user()->role ?? 'Staff',
            'message'     => $request->message,
            'attachment'  => $attachmentPath,
        ]);

        $displayTicketNo    = (str_starts_with($ticket->ticket_id, '#') ? '' : '#TC-') . $ticket->ticket_id;
        $fullAttachmentPath = $attachmentPath ? storage_path('app/public/' . $attachmentPath) : null;
        $plainMessage       = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $request->message)));
        $htmlMessage        = nl2br(e($plainMessage));

        $superAdminEmails = User::where('role', 'Super Admin')->pluck('email')->toArray();

        if (!empty($ticket->pic)) {
            $picUser = User::where('user_id', $ticket->pic)->first();
            if ($picUser) {
                $link = ($picUser->role === 'Super Admin')
                    ? route('superadmin.messages.index', ['ticket_id' => $ticket->ticket_id])
                    : route('admin.messages.index', ['ticket_id' => $ticket->ticket_id]);

                Notification::create([
                    'user_id'              => $picUser->user_id,
                    'notification_type'    => 'new_reply',
                    'notification_title'   => 'New Reply on ' . $displayTicketNo,
                    'notification_message' => $senderName . ' replied: ' . Str::limit($plainMessage, 60),
                    'notification_link'    => $link,
                ]);

                if (!empty($picUser->email)) {
                    $emailBody = "
                    <div style='font-family: Arial, Helvetica, sans-serif; color: #1e293b; line-height: 1.6;'>
                        <p style='margin: 0 0 12px 0;'>Greetings <strong>" . e($picUser->full_name ?? $picUser->name) . "</strong>,</p>
                        <p style='margin: 0 0 12px 0;'><strong>" . e($senderName) . "</strong> replied to ticket (<strong>[{$displayTicketNo}]</strong>):</p>
                        <p style='margin: 0 0 20px 0; color: #0f172a;'>{$htmlMessage}</p>
                        <p style='margin: 0; font-size: 12px; color: #64748b;'>
                            -----------------------------------------<br>
                            Please reply directly to this email or through system to respond to your ticket.
                        </p>
                    </div>";

                    $graphMail->sendMail(
                        $picUser->email,
                        "Re: [{$displayTicketNo}] {$ticket->title}",
                        $emailBody,
                        $fullAttachmentPath,
                        array_merge($superAdminEmails, [$ticket->user_email])
                    );
                }
            }
        } else {
            $superAdmins = User::where('role', 'Super Admin')->get();
            foreach ($superAdmins as $sa) {
                Notification::create([
                    'user_id'              => $sa->user_id,
                    'notification_type'    => 'new_reply',
                    'notification_title'   => 'New Reply on ' . $displayTicketNo,
                    'notification_message' => $senderName . ' replied: ' . Str::limit($plainMessage, 60),
                    'notification_link'    => route('superadmin.messages.index', ['ticket_id' => $ticket->ticket_id]),
                ]);
            }

            $primarySa = $superAdmins->first();
            if ($primarySa && !empty($primarySa->email)) {
                $emailBody = "
                <div style='font-family: Arial, Helvetica, sans-serif; color: #1e293b; line-height: 1.6;'>
                    <p style='margin: 0 0 12px 0;'>Greetings <strong>" . e($primarySa->full_name ?? $primarySa->name) . "</strong>,</p>
                    <p style='margin: 0 0 12px 0;'><strong>" . e($senderName) . "</strong> replied to ticket (<strong>[{$displayTicketNo}]</strong>):</p>
                    <p style='margin: 0 0 20px 0; color: #0f172a;'>{$htmlMessage}</p>
                    <p style='margin: 0; font-size: 12px; color: #64748b;'>
                        -----------------------------------------<br>
                        Please reply all to this email or log in to the helpdesk portal to respond.
                    </p>
                </div>";

                $graphMail->sendMail(
                    $primarySa->email,
                    "Re: [{$displayTicketNo}] {$ticket->title}",
                    $emailBody,
                    $fullAttachmentPath,
                    array_merge($superAdminEmails, [$ticket->user_email])
                );
            }
        }

        return redirect()->route('messages.index', ['ticket_id' => $ticketId])
            ->with('success', 'Message sent successfully!');
    }

    // ==========================================
    // 3. TICKET LIST PAGE
    // ==========================================
    public function ticketsIndex(Request $request)
    {
        $query = Ticket::with('department')->where('user_id', Auth::id());

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('ticket_id', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('department')) {
            $query->where('department_id', $request->department);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('month')) {
            $query->whereMonth('created_at', $request->month);
        }

        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }

        $tickets = $query->latest()->paginate(10)->withQueryString();

        $categories  = ['Hardware', 'Software', 'Network', 'Facility', 'Others'];
        $types       = ['Incident', 'Request'];
        $priorities  = ['Low', 'Medium', 'High', 'Urgent'];
        $statuses    = ['New', 'Processing', 'Pending', 'Close'];
        $departments = Department::all();

        $locations = Ticket::whereNotNull('location')->distinct()->pluck('location');

        return view('user.tickets.index', compact('tickets', 'categories', 'types', 'priorities', 'statuses', 'departments', 'locations'));
    }

    public function destroyTicket($ticketId)
    {
        $ticket = Ticket::where('ticket_id', $ticketId)->firstOrFail();
        $ticket->delete();

        return redirect()->back()->with('success', 'Ticket successfully deleted!');
    }

    // ==========================================
    // 4. NEW TICKET PAGE
    // ==========================================
    public function ticketsCreate()
    {
        $departments = Department::all();
        $categories  = ['Hardware', 'Software', 'Network', 'Facility', 'Others'];
        $types       = ['Incident', 'Request'];
        $priorities  = ['Low', 'Medium', 'High', 'Urgent'];

        return view('user.tickets.create', compact('departments', 'categories', 'types', 'priorities'));
    }

    public function ticketsStore(Request $request, MicrosoftGraphMailService $graphMail)
    {
        $request->validate([
            'title'         => 'required|string|max:255',
            'category'      => 'required|string',
            'type'          => 'nullable|string',
            'priority'      => 'required|string',
            'department_id' => 'required',
            'location'      => 'required|string',
            'description'   => 'required|string',
            'image'         => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('tickets', 'public');
        }

        $user     = Auth::user();
        $userName = $user->full_name ?? $user->name;

        $ticket = Ticket::create([
            'ticket_id'     => '#TC-' . strtoupper(uniqid()),
            'user_id'       => Auth::id(),
            'user_name'     => $userName,
            'user_email'    => $user->email,
            'title'         => $request->title,
            'category'      => $request->category,
            'type'          => $request->type ?? 'Incident',
            'priority'      => $request->priority,
            'department_id' => $request->department_id,
            'location'      => $request->location,
            'description'   => $request->description,
            'status'        => 'New',
            'image'         => $imagePath,
            'date'          => now(),
        ]);

        $createdTicketId = $ticket->ticket_id;
        $displayTicketNo = str_starts_with($createdTicketId, '#') ? $createdTicketId : '#TC-' . $createdTicketId;

        $ticket->replies()->create([
            'user_id'     => Auth::id(),
            'sender_name' => 'System',
            'sender_role' => 'System',
            'message'     => 'STATUS_CHANGE:New',
        ]);

        $recipients = User::where('role', 'Super Admin')
            ->orWhere(function ($q) use ($request) {
                $q->where('role', 'Admin')
                  ->where('department_id', $request->department_id);
            })
            ->get();

        foreach ($recipients as $recipient) {
            if ($recipient->user_id != Auth::id()) {
                $link = ($recipient->role === 'Super Admin')
                    ? route('superadmin.tickets.edit', $createdTicketId)
                    : route('admin.tickets.edit', $createdTicketId);

                Notification::create([
                    'user_id'              => $recipient->user_id,
                    'notification_type'    => 'new_ticket',
                    'notification_title'   => 'New Ticket ' . $displayTicketNo,
                    'notification_message' => $userName . ' submitted: ' . $request->title,
                    'notification_link'    => $link,
                ]);
            }
        }

        if (!empty($user->email)) {
            $fullAttachmentPath = $imagePath ? storage_path('app/public/' . $imagePath) : null;
            $superAdminEmails   = User::where('role', 'Super Admin')->pluck('email')->toArray();
            $department         = Department::find($request->department_id);
            $departmentName     = $department->department_name ?? '-';
            $ticketType         = $request->type ?? 'Incident';
            $openingDate        = now()->format('Y-m-d H:i');

            $plainDescription = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $request->description)));
            $htmlDescription  = nl2br(e($plainDescription));

            $emailBody = "
            <div style='font-family: Arial, Helvetica, sans-serif; color: #1e293b; max-width: 640px; margin: 0 auto; line-height: 1.5;'>
                <p style='margin-bottom: 16px;'>Greetings <strong>" . e($userName) . "</strong>,</p>
                <p style='margin-bottom: 20px;'>Your support ticket has been opened in <strong>NMUC Helpdesk</strong>. Below is a copy of your submitted details:</p>

                <div style='border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; background-color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                    <div style='background-color: #f97316; color: #ffffff; padding: 14px 20px; font-weight: bold; font-size: 15px;'>
                        Ticket Details ({$displayTicketNo})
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
                            <td style='padding: 10px 20px; color: #0f172a;'>" . e($userName) . " (" . e($user->email) . ")</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Department</td>
                            <td style='padding: 10px 20px; color: #0f172a;'>" . e($departmentName) . "</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Type</td>
                            <td style='padding: 10px 20px; color: #0f172a;'>" . e($ticketType) . "</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Category</td>
                            <td style='padding: 10px 20px; color: #0f172a;'>" . e($request->category) . "</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Priority</td>
                            <td style='padding: 10px 20px; color: #0f172a;'>" . e($request->priority) . "</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Location</td>
                            <td style='padding: 10px 20px; color: #0f172a;'>" . e($request->location) . "</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Status</td>
                            <td style='padding: 10px 20px;'>
                                <span style='background-color: #d1fae5; color: #047857; padding: 3px 10px; border-radius: 999px; font-weight: bold; font-size: 12px;'>New</span>
                            </td>
                        </tr>
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Title</td>
                            <td style='padding: 10px 20px; color: #0f172a; font-weight: bold;'>" . e($request->title) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 12px 20px; font-weight: bold; color: #475569; background-color: #f8fafc; vertical-align: top;'>Description</td>
                            <td style='padding: 12px 20px; color: #334155;'>{$htmlDescription}</td>
                        </tr>
                    </table>
                </div>

                <div style='margin-top: 20px; padding-top: 14px; border-top: 1px dashed #cbd5e1; font-size: 12px; color: #64748b;'>
                    -----------------------------------------<br>
                    Please reply directly to this email if you have any further updates. Your reply will automatically appear in our helpdesk system.
                </div>
            </div>";

            $graphMail->sendMail(
                $user->email,
                "[{$displayTicketNo}] {$request->title}",
                $emailBody,
                $fullAttachmentPath,
                $superAdminEmails
            );
        }

        return redirect()->route('messages.index', ['ticket_id' => $ticket->ticket_id])
            ->with('success', 'New ticket successfully created!');
    }
}