<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/** One block of the homepage. Its content comes from a class in App\Services\Home. */
#[Fillable(['type', 'title', 'link', 'position', 'is_active'])]
#[WithoutTimestamps]
class HomeBlock extends Model {}
