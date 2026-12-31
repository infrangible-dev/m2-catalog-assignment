<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Block\Adminhtml\Rule;

use Infrangible\CatalogAssignment\Model\Config\Source\StoreView;

/**
 * Form of a rule.
 */
class Form extends \Infrangible\BackendWidget\Block\Form
{
    /**
     * Adds the fields.
     *
     * @param \Magento\Framework\Data\Form $form
     *
     * @return void
     */
    protected function prepareFields(\Magento\Framework\Data\Form $form): void
    {
        $fieldSet = $form->addFieldset('general', ['legend' => __('General')]);

        $this->addTextField($fieldSet, 'name', __('Name')->render(), true);
        $this->addCategoriesField($fieldSet, 'category_ids', __('Categories')->render(), true);
        $this->addOptionsClassField(
            $fieldSet,
            'store_id',
            __('Values of Store View')->render(),
            StoreView::class,
            '0',
            true
        );
        $this->addYesNoField($fieldSet, 'with_parents', __('Assign Configurable Products of Variants')->render(), true);
        $this->addYesNoField($fieldSet, 'active', __('Active')->render(), true);

        $form->getElement('store_id')?->setData('note', __('The conditions check the values of this store view.'));
        $form->getElement('with_parents')?->setData(
            'note',
            __('If a variant fulfills the conditions, its configurable product is assigned as well.')
        );
    }
}
