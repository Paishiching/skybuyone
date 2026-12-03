<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    use HasFactory;

    protected $table = 'cart_items';

    protected $fillable = [
        'cart_id',
        'product_id',
        'variant_id',
        'quantity',
        'price',
        'ac_spec',
        'selected_attributes',
    ];

    protected $casts = [
        'quantity'            => 'integer',
        'price'               => 'decimal:2',
        'ac_spec'             => 'array',
        'selected_attributes' => 'array',
    ];

    public function cart()
    {
        return $this->belongsTo(Cart::class, 'cart_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    // Subtotal = unit price * quantity, format-friendly accessor
    public function getSubtotalAttribute(): float
    {
        return (float) $this->price * $this->quantity;
    }
}