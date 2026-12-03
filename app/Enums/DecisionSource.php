<?php

namespace App\Enums;

enum DecisionSource: string
{
    case JEV = 'jev';
    case FALLBACK = 'fallback';
}