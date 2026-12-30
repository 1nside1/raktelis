<?php

namespace App\Services\Catalog;

use Illuminate\Support\Str;

class SearchText
{
    /**
     * Simplifies text so that small differences do not matter: "Pokémon: Baldur's Gate!" becomes "pokemon baldurs gate".
     * Product names and searches both go through here, so they can be compared. Only a-z, 0-9 and single spaces
     * are left, and nothing at all from text such as "%".
     */
    public static function normalise(string $text): string
    {
        return Str::of($text)
            // Letters that are not Latin, such as Cyrillic. Str::ascii would spell them by sound, which is only a guess.
            ->replaceMatches('/(?!\p{Latin})\p{L}/u', ' ')
            ->ascii() // é becomes e, ž becomes z
            ->lower()
            ->replace("'", '')
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->trim()
            ->toString();
    }

    /**
     * Everything a product can be found by: "|grand theft auto v|gta 5|gta v|gta5| grand theft auto v steam key europe".
     * The "|" marks where the title and each alias start and end, so a search can tell "exactly this title" from
     * "somewhere in the name". A search never contains "|" itself, because normalise() removes it.
     */
    public static function forProduct(string $title, string $name, string $aliases, string $platformAliases): string
    {
        $titles = array_filter(array_map(self::normalise(...), [$title, ...explode(',', $aliases)]));

        return '|'.implode('|', $titles).'| '.self::normalise("{$name} {$platformAliases}");
    }
}
