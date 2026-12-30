<?php

namespace Tests\Feature;

use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\CreatesProducts;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    public function test_product_details(): void
    {
        $genre = Genre::create(['name' => 'Puzzle', 'slug' => 'puzzle']);
        $this->createProduct('Portal', 500, [
            'genre_id' => $genre->id, 'list_price_cents' => 1000, 'developer' => 'Valve', 'release_date' => '2007-10-10',
        ]);

        $this->getJson('/api/products/portal')->assertOk()->assertJson(['data' => [
            'title' => 'Portal',
            'platform_slug' => 'steam',
            'type' => ['slug' => 'game', 'name' => 'Games'],
            'genre' => ['slug' => 'puzzle', 'name' => 'Puzzle'],
            'developer' => 'Valve',
            'release_date' => '2007-10-10',
            'price_cents' => 500,
            'discount_percent' => 50,
            'versions_count' => 0,
        ]]);
    }

    public function test_offers_are_sorted_by_price_and_leave_out_what_cannot_be_bought(): void
    {
        $product = $this->createProduct('Portal', 900, ['list_price_cents' => 1000]);
        $cheapest = $this->createOffer($product, 500);
        $cheapest->keys()->create(['code' => 'DEMO-TWO']);
        $this->createKey($cheapest, ['sold_at' => now()]);
        $this->createOffer($product, 100, offer: ['is_active' => false]);
        $this->createOffer($product, 200, key: ['sold_at' => now()]);
        $this->createOffer($product, 300, key: ['reserved_until' => now()->addMinute()]);
        $this->createOffer($this->createProduct('Other', null), 400);

        $offers = $this->getJson('/api/products/portal/offers')->assertOk();

        $this->assertSame([500, 900], $offers->json('data.*.price_cents'));
        $this->assertSame([2, 1], $offers->json('data.*.stock'));
        $this->assertSame([50, 10], $offers->json('data.*.discount_percent'));
        $offers->assertJsonPath('data.0.seller.rating', 9.5);
        $this->assertStringNotContainsString('DEMO', $offers->getContent());
    }

    public function test_a_sold_out_product_still_opens_without_a_price_or_offers(): void
    {
        $product = $this->createProduct('Portal', null, ['list_price_cents' => 1000]);
        $this->createOffer($product, 500, key: ['sold_at' => now()]);

        $this->getJson('/api/products/portal')->assertOk()
            ->assertJsonPath('data.price_cents', null)
            ->assertJsonPath('data.discount_percent', null)
            ->assertJsonPath('data.genre', null);
        $this->getJson('/api/products/portal/offers')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_versions_are_the_same_title_elsewhere_cheapest_first_and_sold_out_last(): void
    {
        $this->createProduct('DOOM', 500);
        $this->createProduct('DOOM', null, ['slug' => 'doom-psn'], 'PSN');
        $this->createProduct('DOOM', 900, ['slug' => 'doom-xbox'], 'Xbox Live', 'Europe');
        $this->createProduct('DOOM', 300, ['slug' => 'doom-turkey'], 'Steam', 'Turkey');
        $this->createProduct('DOOM Eternal', 100);

        $versions = $this->getJson('/api/products/doom/versions')->assertOk();

        $this->assertSame(['doom-turkey', 'doom-xbox', 'doom-psn'], $versions->json('data.*.slug'));
        $this->assertSame([300, 900, null], $versions->json('data.*.price_cents'));
        $this->getJson('/api/products/doom')->assertJsonPath('data.versions_count', 3);
        $this->getJson('/api/products/doom-eternal')->assertJsonPath('data.versions_count', 0);
        $versions->assertJsonPath('data.1.platform', 'Xbox Live')->assertJsonPath('data.1.region.slug', 'europe');

        $this->getJson('/api/products/doom-eternal/versions')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_versions_take_the_same_number_of_queries_however_many_there_are(): void
    {
        $this->createProduct('Portal', 500);
        $this->createProduct('Portal', 500, ['slug' => 'portal-1'], 'PSN');
        $few = $this->countQueries('/api/products/portal/versions');

        foreach (range(2, 5) as $number) {
            $this->createProduct('Portal', 500, ['slug' => "portal-{$number}"], "Platform {$number}", "Region {$number}");
        }

        $this->assertSame(4, $few); // the product, its versions, their platforms, their regions
        $this->assertSame($few, $this->countQueries('/api/products/portal/versions'));
    }

    public function test_of_two_equally_cheap_offers_the_price_box_and_the_list_choose_the_same_one(): void
    {
        $product = $this->createProduct('Portal', null);
        $first = $this->createOffer($product, 500);
        $this->createOffer($product, 500);

        $this->getJson('/api/products/portal')->assertJsonPath('data.offer_id', $first->id);
        $this->getJson('/api/products/portal/offers')->assertJsonPath('data.0.id', $first->id);
    }

    private function countQueries(string $address): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($address)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    public function test_an_unknown_product_returns_404(): void
    {
        $this->getJson('/api/products/nope')->assertNotFound()->assertJsonPath('message', 'Product not found.');
        $this->getJson('/api/products/nope/offers')->assertNotFound();
        $this->getJson('/api/products/nope/versions')->assertNotFound();
    }
}
