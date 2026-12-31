<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Block\Adminhtml\Condition;

use Infrangible\CatalogAssignment\Model\Config\Source\Custom;
use Infrangible\CatalogAssignment\Model\ResourceModel\Condition\Collection;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;

/**
 * Grid of the conditions of a rule.
 */
class Grid extends \Infrangible\BackendWidget\Block\Grid
{
    /**
     * Only shows the conditions of the rule.
     *
     * @param AbstractDb $collection
     *
     * @return void
     */
    protected function prepareCollection(AbstractDb $collection): void
    {
        if ($collection instanceof Collection) {
            $collection->filterByRule($this->variables->intValue($this->getRequest()->getParam('id') ?? 0));
        }
    }

    /**
     * Adds the columns.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function prepareFields(): void
    {
        $this->addEavAttributeColumn('attribute_id', __('Attribute')->render());
        $this->addOperatorColumn('operator', __('Operator')->render());
        $this->addEavAttributeValueColumn('value', 'attribute_id', __('Value')->render());
        $this->addOptionsClassColumn('custom_condition', __('Special Condition')->render(), Custom::class);
    }

    /**
     * Hides no column.
     *
     * @return string[]
     */
    protected function getHiddenFieldNames(): array
    {
        return [];
    }
}
