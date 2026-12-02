<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Counter = 'counter';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::Counter => 'Pay at counter',
            self::Online => 'Pay online',
        };
    }
}
