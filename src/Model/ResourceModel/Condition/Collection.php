<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model\ResourceModel\Condition;

use Infrangible\CatalogAssignment\Model\Condition;
use Infrangible\CatalogAssignment\Model\ResourceModel\Condition as ConditionResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Collection of the conditions.
 *
 * @method Condition[] getItems()
 */
class Collection extends AbstractCollection
{
    /**
     * Sets the model and the resource model.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(Condition::class, ConditionResource::class);
    }

    /**
     * Only returns the conditions of a rule.
     *
     * @param int $ruleId
     *
     * @return void
     */
    public function filterByRule(int $ruleId): void
    {
        $this->addFieldToFilter('rule_id', ['eq' => $ruleId]);
    }
}
