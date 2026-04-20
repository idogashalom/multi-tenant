<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['global_business_id', 'user_id', 'rating', 'body'])]
class Review extends Model
{
    protected $connection = 'tenant';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
