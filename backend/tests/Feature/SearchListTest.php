<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Real searches on the real catalog. If you change a threshold or a rule in TextMatch, this list shows what got
 * better or worse. Change a line here only if you want the new result.
 */
class SearchListTest extends TestCase
{
    use RefreshDatabase;

    /** search => [how it is found, number of products, title of the first one] */
    private const SEARCHES = [
        // Exact titles and aliases
        'gta 5' => ['direct', 3, 'Grand Theft Auto V'],
        'doom' => ['direct', 3, 'DOOM'],
        'hades' => ['direct', 3, 'Hades'],
        'mc' => ['direct', 3, 'Minecraft: Java & Bedrock Edition'],
        'bg3' => ['direct', 2, "Baldur's Gate 3"],
        // Starts
        'gta' => ['direct', 3, 'Grand Theft Auto V'],
        'elden' => ['direct', 3, 'Elden Ring'],
        'red dea' => ['direct', 3, 'Red Dead Redemption 2'],
        'a' => ['direct', 9, 'Assetto Corsa'],
        // Words in any order, platforms and parts of words
        'war' => ['direct', 5, 'God of War'],
        'craft' => ['direct', 4, 'Minecraft: Java & Bedrock Edition'],
        'wild hunt witcher' => ['direct', 3, 'The Witcher 3: Wild Hunt'],
        'playstation' => ['direct', 5, 'PlayStation Store Card 20 USD'],
        'switch' => ['direct', 6, 'Nintendo eShop Card 25 EUR'],
        // Typos
        'witcer' => ['similar', 3, 'The Witcher 3: Wild Hunt'],
        'mincraft' => ['similar', 4, 'Minecraft: Java & Bedrock Edition'],
        'minecrft' => ['similar', 4, 'Minecraft: Java & Bedrock Edition'],
        'red ded' => ['similar', 3, 'Red Dead Redemption 2'],
        'skyrm' => ['similar', 2, 'The Elder Scrolls V: Skyrim Special Edition'],
        'resident evl 4' => ['similar', 2, 'Resident Evil 4'],
        'dark sols 3' => ['similar', 2, 'Dark Souls III'],
        'stem gift card' => ['similar', 3, 'Steam Gift Card 20 EUR'],
        // Swapped letters
        'xbxo' => ['similar', 22, 'Fortnite 2800 V-Bucks'],
        'robolx' => ['similar', 2, 'Roblox 800 Robux'],
        'elden rign' => ['similar', 3, 'Elden Ring'],
        'god fo war' => ['similar', 2, 'God of War'],
        // Must find nothing
        'zzzz' => ['none', 0, null],
        'qwerty' => ['none', 0, null],
        'cat' => ['none', 0, null],
        'carrot' => ['none', 0, null],
        'pokemon' => ['none', 0, null],
        'starcraft' => ['none', 0, null],
        'football' => ['none', 0, null],
        'steam zelda' => ['none', 0, null],
        'witcher 4' => ['none', 0, null],
        '%' => ['none', 0, null],
        '_' => ['none', 0, null],
        // Known weak spots, listed in docs/DECISIONS.md. Better results here are welcome.
        'apple' => ['similar', 1, 'It Takes Two'],
        'portal' => ['similar', 2, 'Mortal Kombat 11'],
        'gta 6' => ['none', 0, null],
        'payday2' => ['none', 0, null],
    ];

    public function test_real_searches_find_what_they_should(): void
    {
        $this->seed(DatabaseSeeder::class);
        $found = [];

        foreach (array_keys(self::SEARCHES) as $text) {
            $answer = $this->getJson('/api/products?q='.rawurlencode($text))->assertOk();
            $found[$text] = [$answer->json('meta.match'), $answer->json('meta.total'), $answer->json('data.0.title')];
        }

        $this->assertSame(self::SEARCHES, $found);
    }

    public function test_the_total_in_the_search_box_is_the_total_on_the_results_page(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['steam', 'a', 'xbxo', 'mincraft xbox', 'Pokémon', "Baldur's Gate", '%'] as $text) {
            $q = rawurlencode($text);
            $suggested = $this->getJson("/api/search/suggest?q={$q}")->assertOk();
            $page = $this->getJson("/api/products?q={$q}")->assertOk();

            $this->assertSame($page->json('meta.total'), $suggested->json('total'), $text);
            // The box shows the first products of the page, in the same order.
            $this->assertSame(array_slice($page->json('data.*.slug'), 0, 6), $suggested->json('products.*.slug'), $text);
        }
    }

    public function test_the_migration_writes_the_same_search_text_as_the_seeder_and_changes_nothing_else(): void
    {
        $this->seed(DatabaseSeeder::class);
        $seeded = $this->fingerprints();
        $migration = require database_path('migrations/2027_01_02_000000_prepare_search.php');

        $migration->down(); // back to the search text of phase 5
        $before = $this->fingerprints();
        $migration->up();

        $this->assertNotSame($seeded['products'], $before['products']);
        $this->assertSame($seeded, $this->fingerprints());
        $this->assertSame([$before['offers'], $before['product_keys']], [$seeded['offers'], $seeded['product_keys']]);
    }

    /** One short text per table, which changes when any value in the table changes. */
    private function fingerprints(): array
    {
        return collect(['products', 'platforms', 'offers', 'product_keys'])->mapWithKeys(fn ($table) => [
            $table => DB::table($table, 'row')->selectRaw("md5(string_agg(row::text, '' order by id)) as value")->value('value'),
        ])->all();
    }
}
