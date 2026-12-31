<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model;

use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Helper\Database;
use Infrangible\Core\Helper\Product as ProductHelper;
use InvalidArgumentException;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\Exception\LocalizedException;

/**
 * Finds the products of a rule.
 */
class MatchingProducts
{
    private const BATCH_SIZE = 500;

    /**
     * @param ProductHelper $productHelper
     * @param Attribute $attributeHelper
     * @param Database $databaseHelper
     * @param ConditionChecker $conditionChecker
     */
    public function __construct(
        protected ProductHelper $productHelper,
        protected Attribute $attributeHelper,
        protected Database $databaseHelper,
        protected ConditionChecker $conditionChecker
    ) {
    }

    /**
     * Returns the products that fulfill all conditions of a rule.
     *
     * @param Rule $rule
     *
     * @return int[]
     * @throws InvalidArgumentException if the rule has no conditions or an unknown one
     * @throws LocalizedException if one of the attributes does not exist
     */
    public function getProductIds(Rule $rule): array
    {
        $conditions = $rule->getConditions()->getItems();

        // without conditions, every product would be assigned
        if ($conditions === []) {
            throw new InvalidArgumentException('The rule has no conditions');
        }

        $attributes = [];
        $attributeCodes = [];

        foreach ($conditions as $condition) {
            $customCondition = $condition->getCustomCondition();

            if ($customCondition === '') {
                $attribute = $this->attributeHelper->getAttribute(
                    Product::ENTITY,
                    (string)$condition->getAttributeId()
                );

                $attributes[ $condition->getAttributeId() ] = $attribute;
                $attributeCodes[] = [$attribute->getAttributeCode()];
            } else {
                $attributeCodes[] = $this->conditionChecker->getAttributeCodes($customCondition);
            }
        }

        $attributeCodes = array_values(array_unique(array_merge(...$attributeCodes)));

        $productIds = [];

        foreach (array_chunk($this->productHelper->getProductCollection()->getAllIds(), self::BATCH_SIZE) as $batch) {
            $collection = $this->productHelper->getProductCollection();

            $collection->setStoreId($rule->getStoreId());
            $collection->addAttributeToSelect($attributeCodes);
            $collection->addIdFilter($batch);

            foreach ($collection as $product) {
                if ($product instanceof Product && $this->isMatching($product, $conditions, $attributes, $rule)) {
                    $productIds[] = (int)$product->getId();
                }
            }
        }

        return $rule->isWithParents() ? $this->addParents($productIds) : $productIds;
    }

    /**
     * Checks all conditions.
     *
     * @param Product $product
     * @param Condition[] $conditions
     * @param array $attributes
     * @param Rule $rule
     *
     * @phpstan-param array<int, AbstractAttribute> $attributes
     *
     * @return bool
     */
    private function isMatching(Product $product, array $conditions, array $attributes, Rule $rule): bool
    {
        foreach ($conditions as $condition) {
            $attribute = $attributes[ $condition->getAttributeId() ] ?? null;

            $isMatching = $attribute === null ? $this->conditionChecker->isCustomMatching(
                $product,
                $condition->getCustomCondition(),
                $rule->getStoreId()
            ) : $this->conditionChecker->isAttributeMatching($product, $condition, $attribute);

            if (! $isMatching) {
                return false;
            }
        }

        return true;
    }

    /**
     * Adds the configurable products of the variants.
     *
     * @param int[] $productIds
     *
     * @return int[]
     */
    private function addParents(array $productIds): array
    {
        $allProductIds = [$productIds];

        foreach (array_chunk($productIds, self::BATCH_SIZE) as $batch) {
            $allProductIds[] = $this->productHelper->getParentIds(
                $this->databaseHelper->getDefaultConnection(),
                $batch
            );
        }

        return array_values(array_unique(array_merge(...$allProductIds)));
    }
}
