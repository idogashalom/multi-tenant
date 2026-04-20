<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'is_registered',
    'name',
    'description',
    'latitude',
    'longitude',
    'address',
    'phone',
    'metadata',
])]
class GlobalBusiness extends Model
{
    protected $connection = 'mysql';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_registered' => 'boolean',
            'metadata' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
