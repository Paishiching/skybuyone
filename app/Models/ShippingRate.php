<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    use HasFactory;

    protected $table = 'shipping_rates';

    protected $fillable = [
        'shipping_zone_id',
        'alternate_shipping_zone_id',
        'alternate_rate',
        'category_id',
        'sub_category_id',
        'product_keyword',
        'name',
        'rate',
    ];

    protected $casts = [
        'rate' => 'decimal:2',
        'alternate_rate' => 'decimal:2',
    ];

    public function shippingZone()
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    public function alternateShippingZone()
    {
        return $this->belongsTo(ShippingZone::class, 'alternate_shipping_zone_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function subCategory()
    {
        return $this->belongsTo(Category::class, 'sub_category_id');
    }
}
