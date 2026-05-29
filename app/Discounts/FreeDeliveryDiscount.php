<?php

namespace App\Discounts;

use App\Models\Order;

class FreeDeliveryDiscount implements DiscountStrategy
{
    public function apply(Order $order): float
    {
        return (float) $order->delivery_fee;
    }
}
