<?php

namespace App\Enums;

enum InquirySource: string
{
    case Directory = 'directory';
    case Microsite = 'microsite';
    case QrCode = 'qr_code';
    case DigitalCard = 'digital_card';
    case WhatsApp = 'whatsapp';
}
