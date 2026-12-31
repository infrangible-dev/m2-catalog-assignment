<?php /** @noinspection PhpDeprecationInspection The constructor of Magento's models needs the registry. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Attribute;
use Magento\Catalog\Model\Product;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * A condition of a rule: an attribute with a value, or a special condition.
 */
class Condition extends AbstractModel
{
    /** Attributes whose values are not stored with the product. */
    private const UNSUPPORTED_ATTRIBUTES = [
        'category_ids',
        'gallery',
        'media_gallery',
        'quantity_and_stock_status',
        'tier_price'
    ];

    /**
     * @param Context $context
     * @param Registry $registry
     * @param Attribute $attributeHelper
     * @param Variables $variables
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     *
     * @throws LocalizedException
     */
    public function __construct(
        Context $context,
        Registry $registry,
        protected Attribute $attributeHelper,
        protected Variables $variables,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Sets the resource model.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _construct(): void
    {
        $this->_init(ResourceModel\Condition::class);
    }

    /**
     * Checks that either an attribute or a special condition is selected.
     *
     * @return self
     * @throws LocalizedException
     */
    public function validateBeforeSave(): self
    {
        $attributeId = $this->getAttributeId();

        if (($attributeId === 0) === ($this->getCustomCondition() === '')) {
            throw new LocalizedException(__('Please select either an attribute or a special condition.'));
        }

        if ($attributeId > 0) {
            if ($this->getOperator() === '') {
                throw new LocalizedException(__('Please select an operator.'));
            }

            $attribute = $this->attributeHelper->getAttribute(Product::ENTITY, (string)$attributeId);

            if (in_array($attribute->getAttributeCode(), self::UNSUPPORTED_ATTRIBUTES, true)) {
                throw new LocalizedException(__('This attribute cannot be used in conditions.'));
            }
        }

        parent::validateBeforeSave();

        return $this;
    }

    /**
     * Removes the values that belong to the other kind of condition.
     *
     * @return self
     */
    public function beforeSave(): self
    {
        if ($this->getCustomCondition() !== '') {
            $this->setData('attribute_id');
            $this->setData('operator');
            $this->setData('value');
        } else {
            $this->setData('custom_condition');
        }

        return parent::beforeSave();
    }

    /**
     * Returns the ID of the attribute, 0 without one.
     *
     * @return int
     */
    public function getAttributeId(): int
    {
        return $this->variables->intValue($this->getData('attribute_id') ?? 0);
    }

    /**
     * Returns the operator.
     *
     * @return string
     */
    public function getOperator(): string
    {
        return $this->variables->stringValueOrDefault($this->getData('operator'));
    }

    /**
     * Returns the value.
     *
     * @return string
     */
    public function getValue(): string
    {
        return $this->variables->stringValueOrDefault($this->getData('value'));
    }

    /**
     * Returns the special condition, or an empty string.
     *
     * @return string
     */
    public function getCustomCondition(): string
    {
        return $this->variables->stringValueOrDefault($this->getData('custom_condition'));
    }
}
