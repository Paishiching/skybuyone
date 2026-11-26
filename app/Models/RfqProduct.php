<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RfqProduct extends Model
{
    protected $fillable = [
        'rfq_id',
        'product_id',
        'name',
        'quantity',
        'expected_price',
        'sort_order',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'expected_price' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function rfq()
    {
        return $this->belongsTo(Rfq::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
