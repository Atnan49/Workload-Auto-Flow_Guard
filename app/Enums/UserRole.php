<?php

namespace App\Enums;

enum UserRole: string
{
    case LEAD = 'lead';
    case CS = 'cs';
    case MEMBER = 'member';
}