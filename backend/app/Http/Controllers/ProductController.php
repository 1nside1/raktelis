<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductListRequest;
use App\Http\Resources\ProductCardResource;
use App\Services\Catalog\FilterOptions;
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
}
