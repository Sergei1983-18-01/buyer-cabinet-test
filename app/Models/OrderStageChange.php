<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStageChange extends Model
{
    public $timestamps = false;

    protected $fillable = ['from_stage', 'to_stage', 'changed_at'];

    protected $casts = ['changed_at' => 'immutable_datetime'];
}
