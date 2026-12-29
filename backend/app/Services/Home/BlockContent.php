<?php

namespace App\Services\Home;

/** What every homepage block service can do: return its content. */
interface BlockContent
{
    /** @return list<array<string, mixed>> */
    public function items(): array;
}
