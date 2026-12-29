<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'subtitle', 'image_url', 'link', 'position'])]
#[WithoutTimestamps]
class Banner extends Model {}
