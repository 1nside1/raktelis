<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** Everything the product page shows: what a card has, and the details. */
class ProductResource extends ProductCardResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'platform_slug' => $this->platform->slug,
            'type' => ['slug' => $this->type->value, 'name' => $this->type->label()],
            'genre' => $this->genre ? ['slug' => $this->genre->slug, 'name' => $this->genre->name] : null,
            'description' => $this->description,
            'developer' => $this->developer,
            'publisher' => $this->publisher,
            'release_date' => $this->release_date?->toDateString(),
            'versions_count' => $this->versions_count, // so the page can keep their place free
        ];
    }
}
