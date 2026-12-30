<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductListRequest;
use App\Http\Requests\SuggestRequest;
use App\Http\Resources\OfferResource;
use App\Http\Resources\ProductCardResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\Catalog\FilterOptions;
use App\Services\Catalog\ProductOffers;
use App\Services\Catalog\ProductSearch;
use App\Services\Catalog\Suggestions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /** One page of the store. "match" tells the page whether the search text was found, or is null without a search. */
    public function index(ProductListRequest $request, ProductSearch $search): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $match = isset($filters['q']) ? $search->matchKind($filters['q']) : null;

        return ProductCardResource::collection($search->page($filters))->additional(['meta' => ['match' => $match]]);
    }

    /** What the search box shows while you type. */
    public function suggest(SuggestRequest $request, Suggestions $suggestions): JsonResponse
    {
        return response()->json($suggestions->for($request->validated('q')));
    }

    /** The choices in the filter panel. */
    public function filters(ProductListRequest $request, FilterOptions $options): JsonResponse
    {
        return response()->json($options->all($request->validated()));
    }

    /** The details on the product page. */
    public function show(string $slug, ProductSearch $search): ProductResource
    {
        return new ProductResource($search->find($slug) ?? abort(404, 'Product not found.'));
    }

    /** The sellers on the product page. */
    public function offers(string $slug, ProductOffers $offers): AnonymousResourceCollection
    {
        $product = Product::firstWhere('slug', $slug) ?? abort(404, 'Product not found.');

        return OfferResource::collection($offers->available($product));
    }

    /** The same game on other platforms and in other regions. */
    public function versions(string $slug, ProductSearch $search): AnonymousResourceCollection
    {
        $product = Product::firstWhere('slug', $slug) ?? abort(404, 'Product not found.');

        return ProductCardResource::collection($search->versions($product));
    }
}
