<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Model\Indexer;

use Exception;
use Infrangible\BundleOptionMix\Model\Limits;
use Infrangible\BundleOptionMix\Model\ResourceModel\BundlePrices;
use Infrangible\Core\Helper\Product;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\ResourceModel\Product\Indexer\Price\IndexTableStructure;
use Magento\Catalog\Model\ResourceModel\Product\Indexer\Price\PriceModifierInterface;

/**
 * Applies the limits of bundles to the price index, which is used for sorting and filtering product lists.
 */
class PriceModifier implements PriceModifierInterface
{
    /**
     * @param Product $productHelper
     * @param Limits $limits
     * @param BundlePrices $bundlePrices
     * @param Calculator $calculator
     */
    public function __construct(
        protected Product $productHelper,
        protected Limits $limits,
        protected BundlePrices $bundlePrices,
        protected Calculator $calculator
    ) {
    }

    /**
     * Changes the lowest and the highest prices of bundles with limits.
     *
     * @param IndexTableStructure $priceTable
     * @param array $entityIds
     *
     * @phpstan-param array<int|string> $entityIds
     *
     * @return void
     * @throws Exception
     */
    public function modifyPrice(IndexTableStructure $priceTable, array $entityIds = []): void
    {
        $limits = $entityIds === [] ? [] : $this->getLimits($entityIds);

        if ($limits === []) {
            return;
        }

        foreach ($this->bundlePrices->getSelections(array_keys($limits)) as $bundle) {
            [$minimum, $maximum] = $limits[ $bundle[ 'product_id' ] ];

            $this->bundlePrices->addToPrices(
                $priceTable,
                $bundle[ 'product_id' ],
                $bundle[ 'customer_group_id' ],
                $bundle[ 'website_id' ],
                $this->calculator->getMinimumDifference($bundle[ 'selections' ], $minimum),
                $this->calculator->getMaximumDifference($bundle[ 'selections' ], $maximum)
            );
        }
    }

    /**
     * Returns the limits of the bundles that have some.
     *
     * @param array $productIds
     *
     * @phpstan-param array<int|string> $productIds
     *
     * @return array
     * @phpstan-return array<int, array{int, int}>
     */
    private function getLimits(array $productIds): array
    {
        $collection = $this->productHelper->getProductCollection();

        $collection->addIdFilter($productIds);
        $collection->addFieldToFilter('type_id', Type::TYPE_BUNDLE);
        $collection->addAttributeToSelect([Limits::MINIMUM, Limits::MAXIMUM]);

        $limits = [];

        /** @var \Magento\Catalog\Model\Product $product */
        foreach ($collection->getItems() as $product) {
            if ($this->limits->hasLimits($product)) {
                $limits[ (int)$product->getId() ] =
                    [$this->limits->getMinimum($product), $this->limits->getMaximum($product)];
            }
        }

        return $limits;
    }
}
