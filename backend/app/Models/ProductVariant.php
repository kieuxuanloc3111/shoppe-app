<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'sku', 'price', 'stock', 'option_values'];

    protected $casts = [
        'option_values' => 'array',
        'price'         => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Products::class, 'product_id');
    }

    // Còn bán được không: sản phẩm chưa xóa (quan hệ product() tự bỏ bản xóa mềm → null),
    // đang hiện, và gian hàng đang hoạt động. Dùng chung cho thêm giỏ + đặt hàng.
    public function isPurchasable(): bool
    {
        $product = $this->product;

        return $product !== null
            && $product->is_active
            && $product->shop?->status === 'active';
    }
}
