<?php
declare(strict_types=1);

namespace LeanCommerce\DiscountLabel\Plugin;

use LeanCommerce\DiscountLabel\Model\Config;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\TotalSegmentExtensionFactory;
use Magento\Quote\Api\Data\TotalsInterface;
use Magento\Quote\Model\Cart\CartTotalRepository;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\RuleFactory;
use Psr\Log\LoggerInterface;

/**
 * Adds the per-rule discount breakdown and its display settings to the "discount" total segment.
 * Presentation only: monetary values are never modified.
 */
class CartTotalRepositoryPlugin
{
    private const AMOUNT_TOLERANCE = 0.05;

    /**
     * @var CartRepositoryInterface
     */
    private $quoteRepository;

    /**
     * @var RuleFactory
     */
    private $ruleFactory;

    /**
     * @var TotalSegmentExtensionFactory
     */
    private $extensionFactory;

    /**
     * @var Json
     */
    private $json;

    /**
     * @var Config
     */
    private $config;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var Rule[]
     */
    private $ruleCache = [];

    /**
     * @param CartRepositoryInterface $quoteRepository
     * @param RuleFactory $ruleFactory
     * @param TotalSegmentExtensionFactory $extensionFactory
     * @param Json $json
     * @param Config $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        CartRepositoryInterface $quoteRepository,
        RuleFactory $ruleFactory,
        TotalSegmentExtensionFactory $extensionFactory,
        Json $json,
        Config $config,
        LoggerInterface $logger
    ) {
        $this->quoteRepository = $quoteRepository;
        $this->ruleFactory = $ruleFactory;
        $this->extensionFactory = $extensionFactory;
        $this->json = $json;
        $this->config = $config;
        $this->logger = $logger;
    }

    /**
     * @param CartTotalRepository $subject
     * @param TotalsInterface $result
     * @param int|string $cartId
     * @return TotalsInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(CartTotalRepository $subject, TotalsInterface $result, $cartId): TotalsInterface
    {
        $expected = abs((float)$result->getDiscountAmount());
        if ($expected < 0.005) {
            return $result;
        }
        $segment = null;
        foreach ((array)$result->getTotalSegments() as $candidate) {
            if ($candidate && $candidate->getCode() === 'discount') {
                $segment = $candidate;
                break;
            }
        }
        if ($segment === null) {
            return $result;
        }

        try {
            $quote = $this->quoteRepository->getActive($cartId);
            $storeId = $quote->getStoreId();
            $lines = [];
            if ($this->config->isBreakdownEnabled($storeId)) {
                $lines = $this->buildLines($quote, $expected);
            }
            $payload = $this->config->getBreakdownDisplaySettings($storeId);
            $payload['lines'] = $lines;

            $extension = $segment->getExtensionAttributes() ?: $this->extensionFactory->create();
            $extension->setDiscountBreakdown($this->json->serialize($payload));
            $segment->setExtensionAttributes($extension);
        } catch (\Throwable $e) {
            $this->logger->warning('LeanCommerce_DiscountLabel breakdown failed: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * Returns one line per rule, or an empty array when the sum does not match Magento's discount.
     *
     * @param \Magento\Quote\Model\Quote $quote
     * @param float $expected
     * @return array
     */
    private function buildLines($quote, float $expected): array
    {
        $amounts = $this->matchingCandidate($this->collectRuleAmounts($quote), $expected);
        if (!$amounts) {
            return [];
        }

        $storeId = $quote->getStoreId();
        $couponCode = trim((string)$quote->getCouponCode());
        $couponPrefix = $this->config->getCouponPrefix($storeId);
        $couponFallback = $this->config->getCouponFallbackLabel($storeId);
        $lines = [];
        foreach ($amounts as $ruleId => $data) {
            $rule = $this->getRule((int)$ruleId);
            $isCoupon = $couponCode !== ''
                && (int)$rule->getCouponType() !== Rule::COUPON_TYPE_NO_COUPON;
            $storeLabel = trim((string)$rule->getStoreLabel($quote->getStore()));
            if ($storeLabel === '') {
                $storeLabel = $data['label'];
            }
            $name = trim((string)$rule->getName());
            $label = $name !== '' ? $name : ($storeLabel !== '' ? $storeLabel : (string)__('Promoción'));
            if ($isCoupon) {
                // Coupon rules are often named after the code itself; avoid "CODE / Cupón CODE".
                if (strcasecmp($label, $couponCode) === 0) {
                    $label = $storeLabel !== '' && strcasecmp($storeLabel, $couponCode) !== 0
                        ? $storeLabel
                        : ($couponFallback !== '' ? $couponFallback : (string)__('Cupón de descuento'));
                }
                $description = trim($couponPrefix . ' ' . $couponCode);
            } else {
                $description = strcasecmp($storeLabel, $label) === 0 ? '' : $storeLabel;
            }
            $lines[] = [
                'code' => 'rule_' . $ruleId,
                'label' => $label,
                'description' => $description,
                'amount' => -round($data['amount'], 2),
            ];
        }

        $sum = array_sum(array_map(static function (array $line): float {
            return abs($line['amount']);
        }, $lines));
        if (abs($sum - $expected) > self::AMOUNT_TOLERANCE) {
            return [];
        }

        return $lines;
    }

    /**
     * @param int $ruleId
     * @return Rule
     */
    private function getRule(int $ruleId): Rule
    {
        if (!isset($this->ruleCache[$ruleId])) {
            $this->ruleCache[$ruleId] = $this->ruleFactory->create()->load($ruleId);
        }

        return $this->ruleCache[$ruleId];
    }

    /**
     * Item and address discounts are read independently to avoid double counting.
     *
     * @param \Magento\Quote\Model\Quote $quote
     * @return array
     */
    private function collectRuleAmounts($quote): array
    {
        $address = $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();

        return [
            $this->accumulate($quote->getAllItems()),
            $this->accumulate([$address]),
        ];
    }

    /**
     * @param array $sources
     * @return array
     */
    private function accumulate(array $sources): array
    {
        $amounts = [];
        foreach ($sources as $source) {
            $attributes = $source ? $source->getExtensionAttributes() : null;
            if (!$attributes || !method_exists($attributes, 'getDiscounts')) {
                continue;
            }
            foreach ((array)$attributes->getDiscounts() as $discount) {
                $data = $discount ? $discount->getDiscountData() : null;
                $amount = $data ? abs((float)$data->getAmount()) : 0.0;
                $ruleId = $discount ? (int)$discount->getRuleId() : 0;
                if ($ruleId <= 0 || $amount < 0.005) {
                    continue;
                }
                $amounts[$ruleId] = $amounts[$ruleId] ?? ['amount' => 0.0, 'label' => ''];
                $amounts[$ruleId]['amount'] += $amount;
                $label = trim((string)$discount->getRuleLabel());
                if ($label !== '') {
                    $amounts[$ruleId]['label'] = $label;
                }
            }
        }

        return $amounts;
    }

    /**
     * @param array $candidates
     * @param float $expected
     * @return array
     */
    private function matchingCandidate(array $candidates, float $expected): array
    {
        foreach ($candidates as $candidate) {
            if ($candidate
                && abs(array_sum(array_column($candidate, 'amount')) - $expected) <= self::AMOUNT_TOLERANCE
            ) {
                return $candidate;
            }
        }

        return [];
    }
}
