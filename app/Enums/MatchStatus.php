<?php

namespace App\Enums;

enum MatchStatus: string
{
    case Scheduled = 'scheduled';
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Disputed = 'disputed';
    case Finished = 'finished';
}