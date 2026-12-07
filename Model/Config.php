<?php
declare(strict_types=1);

namespace LeanCommerce\DiscountLabel\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the Stores > Configuration > LeanCommerce > Discount Label settings.
 */
class Config
{
    public const SECTION = 'custom_discount_label';

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @param int|string|null $storeId
     * @return bool
     */
    public function isCartLabelEnabled($storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::SECTION . '/general/show_discount_label',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param int|string|null $storeId
     * @return string
     */
    public function getCartLabelText($storeId = null): string
    {
        return trim((string)$this->get('general/custom_label', $storeId));
    }

    /**
     * @param int|string|null $storeId
     * @return string
     */
    public function getCartLabelColor($storeId = null): string
    {
        return $this->color('general/custom_label_text_and_border_color', $storeId);
    }

    /**
     * @param int|string|null $storeId
     * @return string
     */
    public function getCartLabelBackground($storeId = null): string
    {
        return $this->color('general/custom_label_background_color', $storeId);
    }

    /**
     * @param int|string|null $storeId
     * @return bool
     */
    public function isBreakdownEnabled($storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::SECTION . '/promo_breakdown/enabled',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Prefix of the coupon description ("Cupón" -> "Cupón CODE").
     *
     * @param int|string|null $storeId
     * @return string
     */
    public function getCouponPrefix($storeId = null): string
    {
        return trim((string)$this->get('promo_breakdown/coupon_prefix', $storeId));
    }

    /**
     * @param int|string|null $storeId
     * @return string
     */
    public function getCouponFallbackLabel($storeId = null): string
    {
        return trim((string)$this->get('promo_breakdown/coupon_fallback_label', $storeId));
    }

    /**
     * Display settings sent to the cart and checkout totals components.
     *
     * @param int|string|null $storeId
     * @return array
     */
    public function getBreakdownDisplaySettings($storeId = null): array
    {
        $text = function (string $field) use ($storeId): string {
            return trim((string)$this->get('promo_breakdown/' . $field, $storeId));
        };
        $color = function (string $field) use ($storeId): string {
            return $this->color('promo_breakdown/' . $field, $storeId);
        };

        return [
            'title' => $text('title'),
            'total_label' => $text('total_label'),
            'single_row_label' => $text('single_row_label'),
            'colors' => [
                'title' => $color('title_color'),
                'rule_name' => $color('rule_name_color'),
                'description' => $color('description_color'),
                'rule_amount' => $color('rule_amount_color'),
                'total_label' => $color('total_label_color'),
                'total_amount' => $color('total_amount_color'),
                'divider' => $color('divider_color'),
                'background' => $color('background_color'),
            ],
        ];
    }

    /**
     * @param string $path
     * @param int|string|null $storeId
     * @return mixed
     */
    private function get(string $path, $storeId)
    {
        return $this->scopeConfig->getValue(self::SECTION . '/' . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Returns a safe #rgb / #rrggbb value or an empty string.
     *
     * @param string $path
     * @param int|string|null $storeId
     * @return string
     */
    private function color(string $path, $storeId): string
    {
        $value = trim((string)$this->get($path, $storeId));

        return preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value) ? $value : '';
    }
}
