<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Webklex\IMAP\Facades\Client;
use App\Models\Ticket;
use App\Models\TicketReply; 
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class FetchHelpdeskEmails extends Command
{
    protected $signature = 'helpdesk:fetch-emails';
    protected $description = 'Reading incoming emails and converting them into tickets or replies within the system';

    public function handle()
    {
        $client = Client::account('default');
        $client->connect();

        $inbox = $client->getFolder('INBOX');
        $messages = $inbox->messages()->unseen()->get();

        foreach ($messages as $message) {
            $senderEmail = strtolower($message->getFrom()[0]->mail);
            $senderName  = $message->getFrom()[0]->personal ?: explode('@', $senderEmail)[0];
            $subject     = (string) $message->getSubject();
            $body        = $message->hasTextBody() ? $message->getTextBody() : strip_tags($message->getHTMLBody());

            $cleanBody = $this->extractLatestReply($body);

            $user = User::firstOrCreate(
                ['email' => $senderEmail],
                [
                    'name'     => $senderName,
                    'password' => bcrypt(Str::random(24)),
                    'role'     => 'Authentication User',
                ]
            );

            if (preg_match('/\[Ticket #(\d+)\]/i', $subject, $matches)) {
                $ticketId = $matches[1];
                $ticket = Ticket::where('ticket_id', $ticketId)->first();

                if ($ticket) {
                    TicketReply::create([
                        'ticket_id'   => $ticket->ticket_id,
                        'user_id'     => $user->id,
                        'sender_name' => $user->name,
                        'sender_role' => $user->role, 
                        'message'     => $cleanBody,
                    ]);

                    if (in_array($ticket->status, ['Pending', 'Close'])) {
                        $ticket->update(['status' => 'Processing']);
                    }

                    $message->setFlag('Seen');
                    continue;
                }
            }

            $newTicket = Ticket::create([
                'user_name'   => $user->name,
                'user_email'  => $senderEmail,
                'title'       => $subject ?: '(No Subject)',
                'description' => $cleanBody,
                'type'        => 'Incident',
                'category'    => 'Email Support',
                'date'        => now()->toDateString(),
                'status'      => 'New',
                'priority'    => 'Medium',
                'user_id'     => $user->id,
            ]);

            TicketReply::create([
                'ticket_id'   => $newTicket->ticket_id,
                'user_id'     => $user->id,
                'sender_name' => $user->name,
                'sender_role' => $user->role,
                'message'     => $cleanBody,
            ]);

            Mail::raw(
                "Greetings {$user->name},\n\nYour ticket has been successfully registered in the NMUC Helpdesk system.\nReference No.: [#TC-{$newTicket->ticket_id}]\n\nPlease reply to this email if you have any additional information.",
                function ($mail) use ($senderEmail, $newTicket) {
                    $mail->to($senderEmail)
                         ->subject("Re: [#TC-{$newTicket->ticket_id}] {$newTicket->title}");
                }
            );

            $message->setFlag('Seen');
        }

        $this->info('Email check complete.');
    }

    private function extractLatestReply($text)
    {
        $lines = explode("\n", $text);
        $cleanLines = [];
        foreach ($lines as $line) {
            if (preg_match('/^(On .+ wrote:|From:|-----Original Message-----)/i', trim($line))) {
                break;
            }
            $cleanLines[] = $line;
        }
        return trim(implode("\n", $cleanLines));
    }
}