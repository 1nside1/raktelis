<?php

namespace App\Http\Controllers;

use App\Models\HomeBlock;
use App\Services\Home\BannerBlock;
use App\Services\Home\BestSellersBlock;
use App\Services\Home\CategoriesBlock;
use App\Services\Home\DealsBlock;
use App\Services\Home\GiftCardsBlock;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    /** Which service fills which block. A new block needs a class and one line here. */
    private const SERVICES = [
        'banner' => BannerBlock::class,
        'best_sellers' => BestSellersBlock::class,
        'deals' => DealsBlock::class,
        'gift_cards' => GiftCardsBlock::class,
        'categories' => CategoriesBlock::class,
    ];

    /** Which blocks to show, in order, without their content. */
    public function index(): JsonResponse
    {
        $blocks = HomeBlock::where('is_active', true)->orderBy('position')->orderBy('id')->get(['type', 'title', 'link']);

        return response()->json(['data' => $blocks]);
    }

    /** The content of one block. */
    public function show(string $type): JsonResponse
    {
        abort_unless(isset(self::SERVICES[$type]), 404, 'Unknown block type.');

        // app() creates the service, together with anything its constructor asks for.
        return response()->json(['data' => app(self::SERVICES[$type])->items()]);
    }
}
