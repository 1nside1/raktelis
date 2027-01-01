<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreatesProducts;
use Tests\TestCase;

class CartQuoteTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    public function test_the_server_calculates_prices_and_totals_and_keeps_the_order_of_the_cart(): void
    {
        $portal = $this->createOffer($this->createProduct('Portal', null), 550);
        $portal->keys()->create(['code' => 'DEMO-TWO']);
        $doom = $this->createOffer($this->createProduct('Doom', null), 1999);

        // The browser's own price is ignored.
        $quote = $this->quote([
            ['offer_id' => $doom->id, 'quantity' => 1, 'price' => 1],
            ['offer_id' => $portal->id, 'quantity' => 2],
        ])->assertOk();

        $quote->assertJson(['item_count' => 3, 'total_cents' => 3099]);
        $this->assertSame([$doom->id, $portal->id], $quote->json('lines.*.offer_id'));
        $this->assertSame([1999, 1100], $quote->json('lines.*.total_cents'));
        $quote->assertJsonPath('lines.1.product.slug', 'portal')->assertJsonPath('lines.1.seller', $portal->seller->name);
        $this->assertStringNotContainsString('DEMO', $quote->getContent());
    }

    public function test_a_changed_price_is_used_at_once(): void
    {
        $offer = $this->createOffer($this->createProduct('Portal', null), 500);
        $offer->update(['price_cents' => 700]);

        $this->quote([['offer_id' => $offer->id, 'quantity' => 1]])->assertJson(['total_cents' => 700]);
    }

    public function test_the_quantity_is_lowered_to_the_stock(): void
    {
        $offer = $this->createOffer($this->createProduct('Portal', null), 500);
        $offer->keys()->create(['code' => 'DEMO-TWO']);
        $this->createKey($offer, ['reserved_until' => now()->addMinute()]);

        $this->quote([['offer_id' => $offer->id, 'quantity' => 5]])
            ->assertJsonPath('lines.0.quantity', 2)
            ->assertJsonPath('lines.0.max_quantity', 2)
            ->assertJsonPath('total_cents', 1000);
    }

    public function test_sold_out_switched_off_and_unknown_offers_cost_nothing(): void
    {
        $product = $this->createProduct('Portal', null);
        $soldOut = $this->createOffer($product, 500, key: ['sold_at' => now()]);
        $switchedOff = $this->createOffer($product, 500, offer: ['is_active' => false]);

        $quote = $this->quote(array_map(
            fn (int $id) => ['offer_id' => $id, 'quantity' => 1],
            [$soldOut->id, $switchedOff->id, PHP_INT_MAX],
        ))->assertOk()->assertJson(['item_count' => 0, 'total_cents' => 0]);

        $this->assertSame([0, 0, 0], $quote->json('lines.*.max_quantity'));
        $this->assertSame([null, null, null], $quote->json('lines.*.price_cents'));
        $quote->assertJsonPath('lines.0.product.title', 'Portal')->assertJsonPath('lines.2.product', null);
    }

    #[DataProvider('editedCarts')]
    public function test_an_edited_cart_is_rejected(mixed $items): void
    {
        $this->quote($items)->assertUnprocessable();
    }

    public static function editedCarts(): array
    {
        $item = fn (mixed $id, mixed $quantity) => [['offer_id' => $id, 'quantity' => $quantity]];

        return [
            'no items' => [null],
            'text' => ['cart'],
            'an object instead of a list' => [['a' => ['offer_id' => 1, 'quantity' => 1]]],
            'items without fields' => [[1, 2]],
            'text as id' => [$item('1; drop table offers', 1)],
            'negative id' => [$item(-1, 1)],
            'id too large for the database' => [$item('99999999999999999999', 1)],
            'quantity zero' => [$item(1, 0)],
            'negative quantity' => [$item(1, -3)],
            'quantity six' => [$item(1, 6)],
            'part of a key' => [$item(1, 1.5)],
            'the same offer twice' => [[...$item(1, 5), ...$item(1, 5)]],
            'eleven offers' => [array_map(fn (int $id) => ['offer_id' => $id, 'quantity' => 1], range(1, 11))],
        ];
    }

    public function test_a_cart_with_too_many_lines_is_rejected_without_checking_the_lines(): void
    {
        // Every line is wrong as well, but only the number of lines is reported.
        $this->quote(array_fill(0, 11, ['offer_id' => 'x', 'quantity' => 0]))
            ->assertUnprocessable()->assertOnlyJsonValidationErrors('items');
    }

    public function test_the_number_of_queries_does_not_depend_on_the_size_of_the_cart(): void
    {
        $offers = array_map(fn (string $title) => $this->createOffer($this->createProduct($title, null), 500), ['One', 'Two', 'Three']);
        $items = array_map(fn ($offer) => ['offer_id' => $offer->id, 'quantity' => 1], $offers);

        DB::enableQueryLog();
        $this->quote($items)->assertOk();

        $this->assertCount(3, DB::getQueryLog()); // offers with stock, sellers, products
    }

    public function test_a_product_card_knows_which_offer_has_its_price(): void
    {
        $product = $this->createProduct('Portal', 900);
        $cheapest = $this->createOffer($product, 500);
        $this->createOffer($product, 500);
        $this->createOffer($product, 100, key: ['sold_at' => now()]);
        $this->createProduct('Sold out', null);

        $this->getJson('/api/products?q=portal')->assertJsonPath('data.0.offer_id', $cheapest->id);
        $this->getJson('/api/products/portal')->assertJsonPath('data.offer_id', $cheapest->id)->assertJsonPath('data.price_cents', 500);
        $this->getJson('/api/products/sold-out')->assertJsonPath('data.offer_id', null);
    }

    private function quote(mixed $items)
    {
        return $this->postJson('/api/cart/quote', ['items' => $items]);
    }
}
