<?php

namespace Tests\Feature;

use App\Services\Catalog\SearchText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\CreatesProducts;
use Tests\TestCase;

/** How search behaves, on a few products made for each test. Real searches are in SearchListTest. */
class SearchTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    /** The titles on the results page, in order. */
    private function titles(string $text, string $filters = ''): array
    {
        return $this->getJson('/api/products?q='.rawurlencode($text).$filters)->assertOk()->json('data.*.title');
    }

    private function suggest(string $text): array
    {
        return $this->getJson('/api/search/suggest?q='.rawurlencode($text))->assertOk()->json();
    }

    public function test_better_matches_come_first_even_when_they_sell_less(): void
    {
        $this->createProduct('Predooms', values: ['sold_count' => 900]); // inside a word
        $this->createProduct('Classic Doom', values: ['sold_count' => 500]); // a word starts with it
        $this->createProduct('Doom Eternal', values: ['sold_count' => 50]); // the title starts with it
        $this->createProduct('Doom', values: ['sold_count' => 1]); // exactly the title

        $expected = ['Doom', 'Doom Eternal', 'Classic Doom', 'Predooms'];
        $this->assertSame($expected, $this->titles('doom'));
        $this->assertSame($expected, $this->suggest('doom')['titles']);
        $this->assertSame(array_reverse($expected), $this->titles('doom', '&sort=popular'));
    }

    public function test_an_alias_counts_as_much_as_a_title(): void
    {
        $this->createProduct('GTA 5 Cars', values: ['sold_count' => 900]);
        $this->createProduct('Grand Theft Auto V', values: ['aliases' => 'gta 5, gta v']);

        $this->assertSame(['Grand Theft Auto V', 'GTA 5 Cars'], $this->titles('gta 5'));
        $this->assertSame(['Grand Theft Auto V'], $this->titles('gta v'));
    }

    public function test_sold_out_products_come_after_available_ones_of_the_same_rank(): void
    {
        $this->createProduct('Portal', null, ['sold_count' => 1]); // exactly the title, but sold out
        $this->createProduct('Portal Two', null, ['sold_count' => 900]);
        $this->createProduct('Portal Three', values: ['sold_count' => 5]);

        $direct = ['Portal', 'Portal Three', 'Portal Two'];
        $this->assertSame($direct, $this->titles('portal'));
        $this->assertSame($direct, $this->suggest('portal')['titles']);
        $this->assertSame($direct, array_column($this->suggest('portal')['products'], 'title'));

        // All typo matches have the same rank.
        $this->assertSame('Portal Three', $this->titles('portla')[0]);
        $this->assertSame('Portal Three', $this->suggest('portla')['titles'][0]);
    }

    public function test_typos_are_tried_only_when_nothing_matches_directly(): void
    {
        $this->createProduct('Elden Ring');
        $this->createProduct('Elder Scrolls');

        $this->getJson('/api/products?q=elden')->assertJsonCount(1, 'data')->assertJsonPath('meta.match', 'direct');
        $this->getJson('/api/products?q=eldne')->assertJsonPath('data.0.title', 'Elden Ring')->assertJsonPath('meta.match', 'similar');
        $this->getJson('/api/products?q=zzzz')->assertJsonCount(0, 'data')->assertJsonPath('meta.match', 'none');
        $this->getJson('/api/products')->assertJsonCount(2, 'data')->assertJsonPath('meta.match', null);
    }

    public function test_filters_narrow_a_search_but_never_turn_it_into_a_typo_search(): void
    {
        $this->createProduct('Minecraft');
        $this->createProduct('Minecrafter', platform: 'GOG');
        $this->createProduct('Mincraft Fan Club', platform: 'PSN');

        $this->assertSame(['Minecraft'], $this->titles('minecraft', '&platform=steam'));
        // "Mincraft Fan Club" is similar, but "minecraft" was found directly on other platforms.
        $this->getJson('/api/products?q=minecraft&platform=psn')->assertJsonCount(0, 'data')->assertJsonPath('meta.match', 'direct');

        $counts = $this->getJson('/api/filters?q=minecraft')->json('platform');
        $this->assertSame(['gog' => 1, 'steam' => 1, 'psn' => 0], array_column($counts, 'count', 'slug'));
    }

    /** @return array<string, array{string, string}> */
    public static function textsToClean(): array
    {
        return [
            'accents' => ['Pokémon žaidimas', 'pokemon zaidimas'],
            'accent as a separate character' => ["Poke\u{301}mon", 'pokemon'],
            'other Latin letters' => ['Straße Øresund Ąžuolas', 'strasse oresund azuolas'],
            'apostrophes' => ["Baldur's Gate, Baldur’s Gate", 'baldurs gate baldurs gate'],
            'symbols become spaces' => ['Spider-Man: 100% (new_game)', 'spider man 100 new game'],
            'only symbols' => ['%_\\|', ''],
            'Cyrillic' => ['Майнкрафт', ''],
            'Chinese and Greek' => ['我的世界 Ωμέγα', ''],
            'two alphabets' => ['Minecraft игра', 'minecraft'],
        ];
    }

    #[DataProvider('textsToClean')]
    public function test_text_is_cleaned(string $text, string $expected): void
    {
        $this->assertSame($expected, SearchText::normalise($text));
    }

    public function test_accents_in_the_search_or_in_the_name_make_no_difference(): void
    {
        $this->createProduct('Pokémon Žaidimas');

        $this->assertSame(['Pokémon Žaidimas'], $this->titles('pokemon zaidimas'));
        $this->assertSame(['Pokémon Žaidimas'], $this->titles('POKÉMON ŽAIDIMAS'));
    }

    #[TestWith(['%'])]
    #[TestWith(['_'])]
    #[TestWith(['Майнкрафт'])]
    public function test_a_search_with_nothing_left_after_cleaning_finds_nothing(string $text): void
    {
        $this->createProduct('Portal');
        $q = rawurlencode($text);

        $this->getJson("/api/products?q={$q}")->assertJsonCount(0, 'data')->assertJsonPath('meta.match', 'none');
        $this->assertSame(['match' => 'none', 'titles' => [], 'products' => [], 'total' => 0], $this->suggest($text));
        $this->assertSame(0, array_sum(array_column($this->getJson("/api/filters?q={$q}")->json('platform'), 'count')));
    }

    public function test_quotes_and_regex_symbols_are_only_text(): void
    {
        $this->createProduct('Portal');
        $this->createProduct('Terraria');

        foreach (['portal\\', '(portal', 'portal$', '^portal+', '"portal"', "'portal", 'portal?', '{portal}', 'portal%'] as $text) {
            $this->assertSame(['Portal'], $this->titles($text), $text);
        }

        foreach (["portal' or '1'='1", 'portal|terraria', '.*', '[a-z]+', '\\m', "'; drop table products; --", '$1', '?'] as $text) {
            $this->assertSame([], $this->titles($text), $text);
            $this->assertSame(0, $this->suggest($text)['total'], $text);
        }

        $this->assertDatabaseCount('products', 2);
    }

    #[TestWith(['portal gun'])] // direct
    #[TestWith(['protal gnu'])] // typos and swapped letters
    public function test_search_words_are_sent_as_parameters_and_never_as_sql(string $text): void
    {
        $this->createProduct('Portal Gun');
        DB::enableQueryLog();

        $this->assertSame(['Portal Gun'], $this->titles($text));
        $this->assertSame(1, $this->suggest($text)['total']);

        $sql = implode(' ', array_column(DB::getQueryLog(), 'query'));
        $parameters = json_encode(array_column(DB::getQueryLog(), 'bindings'));

        foreach (['portal', 'gun', 'protal', 'gnu'] as $word) {
            $this->assertStringNotContainsString($word, $sql);
        }
        $this->assertStringContainsString(explode(' ', $text)[0], $parameters);
    }

    public function test_only_the_first_12_different_words_count(): void
    {
        $this->createProduct('Aa Bb Cc Dd Ee Ff Gg Hh Ii Jj Kk Ll');

        $this->assertCount(1, $this->titles('aa aa aa bb cc dd ee ff gg hh ii jj kk ll zz'));
        $this->assertCount(0, $this->titles('aa bb cc zz'));
    }

    public function test_the_longest_search_uses_no_more_queries_and_a_longer_one_is_refused(): void
    {
        $this->createProduct('Portal');

        foreach ([$this->longestSearch(), str_repeat('x', 100), str_repeat('a ', 50)] as $text) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->suggest($text);
            $this->titles($text);

            $this->assertLessThanOrEqual(14, count(DB::getQueryLog()), $text);
            $this->assertLessThan(60, max(array_map(fn ($query) => count($query['bindings']), DB::getQueryLog())), $text);
        }

        $tooLong = str_repeat('x', 101);
        $this->getJson("/api/products?q={$tooLong}")->assertStatus(422);
        $this->getJson("/api/search/suggest?q={$tooLong}")->assertStatus(422);
    }

    /** 100 characters in 12 different words that all go through the typo check: the most work one search can cause. */
    private function longestSearch(): string
    {
        $words = ['qwertzui', 'asdfghjk', 'yxcvbnmq', 'plokijuh', 'zgtfrdes', 'wsxedcrf', 'tgbyhnuj', 'mikolpqa', 'nbvcxyla', 'kjhgfdsa', 'poiuzt', 'mn'];
        $text = implode(' ', $words);
        $this->assertSame(100, strlen($text .= str_repeat('m', 100 - strlen($text))));

        return $text;
    }

    public function test_suggestions_use_the_same_number_of_queries_for_any_number_of_products(): void
    {
        $this->createProduct('Portal 0');
        $forOneProduct = $this->countSuggestQueries('portal', expectedTotal: 1);

        for ($i = 1; $i < 9; $i++) {
            $this->createProduct("Portal {$i}", platform: "Platform {$i}", region: "Region {$i}");
        }

        $this->assertSame($forOneProduct, $this->countSuggestQueries('portal', expectedTotal: 9));
        $this->assertSame(6, $forOneProduct); // direct match?, titles, products, platforms, regions, total
        $this->assertSame(7, $this->countSuggestQueries('protal', expectedTotal: 9)); // one more: similar match?
    }

    private function countSuggestQueries(string $text, int $expectedTotal): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->assertSame($expectedTotal, $this->suggest($text)['total']);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    public function test_suggestions_show_5_different_titles_6_products_and_the_total(): void
    {
        for ($i = 0; $i < 7; $i++) {
            $this->createProduct("Portal {$i}", values: ['sold_count' => 100 - $i]);
            $this->createProduct("Portal {$i}", values: ['slug' => "portal-{$i}-gog", 'sold_count' => 100 - $i], platform: 'GOG');
        }

        $answer = $this->suggest('portal');

        $this->assertSame(['Portal 0', 'Portal 1', 'Portal 2', 'Portal 3', 'Portal 4'], $answer['titles']);
        $this->assertSame(['Portal 0', 'Portal 0', 'Portal 1', 'Portal 1', 'Portal 2', 'Portal 2'], array_column($answer['products'], 'title'));
        $this->assertSame(14, $answer['total']);
    }

    public function test_suggestions_need_a_text_and_are_limited_to_120_per_minute(): void
    {
        $this->getJson('/api/search/suggest')->assertStatus(422);
        $this->getJson('/api/search/suggest?q[]=a')->assertStatus(422)->assertHeader('X-RateLimit-Limit', 120);
    }
}
