<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['due_on' => 'date', 'closed_at' => 'datetime'];

    public function items(): HasMany
    {
        return $this->hasMany(ReviewItem::class);
    }
}
