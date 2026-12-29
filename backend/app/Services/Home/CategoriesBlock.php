<?php

namespace App\Services\Home;

use App\Models\Genre;

/** The genres with the most products. */
class CategoriesBlock implements BlockContent
{
    public function items(): array
    {
        return Genre::has('products')
            ->withCount('products')
            ->orderByDesc('products_count')
            ->orderBy('name')
            ->limit(7) // one row on a large screen
            ->get()
            ->map(fn (Genre $genre) => [
                'slug' => $genre->slug,
                'name' => $genre->name,
                'count' => $genre->products_count,
                'link' => "/store?genre={$genre->slug}",
            ])
            ->all();
    }
}
