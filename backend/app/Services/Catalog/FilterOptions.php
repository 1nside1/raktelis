<?php

namespace App\Services\Catalog;

use App\Enums\ProductType;
use App\Models\Genre;
use App\Models\Platform;
use App\Models\Region;
use Illuminate\Support\Arr;

/** The choices in the store's filter panel, each with the number of products it would show. */
class FilterOptions
{
    public function __construct(private ProductSearch $search) {}

    public function all(array $filters): array
    {
        return [
            'type' => $this->types($filters),
            'platform' => $this->options(Platform::class, 'platform', $filters),
            'genre' => $this->options(Genre::class, 'genre', $filters),
            'region' => $this->options(Region::class, 'region', $filters),
        ];
    }

    /**
     * A group ignores its own filter. Otherwise choosing Steam would show 0 for every other platform,
     * although they can be chosen together.
     */
    private function options(string $model, string $name, array $filters): array
    {
        $products = $this->search->filter(Arr::except($filters, $name));

        return $model::query()
            ->leftJoinSub($products, 'found', "found.{$name}_id", '=', "{$name}s.id")
            ->groupBy("{$name}s.id")
            ->selectRaw("{$name}s.slug, {$name}s.name, count(found.id) as count")
            ->orderByDesc('count')
            ->orderBy('name')
            ->get()
            ->toArray();
    }

    private function types(array $filters): array
    {
        $counts = $this->search->filter(Arr::except($filters, 'type'))
            ->toBase()
            ->select('products.type')
            ->selectRaw('count(*) as count')
            ->groupBy('products.type')
            ->pluck('count', 'type');

        return array_map(fn (ProductType $type) => [
            'slug' => $type->value,
            'name' => $type->label(),
            'count' => $counts[$type->value] ?? 0,
        ], ProductType::cases());
    }
}
