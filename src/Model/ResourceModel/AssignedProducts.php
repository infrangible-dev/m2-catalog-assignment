<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Remembers which products were assigned by a rule.
 */
class AssignedProducts
{
    private const TABLE = 'infrangible_catalog_assignment_product';

    private const BATCH_SIZE = 1000;

    /**
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(protected ResourceConnection $resourceConnection)
    {
    }

    /**
     * Returns the categories with assigned products.
     *
     * @return int[]
     */
    public function getCategoryIds(): array
    {
        $connection = $this->resourceConnection->getConnection();

        $select = $connection->select();

        $select->distinct();
        $select->from($this->resourceConnection->getTableName(self::TABLE), ['category_id']);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Returns the assigned products of a category.
     *
     * @param int $categoryId
     *
     * @return int[]
     */
    public function getProductIds(int $categoryId): array
    {
        $connection = $this->resourceConnection->getConnection();

        $select = $connection->select();

        $select->from($this->resourceConnection->getTableName(self::TABLE), ['product_id']);
        $select->where('category_id = ?', $categoryId);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Remembers products.
     *
     * @param int $categoryId
     * @param int[] $productIds
     *
     * @return void
     */
    public function add(int $categoryId, array $productIds): void
    {
        foreach (array_chunk($productIds, self::BATCH_SIZE) as $batch) {
            $this->resourceConnection->getConnection()->insertOnDuplicate(
                $this->resourceConnection->getTableName(self::TABLE),
                array_map(
                    static fn (int $productId): array => ['category_id' => $categoryId, 'product_id' => $productId],
                    $batch
                )
            );
        }
    }

    /**
     * Forgets products.
     *
     * @param int $categoryId
     * @param int[] $productIds
     *
     * @return void
     */
    public function remove(int $categoryId, array $productIds): void
    {
        foreach (array_chunk($productIds, self::BATCH_SIZE) as $batch) {
            $this->resourceConnection->getConnection()->delete(
                $this->resourceConnection->getTableName(self::TABLE),
                ['category_id = ?' => $categoryId, 'product_id IN (?)' => $batch]
            );
        }
    }
}
