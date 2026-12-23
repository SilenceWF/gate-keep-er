<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grant extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['granted_on' => 'date', 'revoked_on' => 'date'];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}
