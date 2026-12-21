<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentEntry extends Model
{
    const HERO_SLIDE = 'hero-slide';

    protected $guarded = [];
    protected $casts = ['seo' => 'array', 'data' => 'array'];

    public function author()
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
