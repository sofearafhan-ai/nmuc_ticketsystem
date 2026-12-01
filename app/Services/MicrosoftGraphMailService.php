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

    public function sendMail(
        string $toEmail,
        string $subject,
        string $bodyText,
        ?string $attachmentPath = null,
        array $ccEmails = []
    ): void {
        $token = $this->getAccessToken();

        $cleanCc = collect($ccEmails)
            ->map(fn($email) => strtolower(trim((string) $email)))
            ->filter(fn($email) => !empty($email)
                && filter_var($email, FILTER_VALIDATE_EMAIL)
                && $email !== strtolower(trim($toEmail))
                && $email !== strtolower(trim($this->helpdeskEmail))
            )
            ->unique()
            ->map(fn($email) => ['emailAddress' => ['address' => $email]])
            ->values()
            ->all();

        $messagePayload = [
            'subject' => $subject,
            'body'    => [
                'contentType' => 'HTML',
                'content'     => $bodyText,
            ],
            'toRecipients' => [
                [
                    'emailAddress' => [
                        'address' => trim($toEmail),
                    ],
                ],
            ],
        ];

        if (!empty($cleanCc)) {
            $messagePayload['ccRecipients'] = $cleanCc;
        }

        if ($attachmentPath && file_exists($attachmentPath)) {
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