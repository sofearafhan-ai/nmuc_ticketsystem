<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Ticket;
use App\Models\Notification;
use Carbon\Carbon;

class SendTicketDueReminders extends Command
{
    protected $signature = 'tickets:due-reminders';
    protected $description = 'Send daily notifications for tickets nearing their due date (D-1), on their due date (D-Day), and those that are overdue, until they are closed.';

    public function handle()
    {
        $today = Carbon::today();

        $tickets = Ticket::whereNotIn('status', ['Close', 'Closed'])
            ->whereNotNull('due_date')
            ->get();

        $sentCount = 0;

        foreach ($tickets as $ticket) {
            if (empty($ticket->user_id)) {
                continue;
            }

            $dueDate = Carbon::parse($ticket->due_date)->startOfDay();
            $diffDays = $today->diffInDays($dueDate, false);

            $displayTicketNo = str_starts_with($ticket->ticket_id, '#')
                ? $ticket->ticket_id
                : '#TC-' . $ticket->ticket_id;

            if ($diffDays === 1) {
                $title   = "Due Tomorrow: {$displayTicketNo}";
                $message = "Your ticket '{$ticket->title}' is due tomorrow (" . $dueDate->format('d M Y') . ").";
                $type    = 'due_reminder_d1';
            } elseif ($diffDays === 0) {
                $title   = "Due Today (D-Day): {$displayTicketNo}";
                $message = "Your ticket '{$ticket->title}' is due today (" . $dueDate->format('d M Y') . ") and is still {$ticket->status}.";
                $type    = 'due_reminder_dday';
            } elseif ($diffDays < 0) {
                $overdueDays = abs($diffDays);
                $dayLabel = $overdueDays === 1 ? '1 day' : "{$overdueDays} days";
                $title   = "Overdue ({$dayLabel}): {$displayTicketNo}";
                $message = "Your ticket '{$ticket->title}' is overdue by {$dayLabel} (Due: " . $dueDate->format('d M Y') . ") and is still {$ticket->status}.";
                $type    = 'due_reminder_overdue';
            } else {
                continue;
            }

            $alreadySentToday = Notification::where('user_id', $ticket->user_id)
                ->where('notification_type', $type)
                ->where('notification_title', $title)
                ->whereDate('created_at', $today)
                ->exists();

            if ($alreadySentToday) {
                continue;
            }

            Notification::create([
                'user_id'              => $ticket->user_id,
                'notification_type'    => $type,
                'notification_title'   => $title,
                'notification_message' => $message,
                'notification_link'    => route('messages.index', ['ticket_id' => $ticket->ticket_id]),
                'is_read'              => 0,
            ]);

            $sentCount++;
        }

        $this->info("Done! {$sentCount} notification reminders have been sent.");
    }
}