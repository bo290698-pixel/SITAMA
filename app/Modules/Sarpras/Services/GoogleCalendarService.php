<?php

namespace App\Modules\Sarpras\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Integrasi Google Calendar API tanpa package eksternal (hemat inode shared hosting).
 * Menggunakan Service Account JSON + RS256 JWT + Laravel Http client.
 */
class GoogleCalendarService
{
    public function isConfigured(): bool
    {
        $calendarId = (string) config('services.google_calendar.calendar_id');
        $credPath = (string) config('services.google_calendar.credentials_path');

        return $calendarId !== '' && $credPath !== '' && is_file($credPath);
    }

    public function createEvent(
        string $summary,
        string $location,
        string $description,
        CarbonInterface $start,
        CarbonInterface $end
    ): ?string {
        if (! $this->isConfigured()) {
            return null;
        }

        $token = $this->getAccessToken();
        if (! $token) {
            return null;
        }

        $calendarId = rawurlencode((string) config('services.google_calendar.calendar_id'));
        $timezone = config('app.timezone', 'Asia/Jakarta');

        $response = Http::withToken($token)
            ->timeout(10)
            ->post("https://www.googleapis.com/calendar/v3/calendars/{$calendarId}/events", [
                'summary' => $summary,
                'location' => $location,
                'description' => $description,
                'start' => [
                    'dateTime' => $start->toRfc3339String(),
                    'timeZone' => $timezone,
                ],
                'end' => [
                    'dateTime' => $end->toRfc3339String(),
                    'timeZone' => $timezone,
                ],
            ]);

        if (! $response->successful()) {
            Log::warning('Google Calendar createEvent gagal', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        }

        return $response->json('id');
    }

    public function deleteEvent(?string $eventId): bool
    {
        if (! $eventId || ! $this->isConfigured()) {
            return false;
        }

        $token = $this->getAccessToken();
        if (! $token) {
            return false;
        }

        $calendarId = rawurlencode((string) config('services.google_calendar.calendar_id'));
        $response = Http::withToken($token)
            ->timeout(10)
            ->delete("https://www.googleapis.com/calendar/v3/calendars/{$calendarId}/events/" . rawurlencode($eventId));

        return $response->successful() || $response->status() === 404;
    }

    private function getAccessToken(): ?string
    {
        $credPath = (string) config('services.google_calendar.credentials_path');
        $creds = json_decode((string) file_get_contents($credPath), true);

        if (! is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
            Log::warning('Google Calendar Service Account JSON tidak valid.');
            return null;
        }

        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = $this->base64UrlEncode(json_encode([
            'iss' => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/calendar.events',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $signatureInput = "{$header}.{$claim}";
        $signature = '';
        if (! openssl_sign($signatureInput, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256)) {
            Log::warning('Gagal menandatangani JWT untuk Google Calendar.');
            return null;
        }

        $jwt = $signatureInput . '.' . $this->base64UrlEncode($signature);

        $response = Http::asForm()
            ->timeout(10)
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        if (! $response->successful()) {
            Log::warning('Gagal mengambil access token Google Calendar', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        }

        return $response->json('access_token');
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
