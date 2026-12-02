<?php

namespace App\Enums;

enum DiscountType: string
{
    case Flat = 'flat';       // rupees off
    case Percent = 'percent'; // percent off
}
