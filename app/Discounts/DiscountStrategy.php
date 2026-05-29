<?php

namespace App\Discounts;

use App\Models\Order;

interface DiscountStrategy
{
    public function apply(Order $order): float;
}
