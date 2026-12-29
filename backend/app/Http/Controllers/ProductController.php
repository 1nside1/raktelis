<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductListRequest;
use App\Http\Resources\OfferResource;
use App\Http\Resources\ProductCardResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\Catalog\FilterOptions;
use App\Services\Catalog\ProductOffers;
use App\Services\Catalog\ProductSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /** One page of the store. */
    public function index(ProductListRequest $request, ProductSearch $search): AnonymousResourceCollection
    {
        return ProductCardResource::collection($search->page($request->validated()));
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
}
