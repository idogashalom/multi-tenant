<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    /**
     * Tenant sales data is stored in the tenant-specific database.
     */
    protected $connection = 'tenant';

    protected $fillable = [
        'product_id',
        'amount',
        'sold_at',
    ];

    /**
     * Use a custom date field for sale timestamp.
     */
    protected $dates = [
        'sold_at',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
