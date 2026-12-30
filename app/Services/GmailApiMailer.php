<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GmailApiMailer
{
    public function isConfigured(): bool
    {
        return (bool) (
            config('services.gmail.client_id')
            && config('services.gmail.client_secret')
            && config('services.gmail.refresh_token')
            && config('services.gmail.from_address')
        );
    }

    public function send(string $recipient, string $subject, string $body): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Gmail API credentials are not configured.');
        }
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL) || str_contains($subject, "\n") || str_contains($subject, "\r")) {
            throw new RuntimeException('Invalid Gmail message recipient or subject.');
        }

        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.gmail.client_id'),
            'client_secret' => config('services.gmail.client_secret'),
            'refresh_token' => config('services.gmail.refresh_token'),
            'grant_type' => 'refresh_token',
        ])->throw();
        $accessToken = $tokenResponse->json('access_token');
        if (! is_string($accessToken) || $accessToken === '') {
            throw new RuntimeException('Google OAuth did not return an access token.');
        }

        $from = config('services.gmail.from_address');
        $rawMessage = implode("\r\n", [
            "To: {$recipient}",
            "From: Wooperland <{$from}>",
            'Subject: '.mb_encode_mimeheader($subject, 'UTF-8'),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            '',
            $body,
        ]);
        $raw = rtrim(strtr(base64_encode($rawMessage), '+/', '-_'), '=');

        Http::withToken($accessToken)
            ->post('https://gmail.googleapis.com/gmail/v1/users/'.rawurlencode(config('services.gmail.user')).'/messages/send', [
                'raw' => $raw,
            ])
            ->throw();
    }
}
