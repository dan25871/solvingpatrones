<?php

namespace App\Discounts;

use App\Models\Order;

class PercentageDiscount implements DiscountStrategy
{
    public function __construct(
        private float $percentage,
        private ?float $maxAmount = null
    ) {}

    public function apply(Order $order): float
    {
        $discount = $order->subtotal * ($this->percentage / 100);

        return $this->maxAmount
            ? (float) min($discount, $this->maxAmount)
            : (float) $discount;
    }
}
