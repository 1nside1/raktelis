<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\ProductKey;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\CreatesProducts;
use Tests\TestCase;

class OrderMigrationTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    public function test_the_migration_works_on_seeded_data_with_keys_that_were_marked_by_hand(): void
    {
        $migration = require database_path('migrations/2027_01_01_000000_create_order_tables.php');
        $migration->down(); // back to the tables of phase 4
        $this->seed(DatabaseSeeder::class);

        $count = DB::table('product_keys')->count();
        $marked = DB::table('product_keys')->orderBy('id')->limit(4)->pluck('id');
        DB::table('product_keys')->where('id', $marked[0])->update(['sold_at' => now()]);
        DB::table('product_keys')->where('id', $marked[1])->update(['reserved_until' => now()->addHour()]);
        DB::table('product_keys')->where('id', $marked[2])->update(['reserved_until' => now()->subHour()]);
        DB::table('product_keys')->where('id', $marked[3])->update(['sold_at' => now(), 'reserved_until' => now()]);

        $migration->up();

        $this->assertGreaterThan(1000, $count);
        $this->assertSame($count, ProductKey::available()->count()); // no key is lost, and every key can be sold
        $this->assertStringStartsWith('DEMO-', ProductKey::find($marked[0])->code);
    }

    #[TestWith(['sold_at'])]
    #[TestWith(['reserved_until'])]
    public function test_the_database_refuses_a_taken_key_without_an_order(string $column): void
    {
        $this->createProduct('Portal');

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('product_keys_taken_has_order');
        DB::table('product_keys')->update([$column => now()]);
    }

    #[TestWith(['orders', 'total_cents', 0, 'orders_total_positive'])]
    #[TestWith(['orders', 'status', 'paid', 'orders_paid_has_date'])]
    #[TestWith(['orders', 'status', 'expired', 'orders_status_check'])]
    #[TestWith(['order_items', 'quantity', 6, 'order_items_quantity_allowed'])]
    #[TestWith(['order_items', 'quantity', 0, 'order_items_quantity_allowed'])]
    #[TestWith(['order_items', 'unit_price_cents', 0, 'order_items_price_positive'])]
    public function test_the_database_refuses_an_impossible_order(string $table, string $column, mixed $value, string $rule): void
    {
        $this->createProduct('Portal');
        $this->createOrderItem(Offer::sole());

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage($rule);
        DB::table($table)->update([$column => $value]);
    }

    public function test_the_database_refuses_a_second_payment_for_an_order(): void
    {
        $this->createProduct('Portal');
        $orderId = $this->createOrderItem(Offer::sole())->order_id;
        $payment = ['order_id' => $orderId, 'method' => 'demo_card', 'status' => 'approved', 'amount_cents' => 1000, 'created_at' => now()];
        DB::table('payments')->insert($payment);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('payments_order_id_unique');
        DB::table('payments')->insert($payment);
    }
}
