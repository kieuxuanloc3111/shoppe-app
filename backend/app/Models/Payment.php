<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['order_id', 'gateway', 'amount', 'gateway_txn_id', 'status', 'refund_due', 'raw'];

    protected $casts = [
        'amount'     => 'decimal:2',
        'raw'        => 'array',
        'refund_due' => 'boolean', // sàn phải hoàn lại tiền này cho khách (làm tay qua VNPay)
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
