<?php

namespace Tests\Feature;

use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreatesProducts;
use Tests\TestCase;

class ProductListTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    /** Calls the store API and returns the product titles in order. */
    private function titles(string $query = ''): array
    {
        return $this->getJson("/api/products?{$query}")->assertOk()->json('data.*.title');
    }

    public function test_price_is_the_cheapest_active_offer_with_an_available_key(): void
    {
        $product = $this->createProduct('Portal', 1500);
        $this->createOffer($product, 1200);
        $this->createOffer($product, 100, offer: ['is_active' => false]);
        $this->createOffer($product, 200, key: ['sold_at' => now()]);
        $this->createOffer($product, 300, key: ['reserved_until' => now()->addMinute()]);

        $this->getJson('/api/products')->assertJsonPath('data.0.price_cents', 1200);
    }

    public function test_an_expired_reservation_makes_the_key_available_again(): void
    {
        $product = $this->createProduct('Portal', null);
        $this->createOffer($product, 300, key: ['reserved_until' => now()->subMinute()]);

        $this->getJson('/api/products')->assertJsonPath('data.0.price_cents', 300);
    }

    public function test_sold_out_products_are_listed_without_a_price_or_discount(): void
    {
        $product = $this->createProduct('Portal', null, ['list_price_cents' => 2000]);
        $this->createOffer($product, 500, key: ['sold_at' => now()]);

        $this->getJson('/api/products')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.price_cents', null)
            ->assertJsonPath('data.0.list_price_cents', null)
            ->assertJsonPath('data.0.discount_percent', null);
    }

    public function test_sold_out_products_come_last_in_both_price_sorts(): void
    {
        $this->createProduct('Sold out', null, ['sold_count' => 999]);
        $this->createProduct('Cheap', 100);
        $this->createProduct('Expensive', 900);

        $this->assertSame(['Cheap', 'Expensive', 'Sold out'], $this->titles('sort=price_asc'));
        $this->assertSame(['Expensive', 'Cheap', 'Sold out'], $this->titles('sort=price_desc'));
    }

    public function test_a_price_filter_leaves_out_sold_out_products(): void
    {
        $this->createProduct('Sold out', null);
        $this->createProduct('Cheap', 100);
        $this->createProduct('Expensive', 900);

        $this->assertSame(['Cheap', 'Expensive'], $this->titles('min_price=0'));
        $this->assertSame(['Cheap', 'Expensive'], $this->titles('max_price=99999'));
        $this->assertSame(['Expensive'], $this->titles('min_price=101&max_price=900'));
    }

    /** @return array<string, array{int, int|null, int|null}> list price, expected list price, expected percent */
    public static function listPrices(): array
    {
        return [
            'higher' => [2999, 2999, 61],
            'equal' => [1174, null, null],
            'lower' => [1000, null, null],
            'would round to 0%' => [1175, null, null],
        ];
    }

    #[DataProvider('listPrices')]
    public function test_discount_is_shown_only_when_the_list_price_is_higher(int $listPrice, ?int $shownPrice, ?int $percent): void
    {
        $this->createProduct('Minecraft', 1174, ['list_price_cents' => $listPrice]);

        $this->getJson('/api/products')
            ->assertJsonPath('data.0.list_price_cents', $shownPrice)
            ->assertJsonPath('data.0.discount_percent', $percent);
    }

    public function test_a_product_without_a_list_price_has_no_discount(): void
    {
        $this->createProduct('Gift card', 1000);

        $this->getJson('/api/products')->assertJsonPath('data.0.discount_percent', null);
    }

    public function test_a_store_page_uses_the_same_number_of_queries_for_any_number_of_products(): void
    {
        $this->createProduct('First', 100);
        $forOneProduct = $this->countQueries(expectedProducts: 1);

        for ($i = 0; $i < 4; $i++) {
            $this->createProduct("Product {$i}", 100 + $i, platform: "Platform {$i}", region: "Region {$i}");
        }

        $this->assertSame($forOneProduct, $this->countQueries(expectedProducts: 5));
        $this->assertSame(4, $forOneProduct); // total count, products, platforms, regions
    }

    private function countQueries(int $expectedProducts): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/products')->assertJsonCount($expectedProducts, 'data');
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    public function test_filters_can_be_combined(): void
    {
        $rpg = Genre::create(['name' => 'RPG', 'slug' => 'rpg']);
        $this->createProduct('Match', 500, ['genre_id' => $rpg->id]);
        $this->createProduct('Other genre', 500);
        $this->createProduct('Other platform', 500, ['genre_id' => $rpg->id], platform: 'Nintendo');
        $this->createProduct('Other region', 500, ['genre_id' => $rpg->id], region: 'Turkey');
        $this->createProduct('Other type', 500, ['genre_id' => $rpg->id, 'type' => 'top_up']);

        $this->assertSame(['Match'], $this->titles('platform=steam&region=global&genre=rpg&type=game'));
        $this->assertCount(2, $this->titles('platform=steam,nintendo&region=global&genre=rpg&type=game'));
    }

    public function test_search_finds_partial_words_in_any_order_and_ignores_punctuation(): void
    {
        $this->createProduct("Baldur's Gate 3");
        $this->createProduct('Portal 2');

        $this->assertSame(["Baldur's Gate 3"], $this->titles('q=gate+bald'));
        $this->assertSame(["Baldur's Gate 3"], $this->titles('q=BALDURS'));
        $this->assertSame([], $this->titles('q=gate+portal'));
        $this->assertSame([], $this->titles('q=%25')); // a percent sign is not a wildcard
    }

    public function test_default_order_is_popularity_and_newest_uses_the_release_date(): void
    {
        $this->createProduct('Old hit', values: ['sold_count' => 50, 'release_date' => '2011-01-01']);
        $this->createProduct('New game', values: ['sold_count' => 5, 'release_date' => '2025-01-01']);
        $this->createProduct('Gift card', values: ['sold_count' => 20]);

        $this->assertSame(['Old hit', 'Gift card', 'New game'], $this->titles());
        $this->assertSame(['New game', 'Old hit', 'Gift card'], $this->titles('sort=newest'));
    }

    public function test_filter_counts_follow_the_other_filters_but_not_their_own(): void
    {
        $this->createProduct('Portal', 500);
        $this->createProduct('Portal 2', 500, platform: 'GOG');
        $this->createProduct('Terraria', 500, ['type' => 'top_up']);

        $options = $this->getJson('/api/filters?q=portal&platform=steam')->assertOk();

        $this->assertSame(['gog' => 1, 'steam' => 1], array_column($options->json('platform'), 'count', 'slug'));
        $this->assertSame(['game' => 1, 'gift_card' => 0, 'top_up' => 0], array_column($options->json('type'), 'count', 'slug'));
    }

    /** @return array<string, array{string}> */
    public static function invalidFilters(): array
    {
        return [
            'unknown sort' => ['sort=random'],
            'price is not a whole number' => ['min_price=9.99'],
            'price too large for the database' => ['max_price=99999999999'],
            'strange characters' => ['platform=a%00b'],
            'list instead of text' => ['q[]=a'],
            'page zero' => ['page=0'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_are_rejected(string $query): void
    {
        $this->getJson("/api/products?{$query}")->assertStatus(422);
    }
}
