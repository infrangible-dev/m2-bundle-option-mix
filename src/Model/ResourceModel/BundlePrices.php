<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\BundleOptionMix\Model\ResourceModel;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\BundleOptionMix\Model\Indexer\Selection;
use Infrangible\BundleOptionMix\Model\Limits;
use Magento\Bundle\Model\Product\Price;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\ResourceModel\Product\Indexer\Price\IndexTableStructure;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\EntityManager\MetadataPool;
use Zend_Db_Expr;

/**
 * Reads the prices of the choices that Magento calculates while it updates the price index, and changes the prices of
 * bundles in the index.
 *
 * @phpstan-type BundleData array{
 *     product_id: int,
 *     customer_group_id: int,
 *     website_id: int,
 *     selections: Selection[]
 * }
 */
class BundlePrices
{
    private const CONNECTION_NAME = 'indexer';

    /** Temporary tables of Magento\Bundle\Model\ResourceModel\Indexer\Price, filled before the prices are modified. */
    private const SELECTION_TABLE = 'catalog_product_index_price_bundle_sel_temp';

    private const BUNDLE_TABLE = 'catalog_product_index_price_bundle_temp';

    /**
     * @param ResourceConnection $resourceConnection
     * @param MetadataPool $metadataPool
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected MetadataPool $metadataPool,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the choices of bundles, per bundle, customer group and website.
     *
     * @param int[] $productIds
     *
     * @return array
     * @phpstan-return array<string, BundleData>
     * @throws Exception
     */
    public function getSelections(array $productIds): array
    {
        $select = $this->getConnection()->select();

        $select->from(['price' => $this->getTable(self::SELECTION_TABLE)]);
        $select->join(
            ['selection' => $this->getTable('catalog_product_bundle_selection')],
            'selection.selection_id = price.selection_id',
            ['product_id', 'selection_qty']
        );
        $select->join(
            ['option' => $this->getTable('catalog_product_bundle_option')],
            'option.option_id = price.option_id',
            ['type']
        );
        $select->join(
            ['bundle' => $this->getTable(self::BUNDLE_TABLE)],
            'bundle.entity_id = price.entity_id AND bundle.customer_group_id = price.customer_group_id' .
            ' AND bundle.website_id = price.website_id',
            ['price_type', 'special_price', 'tier_percent']
        );
        $select->where('price.entity_id IN (?)', $productIds);

        $rows = $this->getConnection()->fetchAll($select);
        $tierPrices = $this->getTierPrices(array_column($rows, 'product_id'));
        $bundles = [];

        foreach ($rows as $row) {
            $productId = (int)$row[ 'entity_id' ];
            $customerGroupId = (int)$row[ 'customer_group_id' ];
            $websiteId = (int)$row[ 'website_id' ];
            $key = sprintf('%d-%d-%d', $productId, $customerGroupId, $websiteId);

            $bundles[ $key ] ??= [
                'product_id'        => $productId,
                'customer_group_id' => $customerGroupId,
                'website_id'        => $websiteId,
                'selections'        => []
            ];

            $bundles[ $key ][ 'selections' ][] = new Selection(
                (int)$row[ 'option_id' ],
                (bool)$row[ 'is_required' ],
                $row[ 'type' ] === Limits::OPTION_TYPE,
                (float)$row[ 'selection_qty' ],
                (float)$row[ 'price' ],
                $this->getPiecePrices(
                    $row,
                    $tierPrices[ (int)$row[ 'product_id' ] ] ?? [],
                    $customerGroupId,
                    $websiteId
                )
            );
        }

        return $bundles;
    }

    /**
     * Adds amounts to the prices of a bundle in the index.
     *
     * @param IndexTableStructure $priceTable
     * @param int $productId
     * @param int $customerGroupId
     * @param int $websiteId
     * @param float $minimumDifference
     * @param float $maximumDifference
     *
     * @return void
     */
    public function addToPrices(
        IndexTableStructure $priceTable,
        int $productId,
        int $customerGroupId,
        int $websiteId,
        float $minimumDifference,
        float $maximumDifference
    ): void {
        $values = [
            $priceTable->getMinPriceField()  => $minimumDifference,
            // empty for bundles without tier prices, and stays empty
            $priceTable->getTierPriceField() => $minimumDifference,
            $priceTable->getMaxPriceField()  => $maximumDifference
        ];

        $connection = $this->getConnection();

        foreach ($values as $field => $difference) {
            $values[ $field ] = new Zend_Db_Expr(sprintf('%s + %F', $connection->quoteIdentifier($field), $difference));
        }

        $connection->update(
            $priceTable->getTableName(),
            $values,
            [
                $priceTable->getEntityField() . ' = ?'        => $productId,
                $priceTable->getCustomerGroupField() . ' = ?' => $customerGroupId,
                $priceTable->getWebsiteField() . ' = ?'       => $websiteId
            ]
        );
    }

    /**
     * Returns the tier prices of a choice for a customer group and a website, with the discount of the bundle.
     *
     * @param array $row
     * @param array $tierPrices
     * @param int $customerGroupId
     * @param int $websiteId
     *
     * @phpstan-param array<string, mixed> $row
     * @phpstan-param array<array<string, mixed>> $tierPrices
     *
     * @return array
     * @phpstan-return array<array{quantity: float, price: float}>
     */
    private function getPiecePrices(array $row, array $tierPrices, int $customerGroupId, int $websiteId): array
    {
        // the choices of bundles with a fixed price have their own prices
        if ($this->getFloat($row[ 'price_type' ]) !== (float)Price::PRICE_TYPE_DYNAMIC) {
            return [];
        }

        $specialPrice = $this->getFloat($row[ 'special_price' ]);
        $factor = min(
            $specialPrice > 0 && $specialPrice < 100 ? $specialPrice / 100 : 1.0,
            1 - $this->getFloat($row[ 'tier_percent' ]) / 100
        );

        $prices = [];

        foreach ($tierPrices as $tierPrice) {
            $isForGroup = $this->getFloat($tierPrice[ 'all_groups' ]) > 0 ||
                $this->variables->intValue($tierPrice[ 'customer_group_id' ]) === $customerGroupId;

            $tierWebsiteId = $this->variables->intValue($tierPrice[ 'website_id' ]);

            if ($isForGroup && ($tierWebsiteId === 0 || $tierWebsiteId === $websiteId)) {
                $percentage = $this->getFloat($tierPrice[ 'percentage_value' ]);

                $price = $percentage > 0 ? $this->getFloat($tierPrice[ 'regular_price' ]) * (1 - $percentage / 100) :
                    $this->getFloat($tierPrice[ 'value' ]);

                $prices[] = ['quantity' => $this->getFloat($tierPrice[ 'qty' ]), 'price' => $price * $factor];
            }
        }

        return $prices;
    }

    /**
     * Returns the tier prices of products with their regular price.
     *
     * @param array $productIds
     *
     * @phpstan-param array<int, mixed> $productIds
     *
     * @return array
     * @phpstan-return array<int, array<array<string, mixed>>>
     * @throws Exception
     */
    private function getTierPrices(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $linkField = $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
        $select = $this->getConnection()->select();

        $select->from(['product' => $this->getTable('catalog_product_entity')], ['entity_id']);
        $select->join(
            ['tier' => $this->getTable('catalog_product_entity_tier_price')],
            sprintf('tier.%1$s = product.%1$s', $linkField),
            ['all_groups', 'customer_group_id', 'qty', 'value', 'website_id', 'percentage_value']
        );
        $select->join(
            ['attribute' => $this->getTable('eav_attribute')],
            'attribute.attribute_code = \'price\'',
            []
        );
        $select->joinLeft(
            ['regular' => $this->getTable('catalog_product_entity_decimal')],
            sprintf('regular.%1$s = product.%1$s', $linkField) .
            ' AND regular.attribute_id = attribute.attribute_id AND regular.store_id = 0',
            ['regular_price' => 'value']
        );
        $select->where('product.entity_id IN (?)', array_unique($productIds));

        $tierPrices = [];

        foreach ($this->getConnection()->fetchAll($select) as $row) {
            $tierPrices[ (int)$row[ 'entity_id' ] ][] = $row;
        }

        return $tierPrices;
    }

    /**
     * Returns a number of the database, or 0 if it is empty.
     *
     * @param mixed $value
     *
     * @return float
     */
    private function getFloat(mixed $value): float
    {
        return is_numeric($value) ? (float)$value : 0.0;
    }

    /**
     * Returns the connection of the indexer, which has the temporary tables.
     *
     * @return AdapterInterface
     */
    private function getConnection(): AdapterInterface
    {
        return $this->resourceConnection->getConnection(self::CONNECTION_NAME);
    }

    /**
     * Returns the name of a table with the prefix of the shop.
     *
     * @param string $tableName
     *
     * @return string
     */
    private function getTable(string $tableName): string
    {
        return $this->resourceConnection->getTableName($tableName);
    }
}
