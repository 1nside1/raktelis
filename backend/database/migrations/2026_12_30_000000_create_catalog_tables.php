<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['platforms', 'regions', 'genres'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
            });
        }

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // "Minecraft"
            $table->string('name'); // the full listing name, with platform and region
            $table->string('slug')->unique();
            $table->enum('type', ['game', 'gift_card', 'top_up']);
            // Postgres does not index foreign keys by itself, and the store filters by them.
            $table->foreignId('platform_id')->index()->constrained();
            $table->foreignId('region_id')->index()->constrained();
            $table->foreignId('genre_id')->nullable()->index()->constrained(); // gift cards have none
            $table->text('description');
            $table->string('cover_url')->nullable(); // without one, the page draws a cover
            $table->string('developer')->nullable();
            $table->string('publisher')->nullable();
            $table->date('release_date')->nullable();
            $table->integer('list_price_cents')->nullable();
            $table->integer('sold_count')->default(0);
            $table->string('aliases')->default(''); // other names people search for: "gta 5"
            $table->text('search_text'); // written by App\Services\Catalog\SearchText
        });

        Schema::create('sellers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('rating', 4, 2); // 0.00 to 10.00
            $table->integer('sales_count');
            $table->boolean('is_verified');
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('seller_id')->constrained();
            $table->integer('price_cents');
            $table->boolean('is_active')->default(true);
            $table->unique(['product_id', 'seller_id']); // also finds the offers of a product
        });

        Schema::create('product_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained();
            $table->text('code'); // encrypted with APP_KEY
            $table->timestamp('reserved_until')->nullable();
            $table->timestamp('sold_at')->nullable();
        });

        // Laravel has no helper for these, so they are written in SQL.
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_list_price_positive CHECK (list_price_cents > 0)');
        DB::statement('ALTER TABLE offers ADD CONSTRAINT offers_price_positive CHECK (price_cents > 0)');

        // Counting stock only needs unsold keys, so sold ones are left out of the index.
        DB::statement('CREATE INDEX product_keys_unsold_index ON product_keys (offer_id, reserved_until) WHERE sold_at IS NULL');

        // Finds text in the middle of a name, which a normal index cannot do.
        DB::statement('CREATE INDEX products_search_text_index ON products USING gin (search_text gin_trgm_ops)');
    }

    public function down(): void
    {
        foreach (['product_keys', 'offers', 'sellers', 'products', 'genres', 'regions', 'platforms'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
