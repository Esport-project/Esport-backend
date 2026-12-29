<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Disputed = 'disputed';
    case Resolved = 'resolved';
}