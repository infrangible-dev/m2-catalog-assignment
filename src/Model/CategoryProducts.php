<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model;

use Exception;
use Infrangible\CatalogAssignment\Model\ResourceModel\AssignedProducts;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;

/**
 * Changes the products of categories.
 */
class CategoryProducts
{
    /**
     * @param CategoryFactory $categoryFactory
     * @param CategoryResource $categoryResource
     * @param AssignedProducts $assignedProducts
     * @param ChangesFactory $changesFactory
     */
    public function __construct(
        protected CategoryFactory $categoryFactory,
        protected CategoryResource $categoryResource,
        protected AssignedProducts $assignedProducts,
        protected ChangesFactory $changesFactory
    ) {
    }

    /**
     * Updates the products of a category.
     *
     * @param int $categoryId
     * @param int[] $matchingIds
     * @param bool $isTest true to only return the changes
     *
     * @return Changes|null null if the category does not exist
     * @throws Exception
     */
    public function update(int $categoryId, array $matchingIds, bool $isTest): ?Changes
    {
        $category = $this->loadCategory($categoryId);

        if ($category === null) {
            return null;
        }

        /** @var array<int, int|string> $positions */
        $positions = $category->getProductsPosition();

        $changes = $this->changesFactory->create(
            [
                'currentIds'  => array_keys($positions),
                'assignedIds' => $this->assignedProducts->getProductIds($categoryId),
                'matchingIds' => $matchingIds
            ]
        );

        if ($isTest) {
            return $changes;
        }

        // before saving: if it fails, the products are not mistaken for ones that were assigned by hand
        $this->assignedProducts->add($categoryId, $changes->added);

        if ($changes->hasProductChanges()) {
            // saving the category also updates the indexes, the addresses of the products and the caches
            $category->setData(
                'posted_products',
                array_diff_key($positions, array_flip($changes->removed)) + array_fill_keys($changes->added, 0)
            );

            $this->categoryResource->save($category);
        }

        $this->assignedProducts->remove($categoryId, $changes->forgotten);

        return $changes;
    }

    /**
     * Loads a category with its default values, so that saving it does not create values of a store view.
     *
     * @param int $categoryId
     *
     * @return Category|null
     */
    private function loadCategory(int $categoryId): ?Category
    {
        $category = $this->categoryFactory->create();

        $category->setStoreId(0);

        $this->categoryResource->load($category, $categoryId);

        return $category->getId() ? $category : null;
    }
}
