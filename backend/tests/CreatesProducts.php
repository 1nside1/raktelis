<?php

namespace Tests;

use App\Models\Offer;
use App\Models\OrderItem;
use App\Models\Platform;
use App\Models\Product;
use App\Models\ProductKey;
use App\Models\Region;
use App\Models\Seller;
use App\Models\User;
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
            'search_text' => SearchText::forProduct($title, $values['name'] ?? $title, $values['aliases'] ?? '', ''),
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
        $this->createKey($offer, ['code' => 'DEMO-TEST', ...$key]);

        return $offer;
    }

    /** One more key. A sold or reserved key gets an order from another buyer, because the database asks for one. */
    protected function createKey(Offer $offer, array $values = []): ProductKey
    {
        $taken = isset($values['sold_at']) || isset($values['reserved_until']);

        return $offer->keys()->create([
            'code' => 'DEMO-'.Str::random(8),
            'order_item_id' => $taken ? $this->createOrderItem($offer)->id : null,
            ...$values,
        ]);
    }

    /** An unpaid order for one key, written directly instead of through checkout. */
    protected function createOrderItem(Offer $offer): OrderItem
    {
        $order = User::factory()->create()->orders()->create([
            'checkout_token' => Str::uuid(),
            'status' => 'pending',
            'total_cents' => $offer->price_cents,
            'expires_at' => now()->addMinutes(15),
        ]);

        return $order->items()->create([
            'offer_id' => $offer->id,
            'product_name' => 'Test product',
            'seller_name' => 'Test seller',
            'unit_price_cents' => $offer->price_cents,
            'quantity' => 1,
        ]);
    }
}
