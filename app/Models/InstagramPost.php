<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['ig_id', 'caption', 'media_type', 'permalink', 'posted_at', 'likes', 'comments', 'has_image', 'image'])]
#[Hidden(['user_id', 'image'])]
class InstagramPost extends Model
{
    // Everything except the image, which is large and only needed when it is shown.
    public const LIST_COLUMNS = [
        'id', 'user_id', 'ig_id', 'caption', 'media_type', 'permalink', 'posted_at', 'likes', 'comments', 'has_image',
    ];

    protected function casts(): array
    {
        return ['posted_at' => 'datetime', 'has_image' => 'boolean'];
    }
}
