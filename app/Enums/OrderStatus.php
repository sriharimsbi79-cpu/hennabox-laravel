<?php

namespace App\Enums;

enum OrderStatus: string
{
    case New = 'new';
    case Soaking = 'soaking';
    case Ready = 'ready';
    case Collected = 'collected';
    case Cancelled = 'cancelled';

    /** Still being worked on: not collected or cancelled. */
    public function isActive(): bool
    {
        return in_array($this, [self::New, self::Soaking, self::Ready], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Soaking => 'Soaking',
            self::Ready => 'Ready',
            self::Collected => 'Collected',
            self::Cancelled => 'Cancelled',
        };
    }
}
