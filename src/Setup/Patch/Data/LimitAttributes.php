<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Setup\Patch\Data;

use Infrangible\BundleOptionMix\Model\Limits;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Setup\CategorySetupFactory;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Validator\ValidateException;

/**
 * Adds the attributes for the allowed number of pieces in the group "Mix and Match" of every attribute set.
 */
class LimitAttributes implements DataPatchInterface
{
    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param CategorySetupFactory $categorySetupFactory
     */
    public function __construct(
        protected ModuleDataSetupInterface $moduleDataSetup,
        protected CategorySetupFactory $categorySetupFactory
    ) {
    }

    /**
     * Adds the attributes that do not exist yet.
     *
     * @return $this
     * @throws LocalizedException
     * @throws ValidateException
     */
    public function apply(): static
    {
        $categorySetup = $this->categorySetupFactory->create(['setup' => $this->moduleDataSetup]);

        $attributes = [Limits::MINIMUM => ['Minimum Pieces', 10], Limits::MAXIMUM => ['Maximum Pieces', 20]];

        foreach ($attributes as $code => [$label, $sortOrder]) {
            if ($categorySetup->getAttributeId(Product::ENTITY, $code)) {
                continue;
            }

            $categorySetup->addAttribute(
                Product::ENTITY,
                $code,
                [
                    'label'                   => $label,
                    'type'                    => 'int',
                    'input'                   => 'text',
                    'frontend_class'          => 'validate-digits',
                    'global'                  => ScopedAttributeInterface::SCOPE_GLOBAL,
                    'group'                   => 'Mix and Match',
                    'sort_order'              => $sortOrder,
                    'visible'                 => true,
                    'required'                => false,
                    'user_defined'            => false,
                    'searchable'              => false,
                    'filterable'              => false,
                    'comparable'              => false,
                    'visible_on_front'        => false,
                    'used_in_product_listing' => true,
                    'used_for_sort_by'        => false,
                    'used_for_promo_rules'    => false,
                    'is_used_in_grid'         => false,
                    'apply_to'                => Type::TYPE_BUNDLE
                ]
            );
        }

        return $this;
    }

    /**
     * Returns the patches that have to run first: none.
     *
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * Returns other names of the patch: none.
     *
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
    }
}
