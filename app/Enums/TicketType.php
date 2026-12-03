<?php

namespace App\Enums;

enum TicketType: string
{
    case BUG = 'bug';
    case INCIDENT = 'incident';
    case REVISION = 'revision';
    case COMPLAINT = 'complaint';
    case REQUEST = 'request';
}