<?php

namespace App\Enums;

enum DecisionAction: string
{
    case ALLOW = 'ALLOW';
    case THROTTLE = 'THROTTLE';
    case REROUTE = 'REROUTE';
    case TRIP_CIRCUIT = 'TRIP_CIRCUIT';
    case ESCALATE_LEAD = 'ESCALATE_LEAD';
}