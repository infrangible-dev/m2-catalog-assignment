<?php /** @noinspection PhpDeprecationInspection The constructor of Magento's models needs the registry. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogAssignment\Model\ResourceModel\Condition\Collection;
use Infrangible\CatalogAssignment\Model\ResourceModel\Condition\CollectionFactory;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * A rule with the categories for the products that fulfill all of its conditions.
 */
class Rule extends AbstractModel
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param CollectionFactory $conditionCollectionFactory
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
        protected CollectionFactory $conditionCollectionFactory,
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
        $this->_init(ResourceModel\Rule::class);
    }

    /**
     * Converts the selected categories for the database.
     *
     * @return self
     */
    public function beforeSave(): self
    {
        $categoryIds = $this->getData('category_ids');

        if (is_array($categoryIds)) {
            $this->setData('category_ids', implode(',', array_filter($categoryIds, is_numeric(...))));
        }

        return parent::beforeSave();
    }

    /**
     * Returns the name.
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->variables->stringValueOrDefault($this->getData('name'));
    }

    /**
     * Returns the IDs of the categories.
     *
     * @return int[]
     */
    public function getCategoryIds(): array
    {
        $categoryIds = explode(',', $this->variables->stringValueOrDefault($this->getData('category_ids')));

        return array_values(array_unique(array_map('intval', array_filter($categoryIds, is_numeric(...)))));
    }

    /**
     * Returns the ID of the store view whose values are checked, 0 for the default values.
     *
     * @return int
     */
    public function getStoreId(): int
    {
        return $this->variables->intValue($this->getData('store_id') ?? 0);
    }

    /**
     * Tells whether the configurable products of matching variants are assigned as well.
     *
     * @return bool
     */
    public function isWithParents(): bool
    {
        return (bool)$this->getData('with_parents');
    }

    /**
     * Returns the conditions.
     *
     * @return Collection
     */
    public function getConditions(): Collection
    {
        $collection = $this->conditionCollectionFactory->create();

        $collection->filterByRule($this->variables->intValue($this->getId() ?? 0));

        return $collection;
    }
}
