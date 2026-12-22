<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'type', 'status', 'date', 'body', 'url', 'tags', 'ig_post_id'])]
#[Hidden(['user_id'])]
class Item extends Model
{
    public const TYPES = ['blog', 'instagram', 'video', 'newsletter', 'other'];

    public const STATUSES = ['idea', 'draft', 'scheduled', 'published'];

    protected function casts(): array
    {
        return ['date' => 'datetime'];
    }
}
