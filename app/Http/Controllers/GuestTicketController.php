<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Models\Notification;
use App\Services\MicrosoftGraphMailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GuestTicketController extends Controller
{
    public function create()
    {
        return view('guest.tickets.create');
    }

    public function store(Request $request, MicrosoftGraphMailService $graphMail)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'required|string',
            'user_name'   => 'required|string|max:255',
            'user_email'  => 'required|email|max:255',
            'nmuc_email'  => ['required', 'email', 'max:255', function ($attribute, $value, $fail) {
                    $email = strtolower(trim($value));
                    if (!Str::endsWith($email, ['@nmuc.edu.my', '@student.nmuc.edu.my'])) {
                        $fail('Please enter a valid NMUC email address (@nmuc.edu.my or @student.nmuc.edu.my).');
                    }
                },
            ],
            'id'          => 'required|string|max:255',
            'type'        => 'required|in:Incident,Request',
            'category'    => 'required|string',
            'priority'    => 'required|in:Low,Medium,High,Urgent',
            'image'       => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $nmucEmail = strtolower(trim($request->nmuc_email));

        $nmucUser = User::where('email', $nmucEmail)->first();

        if (!$nmucUser) {
            $nmucUser = User::create([
                'full_name'   => $request->user_name,
                'nmuc_id'     => $request->id ?? $request->nmuc_id,
                'email'       => $nmucEmail,
                'password'    => Hash::make(Str::random(24)),
                'role'        => 'Authentication User',
                'user_status' => 'Active',
            ]);
        }

        $itDepartmentId = 2;

        $imageName = null;
        if ($request->hasFile('image')) {
            $imageName = $request->file('image')->store('tickets', 'public');
        }

        $fullDescription = "<p><strong>Title:</strong> " . e($request->title) . "</p>" .
                           "<p><strong>Student ID:</strong> " . e($request->id) . "</p>" .
                           "<p><strong>NMUC Email:</strong> " . e($request->nmuc_email) . "</p>" .
                           "<hr><br>" . $request->description;

        $ticket = Ticket::create([
            'user_name'     => $request->user_name,
            'user_email'    => $request->user_email,
            'title'         => $request->title,
            'description'   => $fullDescription,
            'image'         => $imageName,
            'type'          => $request->type,
            'category'      => $request->category,
            'date'          => now()->format('Y-m-d'),
            'status'        => 'New',
            'priority'      => $request->priority,
            'user_id'       => $nmucUser->user_id,
            'department_id' => $itDepartmentId,
            'location'      => $request->location ?? '-',
        ]);

        $createdTicketId = $ticket->ticket_id ?? $ticket->id;
        $displayTicketNo = (str_starts_with($createdTicketId, '#') ? '' : '#TC-') . $createdTicketId;

        TicketReply::create([
            'ticket_id'   => $createdTicketId,
            'user_id'     => $nmucUser->user_id,
            'sender_name' => 'System',
            'sender_role' => 'System',
            'message'     => 'STATUS_CHANGE:New',
        ]);

        $recipients = User::where('role', 'Super Admin')
            ->orWhere(function ($q) use ($itDepartmentId) {
                $q->where('role', 'Admin')
                  ->where('department_id', $itDepartmentId);
            })
            ->get();

        foreach ($recipients as $recipient) {
            $link = ($recipient->role === 'Super Admin')
                ? route('superadmin.tickets.edit', $createdTicketId)
                : route('admin.tickets.edit', $createdTicketId);

            Notification::create([
                'user_id'              => $recipient->user_id,
                'notification_type'    => 'new_ticket',
                'notification_title'   => 'New Guest Ticket ' . $displayTicketNo,
                'notification_message' => $request->user_name . ' submitted: ' . $request->title,
                'notification_link'    => $link,
            ]);
        }

        $rawPath            = $imageName ? storage_path('app/public/' . $imageName) : null;
        $fullAttachmentPath = ($rawPath && file_exists($rawPath)) ? $rawPath : null;
        $superAdminEmails   = User::where('role', 'Super Admin')->pluck('email')->toArray();
        $ccEmails           = array_values(array_diff(array_unique(array_filter($superAdminEmails)), [strtolower(trim($request->user_email))]));

        $plainDescription = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $request->description)));
        $htmlDescription  = nl2br(e($plainDescription));
        $openingDate      = now()->format('Y-m-d H:i');

        $emailBody = "
        <div style='font-family: Arial, Helvetica, sans-serif; color: #1e293b; max-width: 640px; margin: 0 auto; line-height: 1.5;'>
            <p style='margin-bottom: 16px;'>Greetings <strong>" . e($request->user_name) . "</strong>,</p>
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
                        <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Name</td>
                        <td style='padding: 10px 20px; color: #0f172a;'>" . e($request->user_name) . "</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #e2e8f0;'>
                        <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Personal Email</td>
                        <td style='padding: 10px 20px; color: #0f172a;'>" . e($request->user_email) . "</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #e2e8f0;'>
                        <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>NMUC Email</td>
                        <td style='padding: 10px 20px; color: #0f172a;'>" . e($request->nmuc_email) . "</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #e2e8f0;'>
                        <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Student ID</td>
                        <td style='padding: 10px 20px; color: #0f172a;'>" . e($request->id) . "</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #e2e8f0;'>
                        <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Department</td>
                        <td style='padding: 10px 20px; color: #0f172a;'>Information Technology</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #e2e8f0;'>
                        <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Type</td>
                        <td style='padding: 10px 20px; color: #0f172a;'>" . e($request->type) . "</td>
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
            $request->user_email,
            "[{$displayTicketNo}] {$request->title}",
            $emailBody,
            $fullAttachmentPath,
            $ccEmails
        );

        return redirect()->back()->with('success', "Your password reset ticket ({$displayTicketNo}) has been submitted successfully to IT Department.");
    }
}