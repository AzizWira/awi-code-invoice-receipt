<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestimonialWatermark extends Model
{
    public const GLOBAL_ID = 1;
    public const DEFAULT_OPACITY = 50;

    public $timestamps = false;
    public $incrementing = false;
    protected $fillable = ['id', 'image', 'opacity'];

    protected function casts(): array
    {
        return ['opacity' => 'integer'];
    }
}
