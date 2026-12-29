<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\HomeBlock;
use Illuminate\Database\Seeder;

/**
 * Fills the homepage. It only writes to home_blocks and banners, and never changes a row that is
 * already there, so titles and positions edited in the database are kept.
 */
class HomeSeeder extends Seeder
{
    public function run(): void
    {
        // insertOrIgnore skips a block whose type already exists.
        HomeBlock::insertOrIgnore([
            ['type' => 'banner', 'title' => 'Featured', 'link' => null, 'position' => 1],
            ['type' => 'best_sellers', 'title' => 'Best-selling games', 'link' => '/store?type=game', 'position' => 2],
            ['type' => 'deals', 'title' => 'Biggest discounts', 'link' => null, 'position' => 3],
            ['type' => 'gift_cards', 'title' => 'Popular gift cards', 'link' => '/store?type=gift_card', 'position' => 4],
            ['type' => 'categories', 'title' => 'Categories', 'link' => '/store', 'position' => 5],
        ]);

        if (Banner::exists()) {
            return;
        }

        // Wide Steam artwork without a logo, because the page writes the title on top of it.
        $steam = fn (int $app) => "https://cdn.cloudflare.steamstatic.com/steam/apps/{$app}/library_hero.jpg";

        Banner::insert([
            ['position' => 1, 'title' => 'Enshrouded', 'subtitle' => 'Explore a kingdom lost in fog', 'image_url' => $steam(1203620), 'link' => '/store?q=enshrouded'],
            ['position' => 2, 'title' => 'Gift cards', 'subtitle' => 'The present that always fits', 'image_url' => null, 'link' => '/store?type=gift_card'],
            ['position' => 3, 'title' => 'Elden Ring', 'subtitle' => 'Rise and become the Elden Lord', 'image_url' => $steam(1245620), 'link' => '/store?q=elden+ring'],
            ['position' => 4, 'title' => 'Games under €10', 'subtitle' => 'Small prices, big adventures', 'image_url' => null, 'link' => '/store?type=game&max_price=1000'],
        ]);
    }
}
