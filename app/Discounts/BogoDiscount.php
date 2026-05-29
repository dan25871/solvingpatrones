<?php

namespace App\Discounts;

use App\Models\Order;

class BogoDiscount implements DiscountStrategy
{
    public function apply(Order $order): float
    {
        $cheapestPrice = $order->items
            ->map(fn($item) => $item->unit_price)
            ->sort()
            ->values()
            ->first();

        return (float) ($cheapestPrice ?? 0.0);
    }
}
