<?php

namespace App\Enums;

enum CompetitionStatus: string
{
    case Draft = 'draft';
    case RegistrationOpen = 'registration_open';
    case InProgress = 'in_progress';
    case Finished = 'finished';
}