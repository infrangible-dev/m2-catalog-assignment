<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogAssignment\Model\Config\Source\Custom;
use Infrangible\Core\Model\ValueMatcher;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * Checks the conditions of a rule with a product.
 */
class ConditionChecker
{
    /**
     * @param ValueMatcher $valueMatcher
     * @param TimezoneInterface $timezone
     * @param Variables $variables
     */
    public function __construct(
        protected ValueMatcher $valueMatcher,
        protected TimezoneInterface $timezone,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the attributes that a special condition needs.
     *
     * @param string $customCondition
     *
     * @return string[]
     * @throws LocalizedException
     */
    public function getAttributeCodes(string $customCondition): array
    {
        return match ($customCondition) {
            Custom::SPECIAL_PRICE => ['price', 'special_price', 'special_from_date', 'special_to_date'],
            Custom::NEW_PRODUCT   => ['news_from_date', 'news_to_date'],
            default               => throw new LocalizedException(__('Unknown condition: %1', $customCondition))
        };
    }

    /**
     * Checks the value of an attribute.
     *
     * @param Product $product
     * @param Condition $condition
     * @param AbstractAttribute $attribute
     *
     * @return bool
     */
    public function isAttributeMatching(Product $product, Condition $condition, AbstractAttribute $attribute): bool
    {
        $value = $this->getValue($product, $attribute->getAttributeCode());

        $values = $attribute->getData('frontend_input') === 'multiselect' ? explode(',', $value) : [$value];

        return $this->valueMatcher->matches(
            array_values(array_filter($values, static fn (string $singleValue): bool => $singleValue !== '')),
            $condition->getOperator(),
            $condition->getValue(),
            $attribute->usesSource()
        );
    }

    /**
     * Checks a special condition.
     *
     * @param Product $product
     * @param string $customCondition
     * @param int $storeId
     *
     * @return bool
     */
    public function isCustomMatching(Product $product, string $customCondition, int $storeId): bool
    {
        return match ($customCondition) {
            Custom::SPECIAL_PRICE => $this->hasSpecialPrice($product, $storeId),
            Custom::NEW_PRODUCT   => $this->isNew($product, $storeId),
            default               => false
        };
    }

    /**
     * Checks if the special price is valid today and lower than the price.
     *
     * @param Product $product
     * @param int $storeId
     *
     * @return bool
     */
    private function hasSpecialPrice(Product $product, int $storeId): bool
    {
        $specialPrice = $this->getValue($product, 'special_price');

        if (! is_numeric($specialPrice)) {
            return false;
        }

        // the special price of a bundle is a percentage of its price
        $price = $product->getTypeId() === 'bundle' ? 100.0 : (float)$this->getValue($product, 'price');

        return (float)$specialPrice < $price &&
            $this->isInInterval($product, 'special_from_date', 'special_to_date', $storeId);
    }

    /**
     * Checks if the product is set as new today.
     *
     * @param Product $product
     * @param int $storeId
     *
     * @return bool
     */
    private function isNew(Product $product, int $storeId): bool
    {
        if ($this->getValue($product, 'news_from_date') === '' && $this->getValue($product, 'news_to_date') === '') {
            return false;
        }

        return $this->isInInterval($product, 'news_from_date', 'news_to_date', $storeId);
    }

    /**
     * Checks two dates in the time zone of the store view.
     *
     * @param Product $product
     * @param string $fromCode
     * @param string $toCode
     * @param int $storeId
     *
     * @return bool
     */
    private function isInInterval(Product $product, string $fromCode, string $toCode, int $storeId): bool
    {
        return $this->timezone->isScopeDateInInterval(
            $storeId,
            $this->getValue($product, $fromCode) ?: null,
            $this->getValue($product, $toCode) ?: null
        );
    }

    /**
     * Returns the value of an attribute.
     *
     * @param Product $product
     * @param string $attributeCode
     *
     * @return string
     */
    private function getValue(Product $product, string $attributeCode): string
    {
        return $this->variables->stringValueOrDefault($product->getData($attributeCode));
    }
}
