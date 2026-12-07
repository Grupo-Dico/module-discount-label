<?php
declare(strict_types=1);

namespace LeanCommerce\DiscountLabel\Plugin;

use Magento\Framework\Event\Observer;

/**
 * Keeps the label of every cart rule intact. Only runs on portals that ship GDMexico_LabelCoupon,
 * whose observer replaces all rule descriptions with the coupon code.
 */
class PreventCouponDescriptionOverwrite
{
    /**
     * The original observer only changes descriptions, never amounts, so it is skipped.
     *
     * @param object $subject
     * @param callable $proceed
     * @param Observer $observer
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function aroundExecute($subject, callable $proceed, Observer $observer): void
    {
        // Intentionally empty.
    }
}
