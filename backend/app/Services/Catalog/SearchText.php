<?php

namespace App\Services\Catalog;

use Illuminate\Support\Str;

class SearchText
{
    /**
     * Simplifies text so that small differences do not matter: "Baldur's Gate 3!" becomes "baldurs gate 3".
     * Product names and search queries both go through here, so they can be compared.
     */
    public static function normalise(string $text): string
    {
        return Str::of(Str::ascii($text))
            ->lower()
            ->replace("'", '')
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->trim()
            ->toString();
    }
}
