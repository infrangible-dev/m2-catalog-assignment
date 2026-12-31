<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model\ResourceModel\Rule;

use Infrangible\CatalogAssignment\Model\Rule;
use Infrangible\CatalogAssignment\Model\ResourceModel\Rule as RuleResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Collection of the rules.
 *
 * @method Rule[] getItems()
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
        $this->_init(Rule::class, RuleResource::class);
    }

    /**
     * Only returns active rules.
     *
     * @return void
     */
    public function addActiveFilter(): void
    {
        $this->addFieldToFilter('active', ['eq' => 1]);
    }
}
