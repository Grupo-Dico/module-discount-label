<?php
declare(strict_types=1);

namespace LeanCommerce\DiscountLabel\Model;

use Magento\Quote\Model\Quote\Item;

/**
 * Savings of the cart label: sum of qty x (price - special_price) per product.
 * Cart price rules and coupons are not part of this amount.
 */
class SavingsCalculator
{
    /**
     * @param Item[] $items
     * @return float
     */
    public function calculate(array $items): float
    {
        $savings = 0.0;
        foreach ($items as $item) {
            $product = $item->getProduct();
            if (!$product) {
                continue;
            }
            $price = (float)$product->getData('price');
            $special = $product->getData('special_price');
            if ($special === null || $special === '' || (float)$special <= 0.0 || (float)$special >= $price) {
                continue;
            }
            $savings += (float)$item->getQty() * ($price - (float)$special);
        }

        return round($savings, 2);
    }
}
