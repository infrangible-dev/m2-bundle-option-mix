<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Model\Indexer;

/**
 * Calculates how the limits change the lowest and the highest price of a bundle in the price index, in the same way as
 * the "From" and the "To" price of the product page.
 */
class Calculator
{
    /**
     * Returns what has to be added to the lowest price, which Magento calculates with one choice per required option.
     *
     * @param Selection[] $selections
     * @param int $minimum
     *
     * @return float
     */
    public function getMinimumDifference(array $selections, int $minimum): float
    {
        $missingPieces = (float)$minimum;
        $cheapest = null;

        foreach ($this->getCheapestSelections($selections) as $selection) {
            if (! $selection->isMixed) {
                continue;
            }

            $missingPieces -= $selection->quantity;

            if ($cheapest === null || $selection->getPiecePrice(1) < $cheapest->getPiecePrice(1)) {
                $cheapest = $selection;
            }
        }

        if ($cheapest === null || $missingPieces <= 0) {
            return 0.0;
        }

        $quantity = $cheapest->quantity + $missingPieces;

        return $quantity * $cheapest->getPiecePrice($quantity) - $cheapest->price;
    }

    /**
     * Returns what has to be added to the highest price, for which Magento adds up all choices.
     *
     * @param Selection[] $selections
     * @param int $maximum
     *
     * @return float
     */
    public function getMaximumDifference(array $selections, int $maximum): float
    {
        $sum = 0.0;
        $mostExpensive = null;

        foreach ($selections as $selection) {
            if (! $selection->isMixed) {
                continue;
            }

            $sum += $selection->price;

            if ($mostExpensive === null || $selection->getPiecePrice(1) > $mostExpensive->getPiecePrice(1)) {
                $mostExpensive = $selection;
            }
        }

        return $maximum === 0 || $mostExpensive === null ? 0.0 :
            $maximum * $mostExpensive->getPiecePrice($maximum) - $sum;
    }

    /**
     * Returns the cheapest choice of every required option, or the cheapest of all if no option is required.
     *
     * @param Selection[] $selections
     *
     * @return Selection[]
     */
    private function getCheapestSelections(array $selections): array
    {
        $required = array_filter($selections, static fn (Selection $selection): bool => $selection->isRequired);
        $cheapest = [];

        foreach ($required === [] ? $selections : $required as $selection) {
            $key = $required === [] ? 0 : $selection->optionId;

            if (! array_key_exists($key, $cheapest) || $selection->price < $cheapest[ $key ]->price) {
                $cheapest[ $key ] = $selection;
            }
        }

        return $cheapest;
    }
}
