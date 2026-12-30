<?php

use App\Services\Catalog\SearchText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds other names for platforms, and writes each product's search text in the new form.
     * It changes nothing else, so it is safe on a shop with orders. In an empty database it finds no rows,
     * and the seeder writes the same values (a test compares the two).
     */
    public function up(): void
    {
        Schema::table('platforms', function (Blueprint $table) {
            $table->string('aliases')->default(''); // other names people search for: "playstation"
        });

        DB::table('platforms')->where('slug', 'psn')->update(['aliases' => 'playstation']);
        DB::table('platforms')->where('slug', 'nintendo')->update(['aliases' => 'switch']);

        $this->rewriteSearchText(fn (object $product) => SearchText::forProduct(
            $product->title, $product->name, $product->aliases, $product->platform_aliases,
        ));
    }

    public function down(): void
    {
        $this->rewriteSearchText(fn (object $product) => SearchText::normalise(
            "{$product->title} {$product->name} {$product->aliases}",
        ));

        Schema::table('platforms', fn (Blueprint $table) => $table->dropColumn('aliases'));
    }

    private function rewriteSearchText(Closure $text): void
    {
        $products = DB::table('products')
            ->join('platforms', 'platforms.id', '=', 'products.platform_id')
            ->get(['products.id', 'products.title', 'products.name', 'products.aliases', 'platforms.aliases as platform_aliases']);

        foreach ($products as $product) {
            DB::table('products')->where('id', $product->id)->update(['search_text' => $text($product)]);
        }
    }
};
