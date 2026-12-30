<?php

namespace App\Http\Requests;

use App\Services\Catalog\ProductSearch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The filters of the store. Laravel answers with status 422 if one of them is not valid. */
class ProductListRequest extends FormRequest
{
    /** The search box in the browser has the same limit. */
    public const MAX_SEARCH_LENGTH = 100;

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        // One or more slugs separated by commas: "steam,gog"
        $slugs = ['nullable', 'string', 'max:300', 'regex:/^[a-z0-9_,-]+$/'];
        $cents = ['nullable', 'integer', 'min:0', 'max:100000000'];

        return [
            'q' => ['nullable', 'string', 'max:'.self::MAX_SEARCH_LENGTH],
            'platform' => $slugs,
            'region' => $slugs,
            'genre' => $slugs,
            'type' => $slugs,
            'min_price' => $cents,
            'max_price' => $cents,
            'sort' => ['nullable', Rule::in(ProductSearch::SORTS)],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];
    }
}
