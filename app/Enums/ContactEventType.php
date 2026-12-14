<?php

namespace App\Enums;

enum ContactEventType: string
{
    case Call = 'call';
    case WhatsApp = 'whatsapp';
}
