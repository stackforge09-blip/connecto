<?php

namespace App\Enums;

enum ServicePriceType: string
{
    case Fixed = 'fixed';
    case StartingFrom = 'starting_from';
    case Hourly = 'hourly';
    case OnRequest = 'on_request';
}
