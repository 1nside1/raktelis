<?php

namespace App\Enums;

/** How a search text was found. The page uses it to choose its message. */
enum MatchKind: string
{
    case Direct = 'direct'; // products contain every word
    case Similar = 'similar'; // only after forgiving typos
    case None = 'none';
}
