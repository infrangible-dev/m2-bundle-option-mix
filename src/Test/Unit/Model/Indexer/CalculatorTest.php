<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Test\Unit\Model\Indexer;

use Infrangible\BundleOptionMix\Model\Indexer\Calculator;
use Infrangible\BundleOptionMix\Model\Indexer\Selection;
use PHPUnit\Framework\TestCase;

/**
 * Tests the prices of bundles with limits in the price index.
 */
class CalculatorTest extends TestCase
{
    /**
     * The missing pieces are added with the cheapest choice and its tier price.
     *
     * @return void
     */
    public function testMinimum(): void
    {
        // 6 x 15 instead of 1 x 25
        $this->assertSame(65.0, (new Calculator())->getMinimumDifference($this->getSelections(), 6));
        // 4 x 25 instead of 1 x 25
        $this->assertSame(75.0, (new Calculator())->getMinimumDifference($this->getSelections(), 4));
    }

    /**
     * Nothing is missing.
     *
     * @return void
     */
    public function testWithoutMissingPieces(): void
    {
        $this->assertSame(0.0, (new Calculator())->getMinimumDifference($this->getSelections(), 0));
        $this->assertSame(0.0, (new Calculator())->getMinimumDifference($this->getSelections(), 1));
        $this->assertSame(0.0, (new Calculator())->getMinimumDifference([new Selection(2, true, false, 1, 5)], 6));
    }

    /**
     * The cheapest choice of all is used if no option is required.
     *
     * @return void
     */
    public function testMinimumWithoutRequiredOption(): void
    {
        $selections = [new Selection(1, false, true, 1, 30), new Selection(2, false, true, 1, 10)];

        $this->assertSame(20.0, (new Calculator())->getMinimumDifference($selections, 3));
    }

    /**
     * The most expensive choice fills the bundle, instead of one piece of every choice.
     *
     * @return void
     */
    public function testMaximum(): void
    {
        // 12 x 45 instead of 25 + 45
        $this->assertSame(470.0, (new Calculator())->getMaximumDifference($this->getSelections(), 12));
        $this->assertSame(0.0, (new Calculator())->getMaximumDifference($this->getSelections(), 0));
    }

    /**
     * Creates an option with two choices, the cheaper one with a tier price, and an option for the package.
     *
     * @return Selection[]
     */
    private function getSelections(): array
    {
        return [
            new Selection(1, true, true, 1, 25, [['quantity' => 5.0, 'price' => 15.0]]),
            new Selection(1, true, true, 1, 45),
            new Selection(2, true, false, 1, 5)
        ];
    }
}
