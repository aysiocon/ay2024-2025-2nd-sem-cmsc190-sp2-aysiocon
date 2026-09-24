<?php

namespace App\Enums;

enum IncidentViolationType : string
{
    //

    case OVERSPEEDING = 'overspeeding';
    case WRONG_TURN = 'wrong turn';
    case NOT_YIELDING = 'not yielding';
}
