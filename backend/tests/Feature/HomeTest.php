<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Genre;
use App\Models\HomeBlock;
use App\Models\Offer;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\HomeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\CreatesProducts;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    private function blockTypes(): array
    {
        return $this->getJson('/api/home/blocks')->assertOk()->json('data.*.type');
    }

    private function titles(string $type): array
    {
        return $this->getJson("/api/home/blocks/{$type}")->assertOk()->json('data.*.title');
    }

    public function test_changing_position_in_the_database_changes_the_block_order(): void
    {
        $this->seed(HomeSeeder::class);
        $this->assertSame(['banner', 'best_sellers', 'deals', 'gift_cards', 'categories'], $this->blockTypes());

        DB::table('home_blocks')->where('type', 'categories')->update(['position' => 0]);
        $this->assertSame(['categories', 'banner', 'best_sellers', 'deals', 'gift_cards'], $this->blockTypes());
    }

    public function test_an_inactive_block_disappears(): void
    {
        $this->seed(HomeSeeder::class);
        DB::table('home_blocks')->where('type', 'deals')->update(['is_active' => false]);

        $this->assertSame(['banner', 'best_sellers', 'gift_cards', 'categories'], $this->blockTypes());
    }

    public function test_the_block_list_has_titles_and_optional_links(): void
    {
        HomeBlock::create(['type' => 'deals', 'title' => 'Deals', 'position' => 1]);
        HomeBlock::create(['type' => 'gift_cards', 'title' => 'Cards', 'link' => '/store?type=gift_card', 'position' => 2]);

        $this->getJson('/api/home/blocks')->assertExactJson(['data' => [
            ['type' => 'deals', 'title' => 'Deals', 'link' => null],
            ['type' => 'gift_cards', 'title' => 'Cards', 'link' => '/store?type=gift_card'],
        ]]);
    }

    public function test_an_unknown_block_type_returns_404(): void
    {
        $this->getJson('/api/home/blocks/nope')->assertNotFound();
    }

    public function test_every_seeded_block_has_a_service(): void
    {
        $this->seed(HomeSeeder::class);

        foreach ($this->blockTypes() as $type) {
            $this->getJson("/api/home/blocks/{$type}")->assertOk()->assertJsonStructure(['data']);
        }
    }

    public function test_banners_come_in_order(): void
    {
        Banner::create(['title' => 'Second', 'link' => '/store', 'position' => 2]);
        Banner::create(['title' => 'First', 'link' => '/store', 'position' => 1]);

        $this->assertSame(['First', 'Second'], $this->titles('banner'));
    }

    public function test_best_sellers_are_the_most_sold_games_in_stock(): void
    {
        $this->createProduct('Good', 500, ['sold_count' => 10]);
        $this->createProduct('Best', 500, ['sold_count' => 20]);
        $this->createProduct('Sold out', null, ['sold_count' => 30]);
        $this->createProduct('Card', 500, ['sold_count' => 40, 'type' => 'gift_card']);

        $this->assertSame(['Best', 'Good'], $this->titles('best_sellers'));
        $this->assertSame(['Card'], $this->titles('gift_cards'));
    }

    public function test_deals_are_sorted_by_discount_and_skip_products_without_one(): void
    {
        $this->createProduct('Half', 500, ['list_price_cents' => 1000]);
        $this->createProduct('Most', 100, ['list_price_cents' => 1000]);
        $this->createProduct('Rounds to 0%', 1174, ['list_price_cents' => 1175]);
        $this->createProduct('Same price', 1000, ['list_price_cents' => 1000]);
        $this->createProduct('No list price', 1000);
        $this->createProduct('Sold out', null, ['list_price_cents' => 1000]);

        $this->assertSame(['Most', 'Half'], $this->titles('deals'));
    }

    public function test_categories_are_genres_with_products(): void
    {
        $rpg = Genre::create(['name' => 'RPG', 'slug' => 'rpg']);
        Genre::create(['name' => 'Empty', 'slug' => 'empty']);
        $this->createProduct('One', values: ['genre_id' => $rpg->id]);
        $this->createProduct('Two', values: ['genre_id' => $rpg->id]);

        $this->getJson('/api/home/blocks/categories')->assertExactJson(['data' => [
            ['slug' => 'rpg', 'name' => 'RPG', 'count' => 2, 'link' => '/store?genre=rpg'],
        ]]);
    }

    public function test_home_seeder_changes_no_catalog_rows_and_keeps_edits(): void
    {
        $this->seed(DatabaseSeeder::class);
        DB::table('home_blocks')->where('type', 'deals')->update(['title' => 'My title', 'position' => 9]);
        Banner::where('position', '>', 1)->delete();
        // A sold key and a changed price: the full seeder would refill and reset these.
        $itemId = $this->createOrderItem(Offer::first())->id;
        DB::table('product_keys')->limit(1)->update(['sold_at' => now(), 'order_item_id' => $itemId]);
        DB::table('offers')->where('id', DB::table('offers')->min('id'))->update(['price_cents' => 77777]);
        $before = $this->catalogRows();

        $this->seed(HomeSeeder::class);

        $this->assertSame($before, $this->catalogRows());
        $this->assertSame(1, Banner::count());
        $this->assertDatabaseHas('home_blocks', ['type' => 'deals', 'title' => 'My title', 'position' => 9]);
        $this->assertSame(5, HomeBlock::count());
    }

    public function test_the_cover_migration_changes_one_product_and_nothing_else(): void
    {
        $this->seed(DatabaseSeeder::class);
        $migration = require database_path('migrations/2027_01_03_000000_put_a_cover_first.php');
        $seeded = $this->catalogRows();

        $migration->down(); // production before the migration
        $before = $this->catalogRows();
        $migration->up();

        $this->assertSame(['products'], array_keys(array_diff_assoc($seeded, $before)));
        $this->assertSame($seeded, $this->catalogRows()); // and the seeder writes the same number
        $this->assertNotNull($this->getJson('/api/home/blocks/best_sellers')->json('data.0.cover_url'));
    }

    /** One fingerprint per table, made by Postgres from every column of every row. */
    private function catalogRows(): array
    {
        $tables = ['platforms', 'regions', 'genres', 'products', 'sellers', 'offers', 'product_keys'];

        return array_combine($tables, array_map(
            fn (string $table) => DB::scalar("select md5(string_agg(t::text, '|' order by t.id)) from {$table} t"),
            $tables,
        ));
    }

    public function test_every_seeded_link_opens_a_store_page_with_products(): void
    {
        $this->seed(DatabaseSeeder::class);
        $links = [...Banner::pluck('link'), ...HomeBlock::whereNotNull('link')->pluck('link')];

        foreach ($links as $link) {
            $this->assertStringStartsWith('/store', $link);
            $api = str_replace('/store', '/api/products', $link);
            $this->assertNotEmpty($this->getJson($api)->assertOk()->json('data'), $link);
        }
    }
}
