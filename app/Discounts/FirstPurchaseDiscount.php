<?php

namespace App\Discounts;

use App\Models\Order;

class FirstPurchaseDiscount implements DiscountStrategy
{
    public function __construct(
        private float $percentage,
        private ?float $maxAmount = null
    ) {}

    public function apply(Order $order): float
    {
        $previousOrders = Order::where('customer_id', $order->customer_id)
            ->whereIn('status', ['delivered', 'paid', 'accepted', 'preparing', 'ready', 'picked_up'])
            ->where('id', '!=', $order->id)
            ->count();

        if ($previousOrders > 0) {
            return 0.0;
        }

        $discount = $order->subtotal * ($this->percentage / 100);

        return $this->maxAmount
            ? (float) min($discount, $this->maxAmount)
            : (float) $discount;
    }
}
