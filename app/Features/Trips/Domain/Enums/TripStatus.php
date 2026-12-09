<?php

namespace App\Features\Trips\Domain\Enums;

enum TripStatus: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Statuses in which the trip still occupies its vehicle and shipments.
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Scheduled, self::InProgress];
    }
}
