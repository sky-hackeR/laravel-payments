<?php

namespace SkyHacker\LaravelPayments\Enums;

enum PaymentStatus: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case SUCCESSFUL = 'successful';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';
    case ABANDONED = 'abandoned';
    case REVERSED = 'reversed';
    case UNKNOWN = 'unknown';
}