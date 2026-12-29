<?php

namespace Tests;

use App\Models\Offer;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Region;
use App\Models\Seller;
use App\Services\Catalog\SearchText;
use Illuminate\Support\Str;

/** Short helpers, so each test only mentions what it is about. */
trait CreatesProducts
{
    /** A product with one key at the given price. Without a price it has no offer, so it is sold out. */
    protected function createProduct(string $title, ?int $price = 1000, array $values = [], string $platform = 'Steam', string $region = 'Global'): Product
    {
        $product = Product::create([
            'title' => $title,
            'name' => $title,
            'slug' => Str::slug($title),
            'type' => 'game',
            'platform_id' => Platform::firstOrCreate(['slug' => Str::slug($platform)], ['name' => $platform])->id,
            'region_id' => Region::firstOrCreate(['slug' => Str::slug($region)], ['name' => $region])->id,
            'description' => 'Test product',
            'search_text' => SearchText::normalise($title),
            ...$values,
        ]);

        if ($price !== null) {
            $this->createOffer($product, $price);
        }

        return $product;
    }

    /** An offer from a new seller, with one key. */
    protected function createOffer(Product $product, int $price, array $offer = [], array $key = []): Offer
    {
        $seller = Seller::create(['name' => 'Seller '.Str::random(8), 'rating' => 9.5, 'sales_count' => 10, 'is_verified' => true]);
        $offer = Offer::create(['product_id' => $product->id, 'seller_id' => $seller->id, 'price_cents' => $price, ...$offer]);
        $offer->keys()->create(['code' => 'DEMO-TEST', ...$key]);

        return $offer;
    }
}
