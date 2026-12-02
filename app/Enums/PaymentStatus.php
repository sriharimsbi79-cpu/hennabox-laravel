<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Due = 'due';
    case Paid = 'paid';
    case RefundDue = 'refund_due';
    case Refunded = 'refunded';
    case Void = 'void';
}
