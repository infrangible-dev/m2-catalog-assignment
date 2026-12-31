<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Block\Adminhtml\Rule;

use Exception;
use Infrangible\CatalogAssignment\Block\Adminhtml\Widget\Grid\Column\Renderer\Conditions;
use Magento\Framework\Data\Collection\AbstractDb;

/**
 * Grid of the rules.
 */
class Grid extends \Infrangible\BackendWidget\Block\Grid
{
    /**
     * Shows all rules.
     *
     * @param AbstractDb $collection
     *
     * @return void
     */
    // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock -- required by the base class
    protected function prepareCollection(AbstractDb $collection): void
    {
    }

    /**
     * Adds the columns.
     *
     * @return void
     * @throws Exception
     */
    protected function prepareFields(): void
    {
        $this->addTextColumn('name', __('Name')->render());
        $this->addTextColumnWithRenderer('conditions', __('Conditions')->render(), Conditions::class);
        $this->addCategoriesColumn('category_ids', __('Categories')->render());
        $this->addYesNoColumn('with_parents', __('Assign Configurable Products of Variants')->render());
        $this->addYesNoColumn('active', __('Active')->render());

        $this->addAction('conditions', __('Conditions')->render(), '*/condition/index');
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
