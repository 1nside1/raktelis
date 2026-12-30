<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\Offer;
use App\Models\Platform;
use App\Models\Product;
use App\Models\ProductKey;
use App\Models\Region;
use App\Models\Seller;
use App\Services\Catalog\SearchText;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Writes the catalog from data/catalog.php. Safe to run again: "upsert" updates a row that
 * already exists and adds one that does not, and keys are only added where stock is low.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = require __DIR__.'/data/catalog.php';
        $listings = $this->listings($catalog['products']);

        $platformIds = $this->saveNames(Platform::class, array_column($listings, 'platform'));

        foreach ($catalog['platform_aliases'] as $platform => $aliases) {
            Platform::where('name', $platform)->update(['aliases' => $aliases]);
        }

        $regionIds = $this->saveNames(Region::class, array_column($listings, 'region'));
        $genreIds = $this->saveNames(Genre::class, array_filter(array_column($listings, 'genre')));

        Product::upsert(array_map(fn (array $listing) => [
            'title' => $listing['title'],
            'name' => $listing['name'],
            'slug' => $listing['slug'],
            'type' => $listing['type'],
            'platform_id' => $platformIds[$listing['platform']],
            'region_id' => $regionIds[$listing['region']],
            'genre_id' => $listing['genre'] ? $genreIds[$listing['genre']] : null,
            'description' => $listing['description'],
            'cover_url' => $listing['steam']
                ? "https://cdn.cloudflare.steamstatic.com/steam/apps/{$listing['steam']}/library_600x900.jpg"
                : null,
            'developer' => $listing['developer'],
            'publisher' => $listing['publisher'],
            'release_date' => $listing['released'],
            'list_price_cents' => $listing['list_price'],
            'sold_count' => $listing['sold_count'],
            'aliases' => $listing['aliases'],
            'search_text' => SearchText::forProduct(
                $listing['title'], $listing['name'], $listing['aliases'], $catalog['platform_aliases'][$listing['platform']] ?? '',
            ),
        ], $listings), uniqueBy: ['slug']);

        Seller::upsert(array_map(
            fn (array $seller) => array_combine(['name', 'rating', 'sales_count', 'is_verified'], $seller),
            $catalog['sellers'],
        ), uniqueBy: ['name']);

        $this->saveOffersAndKeys($listings);
    }

    /** Turns each [platform, region, price, sold count, stock] row into one full listing. */
    private function listings(array $products): array
    {
        $listings = [];

        foreach ($products as $product) {
            foreach ($product['listings'] as $row) {
                [$platform, $region, $price, $soldCount] = $row;
                // "Roblox 800 Robux" already names its platform, so do not repeat it.
                $platformText = Str::contains($product['title'], $platform) ? '' : " {$platform}";
                $name = $product['title'].$platformText.' Key '.Str::upper($region);

                $listings[] = [
                    ...$product,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'platform' => $platform,
                    'region' => $region,
                    'price' => $price,
                    'sold_count' => $soldCount,
                    'stock' => $row[4] ?? null,
                ];
            }
        }

        return $listings;
    }

    /** Saves platforms, regions or genres, and returns their ids by name. */
    private function saveNames(string $model, array $names): array
    {
        $rows = array_map(fn (string $name) => ['name' => $name, 'slug' => Str::slug($name)], array_unique($names));
        $model::upsert(array_values($rows), uniqueBy: ['slug']);

        return $model::pluck('id', 'name')->all();
    }

    private function saveOffersAndKeys(array $listings): void
    {
        $productIds = Product::pluck('id', 'slug');
        $sellerIds = Seller::orderBy('id')->pluck('id');
        $offers = [];
        $wantedStock = []; // by product id and seller id

        foreach ($listings as $listing) {
            // A number made from the slug: it looks random, but every run gives the same one.
            $number = crc32($listing['slug']);
            $productId = $productIds[$listing['slug']];

            for ($i = 0; $i < 2 + $number % 4; $i++) {
                $sellerId = $sellerIds[($number + $i * 3) % $sellerIds->count()];

                $offers[] = [
                    'product_id' => $productId,
                    'seller_id' => $sellerId,
                    // The first offer has the listed price. Each next one is about 4% dearer.
                    'price_cents' => $listing['price'] + $i * (7 + intdiv($listing['price'], 25)),
                ];

                $wantedStock[$productId][$sellerId] = match ($listing['stock']) {
                    null => 3 + ($number + $i) % 10,
                    default => $i === 0 ? $listing['stock'] : 0,
                };
            }
        }

        Offer::upsert($offers, uniqueBy: ['product_id', 'seller_id']);

        $keys = [];

        foreach (Offer::withCount(['keys' => fn ($query) => $query->whereNull('sold_at')])->get() as $offer) {
            $missing = ($wantedStock[$offer->product_id][$offer->seller_id] ?? 0) - $offer->keys_count;

            for ($i = 0; $i < $missing; $i++) {
                // insert() skips the model's "encrypted" cast, so encrypt here.
                $keys[] = ['offer_id' => $offer->id, 'code' => Crypt::encryptString($this->fakeCode())];
            }
        }

        foreach (array_chunk($keys, 500) as $chunk) {
            ProductKey::insert($chunk);
        }
    }

    private function fakeCode(): string
    {
        return 'DEMO-'.Str::upper(Str::random(5).'-'.Str::random(5));
    }
}
