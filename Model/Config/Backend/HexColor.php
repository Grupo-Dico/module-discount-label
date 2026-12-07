<?php
declare(strict_types=1);

namespace LeanCommerce\DiscountLabel\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

/**
 * Accepts an empty value or a #rgb / #rrggbb color.
 */
class HexColor extends Value
{
    /**
     * @return $this
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $value = trim((string)$this->getValue());
        if ($value !== '' && !preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value)) {
            throw new LocalizedException(
                __('"%1" is not a valid color. Use the #rrggbb format.', $value)
            );
        }
        $this->setValue($value);

        return parent::beforeSave();
    }
}
