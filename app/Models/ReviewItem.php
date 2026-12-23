<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewItem extends Model
{
    protected $guarded = ['id'];

    public $timestamps = false;

    protected $casts = ['decided_at' => 'datetime'];

    public function grant(): BelongsTo
    {
        return $this->belongsTo(Grant::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}
