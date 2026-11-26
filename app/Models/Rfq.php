<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rfq extends Model
{
    protected $fillable = [
        'user_id',
        'product_name',
        'requirements',
        'attachments',
        'quantity',
        'unit',
        'customer_name',
        'customer_phone',
        'customer_whatsapp',
        'customer_email',
        'payment_method',
        'status',
        'share_business_card',
    ];

    protected $casts = [
        'attachments' => 'array',
        'quantity' => 'integer',
        'share_business_card' => 'boolean',
    ];

    public function user() { return $this->belongsTo(User::class); }

    public function products()
    {
        return $this->hasMany(RfqProduct::class)->orderBy('sort_order');
    }

    public function quotes() { return $this->hasMany(RfqQuote::class); }

    public function getProductsLabelAttribute(): string
    {
        if ($this->relationLoaded('products') && $this->products->isNotEmpty()) {
            return $this->products->pluck('name')->implode(', ');
        }

        return $this->product_name ?: '—';
    }

    public function getTotalQuantityAttribute(): int
    {
        if ($this->relationLoaded('products') && $this->products->isNotEmpty()) {
            return (int) $this->products->sum('quantity');
        }

        return (int) ($this->quantity ?? 0);
    }

    public function getExpectedPriceLabelAttribute(): ?string
    {
        if (! $this->relationLoaded('products')) {
            return null;
        }

        $prices = $this->products->filter(fn ($item) => ! is_null($item->expected_price));

        if ($prices->isEmpty()) {
            return null;
        }

        return 'BDT '.number_format((float) $prices->sum('expected_price'), 2);
    }

    public function getBuyerNameAttribute(): string
    {
        return $this->customer_name ?: $this->user?->name ?: 'Customer';
    }

    public function getBuyerPhoneAttribute(): ?string
    {
        return $this->customer_phone ?: ($this->share_business_card ? $this->user?->phone : null);
    }

    public function getBuyerWhatsappAttribute(): ?string
    {
        return $this->customer_whatsapp ?: $this->buyer_phone;
    }

    public function getBuyerEmailAttribute(): ?string
    {
        return $this->customer_email ?: $this->user?->email;
    }
}
