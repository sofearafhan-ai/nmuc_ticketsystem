<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GuestTicketController extends Controller
{
    public function create()
    {
        return view('guest.tickets.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'required|string',
            'user_name'   => 'required|string|max:255',
            'user_email'  => 'required|email|max:255',
            'nmuc_email'  => ['required', 'email', 'max:255', function ($attribute, $value, $fail) {
                    $email = strtolower(trim($value));
                    if (!str_ends_with($email, '@nmuc.edu.my')) {
                        $fail('Please enter a valid NMUC email address (@nmuc.edu.my). ');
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
                'notification_title'   => 'New Guest Ticket #TC-' . $createdTicketId,
                'notification_message' => $request->user_name . ' submitted: ' . $request->title,
                'notification_link'    => $link,
            ]);
        }

        return redirect()->back()->with('success', 'Your password reset ticket has been submitted successfully to IT Department.');
    }
}