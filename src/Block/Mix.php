<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Block;

use FeWeDev\Base\Json;
use Infrangible\BundleOptionMix\Model\Limits;
use Infrangible\Core\Helper\Registry;
use Magento\Catalog\Model\Product;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Passes the allowed number of pieces to the script of the product page.
 */
class Mix extends Template
{
    /**
     * @param Context $context
     * @param Registry $registryHelper
     * @param Limits $limits
     * @param Json $json
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected Registry $registryHelper,
        protected Limits $limits,
        protected Json $json,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the configuration of the script as JSON, or an empty string if the product has no limits.
     *
     * @return string
     */
    public function getConfig(): string
    {
        $product = $this->registryHelper->registry('current_product');

        if (! $product instanceof Product || ! $this->limits->hasLimits($product)) {
            return '';
        }

        return (string)$this->json->encode(
            [
                'minimum'    => $this->limits->getMinimum($product),
                'maximum'    => $this->limits->getMaximum($product),
                'quantities' => $this->getQuantities($product)
            ]
        );
    }

    /**
     * Returns the quantities of a bundle in the cart that is edited.
     *
     * @param Product $product
     *
     * @return array
     * @phpstan-return array<int|string, mixed> quantity by option ID and selection ID
     */
    private function getQuantities(Product $product): array
    {
        $quantities = $product->getPreconfiguredValues()->getData('bundle_option_qty');

        return is_array($quantities) ? $quantities : [];
    }
}
