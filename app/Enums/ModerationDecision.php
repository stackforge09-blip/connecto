<?php

namespace App\Enums;

enum ModerationDecision: string
{
    case None = 'none';
    case NoAction = 'no_action';
    case Warning = 'warning';
    case ContentRemoved = 'content_removed';
    case ListingSuspended = 'listing_suspended';
    case ListingRestored = 'listing_restored';
}
