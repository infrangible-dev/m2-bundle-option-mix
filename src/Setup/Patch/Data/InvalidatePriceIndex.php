<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Setup\Patch\Data;

use Magento\Catalog\Model\Indexer\Product\Price\Processor;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Updates the price index of existing bundles, whose prices did not contain the limits before version 1.1.
 */
class InvalidatePriceIndex implements DataPatchInterface
{
    /**
     * @param Processor $priceIndexer
     */
    public function __construct(protected Processor $priceIndexer)
    {
    }

    /**
     * Marks the index as invalid, so that the cron job builds it again.
     *
     * @return $this
     */
    public function apply(): static
    {
        $this->priceIndexer->markIndexerAsInvalid();

        return $this;
    }

    /**
     * Returns the patches that have to be applied first.
     *
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [LimitAttributes::class];
    }

    /**
     * Returns former names of this patch.
     *
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
    }
}
