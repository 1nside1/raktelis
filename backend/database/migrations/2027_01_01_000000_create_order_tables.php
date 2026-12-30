<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Postgres runs a migration in one transaction: if any step fails, no step has happened.
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary(); // it is in the address, and cannot be guessed like 1, 2, 3
            $table->foreignId('user_id')->constrained();
            $table->uuid('checkout_token');
            $table->enum('status', ['pending', 'paid', 'failed', 'cancelled']); // "expired" is worked out, see Order.php
            $table->integer('total_cents');
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('created_at');
            $table->unique(['user_id', 'checkout_token']); // a double click cannot make two orders
            $table->index(['user_id', 'created_at']); // for the order history
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('order_id')->constrained();
            $table->foreignId('offer_id')->constrained();
            // Copies, so an old order stays the same when the catalog changes.
            $table->string('product_name');
            $table->string('seller_name');
            $table->integer('unit_price_cents');
            $table->integer('quantity');
            $table->unique(['order_id', 'offer_id']); // also finds the items of an order
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('order_id')->unique()->constrained(); // an order is charged at most once
            $table->string('method');
            $table->enum('status', ['approved', 'declined']);
            $table->integer('amount_cents');
            $table->timestamp('created_at');
        });

        Schema::table('product_keys', function (Blueprint $table) {
            $table->foreignId('order_item_id')->nullable()->index()->constrained();
        });

        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_total_positive CHECK (total_cents > 0)');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_paid_has_date CHECK ((status = 'paid') = (paid_at IS NOT NULL))");
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_price_positive CHECK (unit_price_cents > 0)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_quantity_allowed CHECK (quantity BETWEEN 1 AND 5)');
        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_amount_positive CHECK (amount_cents > 0)');

        // Before this migration there were no orders, so nobody can have bought or reserved a key. A key marked
        // so was marked by hand. Free it, or the next rule would fail and the site would not start.
        DB::table('product_keys')
            ->whereNotNull('sold_at')->orWhereNotNull('reserved_until')
            ->update(['sold_at' => null, 'reserved_until' => null]);

        DB::statement('ALTER TABLE product_keys ADD CONSTRAINT product_keys_taken_has_order
            CHECK (order_item_id IS NOT NULL OR (sold_at IS NULL AND reserved_until IS NULL))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE product_keys DROP CONSTRAINT product_keys_taken_has_order');
        Schema::table('product_keys', fn (Blueprint $table) => $table->dropConstrainedForeignId('order_item_id'));

        foreach (['payments', 'order_items', 'orders'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
