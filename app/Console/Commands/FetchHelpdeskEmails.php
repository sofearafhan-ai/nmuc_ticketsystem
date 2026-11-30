<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MicrosoftGraphMailService;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Models\Notification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class FetchHelpdeskEmails extends Command
{
    protected $signature = 'helpdesk:fetch-emails';
    protected $description = 'Membaca e-mel masuk melalui Microsoft Graph API dan menukarnya kepada tiket atau balasan';

    public function handle(MicrosoftGraphMailService $graphMail)
    {
        $messages = $graphMail->getUnreadMessages(20);

        if (empty($messages)) {
            $this->info('Tiada e-mel baharu.');
            return;
        }

        foreach ($messages as $msg) {
            $messageId   = $msg['id'];
            $senderEmail = strtolower(trim($msg['from']['emailAddress']['address'] ?? ''));
            $senderName  = $msg['from']['emailAddress']['name'] ?? explode('@', $senderEmail)[0];
            $subject     = trim($msg['subject'] ?? '(No Subject)');

            if ($senderEmail === strtolower(config('services.microsoft.helpdesk_email'))) {
                $graphMail->markAsRead($messageId);
                continue;
            }

            $rawContent = $msg['body']['content'] ?? '';
            $plainText  = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $rawContent)));
            $cleanBody  = $this->extractLatestReply($plainText);

            $user = User::where('email', $senderEmail)->first();

            if (!$user) {
                $user = User::create([
                    'full_name'   => $senderName,
                    'nmuc_id'     => 'EMAIL-' . strtoupper(Str::random(5)),
                    'email'       => $senderEmail,
                    'password'    => Hash::make(Str::random(24)),
                    'role'        => 'Authentication User',
                    'user_status' => 'Active',
                ]);
            }

            if (preg_match('/\[(?:#TC-|Ticket #)([A-Z0-9]+)\]/i', $subject, $matches)) {
                $rawRef = $matches[1];
                $ticket = Ticket::where('ticket_id', $rawRef)
                    ->orWhere('ticket_id', '#TC-' . $rawRef)
                    ->first();

                if ($ticket) {
                    $displayTicketNo = str_starts_with($ticket->ticket_id, '#') ? $ticket->ticket_id : '#TC-' . $ticket->ticket_id;

                    TicketReply::create([
                        'ticket_id'   => $ticket->ticket_id,
                        'user_id'     => $user->user_id,
                        'sender_name' => $user->full_name,
                        'sender_role' => $user->role,
                        'message'     => $cleanBody,
                    ]);

                    $picUser = !empty($ticket->pic) ? User::where('user_id', $ticket->pic)->first() : null;
                    $superAdminEmails = User::where('role', 'Super Admin')->pluck('email')->toArray();

                    if (in_array($user->role, ['Admin', 'Super Admin'])) {
                        $ticket->update(['status' => 'Processing']);

                        if (!empty($ticket->user_email) && strtolower($ticket->user_email) !== $senderEmail) {
                            $ccList = array_merge($superAdminEmails, [$senderEmail, $picUser->email ?? null]);

                            $graphMail->sendMail(
                                $ticket->user_email,
                                "Re: [{$displayTicketNo}] {$ticket->title}",
                                "Greetings {$ticket->user_name},\n\n" .
                                "{$user->full_name} replied to your ticket ([{$displayTicketNo}]):\n\n" .
                                "\"{$cleanBody}\"\n\n" .
                                "---\nPlease reply all to this email to respond to your ticket.",
                                null,
                                $ccList
                            );
                        }
                    } else {
                        if (in_array($ticket->status, ['Pending', 'Close', 'Closed'])) {
                            $ticket->update(['status' => 'Processing']);
                        }

                        $targetEmail = ($picUser && !empty($picUser->email)) ? $picUser->email : ($superAdminEmails[0] ?? null);
                        $targetName  = ($picUser && !empty($picUser->full_name)) ? $picUser->full_name : 'Helpdesk Team';

                        if ($targetEmail && strtolower($targetEmail) !== $senderEmail) {
                            $ccList = array_merge($superAdminEmails, [$ticket->user_email]);

                            $graphMail->sendMail(
                                $targetEmail,
                                "Re: [{$displayTicketNo}] {$ticket->title}",
                                "Greetings {$targetName},\n\n" .
                                "{$user->full_name} replied to ticket ([{$displayTicketNo}]):\n\n" .
                                "\"{$cleanBody}\"\n\n" .
                                "---\nPlease reply all to this email to respond.",
                                null,
                                $ccList
                            );
                        }
                    }

                    $graphMail->markAsRead($messageId);
                    $this->info("Balasan ditambah ke tiket {$displayTicketNo}");
                    continue;
                }
            }

            $newTicket = Ticket::create([
                'ticket_id'   => '#TC-' . strtoupper(uniqid()),
                'user_name'   => $user->full_name,
                'user_email'  => $senderEmail,
                'title'       => $subject,
                'description' => nl2br(e($cleanBody)),
                'type'        => 'Incident',
                'category'    => 'Email Support',
                'date'        => now()->toDateString(),
                'status'      => 'New',
                'priority'    => 'Medium',
                'user_id'     => $user->user_id,
                'location'    => '-',
            ]);

            $newTicketNo = str_starts_with($newTicket->ticket_id, '#') ? $newTicket->ticket_id : '#TC-' . $newTicket->ticket_id;

            $superAdmins = User::where('role', 'Super Admin')->get();
            $superAdminEmails = [];

            foreach ($superAdmins as $admin) {
                Notification::create([
                    'user_id'              => $admin->user_id,
                    'notification_type'    => 'new_ticket',
                    'notification_title'   => 'New Email Ticket ' . $newTicketNo,
                    'notification_message' => $user->full_name . ' submitted via email: ' . $newTicket->title,
                    'notification_link'    => route('superadmin.tickets.edit', $newTicket->ticket_id),
                ]);

                if (!empty($admin->email)) {
                    $superAdminEmails[] = $admin->email;
                }
            }

            $graphMail->sendMail(
                $senderEmail,
                "Re: [{$newTicketNo}] {$newTicket->title}",
                "Greetings {$user->full_name},\n\n" .
                "Your ticket has been successfully registered in the NMUC Helpdesk system.\n" .
                "Ticket ID: [{$newTicketNo}]\n\n" .
                "Title: {$newTicket->title}\n" .
                "Category: {$newTicket->category}\n" .
                "Type: {$newTicket->type}\n" .
                "Location: {$newTicket->location}\n" .
                "Status Ticket: {$newTicket->status}\n\n" .
                "Please reply all to this email if you have any additional information.",
                null,
                $superAdminEmails
            );

            $graphMail->markAsRead($messageId);
            $this->info("Tiket baharu dicipta: {$newTicketNo}");
        }
    }

    private function extractLatestReply(string $text): string
    {
        $lines = explode("\n", $text);
        $cleanLines = [];
        foreach ($lines as $line) {
            if (preg_match('/^(On .+ wrote:|From:|Sent:|-----Original Message-----|---+)/i', trim($line))) {
                break;
            }
            $cleanLines[] = $line;
        }
        return trim(implode("\n", $cleanLines));
    }
}