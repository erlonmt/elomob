<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardEntry extends Model
{
    protected $fillable = ['points', 'description', 'travel_date', 'offer_key', 'coupon_code'];

    protected function casts(): array
    {
        return ['points' => 'integer'];
    }
}
