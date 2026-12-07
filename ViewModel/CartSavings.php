<?php
declare(strict_types=1);

namespace LeanCommerce\DiscountLabel\ViewModel;

use LeanCommerce\DiscountLabel\Model\Config;
use LeanCommerce\DiscountLabel\Model\SavingsCalculator;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Data for the savings box shown in the cart.
 */
class CartSavings implements ArgumentInterface
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var SavingsCalculator
     */
    private $calculator;

    /**
     * @var CheckoutSession
     */
    private $checkoutSession;

    /**
     * @var PriceCurrencyInterface
     */
    private $priceCurrency;

    /**
     * @param Config $config
     * @param SavingsCalculator $calculator
     * @param CheckoutSession $checkoutSession
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(
        Config $config,
        SavingsCalculator $calculator,
        CheckoutSession $checkoutSession,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->config = $config;
        $this->calculator = $calculator;
        $this->checkoutSession = $checkoutSession;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * Text and colors of the box, or an empty array when it must not be shown.
     *
     * @return array
     */
    public function getBox(): array
    {
        if (!$this->config->isCartLabelEnabled()) {
            return [];
        }
        $savings = $this->calculator->calculate($this->checkoutSession->getQuote()->getAllVisibleItems());
        if ($savings <= 0) {
            return [];
        }

        return [
            'text' => $this->config->getCartLabelText(),
            'amount' => $this->priceCurrency->convertAndFormat($savings),
            'color' => $this->config->getCartLabelColor(),
            'background' => $this->config->getCartLabelBackground(),
        ];
    }
}
