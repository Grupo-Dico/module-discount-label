<?php
declare(strict_types=1);

namespace LeanCommerce\DiscountLabel\Setup\Patch\Data;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Setup\CategorySetupFactory;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Creates the product attributes used by the third price when they do not exist:
 *  - al_pagar_precio: third (reference) price.
 *  - al_pagar_label: text shown next to the special price.
 * Existing attributes are never modified, so portals that already have them are not affected.
 */
class AddThirdPriceAttributes implements DataPatchInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    /**
     * @var CategorySetupFactory
     */
    private $categorySetupFactory;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param CategorySetupFactory $categorySetupFactory
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        CategorySetupFactory $categorySetupFactory
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->categorySetupFactory = $categorySetupFactory;
    }

    /**
     * @return $this
     */
    public function apply()
    {
        $this->moduleDataSetup->startSetup();
        $categorySetup = $this->categorySetupFactory->create(['setup' => $this->moduleDataSetup]);

        $common = [
            'required' => false,
            'visible' => true,
            'user_defined' => true,
            'group' => 'Prices',
            'default' => null,
            'used_in_product_listing' => true,
            'visible_on_front' => true,
            'is_html_allowed_on_front' => false,
            'is_configurable' => false,
            'searchable' => false,
            'filterable' => false,
            'comparable' => false,
            'visible_in_advanced_search' => false,
            'used_for_sort_by' => false,
            'is_used_in_grid' => false,
            'is_visible_in_grid' => false,
            'is_filterable_in_grid' => false,
            'unique' => false,
        ];

        $attributes = [
            'al_pagar_precio' => [
                'type' => 'decimal',
                'label' => 'Al pagar precio',
                'input' => 'text',
                'global' => ScopedAttributeInterface::SCOPE_WEBSITE,
                'sort_order' => 10,
                'used_for_promo_rules' => true,
                'frontend_class' => 'validate-number',
            ],
            'al_pagar_label' => [
                'type' => 'varchar',
                'label' => 'Al pagar label',
                'input' => 'text',
                'global' => ScopedAttributeInterface::SCOPE_STORE,
                'sort_order' => 11,
                'used_for_promo_rules' => false,
            ],
        ];

        foreach ($attributes as $code => $definition) {
            if (!$categorySetup->getAttributeId(Product::ENTITY, $code)) {
                $categorySetup->addAttribute(Product::ENTITY, $code, array_merge($common, $definition));
            }
        }

        $this->moduleDataSetup->endSetup();

        return $this;
    }

    /**
     * @return string[]
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @return string[]
     */
    public function getAliases()
    {
        return [];
    }
}
