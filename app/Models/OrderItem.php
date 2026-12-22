<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $guarded = [];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function remainingRefundablePaise(): int
    {
        return max(0, (int) $this->net_paid_line_paise - (int) $this->refunded_line_paise);
    }

    public function remainingReturnableQty(): int
    {
        return max(0, (int) $this->quantity - (int) $this->returned_qty);
    }
}
