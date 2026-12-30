<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductKey;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\CreatesProducts;
use Tests\TestCase;

class CatalogTablesTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    #[TestWith([0])]
    #[TestWith([-1])]
    public function test_the_database_rejects_an_offer_price_of_zero_or_less(int $price): void
    {
        $product = $this->createProduct('Portal', null);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('offers_price_positive');
        $this->createOffer($product, $price);
    }

    #[TestWith([0])]
    #[TestWith([-1])]
    public function test_the_database_rejects_a_list_price_of_zero_or_less(int $price): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('products_list_price_positive');
        $this->createProduct('Portal', null, ['list_price_cents' => $price]);
    }

    public function test_seeding_again_adds_no_duplicates_refills_stock_and_keeps_sold_keys(): void
    {
        $this->seed(DatabaseSeeder::class);
        $before = [Product::count(), Offer::count(), ProductKey::count()];

        $sold = ProductKey::first();
        $sold->update(['sold_at' => now(), 'order_item_id' => $this->createOrderItem(Offer::find($sold->offer_id))->id]);
        $this->seed(DatabaseSeeder::class);

        // One more key than before: the replacement for the sold one.
        $this->assertSame([$before[0], $before[1], $before[2] + 1], [Product::count(), Offer::count(), ProductKey::count()]);
        $this->assertNotNull($sold->fresh()->sold_at);
        $this->assertStringStartsWith('DEMO-', $sold->fresh()->code);
        $this->assertStringNotContainsString('DEMO-', DB::table('product_keys')->value('code'));
    }

    public function test_seeding_stops_when_existing_keys_cannot_be_decrypted(): void
    {
        $this->createProduct('Portal');
        DB::table('product_keys')->update(['code' => 'written with another APP_KEY']);

        try {
            $this->seed(DatabaseSeeder::class);
            $this->fail('The seeder should have stopped.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('cannot be decrypted', $error->getMessage());
        }

        $this->assertSame(1, Product::count());
    }
}
