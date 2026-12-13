<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MailjetMailer
{
    /**
     * @param  array{email: string, name?: string}  $to
     * @param  array{email: string, name?: string}|null  $replyTo
     */
    public function send(
        array $to,
        string $subject,
        string $html,
        string $text = '',
        ?array $replyTo = null,
    ): void {
        $this->sendMessages([$this->message($to, $subject, $html, $text, $replyTo)]);
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     */
    public function sendMessages(array $messages): void
    {
        $apiKey = config('services.mailjet.key');
        $apiSecret = config('services.mailjet.secret');

        if (empty($apiKey) || empty($apiSecret)) {
            throw new RuntimeException('Mailjet API credentials are missing.');
        }

        $response = Http::withBasicAuth($apiKey, $apiSecret)
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post('https://api.mailjet.com/v3.1/send', [
                'Messages' => $messages,
            ]);

        if (! $response->successful()) {
            Log::error('Mailjet API request failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Mailjet API request failed (HTTP '.$response->status().').');
        }

        foreach ($response->json('Messages') ?? [] as $index => $result) {
            if (($result['Status'] ?? null) !== 'success') {
                Log::error('Mailjet API rejected message', [
                    'index' => $index,
                    'response' => $result,
                ]);

                throw new RuntimeException('Mailjet rejected a message.');
            }
        }
    }

    /**
     * @param  array{email: string, name?: string}  $to
     * @param  array{email: string, name?: string}|null  $replyTo
     * @return array<string, mixed>
     */
    public function message(
        array $to,
        string $subject,
        string $html,
        string $text = '',
        ?array $replyTo = null,
    ): array {
        $payload = [
            'From' => [
                'Email' => config('mail.from.address'),
                'Name' => config('mail.from.name'),
            ],
            'To' => [[
                'Email' => $to['email'],
                'Name' => $to['name'] ?? $to['email'],
            ]],
            'Subject' => $subject,
            'HTMLPart' => $html,
            'TextPart' => $text !== '' ? $text : strip_tags($html),
        ];

        if ($replyTo) {
            $payload['ReplyTo'] = [
                'Email' => $replyTo['email'],
                'Name' => $replyTo['name'] ?? $replyTo['email'],
            ];
        }

        return $payload;
    }
}
