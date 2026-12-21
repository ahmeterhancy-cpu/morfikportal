<?php

namespace App\Services\Meeting;

use App\Contracts\MeetingProvider;

class MeetingManager
{
    public static function provider(): MeetingProvider
    {
        $zoom = config('morfik.meeting.zoom');
        $ready = config('morfik.meeting.driver') === 'zoom' && ! empty($zoom['account_id']) && ! empty($zoom['client_id']) && ! empty($zoom['client_secret']);

        return $ready ? new ZoomMeetingProvider : new ManualMeetingProvider;
    }

    public static function name(): string
    {
        return self::provider() instanceof ZoomMeetingProvider ? 'zoom' : 'manual';
    }
}
