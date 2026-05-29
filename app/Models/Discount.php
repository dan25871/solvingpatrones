<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Discounts\DiscountStrategy;
use App\Discounts\PercentageDiscount;
use App\Discounts\FixedAmountDiscount;
use App\Discounts\BogoDiscount;
use App\Discounts\FirstPurchaseDiscount;
use App\Discounts\FreeDeliveryDiscount;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'type', 'value', 'min_order_amount', 'max_discount_amount',
                           'valid_from', 'valid_to', 'max_uses', 'current_uses', 'vendor_id'];

    protected $casts = ['valid_from' => 'datetime', 'valid_to' => 'datetime'];

    public function vendor() { return $this->belongsTo(Vendor::class); }
    public function orders() { return $this->belongsToMany(Order::class, 'order_discounts'); }

    public function apply(Order $order): float
    {
        if (!$this->isValid($order)) {
            return 0.0;
        }

        return $this->resolveStrategy()->apply($order);
    }

    private function isValid(Order $order): bool
    {
        if (now() < $this->valid_from || now() > $this->valid_to) {
            return false;
        }

        if ($this->max_uses !== null && $this->current_uses >= $this->max_uses) {
            return false;
        }

        if ($this->min_order_amount !== null && $order->subtotal < $this->min_order_amount) {
            return false;
        }

        if ($this->vendor_id !== null && $this->vendor_id !== $order->vendor_id) {
            return false;
        }

        return true;
    }

    private function resolveStrategy(): DiscountStrategy
    {
        return match($this->type) {
            'percentage'     => new PercentageDiscount($this->value, $this->max_discount_amount),
            'fixed_amount'   => new FixedAmountDiscount($this->value),
            'bogo'           => new BogoDiscount(),
            'first_purchase' => new FirstPurchaseDiscount($this->value, $this->max_discount_amount),
            'free_delivery'  => new FreeDeliveryDiscount(),
            default          => throw new \RuntimeException("Unknown discount type: '{$this->type}'"),
        };
    }
}
