<?php

namespace App\Enums;

enum QrCodeType: string
{
    case Microsite = 'microsite';
    case DigitalCard = 'digital_card';
    case UpiPayment = 'upi_payment';
    case Catalog = 'catalog';
}
