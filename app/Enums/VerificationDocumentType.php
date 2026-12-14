<?php

namespace App\Enums;

enum VerificationDocumentType: string
{
    case GstCertificate = 'gst_certificate';
    case UdyamAadhaar = 'udyam_aadhaar';
    case ShopAct = 'shop_act';
    case PanCard = 'pan_card';
    case Fssai = 'fssai';
    case Other = 'other';
}
