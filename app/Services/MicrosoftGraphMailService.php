<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Exception;

class MicrosoftGraphMailService
{
    protected string $tenantId;
    protected string $clientId;
    protected string $clientSecret;
    protected string $helpdeskEmail;

    public function __construct()
    {
        $this->tenantId      = config('services.microsoft.tenant');
        $this->clientId      = config('services.microsoft.client_id');
        $this->clientSecret  = config('services.microsoft.client_secret');
        $this->helpdeskEmail = config('services.microsoft.helpdesk_email');
    }

    public function getAccessToken(): string
    {
        return Cache::remember('ms_graph_mail_token', 3000, function () {
            $response = Http::asForm()->post(
                "https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token",
                [
                    'client_id'     => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'scope'         => 'https://graph.microsoft.com/.default',
                    'grant_type'    => 'client_credentials',
                ]
            );

            if ($response->failed()) {
                throw new Exception('Gagal mendapatkan token Microsoft Graph: ' . $response->body());
            }

            return $response->json('access_token');
        });
    }

    public function getHelpdeskEmail(): string
    {
        return $this->helpdeskEmail;
    }

    public function getUnreadMessages(int $limit = 20): array
    {
        $token = $this->getAccessToken();

        $response = Http::withToken($token)
            ->get("https://graph.microsoft.com/v1.0/users/{$this->helpdeskEmail}/mailFolders/inbox/messages", [
                '$filter'  => 'isRead eq false',
                '$expand'  => 'attachments',
                '$top'     => $limit,
                '$orderby' => 'receivedDateTime asc',
            ]);

        if ($response->failed()) {
            throw new Exception('Gagal membaca peti masuk Microsoft Graph: ' . $response->body());
        }

        return $response->json('value') ?? [];
    }

    public function markAsRead(string $messageId): void
    {
        $token = $this->getAccessToken();

        Http::withToken($token)
            ->patch("https://graph.microsoft.com/v1.0/users/{$this->helpdeskEmail}/messages/{$messageId}", [
                'isRead' => true,
            ]);
    }

    protected function findLatestMessageIdByTicketTag(string $token, string $ticketTag): ?string
    {
        $response = Http::withToken($token)
            ->get("https://graph.microsoft.com/v1.0/users/{$this->helpdeskEmail}/messages", [
                '$search' => "\"{$ticketTag}\"",
                '$select' => 'id,subject,receivedDateTime',
                '$top'    => 10,
            ]);

        if ($response->failed()) {
            return null;
        }

        $messages = $response->json('value') ?? [];

        $matched = collect($messages)
            ->filter(fn($msg) => str_contains($msg['subject'] ?? '', $ticketTag))
            ->sortByDesc('receivedDateTime')
            ->first();

        return $matched['id'] ?? null;
    }

    public function sendMail(
        string $toEmail,
        string $subject,
        string $bodyText,
        ?string $attachmentPath = null,
        array $ccEmails = []
    ): void {
        $token = $this->getAccessToken();

        $cleanTo = trim($toEmail);

        $cleanCc = collect($ccEmails)
            ->map(fn($email) => strtolower(trim((string) $email)))
            ->filter(fn($email) => !empty($email)
                && filter_var($email, FILTER_VALIDATE_EMAIL)
                && $email !== strtolower($cleanTo)
                && $email !== strtolower(trim($this->helpdeskEmail))
            )
            ->unique()
            ->map(fn($email) => ['emailAddress' => ['address' => $email]])
            ->values()
            ->all();

        $toRecipients = [
            [
                'emailAddress' => [
                    'address' => $cleanTo,
                ],
            ],
        ];

        $hasAttachment = ($attachmentPath && file_exists($attachmentPath));

        if (preg_match('/\[(#TC-[^\]]+)\]/i', $subject, $matches)) {
            $ticketTag = '[' . $matches[1] . ']';
            $existingMessageId = $this->findLatestMessageIdByTicketTag($token, $ticketTag);

            if ($existingMessageId) {
                $draftResponse = Http::withToken($token)
                    ->post("https://graph.microsoft.com/v1.0/users/{$this->helpdeskEmail}/messages/{$existingMessageId}/createReply");

                if ($draftResponse->successful()) {
                    $draft = $draftResponse->json();
                    $draftId = $draft['id'];

                    $existingQuotedHtml = $draft['body']['content'] ?? '';
                    $combinedHtml = $bodyText . '<br>' . $existingQuotedHtml;

                    $updatePayload = [
                        'toRecipients' => $toRecipients,
                        'ccRecipients' => $cleanCc,
                        'body'         => [
                            'contentType' => 'HTML',
                            'content'     => $combinedHtml,
                        ],
                    ];

                    Http::withToken($token)
                        ->patch("https://graph.microsoft.com/v1.0/users/{$this->helpdeskEmail}/messages/{$draftId}", $updatePayload);

                    if ($hasAttachment) {
                        Http::withToken($token)
                            ->post("https://graph.microsoft.com/v1.0/users/{$this->helpdeskEmail}/messages/{$draftId}/attachments", [
                                '@odata.type'  => '#microsoft.graph.fileAttachment',
                                'name'         => basename($attachmentPath),
                                'contentType'  => mime_content_type($attachmentPath) ?: 'application/octet-stream',
                                'contentBytes' => base64_encode(file_get_contents($attachmentPath)),
                            ]);
                    }

                    $sendReplyResponse = Http::withToken($token)
                        ->post("https://graph.microsoft.com/v1.0/users/{$this->helpdeskEmail}/messages/{$draftId}/send");

                    if ($sendReplyResponse->successful()) {
                        return;
                    }
                }
            }
        }

        $messagePayload = [
            'subject'      => $subject,
            'body'         => [
                'contentType' => 'HTML',
                'content'     => $bodyText,
            ],
            'toRecipients' => $toRecipients,
        ];

        if (!empty($cleanCc)) {
            $messagePayload['ccRecipients'] = $cleanCc;
        }

        if ($hasAttachment) {
            $messagePayload['attachments'] = [
                [
                    '@odata.type'  => '#microsoft.graph.fileAttachment',
                    'name'         => basename($attachmentPath),
                    'contentType'  => mime_content_type($attachmentPath) ?: 'application/octet-stream',
                    'contentBytes' => base64_encode(file_get_contents($attachmentPath)),
                ],
            ];
        }

        $response = Http::withToken($token)
            ->post("https://graph.microsoft.com/v1.0/users/{$this->helpdeskEmail}/sendMail", [
                'message'         => $messagePayload,
                'saveToSentItems' => true,
            ]);

        if ($response->failed()) {
            throw new Exception('Gagal menghantar e-mel melalui Graph API: ' . $response->body());
        }
    }
}