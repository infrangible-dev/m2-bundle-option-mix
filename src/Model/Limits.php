<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Model;

use FeWeDev\Base\Variables;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type;
use Magento\Framework\Phrase;

/**
 * The allowed number of pieces in a bundle.
 */
class Limits
{
    public const MINIMUM = 'bundle_mix_minimum';

    public const MAXIMUM = 'bundle_mix_maximum';

    /** The type of the options whose pieces are counted. */
    public const OPTION_TYPE = 'checkbox';

    /**
     * @param Variables $variables
     */
    public function __construct(protected Variables $variables)
    {
    }

    /**
     * Tells whether a product is a bundle with a minimum or a maximum.
     *
     * @param Product $product
     *
     * @return bool
     */
    public function hasLimits(Product $product): bool
    {
        return $product->getTypeId() === Type::TYPE_BUNDLE &&
            ($this->getMinimum($product) > 0 || $this->getMaximum($product) > 0);
    }

    /**
     * Returns the smallest number of pieces, or 0 without a limit.
     *
     * @param Product $product
     *
     * @return int
     */
    public function getMinimum(Product $product): int
    {
        return $this->getLimit($product, self::MINIMUM);
    }

    /**
     * Returns the largest number of pieces, or 0 without a limit.
     *
     * @param Product $product
     *
     * @return int
     */
    public function getMaximum(Product $product): int
    {
        return $this->getLimit($product, self::MAXIMUM);
    }

    /**
     * Returns the error for a number of pieces, or null if it is allowed.
     *
     * @param Product $product
     * @param float $pieces
     *
     * @return Phrase|null
     */
    public function getError(Product $product, float $pieces): ?Phrase
    {
        $minimum = $this->getMinimum($product);
        $maximum = $this->getMaximum($product);

        if ($pieces >= $minimum && ($maximum === 0 || $pieces <= $maximum)) {
            return null;
        }

        if ($minimum === $maximum) {
            return __('Please select exactly %1 pieces.', $minimum);
        }

        return $pieces < $minimum ? __('Please select at least %1 pieces.', $minimum) :
            __('Please select at most %1 pieces.', $maximum);
    }

    /**
     * Returns a limit of a product.
     *
     * @param Product $product
     * @param string $attributeCode
     *
     * @return int
     */
    private function getLimit(Product $product, string $attributeCode): int
    {
        return max(0, (int)$this->variables->stringValueOrDefault($product->getData($attributeCode)));
    }
}
