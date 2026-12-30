<?php

namespace App\Services\Catalog;

use App\Http\Resources\ProductCardResource;

/** What the search box shows while you type. */
class Suggestions
{
    public function __construct(private ProductSearch $search) {}

    /** The number of queries is the same for 1 matching product and for 1000. */
    public function for(string $text): array
    {
        $filters = ['q' => $text];
        $matches = $this->search->sorted($filters);

        return [
            'match' => $this->search->matchKind($text),
            // Several products share a title, so look at more than 5 to find 5 different ones.
            'titles' => (clone $matches)->limit(100)->pluck('title')->unique()->take(5)->values(),
            'products' => ProductCardResource::collection((clone $matches)->limit(6)->get()),
            // Counted by the same code as the results page, so both always show the same number.
            'total' => $this->search->filter($filters)->count(),
        ];
    }
}
