<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    /**
     * Tenant product data is stored in the tenant-specific database.
     */
    protected $connection = 'tenant';

    /**
     * All products are inside the tenant users database.
     */
    protected $fillable = [
        'name',
        'price',
        'quantity',
    ];
}
