<?php

namespace App\Services\Meeting;

use App\Contracts\MeetingProvider;
use App\Models\Appointment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Zoom Server-to-Server OAuth uygulaması: toplantı oluşturur/siler. Anahtarlar yalnız .env'de
 * (ZOOM_ACCOUNT_ID, ZOOM_CLIENT_ID, ZOOM_CLIENT_SECRET). Hata olursa randevu bozulmaz, bağlantı elle girilir.
 */
class ZoomMeetingProvider implements MeetingProvider
{
    private const API = 'https://api.zoom.us/v2';

    public function create(Appointment $appointment): array
    {
        try {
            $response = Http::withToken($this->token())->timeout(10)->post(self::API.'/users/me/meetings', [
                'topic' => __('Danışmanlık görüşmesi'),
                'type' => 2,
                'start_time' => $appointment->starts_at->format('Y-m-d\TH:i:s'),
                'timezone' => config('app.timezone'),
                'duration' => (int) max(1, $appointment->starts_at->diffInMinutes($appointment->ends_at)),
                'settings' => ['waiting_room' => true, 'join_before_host' => false],
            ])->throw()->json();

            return ['url' => $response['join_url'] ?? null, 'external_id' => isset($response['id']) ? (string) $response['id'] : null];
        } catch (Throwable $e) {
            Log::warning('Zoom toplantısı oluşturulamadı: '.$e->getMessage());

            return ['url' => null, 'external_id' => null];
        }
    }

    public function cancel(Appointment $appointment): void
    {
        if (! $appointment->meeting_external_id) {
            return;
        }
        try {
            Http::withToken($this->token())->timeout(10)->delete(self::API.'/meetings/'.$appointment->meeting_external_id)->throw();
        } catch (Throwable $e) {
            Log::warning('Zoom toplantısı silinemedi: '.$e->getMessage());
        }
    }

    private function token(): string
    {
        return Cache::remember('zoom.token', 3000, function () {
            $c = config('morfik.meeting.zoom');

            return Http::asForm()->withBasicAuth((string) $c['client_id'], (string) $c['client_secret'])->timeout(10)
                ->post('https://zoom.us/oauth/token', ['grant_type' => 'account_credentials', 'account_id' => $c['account_id']])
                ->throw()->json('access_token');
        });
    }
}
