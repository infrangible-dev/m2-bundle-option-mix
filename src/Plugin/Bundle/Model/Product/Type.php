<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Plugin\Bundle\Model\Product;

use FeWeDev\Base\Variables;
use Infrangible\BundleOptionMix\Model\Limits;
use Magento\Bundle\Model\Option;
use Magento\Bundle\Model\ResourceModel\Selection\Collection;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type\AbstractType;
use Magento\Framework\DataObject;
use Magento\Framework\Phrase;

/**
 * Accepts the quantities of the choices and checks the number of pieces.
 */
class Type
{
    /**
     * @param Limits $limits
     * @param Variables $variables
     */
    public function __construct(protected Limits $limits, protected Variables $variables)
    {
    }

    /**
     * Allows a quantity for each choice. Magento has no setting for it in the admin for checkboxes.
     *
     * @param \Magento\Bundle\Model\Product\Type $subject
     * @param Collection $result
     * @param mixed $selectionIds
     * @param Product $product
     *
     * @return Collection
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterGetSelectionsByIds(
        \Magento\Bundle\Model\Product\Type $subject,
        Collection $result,
        mixed $selectionIds,
        Product $product
    ): Collection {
        if ($this->limits->hasLimits($product)) {
            foreach ($result->getItems() as $selection) {
                $selection->setData('selection_can_change_qty', 1);
            }
        }

        return $result;
    }

    /**
     * Rejects a bundle with a number of pieces that is not allowed.
     *
     * @param \Magento\Bundle\Model\Product\Type $subject
     * @param mixed $result products of the bundle, or an error
     * @param DataObject $buyRequest
     * @param Product $product
     * @param string|null $processMode
     *
     * @return mixed
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterPrepareForCartAdvanced(
        \Magento\Bundle\Model\Product\Type $subject,
        mixed $result,
        DataObject $buyRequest,
        Product $product,
        ?string $processMode = null
    ): mixed {
        $isFull = $processMode === null || $processMode === AbstractType::PROCESS_MODE_FULL;

        if (! $isFull || ! is_array($result) || ! $this->limits->hasLimits($product)) {
            return $result;
        }

        $error = $this->limits->getError($product, $this->getPieces($product, $result));

        return $error instanceof Phrase ? $error->render() : $result;
    }

    /**
     * Returns the number of pieces in the checkbox options of a prepared bundle.
     *
     * @param Product $product
     * @param array $candidates
     *
     * @phpstan-param array<int|string, mixed> $candidates
     *
     * @return float
     */
    private function getPieces(Product $product, array $candidates): float
    {
        $pieces = 0.0;

        foreach ($candidates as $candidate) {
            $option = $candidate instanceof Product ? $candidate->getData('option') : null;

            if (! $candidate instanceof Product || ! $option instanceof Option ||
                $option->getData('type') !== Limits::OPTION_TYPE) {
                continue;
            }

            $selectionId = $this->variables->stringValueOrDefault($candidate->getData('selection_id'));
            $quantity = $product->getCustomOption('selection_qty_' . $selectionId)?->getValue();

            $pieces += (float)$this->variables->stringValueOrDefault($quantity);
        }

        return $pieces;
    }
}
