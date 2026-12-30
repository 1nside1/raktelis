<?php

namespace App\Services\Catalog;

use App\Enums\MatchKind;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Matches one search text with the products, and ranks what it finds.
 *
 * Every word reaches Postgres as a parameter (the "?" in the queries), never as part of the SQL text.
 * The measurements behind the numbers below are in docs/DECISIONS.md.
 */
class TextMatch
{
    /** The full name of our longest product has 12 words, so it can be pasted. More words are ignored. */
    private const MAX_WORDS = 12;

    /** Longer words are not checked for typos. Our longest has 12 letters. */
    private const MAX_TYPO_LETTERS = 20;

    /** How similar a word must be, from 0 to 1. */
    private const SIMILAR = 0.35;

    /** Three letters are little to compare, so one typo already gives a low score. */
    private const SIMILAR_THREE_LETTERS = 0.28;

    public readonly MatchKind $kind;

    private string $text;

    /** @var list<string> */
    private array $words;

    public function __construct(string $text)
    {
        $this->text = SearchText::normalise($text);
        $words = $this->text === '' ? [] : explode(' ', $this->text);
        $this->words = array_slice(array_values(array_unique($words)), 0, self::MAX_WORDS);
        $this->kind = $this->findKind();
    }

    /**
     * Typos are only tried when nothing matches directly, so "elden" never brings in "The Elder Scrolls".
     * The filters do not count here: "minecraft" with the filter GOG finds nothing, but is not a typo.
     */
    private function findKind(): MatchKind
    {
        return match (true) {
            $this->words === [] => MatchKind::None,
            Product::where($this->direct(...))->exists() => MatchKind::Direct,
            Product::where($this->similar(...))->exists() => MatchKind::Similar,
            default => MatchKind::None,
        };
    }

    /** Leaves only the products that match. */
    public function filter(Builder $query): void
    {
        match ($this->kind) {
            MatchKind::Direct => $query->where($this->direct(...)),
            MatchKind::Similar => $query->where($this->similar(...)),
            MatchKind::None => $query->whereRaw('false'),
        };
    }

    /**
     * Best match first. Within one rank: products in stock, then best sellers.
     * Needs the "stock" part of ProductSearch::filter(), where a sold-out product has no price.
     */
    public function sort(Builder $query): void
    {
        if ($this->kind === MatchKind::Direct) {
            // ~ '\m...' means "a word starts with". The rest is LIKE, where % stands for any text.
            $wordStarts = implode(' and ', array_fill(0, count($this->words), 'products.search_text ~ ?'));

            $query->orderByRaw(
                "case
                    when products.search_text like ? then 1 -- a title or alias is exactly this
                    when products.search_text like ? then 2 -- a title or alias starts with this
                    when {$wordStarts} then 3 -- every word is the start of a word
                    else 4 -- inside a word
                end",
                ["%|{$this->text}|%", "%|{$this->text}%", ...array_map(fn ($word) => '\m'.$word, $this->words)],
            );
        }

        $query->orderByRaw('stock.price_cents is null'); // false comes before true

        if ($this->kind === MatchKind::Similar) {
            $query->orderByRaw('strict_word_similarity(?, products.search_text) desc', [$this->text]);
        }

        $query->orderByDesc('products.sold_count');
    }

    /** Every word is in the product's text. */
    private function direct(Builder $query): void
    {
        foreach ($this->words as $word) {
            $this->contains($query, $word);
        }
    }

    /** Every word is in the product's text, or looks like one that is. */
    private function similar(Builder $query): void
    {
        foreach ($this->words as $word) {
            $query->where(function (Builder $query) use ($word) {
                $this->contains($query, $word);
                $this->orLooksLike($query, $word);
            });
        }
    }

    private function contains(Builder $query, string $word): void
    {
        // One or two letters are inside almost every name, so they must start a word.
        if (strlen($word) < 3) {
            $query->whereRaw('products.search_text ~ ?', ['\m'.$word]);
        } else {
            $query->whereLike('products.search_text', "%{$word}%", caseSensitive: true);
        }
    }

    private function orLooksLike(Builder $query, string $word): void
    {
        $letters = strlen($word);

        // Numbers are never guessed: "witcher 4" is not a typo of "witcher 3".
        if (! ctype_alpha($word) || $letters < 2 || $letters > self::MAX_TYPO_LETTERS) {
            return;
        }

        if ($letters > 3) {
            $query->orWhereRaw('strict_word_similarity(?, products.search_text) >= ?', [$word, self::SIMILAR]);
        } elseif ($letters === 3 && count($this->words) > 1) {
            // Alone, "cat" would find a gift card. Next to another word that matches, "ded" in "red ded" is safe.
            $query->orWhereRaw('strict_word_similarity(?, products.search_text) >= ?', [$word, self::SIMILAR_THREE_LETTERS]);
        }

        $query->orWhereRaw('products.search_text ~ ?', ['\m('.implode('|', $this->swaps($word)).')']);
    }

    /** Two letters in the wrong order hide a word from the check above, so try each swap: "xbxo" gives "xbox". */
    private function swaps(string $word): array
    {
        $swaps = [];

        for ($i = 0; $i < strlen($word) - 1; $i++) {
            $swaps[] = substr($word, 0, $i).$word[$i + 1].$word[$i].substr($word, $i + 2);
        }

        return $swaps;
    }
}
