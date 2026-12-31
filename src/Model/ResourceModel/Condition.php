<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The table of the conditions.
 */
class Condition extends AbstractDb
{
    /**
     * Sets the table.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('infrangible_catalog_assignment_condition', 'condition_id');
    }
}
