<?php

namespace App\Discounts;

use App\Models\Order;

class FixedAmountDiscount implements DiscountStrategy
{
    public function __construct(private float $amount) {}

    public function apply(Order $order): float
    {
        return (float) min($this->amount, $order->subtotal);
    }
}
