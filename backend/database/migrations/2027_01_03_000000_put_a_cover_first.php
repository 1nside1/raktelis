<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The best seller is the first card on the homepage and in the store. Minecraft has no cover image, so GTA V
     * goes in front of it. Only this one number changes. The seeder writes the same number in an empty database.
     */
    public function up(): void
    {
        $this->setSoldCount(9900);
    }

    public function down(): void
    {
        $this->setSoldCount(9500);
    }

    private function setSoldCount(int $count): void
    {
        DB::table('products')->where('slug', 'grand-theft-auto-v-rockstar-games-launcher-key-global')->update(['sold_count' => $count]);
    }
};
