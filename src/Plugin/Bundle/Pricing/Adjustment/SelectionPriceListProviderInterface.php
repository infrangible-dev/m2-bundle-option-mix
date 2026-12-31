<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Plugin\Bundle\Pricing\Adjustment;

use Infrangible\BundleOptionMix\Model\Limits;
use Infrangible\BundleOptionMix\Model\PriceList;
use Magento\Bundle\Pricing\Price\BundleSelectionPrice;
use Magento\Catalog\Model\Product;

/**
 * Lets the "From" and the "To" price of a bundle consider the allowed number of pieces.
 */
class SelectionPriceListProviderInterface
{
    /**
     * @param Limits $limits
     * @param PriceList $priceList
     */
    public function __construct(protected Limits $limits, protected PriceList $priceList)
    {
    }

    /**
     * Fills the bundle with the cheapest or the most expensive choice.
     *
     * @param \Magento\Bundle\Pricing\Adjustment\SelectionPriceListProviderInterface $subject
     * @param array $result
     * @param Product $bundleProduct
     * @param bool $searchMin
     * @param bool $useRegularPrice
     *
     * @phpstan-param BundleSelectionPrice[] $result
     *
     * @return array
     * @phpstan-return BundleSelectionPrice[]
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterGetPriceList(
        \Magento\Bundle\Pricing\Adjustment\SelectionPriceListProviderInterface $subject,
        array $result,
        Product $bundleProduct,
        $searchMin,
        $useRegularPrice
    ): array {
        if (! $this->limits->hasLimits($bundleProduct)) {
            return $result;
        }

        return $searchMin ?
            $this->priceList->fillWithCheapest($bundleProduct, $result, (bool)$useRegularPrice) :
            $this->priceList->fillWithMostExpensive($bundleProduct, $result, (bool)$useRegularPrice);
    }
}
