<?php

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'title', 'name', 'slug', 'type', 'platform_id', 'region_id', 'genre_id', 'description', 'cover_url',
    'developer', 'publisher', 'release_date', 'list_price_cents', 'sold_count', 'aliases', 'search_text',
])]
#[WithoutTimestamps]
class Product extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => ProductType::class, 'release_date' => 'date'];
    }

    /** @return BelongsTo<Platform, $this> */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return BelongsTo<Genre, $this> */
    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }

    /** The discount at this price. Null unless the list price is really higher. */
    public function discountPercent(?int $priceCents): ?int
    {
        if ($priceCents === null || $this->list_price_cents <= $priceCents) {
            return null;
        }

        // Less than half a percent rounds to 0. "-0%" helps nobody, so that is null too.
        return (int) round(100 - $priceCents * 100 / $this->list_price_cents) ?: null;
    }
}
