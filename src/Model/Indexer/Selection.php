<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Model\Indexer;

/**
 * A choice of a bundle with its price for one customer group and website.
 */
class Selection
{
    /**
     * @param int $optionId
     * @param bool $isRequired whether the option is required
     * @param bool $isMixed whether the pieces of the option are counted
     * @param float $quantity
     * @param float $price price of the quantity
     * @param array $tierPrices prices of one piece by the quantity from which they apply
     *
     * @phpstan-param array<array{quantity: float, price: float}> $tierPrices
     */
    public function __construct(
        public readonly int $optionId,
        public readonly bool $isRequired,
        public readonly bool $isMixed,
        public readonly float $quantity,
        public readonly float $price,
        public readonly array $tierPrices = []
    ) {
    }

    /**
     * Returns the price of one piece if a number of pieces is bought.
     *
     * @param float $quantity
     *
     * @return float
     */
    public function getPiecePrice(float $quantity): float
    {
        $price = $this->quantity > 0 ? $this->price / $this->quantity : $this->price;

        foreach ($this->tierPrices as $tierPrice) {
            if ($tierPrice[ 'quantity' ] <= $quantity) {
                $price = min($price, $tierPrice[ 'price' ]);
            }
        }

        return $price;
    }
}
