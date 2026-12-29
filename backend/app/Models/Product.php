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
}
