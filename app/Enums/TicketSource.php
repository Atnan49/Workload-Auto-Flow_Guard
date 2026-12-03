<?php

namespace App\Enums;

enum TicketSource: string
{
    case CUSTOMER_PORTAL = 'customer_portal';
    case CS_DESK = 'cs_desk';
    case WEBHOOK = 'webhook';
    case SIMULATOR = 'simulator';
}