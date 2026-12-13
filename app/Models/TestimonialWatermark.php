<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestimonialWatermark extends Model
{
    public const GLOBAL_ID = 1;

    public $timestamps = false;
    public $incrementing = false;
    protected $fillable = ['id', 'image'];
}
