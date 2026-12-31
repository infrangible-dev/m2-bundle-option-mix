<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\BundleOptionMix\Model\Limits;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks the allowed number of pieces.
 */
class LimitsTest extends TestCase
{
    /**
     * Checks the error for a number of pieces.
     *
     * @param string|null $minimum
     * @param string|null $maximum
     * @param float $pieces
     * @param string|null $expected
     *
     * @dataProvider getPieces
     * @return void
     */
    #[DataProvider('getPieces')]
    public function testGetError(?string $minimum, ?string $maximum, float $pieces, ?string $expected): void
    {
        $product = $this->createStub(Product::class);

        $product->method('getData')->willReturnMap(
            [[Limits::MINIMUM, null, $minimum], [Limits::MAXIMUM, null, $maximum]]
        );

        $this->assertSame($expected, (new Limits(new Variables()))->getError($product, $pieces)?->getText());
    }

    /**
     * Returns the limits, the number of pieces and the expected error.
     *
     * @return array<string, array{string|null, string|null, float, string|null}>
     */
    public static function getPieces(): array
    {
        return [
            'exact number'         => ['12', '12', 12.0, null],
            'not the exact number' => ['12', '12', 11.0, 'Please select exactly %1 pieces.'],
            'too few'              => ['5', '10', 4.0, 'Please select at least %1 pieces.'],
            'too many'             => ['5', '10', 11.0, 'Please select at most %1 pieces.'],
            'only a minimum'       => ['5', null, 100.0, null],
            'only a maximum'       => [null, '10', 0.0, null]
        ];
    }
}
