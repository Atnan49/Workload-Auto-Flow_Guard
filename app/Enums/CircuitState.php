<?php

namespace App\Enums;

enum CircuitState: string
{
    case CLOSED = 'CLOSED';
    case HALF_OPEN = 'HALF-OPEN';
    case OPEN = 'OPEN';
}