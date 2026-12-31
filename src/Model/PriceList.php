<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Model;

use FeWeDev\Base\Variables;
use Magento\Bundle\Model\Product\Type;
use Magento\Bundle\Pricing\Price\BundleSelectionFactory;
use Magento\Bundle\Pricing\Price\BundleSelectionPrice;
use Magento\Catalog\Model\Product;

/**
 * Changes the quantities of the choices from which Magento calculates the "From" and the "To" price.
 */
class PriceList
{
    /**
     * @param Limits $limits
     * @param BundleSelectionFactory $selectionFactory
     * @param Variables $variables
     */
    public function __construct(
        protected Limits $limits,
        protected BundleSelectionFactory $selectionFactory,
        protected Variables $variables
    ) {
    }

    /**
     * Adds the pieces that are missing for the minimum to the cheapest choice.
     *
     * @param Product $bundleProduct
     * @param array $prices
     * @param bool $useRegularPrice
     *
     * @phpstan-param BundleSelectionPrice[] $prices
     *
     * @return array
     * @phpstan-return BundleSelectionPrice[]
     */
    public function fillWithCheapest(Product $bundleProduct, array $prices, bool $useRegularPrice): array
    {
        $mixedPrices = $this->getMixedPrices($bundleProduct, $prices);
        $missingPieces = $this->limits->getMinimum($bundleProduct);
        $cheapestKey = null;

        foreach ($mixedPrices as $key => $price) {
            $missingPieces -= $price->getQuantity();

            if ($cheapestKey === null || $this->getValue($price) < $this->getValue($mixedPrices[ $cheapestKey ])) {
                $cheapestKey = $key;
            }
        }

        if ($cheapestKey !== null && $missingPieces > 0) {
            $prices[ $cheapestKey ] = $this->createPrice(
                $bundleProduct,
                $prices[ $cheapestKey ],
                $prices[ $cheapestKey ]->getQuantity() + $missingPieces,
                $useRegularPrice
            );
        }

        return $prices;
    }

    /**
     * Fills the bundle up to the maximum with the most expensive choice. Magento would add up all choices.
     *
     * @param Product $bundleProduct
     * @param array $prices
     * @param bool $useRegularPrice
     *
     * @phpstan-param BundleSelectionPrice[] $prices
     *
     * @return array
     * @phpstan-return BundleSelectionPrice[]
     */
    public function fillWithMostExpensive(Product $bundleProduct, array $prices, bool $useRegularPrice): array
    {
        $maximum = $this->limits->getMaximum($bundleProduct);
        $mixedPrices = $this->getMixedPrices($bundleProduct, $prices);
        $mostExpensive = null;

        foreach ($mixedPrices as $price) {
            if ($mostExpensive === null || $this->getValue($price) > $this->getValue($mostExpensive)) {
                $mostExpensive = $price;
            }
        }

        if ($mostExpensive === null || $maximum === 0) {
            return $prices;
        }

        $prices = array_diff_key($prices, $mixedPrices);
        $prices[] = $this->createPrice($bundleProduct, $mostExpensive, $maximum, $useRegularPrice);

        return array_values($prices);
    }

    /**
     * Returns the prices of the choices in checkbox options.
     *
     * @param Product $bundleProduct
     * @param array $prices
     *
     * @phpstan-param BundleSelectionPrice[] $prices
     *
     * @return array
     * @phpstan-return BundleSelectionPrice[]
     */
    private function getMixedPrices(Product $bundleProduct, array $prices): array
    {
        $typeInstance = $bundleProduct->getTypeInstance();

        if (! $typeInstance instanceof Type) {
            return [];
        }

        $optionIds = [];

        foreach ($typeInstance->getOptionsCollection($bundleProduct)->getItems() as $option) {
            if ($option->getData('type') === Limits::OPTION_TYPE) {
                $optionIds[] = $this->variables->stringValueOrDefault($option->getData('option_id'));
            }
        }

        return array_filter(
            $prices,
            fn (BundleSelectionPrice $price): bool => in_array(
                $this->variables->stringValueOrDefault($this->getSelection($price)?->getData('option_id')),
                $optionIds,
                true
            )
        );
    }

    /**
     * Returns the price of a choice with another quantity, so that tier prices apply.
     *
     * @param Product $bundleProduct
     * @param BundleSelectionPrice $price
     * @param float $quantity
     * @param bool $useRegularPrice
     *
     * @return BundleSelectionPrice
     */
    private function createPrice(
        Product $bundleProduct,
        BundleSelectionPrice $price,
        float $quantity,
        bool $useRegularPrice
    ): BundleSelectionPrice {
        $selection = $this->getSelection($price);

        return $selection === null ? $price : $this->selectionFactory->create(
            $bundleProduct,
            $selection,
            $quantity,
            ['useRegularPrice' => $useRegularPrice]
        );
    }

    /**
     * Returns the product of a choice.
     *
     * @param BundleSelectionPrice $price
     *
     * @return Product|null
     */
    private function getSelection(BundleSelectionPrice $price): ?Product
    {
        $selection = $price->getProduct();

        return $selection instanceof Product ? $selection : null;
    }

    /**
     * Returns the price of one piece.
     *
     * @param BundleSelectionPrice $price
     *
     * @return float
     */
    private function getValue(BundleSelectionPrice $price): float
    {
        // Magento can keep the value as text
        return $price->getAmount()->getValue() + 0.0;
    }
}
