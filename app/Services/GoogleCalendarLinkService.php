<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Support\Carbon;

class GoogleCalendarLinkService
{
    public function forEvent(Event $event): string
    {
        $date = $event->event_date->format('Y-m-d');
        $start = Carbon::parse($date.' '.substr($event->meeting_time, 0, 5), 'Asia/Tokyo')->utc();
        $end = Carbon::parse($date.' '.substr($event->dismissal_time, 0, 5), 'Asia/Tokyo')->utc();
        $title = $event->name ?: $event->business_name;
        $location = $event->meeting_place ?: $event->venue ?: '';
        $details = collect([
            $event->business_name ? '事業名：'.$event->business_name : null,
            $event->client?->name ? '依頼先：'.$event->client->name : null,
            $event->work_content ? '実施内容：'.$event->work_content : null,
            $event->notes ? '備考：'.$event->notes : null,
        ])->filter()->implode("\n");

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $title,
            'dates' => $start->format('Ymd\THis\Z').'/'.$end->format('Ymd\THis\Z'),
            'details' => $details,
            'location' => $location,
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
