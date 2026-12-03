<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MicrosoftGraphMailService;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Models\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SyncHelpdeskEmails extends Command
{
    protected $signature = 'helpdesk:sync-emails';
    protected $description = 'Sync incoming emails from Microsoft Graph into Helpdesk tickets and replies';

    public function handle(MicrosoftGraphMailService $graphMail)
    {
        $messages = $graphMail->getUnreadMessages(20);
        $helpdeskEmail = strtolower(trim($graphMail->getHelpdeskEmail()));

        foreach ($messages as $msg) {
            $messageId   = $msg['id'];
            $subject     = $msg['subject'] ?? 'No Subject';
            $senderEmail = strtolower(trim($msg['from']['emailAddress']['address'] ?? ''));
            $senderName  = $msg['from']['emailAddress']['name'] ?? $senderEmail;
            $rawBody     = $msg['body']['content'] ?? '';

            if ($senderEmail === $helpdeskEmail || empty($senderEmail)) {
                $graphMail->markAsRead($messageId);
                continue;
            }

            if (Str::contains($senderEmail, ['noreply', 'no-reply', 'postmaster', 'mailer-daemon', 'microsoftexchange'])) {
                $graphMail->markAsRead($messageId);
                continue;
            }

            $cleanBody = $this->extractLatestReply($rawBody);

            if (preg_match('/\[#?TC-([A-Za-z0-9\-]+)\]/i', $subject, $matches)) {

                $extractedId = $matches[1];
                $ticket = Ticket::where('ticket_id', $extractedId)
                    ->orWhere('ticket_id', '#TC-' . $extractedId)
                    ->first();

                if ($ticket) {
                    $attachmentPath = $this->saveFirstAttachment($msg['attachments'] ?? [], 'chat_attachments');

                    if (empty($cleanBody) && empty($attachmentPath)) {
                        $graphMail->markAsRead($messageId);
                        continue;
                    }

                    $senderUser = User::where('email', $senderEmail)->first();
                    $isTicketOwner = ($senderEmail === strtolower(trim($ticket->user_email ?? '')))
                        || ($senderUser && $senderUser->user_id == $ticket->user_id);

                    $replyUserId = $senderUser
                        ? $senderUser->user_id
                        : ($isTicketOwner ? $ticket->user_id : null);

                    $replyRole = $senderUser
                        ? ($senderUser->role ?? 'Guest')
                        : 'Guest';

                    $displaySenderName = $senderUser
                        ? ($senderUser->full_name ?? $senderUser->name ?? $senderName)
                        : $senderName;

                    TicketReply::create([
                        'ticket_id'   => $ticket->ticket_id,
                        'user_id'     => $replyUserId,
                        'sender_name' => $displaySenderName,
                        'sender_role' => $replyRole,
                        'message'     => !empty($cleanBody) ? nl2br(e($cleanBody)) : '(Attachment)',
                        'attachment'  => $attachmentPath,
                    ]);

                    $isStaffReply = $senderUser && in_array($senderUser->role, ['Admin', 'Super Admin']) && !$isTicketOwner;

                    if ($isStaffReply) {
                        if (!empty($ticket->user_id)) {
                            $ticketOwner = User::where('user_id', $ticket->user_id)->first();
                            $ownerLink = route('messages.index', ['ticket_id' => $ticket->ticket_id]);

                            if ($ticketOwner) {
                                if ($ticketOwner->role === 'Super Admin') {
                                    $ownerLink = route('superadmin.my-messages.index', ['ticket_id' => $ticket->ticket_id]);
                                } elseif ($ticketOwner->role === 'Admin') {
                                    $ownerLink = route('admin.my-messages.index', ['ticket_id' => $ticket->ticket_id]);
                                }
                            }

                            $displayTicketNo = str_starts_with($ticket->ticket_id, '#') ? $ticket->ticket_id : '#TC-' . $ticket->ticket_id;

                            Notification::create([
                                'user_id'              => $ticket->user_id,
                                'notification_type'    => 'admin_reply',
                                'notification_title'   => "New Reply on {$displayTicketNo}",
                                'notification_message' => "{$displaySenderName} replied: " . Str::limit($cleanBody, 60),
                                'notification_link'    => $ownerLink,
                            ]);
                        }
                    } else {
                        $this->notifyAdmins($ticket, $displaySenderName, $cleanBody, true);
                    }
                }
            } else {
                $ticketAttachment = $this->saveFirstAttachment($msg['attachments'] ?? [], 'tickets');
                $existingUser = User::where('email', $senderEmail)->first();

                $ticket = Ticket::create([
                    'user_id'       => $existingUser ? $existingUser->user_id : null,
                    'user_name'     => $existingUser ? ($existingUser->full_name ?? $senderName) : $senderName,
                    'user_email'    => $senderEmail,
                    'title'         => $subject,
                    'description'   => nl2br(e($cleanBody)),
                    'type'          => 'Request',
                    'category'      => 'Others',
                    'priority'      => 'Medium',
                    'location'      => 'Via Email',
                    'department_id' => 2,
                    'status'        => 'New',
                    'date'          => now()->format('Y-m-d'),
                    'image'         => $ticketAttachment,
                ]);

                $displayTicketNo = str_starts_with($ticket->ticket_id, '#') ? $ticket->ticket_id : '#TC-' . $ticket->ticket_id;

                TicketReply::create([
                    'ticket_id'   => $ticket->ticket_id,
                    'user_id'     => $ticket->user_id,
                    'sender_name' => 'System',
                    'sender_role' => 'System',
                    'message'     => 'STATUS_CHANGE:New',
                ]);

                $superAdminEmails = User::where('role', 'Super Admin')->pluck('email')->toArray();
                $htmlBody         = nl2br(e($cleanBody));
                $openingDate      = now()->format('Y-m-d H:i');

                $emailBody = "
                <div style='font-family: Arial, Helvetica, sans-serif; color: #1e293b; max-width: 640px; margin: 0 auto; line-height: 1.5;'>
                    <p style='margin-bottom: 16px;'>Greetings <strong>" . e($senderName) . "</strong>,</p>
                    <p style='margin-bottom: 20px;'>Thank you for contacting <strong>NMUC Helpdesk</strong>. Your email has been logged as Ticket <strong>[{$displayTicketNo}]</strong>. Below are your ticket details:</p>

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
                                <td style='padding: 10px 20px; color: #0f172a;'>" . e($senderName) . " (" . e($senderEmail) . ")</td>
                            </tr>
                            <tr style='border-bottom: 1px solid #e2e8f0;'>
                                <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Department</td>
                                <td style='padding: 10px 20px; color: #0f172a;'>Information Technology</td>
                            </tr>
                            <tr style='border-bottom: 1px solid #e2e8f0;'>
                                <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Status</td>
                                <td style='padding: 10px 20px;'>
                                    <span style='background-color: #d1fae5; color: #047857; padding: 3px 10px; border-radius: 999px; font-weight: bold; font-size: 12px;'>New</span>
                                </td>
                            </tr>
                            <tr style='border-bottom: 1px solid #e2e8f0;'>
                                <td style='padding: 10px 20px; font-weight: bold; color: #475569; background-color: #f8fafc;'>Title</td>
                                <td style='padding: 10px 20px; color: #0f172a; font-weight: bold;'>" . e($subject) . "</td>
                            </tr>
                            <tr>
                                <td style='padding: 12px 20px; font-weight: bold; color: #475569; background-color: #f8fafc; vertical-align: top;'>Message</td>
                                <td style='padding: 12px 20px; color: #334155;'>{$htmlBody}</td>
                            </tr>
                        </table>
                    </div>

                    <div style='margin-top: 20px; padding-top: 14px; border-top: 1px dashed #cbd5e1; font-size: 12px; color: #64748b;'>
                        -----------------------------------------<br>
                        Please reply directly to this email if you have any further updates. Your reply will automatically appear in our helpdesk system.
                    </div>
                </div>";

                $graphMail->sendMail(
                    $senderEmail,
                    "[{$displayTicketNo}] {$subject}",
                    $emailBody,
                    null,
                    $superAdminEmails
                );

                $this->notifyAdmins($ticket, $senderName, $subject, false);
            }

            $graphMail->markAsRead($messageId);
        }

        $this->info('Helpdesk emails synced successfully.');
    }

    private function extractLatestReply(string $htmlContent): string
    {
        $htmlContent = preg_replace('/<(style|head)\b[^>]*>.*?<\/\1>/is', '', $htmlContent);

        $text = strip_tags(str_ireplace(
            ['<br>', '<br/>', '<br />', '</p>', '</div>', '</tr>', '<hr>', '<hr/>', '<hr />'],
            "\n",
            $htmlContent
        ));
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');

        $cutMarkers = [
            '-----------------------------------------',
            '=========================================',
            '________________________________',
            'Greetings ',
            'Ticket Details (#TC-',
            'Ticket Assigned (#TC-',
        ];

        foreach ($cutMarkers as $marker) {
            $pos = stripos($text, $marker);
            if ($pos !== false) {
                $text = substr($text, 0, $pos);
            }
        }

        $text = preg_replace('/\bFrom:\s*Helpdesk.*$/is', '', $text);
        $text = preg_replace('/(?:\r?\n|\s*)From:\s*[^\r\n]+(?:\r?\nSent:|\r?\nDate:|\r?\nTo:).*$/is', '', $text);
        $text = preg_replace('/\r?\nOn\s.+wrote:.*$/is', '', $text);

        return trim($text);
    }

    private function saveFirstAttachment(array $attachments, string $folder): ?string
    {
        foreach ($attachments as $att) {
            if (($att['@odata.type'] ?? '') === '#microsoft.graph.fileAttachment' && !empty($att['contentBytes'])) {
                $ext = strtolower(pathinfo($att['name'] ?? '', PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'])) {
                    $fileName = $folder . '/' . Str::random(20) . '.' . $ext;
                    Storage::disk('public')->put($fileName, base64_decode($att['contentBytes']));
                    return $fileName;
                }
            }
        }
        return null;
    }

    private function notifyAdmins(Ticket $ticket, string $senderName, string $previewText, bool $isReply = false): void
    {
        $displayTicketNo = str_starts_with($ticket->ticket_id, '#') ? $ticket->ticket_id : '#TC-' . $ticket->ticket_id;

        if ($isReply && !empty($ticket->pic)) {
            $picUser = User::where('user_id', $ticket->pic)->first();
            if ($picUser) {
                $link = ($picUser->role === 'Super Admin')
                    ? route('superadmin.messages.index', ['ticket_id' => $ticket->ticket_id])
                    : route('admin.messages.index', ['ticket_id' => $ticket->ticket_id]);

                Notification::create([
                    'user_id'              => $picUser->user_id,
                    'notification_type'    => 'user_reply',
                    'notification_title'   => "Email Reply on {$displayTicketNo}",
                    'notification_message' => "{$senderName}: " . Str::limit($previewText, 60),
                    'notification_link'    => $link,
                ]);
            }
            return;
        }

        $admins = User::where('role', 'Super Admin')
            ->orWhere(function ($q) use ($ticket) {
                $q->where('role', 'Admin')->where('department_id', $ticket->department_id);
            })->get();

        foreach ($admins as $admin) {
            $link = ($admin->role === 'Super Admin')
                ? route('superadmin.tickets.edit', $ticket->ticket_id)
                : route('admin.tickets.edit', $ticket->ticket_id);

            Notification::create([
                'user_id'              => $admin->user_id,
                'notification_type'    => 'new_ticket',
                'notification_title'   => $isReply ? "Email Reply on {$displayTicketNo}" : "New Email Ticket {$displayTicketNo}",
                'notification_message' => "{$senderName}: " . Str::limit($previewText, 60),
                'notification_link'    => $link,
            ]);
        }
    }
}