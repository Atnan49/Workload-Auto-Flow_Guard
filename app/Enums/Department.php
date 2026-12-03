<?php

namespace App\Enums;

enum Department: string
{
    case IT = 'IT';
    case CS = 'CS';
    case OPERATIONS = 'Operations';
    case FINANCE = 'Finance';
    case CREATIVE = 'Creative';
}