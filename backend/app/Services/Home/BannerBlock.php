<?php

namespace App\Services\Home;

use App\Models\Banner;

/** The large pictures at the top of the homepage. */
class BannerBlock implements BlockContent
{
    public function items(): array
    {
        return Banner::orderBy('position')
            ->orderBy('id')
            ->get(['id', 'title', 'subtitle', 'image_url', 'link'])
            ->toArray();
    }
}
