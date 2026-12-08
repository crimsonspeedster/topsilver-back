<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';
    case PAID = 'paid';
    case REVERSED = 'reversed';
}
