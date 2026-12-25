<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'shop_order_id', 'product_id', 'variant_id', 'name', 'unit_price', 'qty', 'line_total', 'commission_rate',
    ];

    protected $casts = [
        'unit_price'      => 'decimal:2',
        'line_total'      => 'decimal:2',
        'commission_rate' => 'decimal:2',
    ];

    public function shopOrder()
    {
        return $this->belongsTo(ShopOrder::class);
    }

    // FK chỉ định rõ (model Products số nhiều / ProductVariant)
    // gồm cả sản phẩm đã xóa mềm: đơn cũ vẫn phải tra được sản phẩm/danh mục của nó
    public function product()
    {
        return $this->belongsTo(Products::class, 'product_id')->withTrashed();
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
