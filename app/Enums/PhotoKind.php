<?php

namespace App\Enums;

/**
 * Exterior photos go to the studio; interior photos only get their light and
 * color improved, since there is no vehicle to cut out of them.
 */
enum PhotoKind: string
{
    case Exterior = 'exterior';
    case Interior = 'interior';
}
